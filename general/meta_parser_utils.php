<?php

/**
 * Checks that the server may download this url: http or https, and only from public internet addresses.
 * Visitors can send any url, so this keeps the server from reaching internal services
 * (localhost, private networks, cloud metadata addresses). Only the normal web ports are allowed: a service on another
 * port of this server can be open for the server itself and closed for the rest of the internet.
 *
 * @return array{resolve: ?string, ips: string[], port: int} resolve: a curl CURLOPT_RESOLVE entry that pins the checked
 *   addresses, or null. ips: the checked addresses, IPv4 first.
 * @throws InvalidArgumentException when the url is not allowed
 */
function checkPublicWebUrl(string $url): array {
  if ($url === '' || strlen($url) > 2000 || preg_match('/[\x00-\x20\x7f]/', $url)) {
    throw new InvalidArgumentException('Invalid url');
  }

  $parts = parse_url($url);
  $scheme = strtolower($parts['scheme'] ?? '');
  if (($parts === false) || ! in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
    throw new InvalidArgumentException('Only http and https urls are allowed');
  }
  if (isset($parts['user']) || isset($parts['pass'])) {
    throw new InvalidArgumentException('Urls with a username or password are not allowed');
  }

  $host = trim($parts['host'], '[]');
  $port = $parts['port'] ?? (($scheme === 'https') ? 443 : 80);

  if (! in_array($port, [80, 443], true)) throw new InvalidArgumentException('This port is not allowed');

  if (filter_var($host, FILTER_VALIDATE_IP)) {
    $ips = [$host];
  } else {
    $ips = gethostbynamel($host) ?: [];
    foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $record) $ips[] = $record['ipv6'];
    if (! $ips) throw new InvalidArgumentException('Unknown host');
  }

  foreach ($ips as $ip) {
    if (! isPublicIp($ip)) throw new InvalidArgumentException('This address is not allowed');
  }

  // Pin the checked addresses, so a DNS answer cannot change between the check and the request
  $ipv4 = array_values(array_filter($ips, fn($ip) => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)));
  $ipv6 = array_values(array_diff($ips, $ipv4));
  $pinned = $ipv4 ?: array_map(fn($ip) => "[$ip]", $ipv6);
  $isHostName = ! filter_var($host, FILTER_VALIDATE_IP);

  return [
    'resolve' => $isHostName ? "$host:$port:" . implode(',', $pinned) : null,
    'ips' => array_merge($ipv4, $ipv6),
    'port' => $port,
  ];
}

/**
 * True for an address on the public internet. Not for private and reserved addresses, multicast, and IPv6 addresses that
 * contain an IPv4 address (NAT64, 6to4 and Teredo): those can lead to a private IPv4 address.
 */
function isPublicIp(string $ip): bool {
  if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return false;

  $packed = inet_pton($ip);
  if (strlen($packed) === 4) return ord($packed[0]) < 224;

  // Public IPv6 addresses are in 2000::/3
  if ((ord($packed[0]) & 0xe0) !== 0x20) return false;
  return ! str_starts_with($packed, "\x20\x02") && ! str_starts_with($packed, "\x20\x01\x00\x00");
}

/**
 * The command to download a page with the headless browser. The url is checked and passed as one quoted argument.
 * On Linux the browser is stopped after 60 seconds.
 * The browser gets its own profile folder ($profileDir), which the caller removes afterwards. Without it, the
 * browser leaves a profile with cache of several MB in the home folder on every run.
 * All traffic goes through browser_proxy.php on $proxyPort, also to the computer itself (<-loopback>).
 *
 * @throws InvalidArgumentException when the url is not allowed
 */
function buildHeadlessBrowserCommand(string $url, string $profileDir, int $proxyPort): string {
  checkPublicWebUrl($url);

  $headlessCommand = PHP_OS_FAMILY === 'Windows'? HEADLESS_BROWSER_COMMAND_WINDOWS : HEADLESS_BROWSER_COMMAND;
  $timeout = (PHP_OS_FAMILY === 'Windows')? '' : 'timeout 60 ';

  // systemd-run replaces ${NAME} in arguments with environment variables
  $url = str_replace('$', '%24', $url);

  return $timeout . $headlessCommand . ' --user-data-dir=' . escapeshellarg($profileDir) .
    " --proxy-server=http://127.0.0.1:$proxyPort --proxy-bypass-list=" . escapeshellarg('<-loopback>') .
    ' --force-webrtc-ip-handling-policy=disable_non_proxied_udp ' . escapeshellarg($url);
}

/**
 * Starts browser_proxy.php. The browser may not run without it, so an error stops the download.
 *
 * @return array{0: resource, 1: int} the process and the port of the proxy
 * @throws RuntimeException
 */
function startBrowserProxy(): array {
  $php = PHP_OS_FAMILY === 'Windows'? PHP_COMMAND_LINE_WINDOWS : PHP_COMMAND_LINE;
  $nullDevice = PHP_OS_FAMILY === 'Windows'? 'NUL' : '/dev/null';

  $process = proc_open([$php, '-d', 'xdebug.mode=off', __DIR__ . '/browser_proxy.php'],
    [['file', $nullDevice, 'r'], ['pipe', 'w'], ['file', $nullDevice, 'w']], $pipes);
  if ($process === false) throw new RuntimeException('Unable to start the proxy of the headless browser');

  $port = (int)fgets($pipes[1]);
  fclose($pipes[1]);
  if ($port <= 0) {
    proc_terminate($process);
    proc_close($process);
    throw new RuntimeException('Unable to start the proxy of the headless browser');
  }

  return [$process, $port];
}

/**
 * Removes a folder with its content. Used for the temporary profile of the headless browser.
 */
function removeFolder(string $dir): void {
  if (! is_dir($dir)) return;

  $items = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
    RecursiveIteratorIterator::CHILD_FIRST);
  foreach ($items as $item) {
    $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
  }
  @rmdir($dir);
}

class TMetaParser {

  private string $url;
  public ?string $finalUrl = null; // The url of the downloaded page, after redirects
  public ?int $httpStatus = null;

  function __construct(string $url) {
    $this->url = $url;
  }
  /**
   * @throws InvalidArgumentException when the url, or a url it redirects to, is not allowed
   */
  function downloadWebpage(string $urlDownload): bool|string {
    // download url can be different from website url if an archive is used to retrieve the page content
    $headers = [
      "Accept-Encoding:gzip,deflate",
      'User-Agent:' . ($_SERVER['HTTP_USER_AGENT'] ?? 'Mozilla/5.0')
    ];

    // Redirects are followed here and not by curl, so every url is checked before it is requested
    for ($redirectCount = 0; $redirectCount <= 5; $redirectCount++) {
      $checked = checkPublicWebUrl($urlDownload);

      $curl = curl_init();
      curl_setopt($curl, CURLOPT_URL, $urlDownload);
      curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
      curl_setopt($curl, CURLOPT_ENCODING,"gzip");
      curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($curl, CURLOPT_FOLLOWLOCATION, false);
      curl_setopt($curl, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
      curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 10);
      curl_setopt($curl, CURLOPT_TIMEOUT, 30);
      // Connect to the address that was checked, so a DNS answer cannot change between the check and the request
      if ($checked['resolve'] !== null) curl_setopt($curl, CURLOPT_RESOLVE, [$checked['resolve']]);

      $data = curl_exec($curl);
      $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
      $redirectUrl = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
      curl_close($curl);

      if (in_array($status, [301, 302, 303, 307, 308], true) && $redirectUrl) {
        $urlDownload = $redirectUrl;
        continue;
      }

      $this->finalUrl = $urlDownload;
      $this->httpStatus = $status;

      return $data;
    }

    return false; // Too many redirects
  }

  /**
   * Is the downloaded page something else than the article? A removed article often gives an error page or redirects to
   * the home page of the website, and those pages have a title and an image of their own.
   * A redirect to another page is fine: articles get new urls.
   *
   * @param string|null $ogUrl the url in the tags of the page. Only pass it for a page from the headless browser, which
   * does not tell the status and the final url. Some websites have their home page in this tag on every page.
   */
  function isWrongPage(?string $ogUrl = null): bool {
    if (in_array($this->httpStatus, [404, 410], true)) return true;

    if ($this->isHomePage($this->url)) return false;

    return ($this->finalUrl !== null && $this->isHomePage($this->finalUrl))
      || (! empty($ogUrl) && $this->isHomePage($ogUrl));
  }

  private function isHomePage(string $url): bool {
    // An url without a host is not a home page we can recognize. /?p=123 is an article on many websites.
    $parts = parse_url(trim($url));
    if (empty($parts['host']) || ! empty($parts['query'])) return false;

    return preg_match('~^/*(index\.\w+)?$~i', $parts['path'] ?? '') === 1;
  }

  function downloadUsingHeadlessBrowser($urlDownload): null|string {
    $profileDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'headless_' . bin2hex(random_bytes(8));

    [$proxy, $proxyPort] = startBrowserProxy();

    try {
      $command = buildHeadlessBrowserCommand($urlDownload, $profileDir, $proxyPort);
      exec($command, $output, $statusCode);
    } finally {
      proc_terminate($proxy);
      proc_close($proxy);
      removeFolder($profileDir);
    }

    if ($statusCode === 0) {
      return implode("\n", $output);
    } else {
      throw new RuntimeException("Unable to download webpage from headless browser. Set correct command in config.php.");
    }
  }

  function getPageMediaMetaData(string $html, string $url): array{
    $metaOut = [
      'json-ld' => [],
      'og' => [],
      'twitter' => [],
      'article' => [],
      'itemprop' => [],
      'other' => [],
      'cloudflare' => false,
    ];

    // Convert to UTF-8 as some websites do not use it. We need it for parsing.
    $html = mb_convert_encoding($html, 'UTF-8',  mb_detect_encoding($html, 'UTF-8, ISO-8859-1', true));

    libxml_use_internal_errors(true); // Suppress libxml warnings internally

    $dom = new DOMDocument();

    // Dirty way to tell DOM it really is UTF-8
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);

    libxml_clear_errors(); // Clear any errors collected

    // See Google structured data guidelines https://developers.google.com/search/docs/guides/intro-structured-data#structured-data-guidelines
    // json-ld tags. Used by Google.

    // Find JSON-LD meta data
    $scripts = $dom->getElementsByTagName('script');
    foreach ($scripts as $script) {
      if ($script->getAttribute('type') === 'application/ld+json') {
        $ldJson = trim($script->nodeValue);
        $this->parseLdJson($ldJson, $metaOut['json-ld']);
      }
    }

    $metaTags = $dom->getElementsByTagName('meta');
    foreach ($metaTags as $tag) {
      $property = $tag->getAttribute('property');
      $name = $tag->getAttribute('name');
      $content = $tag->getAttribute('content');
      $itemprop = $tag->getAttribute('itemprop');

      // Open Graph tags (og:* in property or name attributes)
      if (str_starts_with($property, 'og:') || str_starts_with($name, 'og:')) {
        $key = $property ?: $name;
        $metaOut['og'][$key] = $content;
      }

      // Twitter tags (twitter:* in property or name attributes)
      if (str_starts_with($property, 'twitter:') || str_starts_with($name, 'twitter:')) {
        $key = $property ?: $name;
        $metaOut['twitter'][$key] = $content;
      }

      // Article tags (article:* in property or name attributes)
      if (str_starts_with($property, 'article:') || str_starts_with($name, 'article:')) {
        $key = $property ?: $name;
        $metaOut['article'][$key] = $content;
      }

      // Itemprop tags (e.g., datePublished) in itemprop attribute
      if ($itemprop) {
        $metaOut['itemprop'][$itemprop] = $content;
      }

      // Description meta tag (description in property or name attributes)
      if (($property === 'description' || $name === 'description') && !empty($content)) {
        $metaOut['other']['description'] = $content;
      }
    }


    // h1 tag
    $h1Tags = $dom->getElementsByTagName('h1');

    // Check if at least one <h1> tag exists
    if ($h1Tags->length > 0) {
      // Get the text content of the first <h1> tag
      $metaOut['other']['h1'] = trim($h1Tags->item(0)->textContent);
    }

    // Time tag
    $timeTags = $dom->getElementsByTagName('time');

    // Check if at least one <time> tag exists
    if ($timeTags->length > 0) {
      // Get the datetime attribute of the first <time> tag
      $dateText = $timeTags->item(0)->getAttribute('datetime');

      if (!empty($dateText)) {
        try {
          $date = new DateTime($dateText);
          $current_date = new DateTime();

          // Check if the date is in the past
          if ($date < $current_date) {
            $metaOut['other']['time'] = $date->format('Y-m-d');
          }
        } catch (Exception $e) {
          // Do nothing for ill formed time tags
        }
      }
    }

    $metaOut['other']['domain'] = $this->extractDomain($url);

    $metaOut['cloudflare'] = str_contains(strtolower($html), 'cloudflare') !== false;

    return $metaOut;
  }

  function getTagStats(array $tags): array{
    $stats = [
      'json_ld' => count($tags['json-ld']),
      'og' => count($tags['og']),
      'twitter' => count($tags['twitter']),
      'article' => count($tags['article']),
      'itemprop' => count($tags['itemprop']),
      'other' => count($tags['other']),
    ];

    $stats['total'] = $stats['json_ld'] + $stats['og'] + $stats['twitter'] + $stats['article'] + $stats['itemprop'];

    return $stats;
  }

  function extractDomain(string $url): string {
    // Ensure the URL includes a protocol
    $url = parse_url($url, PHP_URL_SCHEME) ? $url : 'https://' . $url;

    // Parse the host
    $host = parse_url($url, PHP_URL_HOST);

    // Split the host into parts
    $hostParts = explode('.', $host);

    // Return just the domain (second to last and last parts)
    if (count($hostParts) >= 2) {
      return $hostParts[count($hostParts) - 2] . '.' . $hostParts[count($hostParts) - 1];
    }

    // If the host is invalid or does not have at least two parts
    return $host;
  }

  private const JSON_LD_TYPE = 'application/ld+json';

  function parseLdJson(string $json, array &$result): void {
    $trimmedJson = trim($json);
    if (empty($trimmedJson)) return;

    $result ??= []; // Initialize $result if not already set
    $decodedJson = json_decode($trimmedJson);
    if (empty($decodedJson)) return;

    $this->processJsonData($decodedJson, $result);
  }

  private function processJsonData(mixed $data, array &$result): void {
    if (is_array($data)) {
      foreach ($data as $entry) {
        $this->parseLdObject($result, $entry);
      }
    } else {
      $this->parseLdObject($result, $data);
    }
  }

  function parseLdObject(array &$result, object $data): void {
    // Handle `@graph` property, which contains multiple objects
    if (!empty($data->{'@graph'})) {
      $this->processGraph($result, $data->{'@graph'});
      return;
    }

    // Handle standard fields
    if (!empty($data->headline)) {
      $result['headline'] = $data->headline;
    }
    if (!empty($data->articleBody)) {
      $result['articleBody'] = $data->articleBody;
    }
    if (!empty($data->description)) {
      $result['description'] = $data->description;
    }
    if (!empty($data->datePublished)) {
      $result['datePublished'] = $data->datePublished;
    }
    if (!empty($data->image)) {
      $result['image'] = is_string($data->image)
        ? $data->image
        : ($data->image->url ?? null);
    }
    if (!empty($data->publisher->name)) {
      $result['publisher'] = $data->publisher->name;
    }

  }

  private function processGraph(array &$result, array $graph): void {
    $articleFound = false;

    foreach ($graph as $item) {
      if (is_object($item) && !empty($item->{'@type'})) {
        // Check for NewsArticle as the primary type
        if ($this->isOfType($item->{'@type'}, 'NewsArticle')) {
          $this->parseLdObject($result, $item);
          $articleFound = true; // Mark as article found
          break; // Stop on the first valid NewsArticle
        }
      }
    }

    // Fallback to WebPage if no NewsArticle was found
    if (!$articleFound) {
      foreach ($graph as $item) {
        if (is_object($item) && !empty($item->{'@type'}) && $this->isOfType($item->{'@type'}, 'WebPage')) {
          $this->parseLdObject($result, $item);
          break; // Stop on the first valid WebPage
        }
      }
    }
  }

  private function isOfType(mixed $typeField, string $expectedType): bool {
    // Check if @type matches a specific value
    if (is_string($typeField)) {
      return $typeField === $expectedType;
    }

    if (is_array($typeField)) {
      return in_array($expectedType, $typeField, true);
    }

    return false;
  }

  private function getLongestAvailableTag(?array $tags): string {
    if (! isset($tags)) return '';

    $result = '';
    foreach ($tags as $tag) {
      // Sometimes the tag is an array. In that case we use the first element.
      if (is_array($tag)) {
        if (count($tag) > 0) $tag = $tag[0];
        else $tag = null;
      }

      if (isset($tag)) {
        $tag = trim($tag);
        if ((! empty($tag)) && (strlen($tag) > strlen($result))) $result = $tag;
      }
    }
    return $result;
  }

  function mediaTagsFromMetaData(array $metaData): array {
    $ldJsonTags = $metaData['json-ld'];
    $ogTags = $metaData['og'];
    $twitterTags = $metaData['twitter'];
    $articleTags = $metaData['article'];
    $itemPropTags = $metaData['itemprop'];

    // Get best tag (we assume it is the longest one) and decode HTML entities to normal text
    $media = [
      'url' => $this->getLongestAvailableTag([$ogTags['og:url']?? null, $this->url]),
      'urlimage' => $this->getLongestAvailableTag([$ldJsonTags['image']?? null, $ogTags['og:image']?? null]),
      'title' => html_entity_decode(htmlspecialchars_decode(strip_tags($this->getLongestAvailableTag([$ldJsonTags['headline']?? null, $ogTags['og:title']?? null, $twitterTags['twitter:title']?? null]))),ENT_QUOTES),
      'description' => html_entity_decode(strip_tags(htmlspecialchars_decode($this->getLongestAvailableTag([$ldJsonTags['description']?? null, $ogTags['og:description']?? null, $twitterTags['twitter:description']?? null]))),ENT_QUOTES),
      'article_body' => html_entity_decode(strip_tags(htmlspecialchars_decode($this->getLongestAvailableTag([$ldJsonTags['articleBody']?? null]))),ENT_QUOTES),
      'sitename' => html_entity_decode(htmlspecialchars_decode($this->getLongestAvailableTag([$ldJsonTags['publisher']?? null, $ogTags['og:site_name']?? null, $metaData['other']['domain']?? null])),ENT_QUOTES),
      'published_time' => $this->getLongestAvailableTag([$ldJsonTags['datePublished']?? null, $ogTags['og:article:published_time']?? null, $articleTags['article:published_time']?? null, $itemPropTags['datePublished']?? null, $articleTags['article:modified_time']?? null]),
    ];

    // Replace http with https on image tags. Some sites still send unsecure links
    $media['urlimage'] = str_replace('http://', 'https://', $media['urlimage']);
    if (substr($media['urlimage'], 0, 1) === '/') {
      $parse = parse_url($media['url']);
      $media['urlimage'] = 'https://' . $parse['host'] . $media['urlimage'];
    }

    // Plan C if no other info available: Use H1 for title. Description for description
    if (($media['title']          === '') && (isset($metaData['other']['h1'])))          $media['title']          = $metaData['other']['h1'];
    if (($media['description']    === '') && (isset($metaData['other']['description']))) $media['description']    = $metaData['other']['description'];
    if (($media['published_time'] === '') && (isset($metaData['other']['time'])))        $media['published_time'] = $metaData['other']['time'];

    // Check if valid published_time string
    if (strlen($media['published_time']) >= 1) {
      try {
        $dateTime = new DateTime($media['published_time']);
        $media['published_time'] = $dateTime->format(DateTime::ISO8601);
      } catch (Exception $e) {
        if (strlen($media['published_time']) > 10) {
          $media['published_time'] = substr($media['published_time'], 0, 10);
        }
      }
    }

    $media['cloudflare'] = $metaData['cloudflare'];

    return $media;
  }
}

/**
 * The full text of an article is the description and the article text from the page, cleaned. The user sees the result
 * and can still change it.
 */
function addCleanedAllText(array $media, string $url): array {
  require_once __DIR__ . '/ArticleTextCleaner.php';

  if (! empty($media['article_body'])) {
    $media['alltext'] = ArticleTextCleaner::clean(($media['description'] ?? '') . "\n\n" . $media['article_body'], $url, $media['sitename'] ?? '');
  }

  return $media;
}

/**
 * The same result as parseMetaDataFromUrl, for a page that the visitor downloaded in their own browser (bookmarklet).
 * The server does not download anything, so the url is not requested and the html is untrusted data like any other input.
 */
function parseMetaDataFromHtml(string $url, string $pageHtml): array {
  $parser = new TMetaParser($url);

  $metaData = $parser->getPageMediaMetaData($pageHtml, $url);
  $tagCount = $parser->getTagStats($metaData);
  $media = addCleanedAllText($parser->mediaTagsFromMetaData($metaData), $url);

  return [
    'media' => $media,
    'tagCount' => $tagCount,
  ];
}

/**
 * $allowBrowser: use the headless browser when a normal download gives nothing. The browser runs the scripts of the page
 * on the server, so it is only for users who are logged in.
 *
 * @throws InvalidArgumentException when the url is not allowed
 */
function parseMetaDataFromUrl(string $url, bool $allowBrowser): array {
  $url = trim($url);
  checkPublicWebUrl($url);

  $parser = new TMetaParser($url);

  $urlDownload = $url;
  $browserUsed = false;
  $pageHtml = $parser->downloadWebpage($urlDownload);
  if ($pageHtml === false && ! $allowBrowser) $pageHtml = '';
  if ($pageHtml === false) {
    // Use a headless browser if CURL fails. This happens if CURL is blocked
    $browserUsed = true;
    $pageHtml = $parser->downloadUsingHeadlessBrowser($urlDownload);
    $metaData = $parser->getPageMediaMetaData($pageHtml, $url);
    $tagCount = $parser->getTagStats($metaData);
  } else {
    $metaData = $parser->getPageMediaMetaData($pageHtml, $url);
    $tagCount = $parser->getTagStats($metaData);

    // if no tags found, try the headless browser
    if ($tagCount['total'] <= 0 && $allowBrowser) {
      $browserUsed = true;
      $pageHtml = $parser->downloadUsingHeadlessBrowser($urlDownload);
      $metaData = $parser->getPageMediaMetaData($pageHtml, $url);
      $tagCount = $parser->getTagStats($metaData);
    }
  }

  $media = $parser->mediaTagsFromMetaData($metaData);

  return [
    'media' => $media,
    'tagCount' => $tagCount,
    'html' => $pageHtml,
    'wrongPage' => $parser->isWrongPage($browserUsed? ($metaData['og']['og:url'] ?? null) : null),
  ];
}
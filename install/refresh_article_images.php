<?php
/**
 * Finds articles with an image url (articles.urlimage) that does not work anymore, reads the article page again, and
 * takes the new image url from its tags. The tags are read by the same parser as the button in the article window
 * (TMetaParser in general/meta_parser_utils.php).
 *
 * Usage (command line only):
 *   php -d xdebug.mode=off install/refresh_article_images.php --limit=500     Dry run on 500 random articles. Changes nothing.
 *   php -d xdebug.mode=off install/refresh_article_images.php                 Dry run on all articles.
 *   php -d xdebug.mode=off install/refresh_article_images.php --apply         Saves the new urls of the last dry run, after you type the database name.
 *   php -d xdebug.mode=off install/refresh_article_images.php --revert        Puts the old urls back (only if the url was not changed since).
 *   --file=name.csv is the list that the dry run writes and that --apply and --revert read (default image_urls.csv in the
 *   current folder). The dry run also writes name.html, to look at the new images. Keep the list: --revert needs it.
 *   Add --config=path to use another config file than config_secret.php, for example the config of another website.
 *   Add --database=name to use another database than the one in the config file.
 *   Add --port=3307 to connect to another port than the standard one, for example an SSH tunnel next to a local MySQL.
 * The dry run asks the database for a read-only session, so it can not change anything.
 *
 * - The list has a row for every broken image. Only rows with the result "replace" are saved. To keep an old url, change
 *   the result in the list or remove the row.
 * - A new url is only used if it gives an image, if the page is not an error page or the home page, and if the title of
 *   the page looks like the title of the article.
 * - An image that several articles get, or a name like "logo" or "default", is a standard picture of the website. It is not used.
 * - Only articles.urlimage is changed, and only if it is still the old url. The list can be used on a copy of the database too.
 * - This is not part of the website. The install folder is not uploaded to servers.
 */

const MAX_REQUESTS = 60;
const MAX_REQUESTS_PER_HOST = 4;
const MAX_REDIRECTS = 5;
const MAX_PAGE_SIZE = 5 * 1024 * 1024;
const MAX_URL_LENGTH = 1000;      // Size of the column urlimage
const MIN_TITLE_MATCH = 0.4;      // Part of the words that the two titles must share
const STANDARD_IMAGE_COUNT = 3;   // An image of this many articles is a standard picture
const STANDARD_IMAGE_NAMES = '~(logo|default|placeholder|fallback|no[-_]?image|social[-_]?(share|media)|og[-_]image)~i';
const BROWSER_NAME = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0 Safari/537.36';
const LIST_COLUMNS = ['id', 'result', 'title', 'title_page', 'url', 'image_old', 'image_new'];

if (PHP_SAPI !== 'cli') exit("This script can only be run from the command line.\n");

require_once __DIR__ . '/../general/meta_parser_utils.php';

/**
 * checkPublicWebUrl, with the addresses of every host remembered.
 *
 * @return string|null the curl CURLOPT_RESOLVE entry
 * @throws InvalidArgumentException when the url is not allowed
 */
function checkUrlCached(string $url): ?string {
  static $hosts = [];

  $parts = parse_url($url);
  $key = strtolower(($parts['scheme'] ?? '') . '://' . ($parts['host'] ?? '') . ':' . ($parts['port'] ?? ''));
  if (! isset($hosts[$key])) {
    try {
      $hosts[$key] = ['resolve' => checkPublicWebUrl($key === '://:'? '' : rtrim($key, ':') . '/')['resolve']];
    } catch (InvalidArgumentException $e) {
      $hosts[$key] = ['error' => $e->getMessage()];
    }
  }
  if (isset($hosts[$key]['error'])) throw new InvalidArgumentException($hosts[$key]['error']);
  if (isset($parts['user']) || isset($parts['pass'])) throw new InvalidArgumentException('Urls with a username are not allowed');

  return $hosts[$key]['resolve'];
}

/**
 * Downloads many urls at the same time, a few per website. Every redirect is checked before it is followed.
 *
 * @param array $urls key => url
 * @param int $maxBytes stop a download after this many bytes. The start of an image is enough to recognize it.
 * @param callable $onDone (key, result) with status, type, body, url (after redirects) and error
 */
function downloadAll(array $urls, int $maxBytes, string $label, callable $onDone): void {
  $total = count($urls);
  $done = 0;
  $queue = [];   // host => list of [key, url, redirects]
  $running = []; // id of the curl handle => request
  $perHost = [];
  $multi = curl_multi_init();

  $finish = function ($key, array $result) use (&$done, $total, $label, $onDone) {
    $done++;
    if ($done % 500 === 0 || $done === $total) echo "  $label: $done of $total\n";
    $onDone($key, $result);
  };
  $add = function ($key, string $url, int $redirects) use (&$queue, $finish) {
    $url = str_replace(' ', '%20', trim($url));
    try {
      $resolve = checkUrlCached($url);
    } catch (InvalidArgumentException $e) {
      $finish($key, ['status' => 0, 'type' => '', 'body' => '', 'url' => $url, 'error' => $e->getMessage()]);
      return;
    }
    $queue[strtolower(parse_url($url, PHP_URL_HOST))][] = [$key, $url, $redirects, $resolve];
  };

  foreach ($urls as $key => $url) $add($key, $url, 0);

  while ($queue || $running) {
    foreach (array_keys($queue) as $host) {
      while (! empty($queue[$host]) && count($running) < MAX_REQUESTS && ($perHost[$host] ?? 0) < MAX_REQUESTS_PER_HOST) {
        [$key, $url, $redirects, $resolve] = array_pop($queue[$host]);
        $curl = curl_init($url);
        $id = spl_object_id($curl);
        curl_setopt_array($curl, [
          CURLOPT_FOLLOWLOCATION => false,
          CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
          CURLOPT_CONNECTTIMEOUT => 15,
          CURLOPT_TIMEOUT        => 30,
          CURLOPT_ENCODING       => '',
          CURLOPT_USERAGENT      => BROWSER_NAME,
          CURLOPT_WRITEFUNCTION  => function ($curl, $data) use (&$running, $id, $maxBytes) {
            // Read a redirect to the end: curl only gives the new url of a finished download
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            if ($status >= 300 && $status < 400) return strlen($data);

            $running[$id]['body'] .= $data;
            return strlen($running[$id]['body']) >= $maxBytes? 0 : strlen($data); // 0 stops the download
          },
        ]);
        if ($resolve !== null) curl_setopt($curl, CURLOPT_RESOLVE, [$resolve]);
        $running[$id] = ['curl' => $curl, 'key' => $key, 'url' => $url, 'host' => $host, 'redirects' => $redirects, 'body' => ''];
        $perHost[$host] = ($perHost[$host] ?? 0) + 1;
        curl_multi_add_handle($multi, $curl);
      }
      if (empty($queue[$host])) unset($queue[$host]);
      if (count($running) >= MAX_REQUESTS) break;
    }

    curl_multi_exec($multi, $active);
    curl_multi_select($multi, 0.2);

    while ($info = curl_multi_info_read($multi)) {
      $curl = $info['handle'];
      $id = spl_object_id($curl);
      $request = $running[$id];
      $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
      $type = (string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
      $redirectUrl = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
      $error = in_array($info['result'], [CURLE_OK, CURLE_WRITE_ERROR], true)? '' : curl_strerror($info['result']);
      curl_multi_remove_handle($multi, $curl);
      unset($running[$id]);
      $perHost[$request['host']]--;

      if (in_array($status, [301, 302, 303, 307, 308], true) && $redirectUrl && $request['redirects'] < MAX_REDIRECTS) {
        $add($request['key'], $redirectUrl, $request['redirects'] + 1);
      } else {
        $finish($request['key'], ['status' => $status, 'type' => $type, 'body' => $request['body'], 'url' => $request['url'], 'error' => $error]);
      }
    }
  }
  curl_multi_close($multi);
}

function isWorkingImage(array $result): bool {
  if ($result['status'] !== 200) return false;
  if (preg_match('/^(\xff\xd8\xff|\x89PNG|GIF8|RIFF|BM|\s*<svg|....ftyp)/s', $result['body'])) return true;

  return $result['body'] !== '' && str_starts_with(strtolower($result['type']), 'image/');
}

function downloadProblem(array $result): string {
  return $result['status'] > 0? 'http ' . $result['status'] : ($result['error'] ?: 'no answer');
}

/**
 * The words of a title, without case, accents and short words.
 */
function titleWords(string $title): array {
  $title = mb_strtolower(html_entity_decode($title, ENT_QUOTES | ENT_HTML5));
  $words = preg_split('/[^\p{L}\p{N}]+/u', $title, -1, PREG_SPLIT_NO_EMPTY) ?: [];
  $long = array_filter($words, fn($word) => mb_strlen($word) >= 4);

  return array_values(array_unique($long ?: $words));
}

/**
 * The part of the words of the shortest title that is in the other title too: 0 (nothing) to 1 (everything).
 */
function titleMatch(string $title1, string $title2): float {
  $words1 = titleWords($title1);
  $words2 = titleWords($title2);
  $shortest = min(count($words1), count($words2));

  return $shortest > 0? count(array_intersect($words1, $words2)) / $shortest : 0;
}

/**
 * The image urls in the tags of a page, best one first.
 */
function imagesFromMetaData(TMetaParser $parser, array $metaData): array {
  $images = [$parser->mediaTagsFromMetaData($metaData)['urlimage'], $metaData['og']['og:image'] ?? '', $metaData['twitter']['twitter:image'] ?? ''];

  $result = [];
  foreach ($images as $image) {
    if (is_array($image)) $image = reset($image);
    $image = is_string($image)? html_entity_decode(trim($image), ENT_QUOTES | ENT_HTML5) : '';
    if (str_starts_with($image, '//')) $image = 'https:' . $image;
    $image = preg_replace('~^http://~i', 'https://', $image); // The website does not accept http images
    if (str_starts_with($image, 'https://') && mb_strlen($image) <= MAX_URL_LENGTH) $result[] = $image;
  }

  return array_values(array_unique($result));
}

function writeList(string $file, array $articles): void {
  $handle = fopen($file, 'w');
  fwrite($handle, "\xEF\xBB\xBF"); // Lets Excel read it as UTF-8
  fputcsv($handle, LIST_COLUMNS, ';', '"', '');
  foreach ($articles as $article) {
    fputcsv($handle, array_map(fn($column) => $article[$column] ?? '', LIST_COLUMNS), ';', '"', '');
  }
  fclose($handle);
}

function readList(string $file): array {
  if (! is_file($file)) exit("List not found: $file\nMake it with a dry run first, or use --file.\n");

  $handle = fopen($file, 'r');
  if (fread($handle, 3) !== "\xEF\xBB\xBF") rewind($handle);
  if (fgetcsv($handle, null, ';', '"', '') !== LIST_COLUMNS) exit("This is not a list of this script: $file\n");

  $rows = [];
  while (($row = fgetcsv($handle, null, ';', '"', '')) !== false) {
    if (count($row) !== count(LIST_COLUMNS)) continue;
    $row = array_combine(LIST_COLUMNS, $row);
    if ($row['result'] === 'replace' && (int)$row['id'] > 0 && str_starts_with($row['image_new'], 'https://')) $rows[] = $row;
  }
  fclose($handle);

  return $rows;
}

function writeHtml(string $file, array $articles): void {
  $escape = fn($text) => htmlspecialchars((string)$text, ENT_QUOTES);
  $html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="referrer" content="no-referrer"><title>New article images</title><style>
body {font: 14px sans-serif; margin: 20px;} .list {display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px;}
.item {border: 1px solid #ccc; border-radius: 6px; padding: 8px;} img {width: 100%; height: 150px; object-fit: contain; background: #eee;}
.page {color: #666;}</style></head><body>';
  $replaced = array_filter($articles, fn($article) => $article['result'] === 'replace');
  $html .= '<h1>New article images: ' . count($replaced) . '</h1><p>Black: the title in the database. Grey: the title of the page now.</p><div class="list">';
  foreach ($replaced as $article) {
    $html .= '<div class="item"><img loading="lazy" src="' . $escape($article['image_new']) . '" alt=""><div><a href="' . $escape($article['url']) . '" target="_blank" rel="noopener">' .
      $escape($article['id']) . '</a> ' . $escape($article['title']) . '</div><div class="page">' . $escape($article['title_page']) . "</div></div>\n";
  }
  file_put_contents($file, $html . '</div></body></html>');
}

$options = getopt('', ['apply', 'revert', 'limit:', 'file:', 'database:', 'config:', 'port:']);
$apply = isset($options['apply']);
$revert = isset($options['revert']);
if ($apply && $revert) exit("Use --apply or --revert, not both.\n");

$limit = (int)($options['limit'] ?? 0);
$listFile = $options['file'] ?? (getcwd() . DIRECTORY_SEPARATOR . 'image_urls.csv');
if (! str_ends_with(strtolower($listFile), '.csv')) exit("The name of the list must end with .csv\n");

$configFile = $options['config'] ?? (__DIR__ . '/../config_secret.php');
if (! is_file($configFile)) exit("Config file not found: $configFile\n");
require_once $configFile;

$databaseName = $options['database'] ?? DB_NAME;
$port = isset($options['port'])? (int)$options['port'] : null;
$dsn = 'mysql:host=' . DB_HOST . ($port? ';port=' . $port : '') . ';dbname=' . $databaseName . ';charset=utf8mb4';
try {
  $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (PDOException $e) {
  exit("Could not connect to " . DB_HOST . ($port? ":$port" : '') . ": " . $e->getMessage() . "\nIs the SSH tunnel open?\n");
}

// A dry run must never write. The database refuses all writes in a read-only session.
if (! $apply && ! $revert) $pdo->exec('SET SESSION TRANSACTION READ ONLY');

echo "Config: $configFile\n";
echo "Database: $databaseName on " . DB_HOST . ($port? ":$port" : '') . "\n";
echo $apply? "Mode: APPLY (saves the new image urls)\n" : ($revert? "Mode: REVERT (restores the old image urls)\n" : "Mode: dry run (changes nothing)\n");

if ($apply || $revert) {
  $rows = readList($listFile);
  echo "List: $listFile, " . count($rows) . " articles\n";
  echo "Type the database name to continue: ";
  $answer = trim((string)fgets(STDIN));
  if ($answer !== $databaseName) exit("Not the same name. Nothing is changed.\n");

  // Only if the url is still the one in the list. BINARY: upper and lower case are different urls.
  $update = $pdo->prepare('UPDATE articles SET urlimage=:new WHERE id=:id AND BINARY urlimage=:current');
  $changed = 0;
  $pdo->beginTransaction();
  foreach ($rows as $row) {
    [$current, $new] = $apply? [$row['image_old'], $row['image_new']] : [$row['image_new'], $row['image_old']];
    $update->execute([':new' => $new, ':id' => $row['id'], ':current' => $current]);
    $changed += $update->rowCount();
  }
  $pdo->commit();
  echo "Changed $changed articles. Skipped " . (count($rows) - $changed) . " (not in this database, or the url was changed since).\n";
  exit(0);
}

$articles = [];
$usedImages = []; // How many articles have this image
foreach ($pdo->query("SELECT id, title, url, urlimage FROM articles WHERE urlimage <> ''")->fetchAll() as $row) {
  $usedImages[$row['urlimage']] = ($usedImages[$row['urlimage']] ?? 0) + 1;
  $articles[$row['id']] = ['id' => $row['id'], 'title' => $row['title'], 'url' => $row['url'], 'image_old' => $row['urlimage'], 'image_new' => '', 'title_page' => '', 'result' => ''];
}
$pdo = null; // The downloads take longer than a connection stays open

if ($limit > 0 && $limit < count($articles)) {
  $ids = (array)array_rand($articles, $limit);
  $articles = array_intersect_key($articles, array_flip($ids));
}
echo 'Articles with an image: ' . count($articles) . "\n";

// 1. Which images do not work?
$images = array_values(array_unique(array_column($articles, 'image_old')));
$working = [];
downloadAll($images, 64, 'images tested', function ($key, $result) use ($images, &$working) {
  if (isWorkingImage($result)) $working[$images[$key]] = true;
});
$checkedCount = count($articles);
$articles = array_filter($articles, fn($article) => ! isset($working[$article['image_old']]));
echo 'Broken images: ' . count($articles) . "\n";

// 2. Read the pages of these articles
$candidates = []; // article id => image urls
downloadAll(array_column($articles, 'url', 'id'), MAX_PAGE_SIZE, 'pages read', function ($id, $page) use (&$articles, &$candidates) {
  $article = &$articles[$id];

  $parser = new TMetaParser($article['url']);
  $parser->finalUrl = $page['url'];
  $parser->httpStatus = $page['status'];
  if ($page['status'] !== 200 || $page['body'] === '') {
    $article['result'] = $parser->isWrongPage()? 'page is gone' : 'page not available: ' . downloadProblem($page);
    return;
  }
  if ($parser->isWrongPage()) { $article['result'] = 'page is gone'; return; }

  try {
    $metaData = $parser->getPageMediaMetaData($page['body'], $page['url']);
    $article['title_page'] = $parser->mediaTagsFromMetaData($metaData)['title'];
    $images = imagesFromMetaData($parser, $metaData);
  } catch (Throwable $e) {
    $article['result'] = 'page can not be read';
    return;
  }

  if (! $images) $article['result'] = 'no image in the tags';
  elseif (titleMatch($article['title'], $article['title_page']) < MIN_TITLE_MATCH) $article['result'] = 'other title';
  else $candidates[$id] = $images;
});

// 3. Test the new images. The next image of the page is used if the first one does not work.
$newImages = array_values(array_unique(array_merge(...array_values($candidates))));
$working = [];
downloadAll($newImages, 64, 'new images tested', function ($key, $result) use ($newImages, &$working) {
  if (isWorkingImage($result)) $working[$newImages[$key]] = true;
});

$newCount = [];
foreach ($candidates as $id => $images) {
  $image = current(array_filter($images, fn($image) => isset($working[$image])));
  if ($image === false) { $articles[$id]['result'] = 'new image does not work'; continue; }
  if ($image === $articles[$id]['image_old']) { $articles[$id]['result'] = 'image works now'; continue; }

  $articles[$id]['image_new'] = $image;
  $articles[$id]['result'] = 'replace';
  $newCount[$image] = ($newCount[$image] ?? 0) + 1;
}

// 4. Standard pictures of the website are not used
foreach ($articles as &$article) {
  if ($article['result'] !== 'replace') continue;
  $image = $article['image_new'];
  if ($newCount[$image] + ($usedImages[$image] ?? 0) >= STANDARD_IMAGE_COUNT || preg_match(STANDARD_IMAGE_NAMES, basename((string)parse_url($image, PHP_URL_PATH)))) {
    $article['result'] = 'standard picture';
  }
}
unset($article);

ksort($articles);
$htmlFile = substr($listFile, 0, -4) . '.html';
writeList($listFile, $articles);
writeHtml($htmlFile, $articles);

$results = array_count_values(array_column($articles, 'result'));
arsort($results);
echo "\nArticles checked: $checkedCount\nBroken images: " . count($articles) . "\n";
foreach ($results as $result => $count) echo sprintf("  %5dx  %s\n", $count, $result);
echo "\nList: $listFile\nNew images to look at: $htmlFile\n";
echo "Dry run: nothing was changed. Run with --apply to save the " . ($results['replace'] ?? 0) . " new image urls.\n";

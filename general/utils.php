<?php

use JetBrains\PhpStorm\NoReturn;
use PHPMailer\PHPMailer\PHPMailer;

enum PageType {
  case lastChanged;
  case crash;
  case moderations;
  case statisticsTransportationModes;
  case statisticsGeneral;
  case statisticsHumanizationTest;
  case statisticsCrashPartners;
  case recent;
  case deCorrespondent;
  case research_uva_2026;
  case mosaic;
  case export;
  case map;
  case childVictims;
  case translations;
  case longTexts;
  case humans;
  case apiTokens;
  case questionnaireSetup;
  case questionnaireResults;
  case answerQuestionnaires;
  case ai_prompt_builder;
  case ai_tasks;
}

enum QuestionnaireType: int {
  case standard = 0;
  case bechdel = 1;
}

enum Answer: int {
  case no = 0;
  case yes = 1;
  case notDeterminable = 2;
}

enum StreamTopType: int {
  case new = 0;
  case edited = 1;
  case articleAdded = 2;
  case placedOnTop = 3;
}

function translate($key): string {
  global $user;
  return $user->translate($key);
}

function translateLongText($key): string {
  global $user;
  return $user->translateLongText($key);
}

function translateArray($keys): array {
  $texts = [];

  foreach ($keys as $key) $texts[$key] = translate($key);

  return $texts;
}

function getCallerIP(){
  return (isset($_SERVER["REMOTE_ADDR"]))? $_SERVER["REMOTE_ADDR"] : '';
}

/**
 * @throws DateMalformedStringException
 */
function datetimeDBToISO8601($datetimeDB): string {
  if (empty($datetimeDB)) return '';

  $datetime = new DateTime($datetimeDB);
  return $datetime->format('c'); // ISO 8601
}

function pageWithEditMap($pageType): bool {
  return in_array($pageType,
    [PageType::recent,
      PageType::lastChanged,
      PageType::deCorrespondent,
      PageType::mosaic,
      PageType::crash,
      PageType::moderations,
      PageType::childVictims,
      PageType::map,
    ]);
}

function pageWithMap($pageType): bool {
  return pageWithEditMap($pageType) || in_array($pageType, [PageType::map]);
}


function jsonErrorMessage($message): false|string {
  return json_encode(['error' => $message]);
}

#[NoReturn]
function dieWithJSONErrorMessage($message): void {
  die(jsonErrorMessage($message));
}

/**
 * Checks a url that a user entered, before it is saved. A url with another scheme than http or https
 * (javascript:, data:, etc.) is not allowed, and neither are control characters in a url.
 * A url without a scheme is allowed. Empty urls are allowed.
 *
 * @throws Exception
 */
function assertHttpUrl(?string $url, string $fieldName = 'url'): void {
  if ($url === null || trim($url) === '') return;

  if (preg_match('/[\x00-\x1f\x7f]/', $url)) throw new \Exception("Invalid $fieldName");

  if (preg_match('/^\s*([a-z][a-z0-9+.\-]*):/i', $url, $matches) && ! in_array(strtolower($matches[1]), ['http', 'https'], true)) {
    throw new \Exception("Invalid $fieldName: only http and https links are allowed");
  }
}

/**
 * The host name to use in links in emails.
 * The server name comes from the Host header of the request, which a visitor can fake. So only the website domain,
 * its subdomains (the country websites) and hosts that are listed in config_secret.php are used. Requests from the
 * computer itself (development) are trusted too. Everything else gets the main website.
 */
function getTrustedHost(): string {
  $host = strtolower($_SERVER['SERVER_NAME'] ?? '');

  if ($host === WEBSITE_DOMAIN || str_ends_with($host, '.' . WEBSITE_DOMAIN)) return $host;

  if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) return $host;

  if (defined('TRUSTED_HOSTS') && in_array($host, TRUSTED_HOSTS, true)) return $host;

  return 'www.' . WEBSITE_DOMAIN;
}

function getRandomString($length): string {
  return substr(str_shuffle("0123456789abcdefghijklmnopqrstuvwxyz"), 0, $length);
}

/**
 * @throws InvalidArgumentException
 * @throws RuntimeException|\PHPMailer\PHPMailer\Exception
 */
function sendEmail(string $emailTo, string $subject, string $body, array $ccList=[]): bool {
  if (! filter_var($emailTo, FILTER_VALIDATE_EMAIL)) {
    throw new \InvalidArgumentException('Invalid recipient email address.');
  }

  if ($subject === '') {
    throw new \InvalidArgumentException('Email subject cannot be empty.');
  }

  $root = realpath($_SERVER["DOCUMENT_ROOT"]);
  if ($root === false) {
    throw new \RuntimeException('Could not resolve document root.');
  }

  require_once $root . '/scripts/PHPMailer/PHPMailer.php';
  require_once $root . '/scripts/PHPMailer/Exception.php';

  $from = 'noreply@' . WEBSITE_DOMAIN;
  $fromName = getTrustedHost();

  $mail = new PHPMailer(false);

  $mail->isSendmail();

  $mail->CharSet = 'UTF-8';
  $mail->Subject = $subject;
  $mail->msgHTML($body);
  $mail->setFrom($from, $fromName);
  $mail->addReplyTo($from);
  $mail->addAddress($emailTo);

  foreach ($ccList as $cc){
    $mail->addCC($cc);
  }

  if (! $mail->send()) {
    throw new \RuntimeException('Mail send failed: ' . $mail->ErrorInfo);
  }
  return true;
}

function getRequest($name, $default=null): mixed {
  return $_REQUEST[$name] ?? $default;
}

function addSQLWhere(&$whereSql, $wherePart): void {
  if ($wherePart === '') return;
  $whereSql .= ($whereSql === '')? ' WHERE ' : ' AND ';
  $whereSql .= ' ' . $wherePart . ' ';
}

function addPersonsWhereSql(&$sqlWhere, $filter): void {
  $addDeadSQL = isset($filter['healthDead']) && ($filter['healthDead'] === 1);
  $addInjuredSQL = isset($filter['healthInjured']) && ($filter['healthInjured'] === 1);
  $addChildSQL = isset($filter['child']) && ($filter['child'] === 1);
  $addPersonsSQL = isset($filter['persons']) && (count($filter['persons']) > 0);

  if ($addDeadSQL || $addInjuredSQL || $addChildSQL) {
    $values = [];
    if ($addDeadSQL) $values[] = 3;
    if ($addInjuredSQL) $values[] = 2;
    $valuesText = implode(", ", $values);

    $wherePersons = 'c.id = crashid';
    if (! empty($valuesText)) addSQLWhere($wherePersons, "cp.health IN ($valuesText)");

    if ($addChildSQL) addSQLWhere($wherePersons, "cp.child = 1");

    $where = "EXISTS(SELECT 1 FROM crashpersons cp WHERE $wherePersons)";

    addSQLWhere($sqlWhere, $where);
  }

  if ($addPersonsSQL) {
    if (count($filter['persons']) > 4) {
      throw new \InvalidArgumentException("Too many person transportation types selected. Maximum is 4.");
    }

    foreach ($filter['persons'] as $person){
      $transportationMode = (int)$person;
      $personDead = str_contains($person, 'd');
      $personInjured = str_contains($person, 'i');
      $restricted = str_contains($person, 'r');
      $unilateral = str_contains($person, 'u');

      if ($restricted) addSQLWhere($sqlWhere, "(c.unilateral is null OR c.unilateral != 1) AND (c.id not in (select au.id from crashes au LEFT JOIN crashpersons apu ON au.id = apu.crashid WHERE apu.transportationmode != $transportationMode))");
      if ($unilateral) addSQLWhere($sqlWhere, "c.unilateral = 1");

      $wherePersons = "cp.crashid = c.id AND cp.transportationmode=$transportationMode";

      $healthValues = [];
      if ($personDead) $healthValues[] = 3;
      if ($personInjured) $healthValues[] = 2;
      $healthValues = implode(',', $healthValues);

      if (! empty($healthValues)) addSQLWhere($wherePersons, "cp.health IN ($healthValues)");


      $where = "EXISTS(SELECT 1 FROM crashpersons cp WHERE $wherePersons)";
      addSQLWhere($sqlWhere, $where);
    }
  }
}

// Crashes with a place that is less accurate than this are not on the map
const MAP_MAX_ACCURACY_METERS = 3000;

function getCrashesWhere($filter, $SQLWhere='', $params=[]): array {

  // Only do full-text search if the text has 3 characters or more
  if (isset($filter['text']) && strlen($filter['text']) > 2) {
    $sqlLocal = <<<SQL
(MATCH(c.title, c.text) AGAINST (:search IN BOOLEAN MODE) 
    OR EXISTS (
      SELECT 1
      FROM articles ar
      WHERE ar.crashid = c.id
        AND MATCH(ar.title, ar.text) AGAINST (:search2 IN BOOLEAN MODE))
)
SQL;

    addSQLWhere($SQLWhere, $sqlLocal);
    $params[':search']  = $filter['text'];
    $params[':search2'] = $filter['text'];
  }

  addPeriodWhereSql($SQLWhere, $params, $filter);

  if (! empty($filter['country'])){
    if ($filter['country'] !== 'UN') {
      addSQLWhere($SQLWhere, "c.countryid=:country");
      $params[':country'] = $filter['country'];
    }
  }

  if (! empty($filter['siteName'])) {
    $sqlLocal = <<<SQL
EXISTS (
  SELECT 1
  FROM articles ar
  WHERE ar.crashid = c.id
    AND (LOWER(ar.sitename) LIKE :sitename))
SQL;
    addSQLWhere($SQLWhere, $sqlLocal);
    $params[':sitename'] = "%{$filter['siteName']}%";
  }

  if (! empty($filter['userId'])) {
    $sqlLocal = <<<SQL
((c.userid = :userId) 
OR
  EXISTS (
    SELECT 1
    FROM articles ar
    WHERE ar.crashid = c.id
      AND (ar.userid = :userId2)))
SQL;
    addSQLWhere($SQLWhere, $sqlLocal);
    $params[':userId'] = $filter['userId'];
    $params[':userId2'] = $filter['userId'];
  }

  addPersonsWhereSql($SQLWhere, $filter);

  if (isset($filter['area'])) {
    // The map: a place that is not accurate would look like an exact place. The crash is still in the lists.
    $sqlArea = "MBRContains(ST_GeomFromText(:bboxWkt), c.location) AND (c.locationaccuracy IS NULL OR c.locationaccuracy <= " . MAP_MAX_ACCURACY_METERS . ")";

    addSQLWhere($SQLWhere, $sqlArea);

    $latMin = (float)$filter['area']['latMin'];
    $latMax = (float)$filter['area']['latMax'];
    $lonMin = (float)$filter['area']['lonMin'];
    $lonMax = (float)$filter['area']['lonMax'];

    $params[':bboxWkt'] = sprintf(
      'POLYGON((%F %F, %F %F, %F %F, %F %F, %F %F))',
      $lonMin, $latMin,
      $lonMax, $latMin,
      $lonMax, $latMax,
      $lonMin, $latMax,
      $lonMin, $latMin
    );
  }

  return [$SQLWhere, $params];
}

function addPeriodWhereSql(&$sqlWhere, &$params, $filter): void {
  if ((! isset($filter['period'])) || ($filter['period'] === '')) return;

  switch ($filter['period']) {

    case 'today':
      addSQLWhere($sqlWhere, ' DATE(c.date) = CURDATE() ');
      break;

    case 'yesterday':
      addSQLWhere($sqlWhere, ' DATE(c.date) = SUBDATE(CURDATE(), 1) ');
      break;

    case '7days':
      addSQLWhere($sqlWhere, ' DATE(c.date) > SUBDATE(CURDATE(), 7) ');
      break;

    case '30days':
      addSQLWhere($sqlWhere, ' DATE(c.date) > SUBDATE(CURDATE(), 30) ');
      break;

    case '365days':
      addSQLWhere($sqlWhere, ' DATE(c.date) > SUBDATE(CURDATE(), 365) ');
      break;

    case 'decorrespondent':
      addSQLWhere($sqlWhere, " DATE(c.date) >= '2019-01-14' AND DATE (c.date) <= '2019-01-20' ");
      break;

    case 'custom': {

      if ($filter['dateFrom'] !== '') {
        addSQLWhere($sqlWhere, " DATE(c.date) >= :searchDateFrom ");
        $params[':searchDateFrom'] = date($filter['dateFrom']);
      }

      if ($filter['dateTo'] !== '') {
        addSQLWhere($sqlWhere, " DATE(c.date) <= :searchDateTo ");
        $params[':searchDateTo'] = date($filter['dateTo']);
      }

      break;
    }

    default: {
      $year = filter_var($filter['period'], FILTER_VALIDATE_INT);
      if ($year) {
        $params[':periodStart'] = sprintf('%04d-01-01', $year);
        $params[':periodEnd']   = sprintf('%04d-01-01', $year + 1);

        addSQLWhere($sqlWhere, "c.date >= :periodStart AND c.date < :periodEnd");

      } else if (str_ends_with($filter['period'], '_year')) {

        $yearOffset = (int)substr($filter['period'], 0, -5);
        $startDate = (new DateTime('today'))->modify("-{$yearOffset} years");

        $params[':startDate'] = $startDate->format('Y-m-d');
        addSQLWhere($sqlWhere, "c.date >= :startDate");
      }

    }

  }

}

/**
 * @throws Exception
 */
function sendErrorEmail($subject, $message): void {
  sendEmail(EMAIL_FOR_ERRORS, WEBSITE_NAME . ' ' . $subject, $message);
}


/**
 * @throws Exception
 */
function globalErrorHandler($severity, $message, $file, $line): void {
  $backtrace = debug_backtrace();
  $formattedBacktrace = "Call Stack:\n";
  foreach ($backtrace as $key => $trace) {
    $file = $trace['file'] ?? '[internal]';
    $line = $trace['line'] ?? 'N/A';
    $function = $trace['function'] ?? 'Unknown';
    $formattedBacktrace .= "#{$key} {$file}:{$line} - {$function}()\n";
  }

  $errorDetails = "Error Occurred:\n";
  $errorDetails .= "Message: {$message}\n";
  $errorDetails .= "File: {$file}\n";
  $errorDetails .= "Line: {$line}\n";
  $errorDetails .= "Severity: {$severity}\n\n{$formattedBacktrace}";

  sendErrorEmail("PHP Error", $errorDetails);
}

/**
 * @throws Exception
 */
function globalExceptionHandler(Throwable $e): void {
  $trace = $e->getTrace();
  $formattedTrace = "Call Stack:\n";
  foreach ($trace as $key => $traceItem) {
    $file = $traceItem['file'] ?? '[internal]';
    $line = $traceItem['line'] ?? 'N/A';
    $function = $traceItem['function'] ?? 'Unknown';
    $formattedTrace .= "#{$key} {$file}:{$line} - {$function}()\n";
  }

  $exceptionDetails = "Uncaught Exception:\n";
  $exceptionDetails .= "Message: {$e->getMessage()}\n";
  $exceptionDetails .= "File: {$e->getFile()}\n";
  $exceptionDetails .= "Line: {$e->getLine()}\n\n{$formattedTrace}";

  try {
    sendErrorEmail("PHP Uncaught Exception", $exceptionDetails);
  } catch (Exception $e) {

  }
}

/**
 * @throws Exception
 */
function globalShutdownHandler (): void {
  $error = error_get_last();
  if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
    $errorDetails = "Fatal Error:\n";
    $errorDetails .= "Message: {$error['message']}\n";
    $errorDetails .= "File: {$error['file']}\n";
    $errorDetails .= "Line: {$error['line']}\n";

    if (function_exists('debug_backtrace')) {
      $backtrace = debug_backtrace();
      $formattedBacktrace = "\nCall Stack:\n";
      foreach ($backtrace as $key => $trace) {
        $file = $trace['file'] ?? '[internal]';
        $line = $trace['line'] ?? 'N/A';
        $function = $trace['function'] ?? 'Unknown';
        $formattedBacktrace .= "#{$key} {$file}:{$line} - {$function}()\n";
      }
      $errorDetails .= $formattedBacktrace;
    }

    sendErrorEmail("PHP Fatal Error", $errorDetails);
  }
}

function writeSessionAndClose(string $id, $value, bool $newSessionId=false): void {
  if (session_status() !== PHP_SESSION_ACTIVE) session_start();
  if ($newSessionId) session_regenerate_id(true);
  $_SESSION[$id] = $value;
  session_write_close();
}

function deleteSessionIdAndClose(string $id): void {
  if (isset($_SESSION[$id])) {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    unset($_SESSION[$id]);
    session_write_close();
  }
}

/**
 * Return a registrable base domain for cookies (example.com, example.co.uk, etc.)
 * Returns '' for localhost or IPs so the Domain attribute is omitted (required for those).
 */
function cookie_base_domain(string $host): string {
  $hostLower = strtolower($host);

  // Localhost or IP (IPv4/IPv6)
  if ($hostLower === 'localhost' || filter_var($hostLower, FILTER_VALIDATE_IP)) {
    return '';
  }

  // Handle some common multipart public suffixes
  $multiPartTLDs = [
    'co.uk','org.uk','ac.uk','gov.uk',
    'com.au','net.au','org.au',
    'co.nz','co.jp'
  ];
  foreach ($multiPartTLDs as $tld) {
    if (str_ends_with($hostLower, '.' . $tld)) {
      $parts = explode('.', $hostLower);
      $keep = substr_count($tld, '.') + 2; // e.g., example + co + uk
      return implode('.', array_slice($parts, -$keep));
    }
  }

  // Default: last two labels (example.com)
  $parts = explode('.', $hostLower);
  return count($parts) >= 2 ? implode('.', array_slice($parts, -2)) : '';
}

/**
 * Set a site-wide cookie for apex + subdomains.
 */
function set_site_cookie(string $name, string $value, int $expiresDays, array $opts = []): bool {
  $host = $opts['host'] ?? ($_SERVER['HTTP_HOST'] ?? '');
  $domain = $opts['domain'] ?? cookie_base_domain($host);

  $expires = time() + $expiresDays * 24 * 60 * 60;
  $options = [
    'expires'  => $expires,
    'path'     => $opts['path'] ?? '/',
    // only include domain if non-empty (omit for localhost/IP)
    'domain'   => $domain ?: null,
    'secure'   => $opts['secure'] ?? true,
    'httponly' => $opts['httponly'] ?? true,
    'samesite' => $opts['samesite'] ?? 'Lax', // use 'None' if you need cross-site
  ];

  // Remove null to avoid sending an empty Domain attribute
  if ($options['domain'] === null) unset($options['domain']);

  return setcookie($name, $value, $options);
}

/**
 * Delete a cookie set by set_site_cookie. Must match path/domain.
 *
 * @param string $name
 * @param array $opts Optional overrides: path, secure, httponly, samesite, domain, host (for detection)
 * @return bool
 */
function delete_site_cookie(string $name, array $opts = []): bool {
  $host = $opts['host'] ?? ($_SERVER['HTTP_HOST'] ?? '');
  $domain = $opts['domain'] ?? cookie_base_domain($host);

  $options = [
    'expires' => time() - 3600,
    'path' => $opts['path'] ?? '/',
    'domain' => $domain ?: null,
    'secure' => $opts['secure'] ?? true,
    'httponly' => $opts['httponly'] ?? true,
    'samesite' => $opts['samesite'] ?? 'Lax',
  ];

  if ($options['domain'] === null) unset($options['domain']);

  return setcookie($name, '', $options);
}


/**
 * '2026-11-04' becomes '2026-11-04 (Wednesday)'. AI models often get the weekday of a date wrong, so an article that
 * says "on Wednesday morning" ends up with the date of the wrong Wednesday. Other text is returned as it is.
 */
function articleDateWithWeekday(string $date): string {
  $day = DateTime::createFromFormat('!Y-m-d', substr($date, 0, 10));
  if ($day === false || $day->format('Y-m-d') !== substr($date, 0, 10)) return $date;
  return $date . ' (' . $day->format('l') . ')';
}

function replaceArticleTags(string $text, object $article): string {
  if (isset($article->date)) $text = str_replace('[article_date]', articleDateWithWeekday((string)$article->date), $text);
  if (isset($article->sitename)) $text = str_replace('[article_sitename]', $article->sitename, $text);
  $text = str_replace('[article_text]', $article->text, $text);
  return str_replace('[article_title]', $article->title, $text);
}

function replaceAI_QuestionnaireTags(string $text, array $questionnairesData): string {
  if (str_contains($text, '[questionnaires]')) {
    $questionnaires = $questionnairesData['questionnaires'];
    $questions = $questionnairesData['questions'];

    $output = [
      'questionnaires' => []
    ];

    foreach ($questionnaires as $questionnaire) {
      $questionnaireBlock = [
        'id' => $questionnaire['id'],
        'type' => $questionnaire['type'] === 1 ? 'bechdel' : 'standard',
        'questions' => []
      ];

      foreach ($questionnaire['question_ids'] as $questionId) {
        $question = array_values(array_filter(
          $questions,
          fn($q) => $q['id'] === $questionId
        ))[0] ?? null;

        if ($question) {
          $questionnaireBlock['questions'][] = [
            'id' => $question['id'],
            'text' => $question['text'],
            'explanation' => $question['explanation']
          ];
        }

      }

      $output['questionnaires'][] = $questionnaireBlock;
    }

    $json = json_encode($output, JSON_UNESCAPED_UNICODE);
    $text = str_replace('[questionnaires]', $json, $text);
  }

  return $text;
}


/**
 * Finds the coordinates of a place description with the HERE geocoder.
 * Only results in the given country are accepted: a village or street name also exists in other countries.
 * When nothing is found, the optional fallback text (town and country) and less detailed versions of the text are tried.
 * Returns latitude, longitude, the HERE result type (houseNumber, intersection, street, locality, ...), a rough
 * accuracy in metres and 'simplified', true when the result is for a less detailed text, or null.
 */
function geocodeLocation(?string $locationPrompt, ?string $countryCode = null, ?string $fallbackPrompt = null): ?array {
  if (! defined('HERE_API_KEY')) return null;

  require_once __DIR__ . '/iso_country_codes.php';
  $hereCountries = hereCountryCodes($countryCode);

  foreach (geocoderQueries((string)$locationPrompt, $fallbackPrompt) as [$query, $simplified]) {
    $result = hereGeocode($query, $hereCountries);
    if (! $result) continue;

    $result['simplified'] = $simplified;
    // A street found for a text without the street is not as exact as it seems
    if ($simplified) $result['accuracyMeters'] = max($result['accuracyMeters'], 2000);
    return $result;
  }

  return null;
}

/**
 * The texts to try, best first, as [text, simplified]: the prompt, the fallback text and less detailed versions of the
 * prompt. News about a road says "near", "between two exits" or a direction, and the geocoder cannot match that.
 * Every version keeps at least a town and a country: a road number alone is found anywhere. At most 4 requests.
 */
function geocoderQueries(string $prompt, ?string $fallbackPrompt): array {
  $prompt = trim($prompt);
  $queries = [[$prompt, false]];
  if ($fallbackPrompt !== null) $queries[] = [trim($fallbackPrompt), true];

  // "Highway 60 near Otniel, Israel": the place after "near"
  if (preg_match('/\b(?:near|nabij|bei)\s+([^,&]+,.+)$/iu', $prompt, $match)) $queries[] = [trim($match[1]), true];

  // Without the first parts, which are the most detailed: "Best-One shop, Tonteg, Wales, UK" -> "Tonteg, Wales, UK"
  $parts = array_map('trim', explode(',', $prompt));
  for ($i = 1; $i <= count($parts) - 2; $i++) $queries[] = [implode(', ', array_slice($parts, $i)), true];

  $found = [];
  foreach ($queries as [$text, $simplified]) {
    if ($text === '' || strlen($text) > 200 || isset($found[$text])) continue;
    if ($simplified && ! str_contains($text, ',')) continue;
    $found[$text] = [$text, $simplified];
  }

  return array_slice(array_values($found), 0, 4);
}

function distanceKilometers(float $latitude1, float $longitude1, float $latitude2, float $longitude2): float {
  $deltaLatitude = deg2rad($latitude2 - $latitude1);
  $deltaLongitude = deg2rad($longitude2 - $longitude1);
  $a = sin($deltaLatitude / 2) ** 2 + cos(deg2rad($latitude1)) * cos(deg2rad($latitude2)) * sin($deltaLongitude / 2) ** 2;

  return 12742 * asin(sqrt($a));
}

/**
 * The coordinates of the place that the AI found in an article, from the geocoder. $location is the location of the
 * answer of the AI (geocoder_prompt, country_code, coordinates and optional geocoder_fallback).
 *
 * HERE is the first choice: it is the only one that finds intersections ("A & B"). A result is not used when it is far
 * from the coordinates of the AI: the geocoder then found a place with the same name elsewhere.
 * For the Netherlands PDOK is asked when HERE finds nothing, or only the town for a text with a street: PDOK finds the
 * small paths, roads and junctions that HERE does not know. Returns latitude, longitude, resultType, accuracyMeters,
 * simplified and source (here or pdok), or null.
 */
function geocodeAiLocation(object $location): ?array {
  $prompt = trim((string)($location->geocoder_prompt ?? ''));
  $countryCode = $location->country_code ?? null;
  $aiLatitude = $location->coordinates->latitude ?? null;
  $aiLongitude = $location->coordinates->longitude ?? null;
  $hasAiCoordinates = is_numeric($aiLatitude) && is_numeric($aiLongitude);
  $isFarFromAi = fn(array $result, int $kilometers) => $hasAiCoordinates &&
    distanceKilometers($result['latitude'], $result['longitude'], (float)$aiLatitude, (float)$aiLongitude) > $kilometers;

  $result = geocodeLocation($prompt, $countryCode, $location->geocoder_fallback ?? null);
  if ($result) {
    $result['source'] = 'here';
    if ($isFarFromAi($result, $result['simplified']? 25 : 50)) $result = null;
  }

  if ($countryCode === 'NL' && $prompt !== '') {
    $townOnly = $result && in_array($result['resultType'], ['locality', 'administrativeArea', 'district', 'postalCodePoint']);
    $parts = pdokQueryParts($prompt);

    // A street was asked and HERE found nothing, or only the town
    if ((! $result || $townOnly) && count($parts) >= 2) {
      $pdok = pdokGeocode(implode(' ', $parts));
      // A town from PDOK is not better than the town from HERE
      if ($pdok && ($pdok['resultType'] !== 'locality' || ! $result) && ! $isFarFromAi($pdok, 25)) $result = $pdok;
    }
  }

  return $result;
}

/**
 * The words of a geocoder text for PDOK: without the country and without "&" (PDOK has no intersections).
 */
function pdokQueryParts(string $prompt): array {
  $parts = array_map('trim', explode(',', str_replace('&', ' ', $prompt)));
  if (count($parts) > 1 && preg_match('/^(the )?(netherlands|nederland)$/i', end($parts))) array_pop($parts);

  return array_values(array_filter($parts, fn($part) => $part !== ''));
}

/**
 * The Dutch government geocoder (PDOK Locatieserver). Free, and it knows small paths, roads and junction pieces.
 * A road is found as one place: the middle of the whole road, so the result for a long road is not exact.
 */
function pdokGeocode(string $query): ?array {
  try {
    $url = 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/free?' . http_build_query([
      'q' => $query,
      'rows' => 1,
      'fq' => 'type:(adres OR weg OR woonplaats)',
      'fl' => 'type,weergavenaam,centroide_ll',
    ]);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) return null;

    $document = json_decode($response, true)['response']['docs'][0] ?? null;
    if (! $document || ! preg_match('/POINT\(([-\d.]+) ([-\d.]+)\)/', $document['centroide_ll'] ?? '', $match)) return null;

    $type = $document['type'];

    return [
      'latitude' => (float)$match[2],
      'longitude' => (float)$match[1],
      'resultType' => ['adres' => 'houseNumber', 'weg' => 'street', 'woonplaats' => 'locality'][$type] ?? $type,
      'accuracyMeters' => ['adres' => 30, 'weg' => 2000, 'woonplaats' => 5000][$type] ?? 5000,
      'simplified' => $type !== 'adres',
      'source' => 'pdok',
    ];

  } catch (Throwable $e) {
    return null;
  }
}

function hereGeocode(string $query, ?string $hereCountries): ?array {
  try {
    // Using HERE map service. Preferred over OpenStreetMap-based services as it is better in places and does intersections
    $url = 'https://geocode.search.hereapi.com/v1/geocode?limit=1&q=' . urlencode($query)
      . ($hereCountries ? '&in=countryCode:' . $hereCountries : '') . '&apiKey=' . HERE_API_KEY;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
      throw new \RuntimeException('cURL error: ' . curl_error($ch));
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($httpCode !== 200) {
      throw new \RuntimeException("Geocoder error: Received response code $httpCode");
    }

    $item = json_decode($response, true)['items'][0] ?? null;
    if (! $item) return null;

    return [
      'latitude' => $item['position']['lat'],
      'longitude' => $item['position']['lng'],
      'resultType' => $item['resultType'] ?? '',
      'accuracyMeters' => hereAccuracyMeters($item),
    ];

  } catch (Throwable $e) {
    return null;
  }
}

function hereAccuracyMeters(array $item): int {
  $fixed = ['houseNumber' => 30, 'pointAddress' => 30, 'place' => 50, 'intersection' => 50, 'addressBlock' => 100];
  $type = $item['resultType'] ?? '';
  if (isset($fixed[$type])) return $fixed[$type];

  // Streets, districts and towns: half the diagonal of the area that HERE gives
  $view = $item['mapView'] ?? null;
  if ($view) {
    $northSouthMetres = ($view['north'] - $view['south']) * 111320;
    $eastWestMetres = ($view['east'] - $view['west']) * 111320 * cos(deg2rad(($view['north'] + $view['south']) / 2));
    return max(50, (int)round(sqrt($northSouthMetres ** 2 + $eastWestMetres ** 2) / 2));
  }

  return 5000;
}

/**
 * The town of a coordinate, for crashes.city. In the Netherlands PDOK is asked first (free, no key); when PDOK finds no
 * place, and in all other countries, HERE. Returns the name, an empty text when no town is found, or false when a
 * request fails (or there is no HERE key). A failed PDOK request is not repeated at HERE: an outage of PDOK must not
 * use up the HERE requests.
 * The website keeps $attempts at 1 and the timeout short: saving a crash must not wait long, and a crash without a
 * town can be filled later with install/backfill_cities.php.
 */
function lookupCity(float $latitude, float $longitude, ?string $countryCode, int $attempts = 1, int $timeout = 5): string | false {
  if ($countryCode === 'NL') {
    $city = pdokReverseCity($latitude, $longitude, $attempts, $timeout);
    if ($city !== '') return $city;
  }

  return hereReverseCity($latitude, $longitude, $attempts, $timeout);
}

/**
 * The place (woonplaats) of a coordinate in the Netherlands from PDOK, an empty text when PDOK finds none, or false
 * when the request fails.
 */
function pdokReverseCity(float $latitude, float $longitude, int $attempts = 1, int $timeout = 5): string | false {
  $url = 'https://api.pdok.nl/bzk/locatieserver/search/v3_1/reverse?type=woonplaats&rows=1&fl=woonplaatsnaam,afstand&lat=' . $latitude . '&lon=' . $longitude;

  $body = fetchGeocoderUrl($url, $attempts, $timeout);
  if ($body === false) return false;

  // PDOK always gives the nearest place of the Netherlands, also for a coordinate in another country: afstand is the
  // distance in metres (0 inside the place). A place more than 2 km away is not the place of this coordinate.
  $document = json_decode($body, true)['response']['docs'][0] ?? [];
  if ((float)($document['afstand'] ?? 0) > 2000) return '';

  $city = trim((string)($document['woonplaatsnaam'] ?? ''));
  // PDOK uses the official name. The news and HERE say Den Haag.
  if ($city === "'s-Gravenhage") $city = 'Den Haag';
  // A name that exists more than once has the province or the municipality behind it ("Beers NB", "Bergen (NH)"). Of the
  // 2,400 places, 15 have this: a space and 1 to 3 capitals, or something between brackets, at the end.
  $city = preg_replace('/ (?:[A-Z]{1,3}|\([^)]*\))$/u', '', $city);

  return mb_substr($city, 0, 100);
}

/**
 * The town of a coordinate from HERE (any country), an empty text when HERE finds none, or false when the request
 * fails or there is no HERE key.
 */
function hereReverseCity(float $latitude, float $longitude, int $attempts = 1, int $timeout = 5): string | false {
  if (! defined('HERE_API_KEY')) return false;

  $url = 'https://revgeocode.search.hereapi.com/v1/revgeocode?limit=1&at=' . $latitude . ',' . $longitude . '&apiKey=' . HERE_API_KEY;

  $body = fetchGeocoderUrl($url, $attempts, $timeout);
  if ($body === false) return false;

  $city = trim((string)(json_decode($body, true)['items'][0]['address']['city'] ?? ''));

  return mb_substr($city, 0, 100);
}

/**
 * The body of a geocoder answer with status 200, or false. A client error (key, quota) is not tried again; too many
 * requests (429) waits longer than a server error.
 */
function fetchGeocoderUrl(string $url, int $attempts, int $timeout): string | false {
  for ($attempt = 1; $attempt <= $attempts; $attempt++) {
    try {
      $ch = curl_init($url);
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
      $body = curl_exec($ch);
      $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
    } catch (Throwable $e) {
      return false;
    }

    if ($status === 200 && $body !== false) return $body;
    if ($status >= 400 && $status < 500 && $status !== 429) return false;
    if ($attempt < $attempts) sleep($status === 429? 5 : 2);
  }

  return false;
}

/**
 * @throws Exception
 */
function aiAnswerToAnswerId (string $answer): int {
  $answer = strtolower($answer);

  if ($answer === 'yes') return 1;
  if ($answer === 'no') return 0;
  if ($answer === 'not_determinable') return 2;

  throw new \RuntimeException("Invalid AI answer: $answer");
}

function getLastYears($amount): array {
  $currentYear = (int)date('Y');

  $years = [];
  for ($i = $amount - 1; $i >= 0; $i--) {
    $years[] = $currentYear - $i;
  }

  return $years;
}

function runCommandLineScript(string $command): void {
  $process = popen($command, 'r');
  if ($process === false) {
      throw new RuntimeException('Could not open background process');
  }

  pclose($process);
}

function startPHPFromCommandLine(string $file): void {
  $file = escapeshellarg($file);

  if (PHP_OS_FAMILY === 'Windows') {
      $command = "start /min " . PHP_COMMAND_LINE_WINDOWS . " $file";
  } elseif (PHP_OS_FAMILY === 'Linux' || PHP_OS_FAMILY === 'Darwin') {
      $command = PHP_COMMAND_LINE . " $file >/dev/null 2>&1 &";
  } else {
      throw new RuntimeException('Unknown PHP_OS_FAMILY: ' . PHP_OS_FAMILY);
  }

  try {
    runCommandLineScript($command);
  } catch (RuntimeException $e) {
    throw new RuntimeException("Failed to start PHP script: {$e->getMessage()}");
  }
}


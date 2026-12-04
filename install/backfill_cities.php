<?php
/**
 * Adds the town or city (crashes.city) to crashes that have coordinates, with the HERE reverse geocoder.
 * Run install/add_column_crashes_city.sql first.
 *
 * Usage (command line only):
 *   php -d xdebug.mode=off install/backfill_cities.php --limit=20            Dry run: shows what would be added. Changes nothing.
 *   php -d xdebug.mode=off install/backfill_cities.php --apply --limit=500   Adds the cities, after you type the database name.
 *   --limit=N (default 20) or --limit=all.
 *   --config=path uses another config file than config_secret.php, --database=name another database, --port=3307 another port.
 *
 * - Only crashes with latitude and longitude and without a city (city is NULL) are done, so you can run it again to
 *   continue. When HERE finds no town, an empty text is saved, so the crash is not asked again.
 * - Only the column city is written. Nothing else of the crash changes.
 * - Every crash is one HERE request. The free plan has 30,000 requests per month, and 5 per second.
 * - This is not part of the website. The install folder is not uploaded to servers.
 */

if (PHP_SAPI !== 'cli') exit("This script can only be run from the command line.\n");

$options = getopt('', ['apply', 'limit:', 'database:', 'config:', 'port:']);
$apply = isset($options['apply']);
$limit = ($options['limit'] ?? '20') === 'all'? PHP_INT_MAX : max(1, (int)($options['limit'] ?? 20));

$configFile = $options['config'] ?? (__DIR__ . '/../config_secret.php');
if (! is_file($configFile)) exit("Config file not found: $configFile\n");
require_once $configFile;
if (! defined('HERE_API_KEY')) exit("HERE_API_KEY is not set in the config file.\n");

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
if (! $apply) $pdo->exec('SET SESSION TRANSACTION READ ONLY');

echo "Config: $configFile\n";
echo "Database: $databaseName on " . DB_HOST . ($port? ":$port" : '') . "\n";
echo 'Mode: ' . ($apply? "APPLY (adds cities)\n" : "dry run (changes nothing)\n");

if ($pdo->query("SHOW COLUMNS FROM crashes LIKE 'city'")->fetch() === false) {
  exit("The column crashes.city does not exist. Run install/add_column_crashes_city.sql first.\n");
}

if ($apply) {
  echo "Type the database name to continue: ";
  if (trim((string)fgets(STDIN)) !== $databaseName) exit("Not the same name. Nothing is changed.\n");
}

$todo = (int)$pdo->query('SELECT COUNT(*) FROM crashes WHERE latitude IS NOT NULL AND longitude IS NOT NULL AND city IS NULL')->fetchColumn();
echo "Crashes without a city: $todo\n";

$crashes = $pdo->query('SELECT id, countryid, latitude, longitude FROM crashes WHERE latitude IS NOT NULL AND longitude IS NOT NULL AND city IS NULL ORDER BY id'
  . ($limit < PHP_INT_MAX? ' LIMIT ' . $limit : ''))->fetchAll();
echo count($crashes) . " to do now\n\n";

$update = $pdo->prepare('UPDATE crashes SET city = :city WHERE id = :id AND city IS NULL');
$found = 0;
$empty = 0;
$failed = 0;
$start = microtime(true);

foreach ($crashes as $i => $crash) {
  $city = reverseGeocodeCity((float)$crash['latitude'], (float)$crash['longitude']);
  if ($city === false) {
    // A real error (network, quota, key): stop, do not save an empty text for these crashes
    $failed++;
    echo "Request failed at crash {$crash['id']}. Stopping. Run the script again to continue.\n";
    break;
  }

  if ($city === '') $empty++; else $found++;
  if ($apply) $update->execute([':city' => $city, ':id' => $crash['id']]);

  if ($i < 15 || ($i + 1) % 500 === 0) {
    printf("%5d/%d crash %-6d %s  %s\n", $i + 1, count($crashes), $crash['id'], $crash['countryid'] ?? '--', $city === ''? '(nothing found)' : $city);
  }

  usleep(220000); // the free plan allows 5 requests per second
}

printf("\nDone in %.0f seconds. Cities found: %d, nothing found: %d, failed: %d.%s\n", microtime(true) - $start, $found, $empty, $failed,
  $apply? '' : ' Dry run: nothing was saved.');

/**
 * The town of a coordinate, an empty text when HERE finds none, or false when the request fails.
 */
function reverseGeocodeCity(float $latitude, float $longitude): string | false {
  $url = 'https://revgeocode.search.hereapi.com/v1/revgeocode?limit=1&at=' . $latitude . ',' . $longitude . '&apiKey=' . HERE_API_KEY;

  for ($attempt = 0; $attempt < 3; $attempt++) {
    $curl = curl_init($url);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($status === 200 && $body !== false) {
      $data = json_decode($body, true);
      $city = trim((string)($data['items'][0]['address']['city'] ?? ''));
      return mb_substr($city, 0, 100);
    }
    if ($status === 429) sleep(5); // too many requests: wait and try again
    else if ($status >= 400 && $status < 500) return false; // key or quota problem: no use trying again
    else sleep(2);
  }
  return false;
}

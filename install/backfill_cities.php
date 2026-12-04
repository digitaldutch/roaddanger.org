<?php
/**
 * Adds the town or city (crashes.city) to crashes that have coordinates. Crashes in the Netherlands (countryid NL) are
 * asked to PDOK (free, no key, the place name "woonplaats"); when PDOK finds nothing, and for all other countries, the
 * HERE reverse geocoder is used. Run install/add_column_crashes_city.sql first.
 *
 * Usage (command line only):
 *   php -d xdebug.mode=off install/backfill_cities.php --limit=20            Dry run: shows what would be added. Changes nothing.
 *   php -d xdebug.mode=off install/backfill_cities.php --apply --limit=500   Adds the cities, after you type the database name.
 *   --limit=N (default 20) or --limit=all.
 *   --config=path uses another config file than config_secret.php, --database=name another database, --port=3307 another port.
 *
 * - Only crashes with latitude and longitude and without a city (city is NULL) are done, so you can run it again to
 *   continue. When no town is found, an empty text is saved, so the crash is not asked again.
 * - Only the column city is written. Nothing else of the crash changes.
 * - PDOK has no key and no known limit; the script waits 0.1 second between requests. HERE: the free plan has 30,000
 *   requests per month and 5 per second. HERE is only used outside the Netherlands, or when PDOK finds nothing.
 * - PDOK calls The Hague "'s-Gravenhage"; the script saves "Den Haag", the name that HERE and the news use.
 * - This is not part of the website. The install folder is not uploaded to servers.
 */

if (PHP_SAPI !== 'cli') exit("This script can only be run from the command line.\n");

$options = getopt('', ['apply', 'limit:', 'database:', 'config:', 'port:']);
$apply = isset($options['apply']);
$limit = ($options['limit'] ?? '20') === 'all'? PHP_INT_MAX : max(1, (int)($options['limit'] ?? 20));

$configFile = $options['config'] ?? (__DIR__ . '/../config_secret.php');
if (! is_file($configFile)) exit("Config file not found: $configFile\n");
require_once $configFile;
// The functions of the website: pdokReverseCity and hereReverseCity (general/utils.php). They want the folder general.
@require_once __DIR__ . '/../config.php';
chdir(__DIR__ . '/../general');
require_once __DIR__ . '/../general/utils.php';
if (! defined('HERE_API_KEY')) echo "Note: HERE_API_KEY is not set in the config file. Only crashes in the Netherlands can be done.\n";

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
$counts = ['pdok' => 0, 'here' => 0, 'nothing found' => 0, 'skipped (no HERE key)' => 0, 'failed' => 0];
$start = microtime(true);

foreach ($crashes as $i => $crash) {
  $city = '';
  $source = '';
  $isNetherlands = ($crash['countryid'] ?? '') === 'NL';

  if ($isNetherlands) {
    $city = pdokReverseCity((float)$crash['latitude'], (float)$crash['longitude'], 3, 20);
    usleep(100000); // PDOK has no known limit: be polite
    if ($city !== false && $city !== '') $source = 'pdok';
  }

  // HERE: outside the Netherlands, or when PDOK found no place
  if ($city === '') {
    if (! defined('HERE_API_KEY')) {$counts['skipped (no HERE key)']++; continue;}
    $city = hereReverseCity((float)$crash['latitude'], (float)$crash['longitude'], 3, 20);
    usleep(220000); // the free plan allows 5 requests per second
    if ($city !== false && $city !== '') $source = 'here';
  }

  if ($city === false) {
    // A real error (network, quota, key): stop, do not save an empty text for these crashes
    $counts['failed']++;
    echo "Request failed at crash {$crash['id']}. Stopping. Run the script again to continue.\n";
    break;
  }

  if ($city === '') $counts['nothing found']++; else $counts[$source]++;
  if ($apply) $update->execute([':city' => $city, ':id' => $crash['id']]);

  if ($i < 15 || ($i + 1) % 500 === 0) {
    printf("%5d/%d crash %-6d %s  %-5s %s\n", $i + 1, count($crashes), $crash['id'], $crash['countryid'] ?? '--', $source, $city === ''? '(nothing found)' : $city);
  }
}

printf("\nDone in %.0f seconds.%s\n", microtime(true) - $start, $apply? '' : ' Dry run: nothing was saved.');
foreach ($counts as $name => $count) printf("  %-24s %d\n", $name, $count);

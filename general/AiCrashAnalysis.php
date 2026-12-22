<?php

require_once __DIR__ . '/utils.php';
require_once __DIR__ . '/OpenRouterAIClient.php';
require_once __DIR__ . '/ImportService.php';

/**
 * The AI reads an article of a crash with the prompt article_analyst (as in the add article window), and the result is
 * compared with what is stored with the crash: the persons and the place. Used by the AI task worker (task type
 * crash_analysis).
 *
 * With $fillCrash, the persons are added to a crash that has none, and the place to a crash without a place (only if
 * the geocoder is exact to MAX_PLACE_METERS). Stored data is never changed. What is added is listed in the result
 * ('added'), so it can be undone.
 */
class AiCrashAnalysis {

  const int MIN_TEXT_LENGTH = 300;
  const int MAX_TEXT_LENGTH = 9000;
  const int MAX_PLACE_METERS = 3000;

  /**
   * The article with the longest text of a crash, or null if no article has enough text.
   */
  public static function articleOfCrash(Database $database, int $crashId): ?int {
    $id = $database->fetchSingleValue(
      'SELECT id FROM articles WHERE crashid = :id AND CHAR_LENGTH(alltext) >= ' . self::MIN_TEXT_LENGTH . ' ORDER BY CHAR_LENGTH(alltext) DESC LIMIT 1',
      [':id' => $crashId]);

    return $id ? (int)$id : null;
  }

  /**
   * The persons and the place in the answer of the AI (prompt article_analyst). Used by ImportService too.
   * transportationmode and health are the names of the AI (car, injured).
   */
  public static function crashFromAiResponse(object $response): array {
    $geocoded = empty($response->location) ? null : geocodeAiLocation($response->location);
    if ($geocoded) {
      $latitude = $geocoded['latitude'];
      $longitude = $geocoded['longitude'];
      $accuracy = $geocoded['accuracyMeters'] ?? null;
    } else {
      // The place of the AI itself is not exact
      $latitude = $response->location->coordinates->latitude ?? null;
      $longitude = $response->location->coordinates->longitude ?? null;
      $accuracy = null;
    }

    $persons = [];
    foreach ($response->transportation_modes ?? [] as $mode) {
      foreach ($mode->humans ?? [] as $human) {
        $persons[] = [
          'transportationmode' => $mode->transportation_mode,
          'health' => $human->health ?? 'unknown',
          'child' => $human->child ?? false,
          'underinfluence' => $human->intoxicated ?? false,
          'hitrun' => $human->fled_scene ?? false,
        ];
      }
    }

    return [
      'date' => $response->crash_date ?? null,
      'countryid' => $response->location->country_code ?? null,
      'latitude' => $latitude,
      'longitude' => $longitude,
      'locationaccuracy' => $accuracy,
      'locationsource' => $geocoded ? ($geocoded['source'] ?? 'geocoder') : 'ai',
      'locationtype' => $geocoded['resultType'] ?? null,
      'locationdescription' => $response->location->description ?? null,
      'unilateral' => $response->single_party_incident ?? false,
      'pet' => $response->animals_mentioned ?? false,
      'trafficjam' => $response->traffic_congestion ?? false,
      'persons' => $persons,
    ];
  }

  /**
   * Runs the analysis. Returns the result (saved as json in ai_tasks.result), a short text for ai_tasks.info and the
   * cost, tokens and time of the AI.
   * @throws Exception
   */
  public static function analyze(Database $database, int $crashId, ?int $articleId, ?string $modelId, bool $fillCrash): array {
    $articleId = $articleId ?: self::articleOfCrash($database, $crashId);
    if (! $articleId) throw new \Exception('The crash has no article with enough text');

    $article = $database->fetchObject('SELECT title, alltext, publishedtime FROM articles WHERE id = :id', [':id' => $articleId]);
    if (! $article) throw new \Exception("Article $articleId not found");

    $openrouter = new OpenRouterAIClient();
    $ai = $openrouter->chatAboutArticleWithMeta('article_analyst', (object)[
      'title' => $article->title,
      'text' => mb_substr($article->alltext ?? '', 0, self::MAX_TEXT_LENGTH),
      'date' => substr($article->publishedtime ?? '', 0, 10),
    ], $modelId);

    $response = json_decode($ai['response']);
    if (! $response) throw new \Exception('The AI gave no usable answer');

    $found = self::crashFromAiResponse($response);

    $crash = $database->fetchObject('SELECT latitude, longitude, countryid, locationdescription FROM crashes WHERE id = :id', [':id' => $crashId]);
    if (! $crash) throw new \Exception("Crash $crashId not found");
    $storedPersons = $database->fetchAll('SELECT transportationmode, health FROM crashpersons WHERE crashid = :id', [':id' => $crashId]);

    $aiPersons = array_map(fn($p) => self::personKey(ImportService::TRANSPORTATION_MODES[$p['transportationmode']] ?? 0,
      ImportService::HEALTH[$p['health']] ?? 0), $found['persons']);
    $stored = array_map(fn($p) => self::personKey((int)$p['transportationmode'], (int)$p['health']), $storedPersons);
    sort($aiPersons);
    sort($stored);

    $hasAiPlace = is_numeric($found['latitude']) && is_numeric($found['longitude']);
    $exactPlace = $hasAiPlace && $found['locationsource'] !== 'ai' && $found['locationaccuracy'] !== null
      && $found['locationaccuracy'] <= self::MAX_PLACE_METERS;
    $distanceKm = ($hasAiPlace && $crash->latitude !== null)
      ? round(distanceKilometers((float)$crash->latitude, (float)$crash->longitude, (float)$found['latitude'], (float)$found['longitude']), 2)
      : null;

    $added = [];
    if ($fillCrash) {
      if (count($storedPersons) === 0 && count($found['persons']) > 0) $added['persons'] = self::addPersons($database, $crashId, $found['persons']);
      if ($crash->latitude === null && $exactPlace) {
        $place = self::addPlace($database, $crashId, $found, $crash);
        if ($place) $added['place'] = $place;
      }
    }

    $result = [
      'article_id' => $articleId,
      'ai' => [
        'persons' => $aiPersons,
        'place' => $hasAiPlace ? ['latitude' => (float)$found['latitude'], 'longitude' => (float)$found['longitude'],
          'accuracy' => $found['locationaccuracy'], 'source' => $found['locationsource'], 'type' => $found['locationtype'],
          'description' => $found['locationdescription']] : null,
        'date' => $found['date'],
        'unilateral' => (bool)$found['unilateral'],
      ],
      'stored' => [
        'persons' => $stored,
        'place' => $crash->latitude === null ? null : ['latitude' => (float)$crash->latitude, 'longitude' => (float)$crash->longitude],
      ],
      'persons_same' => $stored === $aiPersons,
      'place_distance_km' => $distanceKm,
      'added' => $added,
    ];

    return [
      'result' => $result,
      'info' => self::summary($result),
      'model' => $ai['model'] ?? $modelId,
      'cost' => $ai['cost'] ?? null,
      'tokens_prompt' => $ai['tokens_prompt'] ?? null,
      'tokens_completion' => $ai['tokens_completion'] ?? null,
      'latency_ms' => $ai['latency_ms'] ?? null,
    ];
  }

  private static function personKey(int $mode, int $health): string {
    $modeName = array_search($mode, ImportService::TRANSPORTATION_MODES, true);
    $healthName = array_search($health, ImportService::HEALTH, true);

    return ($modeName === false ? 'unknown' : $modeName) . '/' . ($healthName === false ? 'unknown' : $healthName);
  }

  /**
   * The difference in one line, for the task list.
   */
  private static function summary(array $result): string {
    $list = fn(array $persons) => $persons ? implode(', ', $persons) : 'none';

    if ($result['persons_same']) $text = 'Persons same: ' . $list($result['stored']['persons']);
    else $text = 'Persons stored: ' . $list($result['stored']['persons']) . ' | AI: ' . $list($result['ai']['persons']);

    $aiPlace = $result['ai']['place'];
    if ($result['stored']['place'] === null) {
      $text .= $aiPlace ? ' | Place: none stored, AI found one' . ($aiPlace['accuracy'] !== null ? " ({$aiPlace['accuracy']} m)" : ' (AI coordinates)') : ' | Place: none';
    } else if ($result['place_distance_km'] !== null) {
      $text .= ' | Place: ' . $result['place_distance_km'] . ' km from stored';
    }

    if (! empty($result['added'])) {
      $parts = [];
      if (isset($result['added']['persons'])) $parts[] = count($result['added']['persons']) . ' persons';
      if (isset($result['added']['place'])) $parts[] = 'place';
      $text .= ' | ADDED: ' . implode(', ', $parts);
    }

    return mb_substr($text, 0, 1000);
  }

  /**
   * Adds the persons to a crash that has none. Returns the ids of the new rows.
   */
  private static function addPersons(Database $database, int $crashId, array $persons): array {
    $ids = [];
    $database->beginTransaction();
    try {
      // Somebody may have added persons since the analysis started
      $count = (int)$database->fetchSingleValue('SELECT COUNT(*) FROM crashpersons WHERE crashid = :id FOR UPDATE', [':id' => $crashId]);
      if ($count > 0) {
        $database->rollback();
        return [];
      }

      foreach ($persons as $person) {
        $database->execute(
          'INSERT INTO crashpersons (crashid, transportationmode, health, child, underinfluence, hitrun) VALUES (:crashid, :mode, :health, :child, :underinfluence, :hitrun)', [
          ':crashid' => $crashId,
          ':mode' => ImportService::TRANSPORTATION_MODES[$person['transportationmode']] ?? 0,
          ':health' => ImportService::HEALTH[$person['health']] ?? 0,
          ':child' => (int)(bool)$person['child'],
          ':underinfluence' => (int)(bool)$person['underinfluence'],
          ':hitrun' => (int)(bool)$person['hitrun'],
        ]);
        $ids[] = (int)$database->lastInsertID();
      }
      $database->commit();
    } catch (\Throwable $e) {
      $database->rollback();
      throw $e;
    }

    return $ids;
  }

  /**
   * Adds the place to a crash without a place. A place that was added since is not overwritten.
   */
  private static function addPlace(Database $database, int $crashId, array $found, object $crash): ?array {
    // The AI found a place in another country than the country of the crash: one of the two is wrong
    require_once __DIR__ . '/iso_country_codes.php';
    $crashCodes = hereCountryCodes($crash->countryid);
    $foundCodes = hereCountryCodes($found['countryid']);
    if ($crashCodes && $foundCodes && ! array_intersect(explode(',', $crashCodes), explode(',', $foundCodes))) return null;

    $latitude = round((float)$found['latitude'], 6);
    $longitude = round((float)$found['longitude'], 6);
    $countryId = $crash->countryid ?: (($found['countryid'] && $database->getCountryFromId(strtoupper($found['countryid']))) ? strtoupper($found['countryid']) : null);
    $description = trim((string)$crash->locationdescription) !== '' ? $crash->locationdescription : mb_substr((string)($found['locationdescription'] ?? ''), 0, 2000);

    $database->execute(<<<SQL
UPDATE crashes SET latitude = :latitude, longitude = :longitude, location = POINT(:longitude2, :latitude2),
  locationaccuracy = :accuracy, countryid = :countryid, locationdescription = :description
WHERE id = :id AND latitude IS NULL
SQL, [
      ':latitude' => $latitude, ':longitude' => $longitude, ':latitude2' => $latitude, ':longitude2' => $longitude,
      ':accuracy' => (int)$found['locationaccuracy'], ':countryid' => $countryId, ':description' => $description === '' ? null : $description,
      ':id' => $crashId,
    ], true);

    if (! $database->rowCount) return null;

    return ['latitude' => $latitude, 'longitude' => $longitude, 'accuracy' => (int)$found['locationaccuracy'],
      'countryid_before' => $crash->countryid, 'description_before' => $crash->locationdescription];
  }
}

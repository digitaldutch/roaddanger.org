<?php

/**
 * Imports the scores of the UvA paper about 2024 (media humanization test, GPT-5.1) from the Lexis Nexis csv of the
 * students: q1_all_parties_in_title, q2_all_parties_humanized and q3_active_crash_event become the answers to
 * questions 10, 11 and 12. The articles were imported before with import_lexisnexis_csv.php: the table import_articles
 * links the article_id of the csv to the article.
 *
 *   php -d xdebug.mode=off install/import_lexisnexis_scores.php analysis_corpus_2024.csv
 *   php -d xdebug.mode=off install/import_lexisnexis_scores.php --apply analysis_corpus_2024.csv
 *
 * --apply      save the answers (default: only tell what would happen)
 * --site=PATH  folder of the website with config.php (default: the folder above this script)
 *
 * The answers are saved as AI answers with the model below. An article that already has an answer to one of the
 * questions is skipped: answers are never overwritten. To undo the import:
 *   DELETE FROM answers WHERE ai_info = 'openai/gpt-5.1 (UvA paper 2024)';
 *   DELETE FROM answers_log WHERE ai_info = 'openai/gpt-5.1 (UvA paper 2024)' AND source = 'import';
 * The answers are also added to answers_log (if the website has that table).
 */

if (php_sapi_name() !== 'cli') die('Script may only run from command line');

const AI_INFO = 'openai/gpt-5.1 (UvA paper 2024)';
const QUESTION_COLUMNS = [
  10 => 'q1_all_parties_in_title',
  11 => 'q2_all_parties_humanized',
  12 => 'q3_active_crash_event',
];

$options = getopt('', ['apply', 'site:'], $restIndex);
$file = $argv[$restIndex] ?? null;
if (! $file || ! is_readable($file)) die("Usage: php import_lexisnexis_scores.php [--apply] [--site=PATH] analysis_corpus_2024.csv\n");
$file = realpath($file);

$site = rtrim($options['site'] ?? dirname(__DIR__), '/\\');
chdir($site);
require_once $site . '/config.php';
require_once $site . '/database.php';

$apply = isset($options['apply']);

$database = new Database();
$database->open();
echo 'Database: ' . DB_NAME . ($apply ? '' : ' (dry run, nothing is saved)') . "\n";

// Csv id => article id of the import
$articleOfCsvId = [];
$rows = $database->fetchAll(
  "SELECT externalid, articleid FROM import_articles WHERE source='lexisnexis' AND status IN ('created', 'attached', 'duplicate') AND articleid IS NOT NULL");
foreach ($rows as $row) $articleOfCsvId[$row['externalid']] = (int)$row['articleid'];

// Articles that already have an answer to one of the questions
$questionIds = implode(',', array_keys(QUESTION_COLUMNS));
$answered = array_flip(array_map('intval', $database->fetchAllValues("SELECT DISTINCT articleid FROM answers WHERE questionid IN ($questionIds)")));

$handle = fopen($file, 'r');
$header = fgetcsv($handle, null, ',', '"', '');
foreach (array_merge(['article_id', 'reason'], QUESTION_COLUMNS) as $column) {
  if (! in_array($column, $header, true)) die("Column $column not found in the csv\n");
}

$counts = ['csv rows' => 0, 'not imported' => 0, 'no valid score' => 0, 'already answered' => 0, 'same article twice' => 0, 'saved' => 0];
$scoresOfArticle = [];

while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
  if ($values === [null]) continue;
  $row = array_combine($header, $values);
  $counts['csv rows']++;

  $articleId = $articleOfCsvId[$row['article_id']] ?? null;
  if ($articleId === null) {
    $counts['not imported']++;
    continue;
  }

  $answers = [];
  foreach (QUESTION_COLUMNS as $questionId => $column) {
    $value = strtolower(trim($row[$column]));
    if ($value === 'true') $answers[$questionId] = 1;
    else if ($value === 'false') $answers[$questionId] = 0;
  }
  if (count($answers) !== count(QUESTION_COLUMNS)) {
    $counts['no valid score']++;
    continue;
  }

  if (isset($answered[$articleId])) {
    $counts['already answered']++;
    continue;
  }

  // Two csv rows for one article (a duplicate of the import): the first one counts
  if (isset($scoresOfArticle[$articleId])) {
    $counts['same article twice']++;
    if ($scoresOfArticle[$articleId]['answers'] !== $answers) echo "Article $articleId: csv rows {$scoresOfArticle[$articleId]['csvId']} and {$row['article_id']} have other scores; the first is used\n";
    continue;
  }

  $scoresOfArticle[$articleId] = ['csvId' => $row['article_id'], 'answers' => $answers, 'reason' => mb_substr(trim($row['reason']), 0, 200)];
}
fclose($handle);

$sql = <<<SQL
INSERT INTO answers (articleid, questionid, answer, explanation, answered_by_type, ai_info, answered_at)
VALUES (:articleid, :questionid, :answer, :explanation, 2, :ai_info, NOW());
SQL;

$hasLog = (bool)$database->fetchSingleValue(
  "SELECT count(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'answers_log'");

if ($apply) {
  $database->beginTransaction();
  try {
    $statement = $database->prepare($sql);
    foreach ($scoresOfArticle as $articleId => $score) {
      foreach ($score['answers'] as $questionId => $answer) {
        $statement->execute([
          ':articleid'   => $articleId,
          ':questionid'  => $questionId,
          ':answer'      => $answer,
          ':explanation' => $score['reason'] === '' ? null : $score['reason'],
          ':ai_info'     => AI_INFO,
        ]);
        if ($hasLog) $database->logAnswer($articleId, $questionId, $answer, $score['reason'], 2, AI_INFO, null, 'import');
      }
    }
    $database->commit();
  } catch (\Throwable $e) {
    $database->rollback();
    die('Error, nothing saved: ' . $e->getMessage() . "\n");
  }
}

$counts['saved'] = count($scoresOfArticle);
foreach ($counts as $label => $count) echo str_pad($label, 20) . $count . "\n";
echo ($apply ? 'Saved' : 'Would save') . ' ' . (count($scoresOfArticle) * count(QUESTION_COLUMNS)) . " answers for " . count($scoresOfArticle) . " articles.\n";

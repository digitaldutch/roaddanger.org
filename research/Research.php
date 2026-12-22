<?php

class Research {
  // People walking, cycling or in a wheelchair
  const NON_MOTORIZED_MODES = [1, 2, 14];

  private static function initBechdelResults($questions): array {
    $results = [
      'yes' => 0,
      'no' => 0,
      'not_determinable' => 0,
      'total_articles' => 0,
      'total_questions_passed' => [],
    ];

    for ($i=0; $i<=count($questions); $i++) {
      $results['total_questions_passed'][$i] = 0;
    }

    return $results;
  }

  /**
   * motorized_non_motorized: a motorized and a non-motorized party. motorized: only motorized parties.
   * other: only non-motorized parties, or the transportation modes are unknown.
   */
  private static function getCrashTypeGroup(array $article): string {
    $motorized = $article['crash_motorized'] == 1;
    $nonMotorized = $article['crash_non_motorized'] == 1;

    if ($motorized && $nonMotorized) return 'motorized_non_motorized';
    else if ($motorized) return 'motorized';
    else return 'other';
  }

  /**
   * print: an article from a newspaper archive (no url) whose outlet name is not a website, like "De Stentor".
   * online: all other articles, like "De Stentor.nl" or an article with a url.
   */
  private static function getMediumGroup(array $article): string {
    $hasUrl = trim($article['url'] ?? '') !== '';
    $siteIsWebsite = preg_match('/\.[a-z]{2,}$/i', trim($article['sitename'] ?? '')) === 1;

    return ($hasUrl || $siteIsWebsite)? 'online' : 'print';
  }

  static function getBechdelResult(array $answers): array {
    $bechdelResult = Answer::yes;

    $totalQuestionsPassed = 0;
    foreach ($answers as $answer) {
      if      ($answer === Answer::no->value)              {$bechdelResult = Answer::no; break;}
      else if ($answer === Answer::notDeterminable->value) {$bechdelResult = Answer::notDeterminable; break;}
      else if ($answer === null)                           {$bechdelResult = null; break;}
      else if (($answer === Answer::yes->value))           {$totalQuestionsPassed += 1;}
    }

    return [
      'result' => $bechdelResult,
      'total_questions_passed' => $totalQuestionsPassed,
    ];
  }

  static function passesArticleFilter($article, $articleFilter): bool {

    if ($articleFilter['group'] === 'year') {
      if ($articleFilter['groupData'] != $article['article_year']) return false;
    } else if ($articleFilter['group'] === 'month') {
      if ($articleFilter['groupData'] != $article['article_year_month']) return false;
    } else if ($articleFilter['group'] === 'source') {
      if ($articleFilter['groupData'] != $article['sitename']) return false;
    } else if ($articleFilter['group'] === 'country') {
      if ($articleFilter['groupData'] != $article['countryid']) return false;
    }

    return true;
  }

  /**
   * @throws Exception
   */
  static function loadQuestionnaireResults(array $filter, string $group='', array $articleFilter=[]): array {
    global $database;

    $bechdelResults = null;

    $result = ['ok' => true];

    // Get questionnaire info
    $sql = <<<SQL
SELECT
  q.title,
  q.country_id,
  c.name AS country,
  q.type,
  q.public,
  q.active,
  q.exclude_unilateral
FROM questionnaires q
LEFT JOIN countries c ON q.country_id = c.id
WHERE q.id=:questionnaire_id;
SQL;

    $params = [':questionnaire_id' => $filter['questionnaireId']];
    $questionnaire = $database->fetch($sql, $params);

    if (! $questionnaire) throw new \Exception("Questionnaire " . $filter['questionnaireId'] . " not found");

    if ((! empty($filter['public'])) && ($questionnaire['public'] !== 1)) {
      throw new \Exception("Questionnaire " . $filter['questionnaireId'] . " is not public");
    }

    $params = [];
    $SQLWhereAnd = ' ';
    addPersonsWhereSql($SQLWhereAnd, $filter);

    if (! empty($filter['country']) and ($filter['country'] !== 'UN')){
      $params[':country'] = $filter['country'];
      addSQLWhere($SQLWhereAnd, 'c.countryid=:country');
    }

    addPeriodWhereSql($SQLWhereAnd, $params, $filter);

    if (isset($filter['noUnilateral']) && ($filter['noUnilateral'] === 1)){
      addSQLWhere($SQLWhereAnd, " c.unilateral !=1 ");
    }

    // Get questionnaire answers
    // ***** Standard questionnaire type *****
    if ($questionnaire['type'] === QuestionnaireType::standard->value) {

      $sql = <<<SQL
SELECT
  a.questionid AS id,
  q.text,
  a.answer,
  count(a.answer) AS aantal
FROM answers a
  LEFT JOIN articles ar                ON ar.id = a.articleid
  LEFT JOIN crashes c                  ON ar.crashid = c.id
  LEFT JOIN questionnaire_questions qq ON qq.question_id = a.questionid
  LEFT JOIN questions q                ON a.questionid = q.id
WHERE qq.questionnaire_id=:questionnaire_id
  $SQLWhereAnd
GROUP BY qq.question_order, answer
ORDER BY qq.question_order
SQL;

      $params[':questionnaire_id'] = $filter['questionnaireId'];
      $dbQuestions = $database->fetchAllGroup($sql, $params);

      $questions = [];
      foreach ($dbQuestions as $questionId => $dbQuestion) {
        $questions[] = [
          'question_id'      => $questionId,
          'question'         => $dbQuestion[0]['text'],
          'no'               => $dbQuestion[0]['aantal'] ?? 0,
          'yes'              => $dbQuestion[1]['aantal'] ?? 0,
          'not_determinable' => $dbQuestion[2]['aantal'] ?? 0,
        ];

      }

      $questionnaire['questions'] = $questions;

      if (isset($articleFilter['getArticles']) && $articleFilter['getArticles'] === true) {
        $sql = <<<SQL
SELECT
  a.questionid,
  a.answer,
  ar.crashid,
  c.countryid,
  c.unilateral AS crash_unilateral,
  c.date AS crash_date,
  ar.id,
  ar.title,
  ar.publishedtime,
  ar.sitename,
  q.text AS question
FROM answers a
  LEFT JOIN articles ar ON ar.id = a.articleid
  LEFT JOIN crashes c ON ar.crashid = c.id
  LEFT JOIN questions q ON a.questionid = q.id
WHERE a.questionid=:questionId
$SQLWhereAnd
ORDER BY ar.publishedtime DESC;
SQL;
        $params[':questionId'] = $articleFilter['questionId'];
        unset($params[':questionnaire_id']);
        $articles = $database->fetchAll($sql, $params);

        $result['articles'] = $articles;

        $result['crashes'] = [];
        foreach ($articles as $article) {
          $result['crashes'][] = [
            'id' => $article['crashid'],
            'countryid' => $article['countryid'],
            'date' => $article['crash_date'],
            'unilateral' => $article['crash_unilateral'] === 1,
          ];
        }

      }

    } else {
      // ***** Bechdel type questionnaire *****

      // Get questionnaire questions
      $sql = <<<SQL
SELECT
  q.id,
  q.text
FROM questionnaire_questions qq
LEFT JOIN questions q ON q.id = qq.question_id
WHERE qq.questionnaire_id=:questionnaire_id
ORDER BY qq.question_order
SQL;
      $questionnaire['questions'] = $database->fetchAll($sql, [':questionnaire_id' => $filter['questionnaireId']]);

      // Crash type groups need the people in the crash
      $sqlCrashType = '';
      if ($group === 'crash_type') {
        $nonMotorized = implode(',', self::NON_MOTORIZED_MODES);
        $sqlCrashType = <<<SQL
  (SELECT MAX(cp.transportationmode IN ($nonMotorized)) FROM crashpersons cp WHERE cp.crashid = c.id) AS crash_non_motorized,
  (SELECT MAX(cp.transportationmode NOT IN (0, $nonMotorized)) FROM crashpersons cp WHERE cp.crashid = c.id) AS crash_motorized,
SQL;
      } else if ($group === 'crash_dead') {
        $sqlCrashType = "  (SELECT MAX(cp.health = 3) FROM crashpersons cp WHERE cp.crashid = c.id) AS crash_dead,\n";
      }

      // The join on questionnaire_questions also filters on the questionnaire: a question can be in more than one questionnaire
      $sql = <<<SQL
SELECT
  ar.crashid,
  ar.id,
  ar.publishedtime,
  ar.title,
  ar.url,
  ar.sitename,
  c.countryid,
  c.date                                                AS crash_date,
  c.unilateral                                          AS crash_unilateral,
  c.countryid                                           AS crash_countryid,
  YEAR(ar.publishedtime)                                AS article_year,
  EXTRACT(YEAR_MONTH FROM ar.publishedtime)             AS article_year_month,
  EXTRACT(YEAR_MONTH FROM c.date)                       AS crash_year_month,
$sqlCrashType
  GROUP_CONCAT(a.questionid ORDER BY qq.question_order) AS question_ids,
  GROUP_CONCAT(a.answer     ORDER BY qq.question_order) AS answers
FROM answers a
  LEFT JOIN articles ar                ON ar.id = a.articleid
  LEFT JOIN crashes c                  ON ar.crashid = c.id
  JOIN questionnaire_questions qq      ON qq.question_id = a.questionid AND qq.questionnaire_id = :questionnaire_id
WHERE 1=1
  $SQLWhereAnd
GROUP BY a.articleid
ORDER BY ar.publishedtime DESC;
SQL;

      $params[':questionnaire_id'] = $filter['questionnaireId'];

      $articles = [];
      $crashes = [];

      $statement = $database->prepare($sql);
      $statement->execute($params);
      while ($article = $statement->fetch(PDO::FETCH_ASSOC)) {
        $article['publishedtime'] = datetimeDBToISO8601($article['publishedtime']);

        // Format and clean up article questions and answers data
        $articleQuestionIds = explode(',', $article['question_ids']);
        $articleAnswers = explode(',', $article['answers']);

        $article['questions'] = [];
        foreach ($questionnaire['questions'] as $question) {
          $index  = array_search($question['id'], $articleQuestionIds);
          $answer = $index === false? null : (int)$articleAnswers[$index];
          $article['questions'][$question['id']] = $answer;
        }

        unset($article['question_ids']);
        unset($article['answers']);

        $articleBechdel = self::getBechdelResult($article['questions']);
        $articleBechdel['total_questions'] = count($article['questions']);

        // Get the group where the article belongs to
        switch ($group) {
          case 'year': {
            $bechdelResultsGroup = &$bechdelResults[$article['article_year']];
            break;
          }

          case 'month': {
            $bechdelResultsGroup = &$bechdelResults[$article['article_year_month']];
            break;
          }

          case 'source': {
            $bechdelResultsGroup = &$bechdelResults[$article['sitename']];
            break;
          }

          case 'country': {
            $bechdelResultsGroup = &$bechdelResults[$article['crash_countryid']];
            break;
          }

          case 'crash_month': {
            $bechdelResultsGroup = &$bechdelResults[$article['crash_year_month']];
            break;
          }

          case 'crash_type': {
            $bechdelResultsGroup = &$bechdelResults[self::getCrashTypeGroup($article)];
            break;
          }

          case 'crash_dead': {
            $bechdelResultsGroup = &$bechdelResults[$article['crash_dead'] == 1? 'killed' : 'not_killed'];
            break;
          }

          case 'medium': {
            $bechdelResultsGroup = &$bechdelResults[self::getMediumGroup($article)];
            break;
          }

          default: $bechdelResultsGroup = &$bechdelResults;
        }

        // Initialize every group to zero if the first article in the group
        if (! isset($bechdelResultsGroup)) {
          $bechdelResultsGroup = self::initBechdelResults($questionnaire['questions']);
          if ($group === 'medium') {
            $bechdelResultsGroup['title_words'] = 0;
            $bechdelResultsGroup['titles'] = 0;
          }
        }

        // Print headlines are much shorter than online headlines
        if (($group === 'medium') && ($articleBechdel['result'] !== null)) {
          $title = trim($article['title'] ?? '');
          if ($title !== '') {
            $bechdelResultsGroup['title_words'] += count(preg_split('/\s+/u', $title));
            $bechdelResultsGroup['titles'] += 1;
          }
        }

        if ($articleBechdel['result'] !== null) {
          switch ($articleBechdel['result']) {

            case Answer::no: {
              $bechdelResultsGroup['no'] += 1;
              $bechdelResultsGroup['total_articles'] += 1;
              $bechdelResultsGroup['total_questions_passed'][$articleBechdel['total_questions_passed']] += 1;
              break;
            }

            case Answer::yes: {
              $bechdelResultsGroup['yes'] += 1;
              $bechdelResultsGroup['total_articles'] += 1;
              $bechdelResultsGroup['total_questions_passed'][$articleBechdel['total_questions_passed']] += 1;
              break;
            }

            case Answer::notDeterminable: {
              $bechdelResultsGroup['not_determinable'] += 1;
              break;
            }

            default: throw new \Exception('Internal error: Unknown Bechdel result');
          }

          if (! empty($articleFilter['getArticles'])) {
            $article['bechdelResult'] = $articleBechdel;

            if (self::passesArticleFilter($article, $articleFilter)) {
              $articles[] = $article;
              $crashes[] = [
                'id' => $article['crashid'],
                'date' => $article['crash_date'],
                'countryid' => $article['crash_countryid'],
                'unilateral' => $article['crash_unilateral'] === 1,
              ];
            }
          }
        }

      }

      if ($group === 'year') {
        $resultsArray = [];
        foreach ($bechdelResults ?? [] as $year => $bechdelResult) {
          $bechdelResult['year'] = $year;
          $resultsArray[] = $bechdelResult;
        }
        $result['bechdelResults'] = $resultsArray;
      } else if (($group === 'month') || ($group === 'crash_month')) {
        $resultsArray = [];
        foreach ($bechdelResults ?? [] as $yearMonth => $bechdelResult) {
          $bechdelResult['yearmonth'] = (string)$yearMonth;
          $resultsArray[] = $bechdelResult;
        }
        $result['bechdelResults'] = $resultsArray;
      } else if ($group === 'source') {
        $resultsArray = [];
        foreach ($bechdelResults ?? [] as $source => $bechdelResult) {
          $bechdelResult['sitename'] = $source;
          $resultsArray[] = $bechdelResult;
        }
        $result['bechdelResults'] = $resultsArray;
      } else if ($group === 'country') {
        $resultsArray = [];
        foreach ($bechdelResults ?? [] as $countryId => $bechdelResult) {
          $bechdelResult['countryid'] = $countryId;
          $resultsArray[] = $bechdelResult;
        }
        $result['bechdelResults'] = $resultsArray;
      } else if (in_array($group, ['crash_type', 'crash_dead', 'medium'])) {
        $resultsArray = [];
        foreach ($bechdelResults ?? [] as $groupName => $bechdelResult) {
          $bechdelResult['group'] = $groupName;
          $resultsArray[] = $bechdelResult;
        }
        $result['bechdelResults'] = $resultsArray;
      } else {
        // Without articles there is no result: an empty list, like the groups above
        $result['bechdelResults'] = isset($bechdelResults) ? [$bechdelResults] : [];
      }

      if (! empty($filter['minArticles'])) {
        $filtered = [];
        foreach ($result['bechdelResults'] as $row) {
          if (isset($row)) {
            if ($row['total_articles'] >= $filter['minArticles']) {
              $filtered[] = $row;
            }
          }
        }

        $result['bechdelResults'] = $filtered;
      }

      // Calculate average score
      foreach ($result['bechdelResults'] as &$bResults) {
        $total = 0;
        $weightedSum = 0;

        foreach ($bResults['total_questions_passed'] as $score => $count) {
          $total += $count;
          $weightedSum += $score * $count;
        }

        $bResults['average'] = $total > 0 ? $weightedSum / $total : 0;
      }

      if (! empty($articleFilter['getArticles'])) {
        $result = [
          'ok' => true,
          'crashes' => $crashes,
          'articles' => array_slice($articles, $articleFilter['offset'], 1000),
        ];
      }
    }

    $result['questionnaire'] = $questionnaire;

    return $result;
  }
}

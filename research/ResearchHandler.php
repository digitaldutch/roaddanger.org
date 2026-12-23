<?php

require_once '../general/AjaxHandler.php';
require_once '../general/AiCrashAnalysis.php';
class ResearchHandler extends AjaxHandler {

  public function handleRequest(): void {
    try {

      // Public functions
      $response = match ($this->command) {
        'loadQuestionnaireResults' => $this->loadQuestionnaireResults(),
        'getResearch_UVA_2026' => $this->getResearch_UVA_2026(),
        default => null,
      };

      // The stuff below is only for administrators
      if (($response === null) && $this->user->admin) {
        $response = match($this->command) {
          'aiRunPrompt' => $this->aiRunPrompt(),
          'aiInit' => $this->aiInit(),
          'aiGetAvailableModels' => $this->aiGetAvailableModels(),
          'aiGetGenerationInfo' => $this->aiGetGenerationInfo(),
          'aiGetCredits' => $this->aiGetCredits(),
          'loadArticle' => $this->loadArticle(),
          'aiFindTestArticles' => $this->aiFindTestArticles(),
          'selectAiModel' => $this->selectAiModel(),
          'removeAiModel' => $this->removeAiModel(),
          'updateModelsDatabase' => $this->updateModelsDatabase(),
          'aiSavePrompt' => $this->aiSavePrompt(),
          'aiUseOnLive' => $this->aiUseOnLive(),
          'aiGetPromptList' => $this->aiGetPromptList(),
          'aiDeletePrompt' => $this->aiDeletePrompt(),
          'loadArticlesToAnswer' => $this->loadArticlesToAnswer(),
          'loadAITasks' => $this->loadAITasks(),
          'loadAIBatches' => $this->loadAIBatches(),
          'countAIBatchItems' => $this->countAIBatchItems(),
          'createAIBatch' => $this->createAIBatch(),
          'setAIBatchStatus' => $this->setAIBatchStatus(),
          'retryAIBatchErrors' => $this->retryAIBatchErrors(),
          'deleteAIBatch' => $this->deleteAIBatch(),
          'stopAITaskWorker' => $this->stopAITaskWorker(),
          'loadAITaskModels' => $this->loadAITaskModels(),
          'deleteTask' => $this->deleteTask(),
          'getTaskWorkerStatus' => $this->getTaskWorkerStatus(),
          'loadQuestionnairesData' => $this->database->loadQuestionnairesData(),
          'saveQuestion' => $this->saveQuestion(),
          'deleteQuestion' => $this->deleteQuestion(),
          'saveQuestionsOrder' => $this->saveQuestionsOrder(),
          'saveQuestionnaire' => $this->saveQuestionnaire(),
          'saveYearOverviewSettings' => $this->saveYearOverviewSettings(),
          'deleteQuestionnaire' => $this->deleteQuestionnaire(),
          'queueArticleForAIAnswering' => $this->queueArticleForAIAnswering(),
          'startAITaskWorker' => $this->startAITaskWorker(),
          default => null,
        };
      }

      // Nothing matched: an unknown function, or a function that this user is not allowed to use
      if ($response === null) throw new \Exception('Invalid command, or you have no permission');

      $this->respondWithSucces($response);

    } catch (Exception $e) {
      $this->respondWithError(publicErrorMessage($e));
    }
  }

  private function saveQuestion(): array {
    $question = $this->input;

    $isNew = (empty($question['id']));
    if ($isNew) {
      $sql = "INSERT INTO questions (text, explanation) VALUES (:text, :explanation);";

      $params = [
        ':text' => $question['text'],
        ':explanation' => $question['explanation'],
      ];
      $this->database->execute($sql, $params);
      $question['id'] = (int)$this->database->lastInsertID();

    } else {
      $sql = "UPDATE questions SET text=:text, explanation=:explanation WHERE id=:id;";
      $params = [
        ':id' => $question['id'],
        ':text' => $question['text'],
        ':explanation' => $question['explanation'],
      ];

      $this->database->execute($sql, $params);
    }

    return ['id' => $question['id']];
  }

  private function deleteQuestion(): array {
    $question = $this->input;

    $sql = "SELECT questionnaire_id FROM questionnaire_questions WHERE question_id=:question_id;";
    $params = [':question_id' => $question['id']];
    $dbIds = $this->database->fetchAll($sql, $params);
    $ids = [];
    foreach ($dbIds as $dbId) $ids[] = $dbId['questionnaire_id'];

    if (count($ids) > 0) {
      $idsString = implode(", ", $ids);
      throw new \Exception('Cannot delete question. Question is still use in questionnaires: ' . $idsString);
    }

    $sql = "DELETE FROM questions WHERE id=:id;";

    $params = [':id' => $question['id']];
    $this->database->execute($sql, $params);

    return [];
  }

  private function saveQuestionsOrder(): array {
    $ids = $this->input;

    $sql = "UPDATE questions SET question_order=:question_order WHERE id=:id";
    $statement = $this->database->prepare($sql);
    foreach ($ids as $order=>$id){
      $params = [':id' => $id, ':question_order' => $order];
      $this->database->executePrepared($statement,$params);
    }

    return [];
  }

  private function saveQuestionnaire(): array {
    $questionnaire = $this->input;

    $isNew = (empty($questionnaire['id']));
    if ($isNew) {
      $sql = "INSERT INTO questionnaires (title, type, country_id, active, public, exclude_unilateral) VALUES (:title, :type, :country_id, :active, :public, :exclude_unilateral);";

      $params = [
        ':title' => $questionnaire['title'],
        ':type' => $questionnaire['type'],
        ':country_id' => $questionnaire['countryId'],
        ':active' => intval($questionnaire['active']),
        ':public' => intval($questionnaire['public']),
        ':exclude_unilateral' => intval($questionnaire['exclude_unilateral']),
      ];
      $this->database->execute($sql, $params);
      $questionnaire->id = (int)$this->database->lastInsertID();
    } else {
      $sql = "UPDATE questionnaires SET title=:title, type=:type, country_id=:country_id, active=:active, public=:public, exclude_unilateral=:exclude_unilateral WHERE id=:id;";

      $params = [
        ':id' => $questionnaire['id'],
        ':title' => $questionnaire['title'],
        ':type' => $questionnaire['type'],
        ':country_id' => $questionnaire['countryId'],
        ':active' => intval($questionnaire['active']),
        ':public' => intval($questionnaire['public']),
        ':exclude_unilateral' => intval($questionnaire['exclude_unilateral']),
      ];
      $this->database->execute($sql, $params);
    }

    // Save questionnaire questions
    $sql = "DELETE FROM questionnaire_questions WHERE questionnaire_id=:questionnaire_id;";
    $params = [':questionnaire_id' => $questionnaire['id']];
    $this->database->execute($sql, $params);

    $sql = "INSERT INTO questionnaire_questions (questionnaire_id, question_id, question_order) VALUES (:questionnaire_id, :question_id, :question_order);";
    $statement = $this->database->prepare($sql);
    $order = 1;
    foreach ($questionnaire['questionIds'] as $questionId){
      $params = [':questionnaire_id' => $questionnaire['id'], ':question_id' => $questionId, ':question_order' => $order];
      $this->database->executePrepared($statement, $params);
      $order += 1;
    }

    return ['id' => $questionnaire['id']];
  }

  private function saveYearOverviewSettings(): array {
    $questionnaireId = (int)($this->input['questionnaireId'] ?? 0);
    $minArticles = (int)($this->input['minArticles'] ?? 0);

    $found = $this->database->fetchSingleValue('SELECT id FROM questionnaires WHERE id=:id AND public=1 AND type=1;', [':id' => $questionnaireId]);
    if (! $found) throw new \Exception('Select a Bechdel questionnaire with public results');
    if (($minArticles < 1) || ($minArticles > 1000)) throw new \Exception('The minimum number of articles must be 1 to 1000');

    $this->database->saveSetting('year_overview_questionnaire_id', (string)$questionnaireId);
    $this->database->saveSetting('year_overview_min_articles', (string)$minArticles);

    return $this->database->getYearOverviewSettings();
  }

  private function deleteQuestionnaire(): array {
    $questionnaire = $this->input;

    $sql = "DELETE FROM questionnaires WHERE id=:id;";
    $params = [':id' => $questionnaire['id']];

    $this->database->execute($sql, $params);

    return [];
  }

  /*
   * queue article to let AI answer the active questionnaire's
   */
  private function queueArticleForAIAnswering(): array {

    $articleId = $this->input['articleId'];
    $remove = $this->input['remove'];

    if ($remove) {
      // Remove all tasks for this article
      $sql = "DELETE FROM ai_tasks WHERE article_id = :articleId;";
      $params = [':articleId' => $articleId];

      $this->database->execute($sql, $params);
    } else {

      // Get current active questionnaire ID's
      $sql = "SELECT id FROM questionnaires WHERE active=1;";
      $questionnairesIds = $this->database->fetchAllValues($sql);

      foreach ($questionnairesIds as $questionnaireId) {
        $sql = <<<SQL
INSERT INTO ai_tasks (article_id, task_status, questionnaire_id)   
VALUES (:articleId, 1, :questionnaireId);                                                                                                                                                                                          
SQL;
        $params = [
          ':articleId' => $articleId,
          ':questionnaireId' => $questionnaireId,
          ];

        $this->database->execute($sql, $params);
      }

    }

    return [
      'articleId' => $articleId,
      ];
  }

  /**
   * @throws Exception
   */
  private function startAITaskWorker(): array {
    $taskWorkerStartFile = __DIR__ . '/../workers/start_AI_task_worker.php';

    startPHPFromCommandLine($taskWorkerStartFile);

    return [];
  }

  /**
   * @throws Exception
   */
  private function loadQuestionnaireResults(): array {
    $filter = $this->input['filter'];
    $filter['public'] = ! $this->user->admin;
    $articleFilter = $this->input['articleFilter'];
    $group = $this->input['group']?? '';

    require_once 'Research.php';
    return Research::loadQuestionnaireResults($filter, $group, $articleFilter);
  }

  private function loadArticlesToAnswer(): array {

    $filter = $this->input['filter'];
    $sort = $this->input['sort'];

    // Get active questionnaires
    $sql = <<<SQL
SELECT
  id,
  title,
  type,
  exclude_unilateral
FROM questionnaires
WHERE active = 1
ORDER BY id;
SQL;

    $questionnaires = $this->database->fetchAll($sql);

    // Sort crash persons on dead=3, injured=2, unknown=0, uninjured=1
    $sql = <<<SQL
SELECT 
  groupid,
  transportationmode,
  health,
  child,
  underinfluence,
  hitrun
FROM crashpersons
WHERE crashid=:crashid
ORDER BY health IS NULL, FIELD(health, 3, 2, 0, 1);
SQL;

    $dBStatementCrashPersons = $this->database->prepare($sql);

    if (count($questionnaires) > 0) {
      // Leave space ' ' to prevent parameter starting with WHERE
      $SQLWhereAnd = ' ';
      $SQLSort = '';

      $offset = $this->input['offset'];
      $count = $this->input['count'];

      $params = [
        ':offset' => $offset,
        ':count'  => $count,
      ];

      addPersonsWhereSql($SQLWhereAnd, $filter);

      if (isset($filter['noUnilateral']) && ($filter['noUnilateral'] === 1)){
        $SQLWhereAnd .= " AND c.unilateral !=1 ";
      }

      $SQLWhereAnd .= $this->user->countryId === 'UN'? '' : " AND c.countryid='" . $this->user->countryId . "'";

      if ($filter['answered_by_type'] === 'unanswered') {
        $SQLWhereAnd .= " AND NOT EXISTS(SELECT 1 FROM answers WHERE articleid = a.id) ";
      } else if ($filter['answered_by_type'] === 'human') {
        $SQLWhereAnd .= " AND ans.answered_by_type = 1 ";
      } else if ($filter['answered_by_type'] === 'ai') {
        $SQLWhereAnd .= " AND ans.answered_by_type = 2 ";
      }

      if (($sort === 'answered_at') && ($filter['answered_by_type'] !== 'unanswered')) {
        $SQLSort = "ORDER BY ans.answered_at DESC";
      } else if ($sort === 'added_at') {
        $SQLSort = "ORDER BY a.id DESC";
      } else {
        $SQLSort = "ORDER BY a.publishedtime DESC";
      }


      // Jan Derk note:
      // This is a dirty hack join to get the AI LLM and answered_at as there are multiple answers per article.
      // We just look at the first one.
      /** @noinspection SqlIdentifier */
      $sql = <<<SQL
SELECT
a.id,
a.title,
a.url,
a.sitename,
a.publishedtime,
ans.answered_by_type,
ans.answered_at,
ans.ai_info,
c.date AS crash_date,
c.unilateral AS crash_unilateral,
c.countryid AS crash_countryid,
c.id AS crashid
FROM articles a
LEFT JOIN crashes c ON a.crashid = c.id
LEFT JOIN answers ans ON ans.articleid = a.id 
  AND ans.questionid = (SELECT MIN(a2.questionid) FROM answers a2  WHERE a2.articleid = a.id)
WHERE ((alltext IS NOT NULL) AND (alltext != ''))
$SQLWhereAnd
$SQLSort
LIMIT :offset, :count;
SQL;
    }

    $articles = $this->database->fetchAll($sql, $params);

    $crashes = [];
    foreach ($articles as $article) {
      $article['publishedtime'] = datetimeDBToISO8601($article['publishedtime'] ?? '');

      $crash = [
        'id' => $article['crashid'],
        'date' => $article['crash_date'],
        'countryid' => $article['crash_countryid'],
        'unilateral' => $article['crash_unilateral'] === 1,
      ];

      // Load crash persons
      $crash['persons'] = $this->database->fetchAllPrepared($dBStatementCrashPersons, ['crashid' => $crash['id']]);

      $crashes[] = $crash;
    }

    return [
      'crashes'  => $crashes,
      'articles' => $articles,
    ];
  }

  /**
   * @throws DateMalformedStringException
   */
  private function loadAITasks(): array {
    $offset = (int)$this->input['offset'];
    $count = (int)$this->input['count'];
    $filter = $this->input['filter'];

    $params = [
      ':offset' => $offset,
      ':count'  => $count,
    ];

    $SQLWhere = '';

    if (! empty($filter['status'])){
      $params[':status'] = $filter['status'];
      addSQLWhere($SQLWhere, 't.task_status = :status');
    }

    if (! empty($filter['batch_id'])){
      $params[':batch_id'] = $filter['batch_id'];
      addSQLWhere($SQLWhere, 't.batch_id = :batch_id');
    }

    $sql = <<<SQL
SELECT
  t.id,
  t.batch_id,
  t.task_type,
  t.task_status,
  COALESCE(t.ai_model, '') AS ai_model,
  t.created_at,
  t.processed_at,
  t.questionnaire_id,
  q.title AS questionnaire_title,
  t.article_id,
  t.crash_id,
  COALESCE(a.title, c.title) AS article_title,
  t.attempts,
  t.cost,
  t.seconds,
  COALESCE(t.info, '') AS info
FROM ai_tasks t
LEFT JOIN questionnaires q ON t.questionnaire_id = q.id
LEFT JOIN articles a ON t.article_id = a.id
LEFT JOIN crashes c ON t.crash_id = c.id
$SQLWhere
ORDER BY t.id DESC
LIMIT :offset, :count
SQL;

    $tasks = $this->database->fetchAll($sql, $params);
    foreach ($tasks as &$task) {
      $task['created_at'] = datetimeDBToISO8601($task['created_at'] ?? '');
      $task['processed_at'] = datetimeDBToISO8601($task['processed_at'] ?? '');
    }

    return [
      'tasks' => $tasks,
    ];
  }

  private function getFirstQuestionOfQuestionnaire($questionnaire_id): ?int {
    $params = [
      'questionnaire_id' => $questionnaire_id,
    ];

    // Get first question of questionnaire
    $sql = <<<SQL
SELECT
  question_id
from questionnaire_questions
WHERE questionnaire_id = :questionnaire_id
order by question_order
LIMIT 1;
SQL;

    $questionId = $this->database->fetchSingleValue($sql, $params);

    return $questionId === false ? null : (int)$questionId;
  }

  /**
   * The batches with their progress, newest first.
   */
  private function loadAIBatches(): array {
    $sql = <<<SQL
SELECT
  b.id,
  b.task_type,
  b.questionnaire_id,
  q.title AS questionnaire_title,
  COALESCE(b.model_id, '') AS model_id,
  b.selection,
  b.fill_crashes,
  b.filter,
  b.status,
  b.created_at,
  TRIM(CONCAT(COALESCE(u.firstname, ''), ' ', COALESCE(u.lastname, ''))) AS user_name,
  COUNT(t.id) AS total,
  COALESCE(SUM(t.task_status = 1), 0) AS pending,
  COALESCE(SUM(t.task_status = 2), 0) AS completed,
  COALESCE(SUM(t.task_status = 3), 0) AS errors,
  COALESCE(SUM(t.cost), 0) AS cost,
  AVG(CASE WHEN t.task_status = 2 THEN t.seconds END) AS avg_seconds,
  GROUP_CONCAT(DISTINCT t.ai_model SEPARATOR ', ') AS models_used,
  MAX(t.processed_at) AS last_processed
FROM ai_batches b
LEFT JOIN ai_tasks t ON t.batch_id = b.id
LEFT JOIN questionnaires q ON q.id = b.questionnaire_id
LEFT JOIN users u ON u.id = b.userid
GROUP BY b.id
ORDER BY b.id DESC
LIMIT :offset, :count
SQL;

    $batches = $this->database->fetchAll($sql, [
      ':offset' => (int)($this->input['offset'] ?? 0),
      ':count' => (int)($this->input['count'] ?? 50),
    ]);

    foreach ($batches as &$batch) {
      $batch['created_at'] = datetimeDBToISO8601($batch['created_at'] ?? '');
      $batch['last_processed'] = datetimeDBToISO8601($batch['last_processed'] ?? '');
      $batch['filter'] = $batch['filter'] ? json_decode($batch['filter'], true) : null;
      foreach (['total', 'pending', 'completed', 'errors', 'fill_crashes'] as $key) $batch[$key] = (int)$batch[$key];
      $batch['cost'] = (float)$batch['cost'];
      $batch['avg_seconds'] = $batch['avg_seconds'] === null ? null : (float)$batch['avg_seconds'];
    }

    return ['batches' => $batches];
  }

  /**
   * The input of the new batch window, checked.
   * @throws Exception
   */
  private function aiBatchInput(): array {
    $type = $this->input['task_type'] ?? '';
    if (! in_array($type, ['questionnaire', 'crash_analysis'], true)) throw new \Exception('Choose a task type');

    $questionnaireId = null;
    if ($type === 'questionnaire') {
      $questionnaireId = (int)($this->input['questionnaire_id'] ?? 0);
      if (! $questionnaireId) throw new \Exception('Choose a questionnaire');
    }

    $selection = null;
    if ($type === 'crash_analysis') {
      $selection = $this->input['selection'] ?? '';
      if (! in_array($selection, ['no_persons', 'no_place', 'all'], true)) throw new \Exception('Choose which crashes');
    }

    $modelId = trim($this->input['model_id'] ?? '');
    if ($modelId !== '' && ! $this->database->fetchSingleValue('SELECT 1 FROM ai_models WHERE id = :id', [':id' => $modelId])) {
      throw new \Exception("Unknown model: $modelId");
    }

    $filter = [];
    $inputFilter = $this->input['filter'] ?? [];
    if (! empty($inputFilter['country'])) $filter['country'] = (string)$inputFilter['country'];
    if (! empty($inputFilter['siteName'])) $filter['siteName'] = mb_strtolower(trim((string)$inputFilter['siteName']));
    if (! empty($inputFilter['dateFrom']) || ! empty($inputFilter['dateTo'])) {
      $filter['period'] = 'custom';
      $filter['dateFrom'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $inputFilter['dateFrom'] ?? '') ? $inputFilter['dateFrom'] : '';
      $filter['dateTo'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $inputFilter['dateTo'] ?? '') ? $inputFilter['dateTo'] : '';
    }
    if (! empty($inputFilter['persons']) && is_array($inputFilter['persons'])) $filter['persons'] = $inputFilter['persons'];

    return [
      'task_type' => $type,
      'questionnaire_id' => $questionnaireId,
      'selection' => $selection,
      'model_id' => $modelId === '' ? null : $modelId,
      'fill_crashes' => ($type === 'crash_analysis') && ! empty($this->input['fill_crashes']),
      'skip_done' => ! isset($this->input['skip_done']) || ! empty($this->input['skip_done']),
      'filter' => $filter,
    ];
  }

  /**
   * The SQL that selects the articles (questionnaire) or crashes (crash_analysis) of a batch: [select, from where, params].
   * @throws Exception
   */
  private function aiBatchSelectSql(array $batch): array {
    $where = '';
    $params = [];

    if ($batch['task_type'] === 'questionnaire') {
      $questionnaire = $this->database->fetchObject('SELECT exclude_unilateral FROM questionnaires WHERE id = :id', [':id' => $batch['questionnaire_id']]);
      if (! $questionnaire) throw new \Exception('Questionnaire not found');

      addSQLWhere($where, "a.alltext IS NOT NULL AND a.alltext != ''");
      if ((int)$questionnaire->exclude_unilateral === 1) addSQLWhere($where, '(c.unilateral IS NULL OR c.unilateral != 1)');

      // An article counts as answered if the first question of the questionnaire has an answer
      if ($batch['skip_done']) {
        $firstQuestionId = $this->getFirstQuestionOfQuestionnaire($batch['questionnaire_id']);
        if ($firstQuestionId === null) throw new \Exception('The questionnaire has no questions');
        addSQLWhere($where, 'NOT EXISTS (SELECT 1 FROM answers an WHERE an.articleid = a.id AND an.questionid = :first_question_id)');
        $params[':first_question_id'] = $firstQuestionId;
      }

      // Not twice in the queue
      addSQLWhere($where, 'NOT EXISTS (SELECT 1 FROM ai_tasks tq WHERE tq.article_id = a.id AND tq.questionnaire_id = :questionnaire_id AND tq.task_status = 1)');
      $params[':questionnaire_id'] = $batch['questionnaire_id'];

      [$where, $params] = getCrashesWhere($batch['filter'], $where, $params);

      return ['a.id AS article_id, a.crashid AS crash_id', "FROM articles a LEFT JOIN crashes c ON a.crashid = c.id $where", $params, 'a.id DESC'];
    }

    addSQLWhere($where, 'EXISTS (SELECT 1 FROM articles at WHERE at.crashid = c.id AND CHAR_LENGTH(at.alltext) >= ' . AiCrashAnalysis::MIN_TEXT_LENGTH . ')');
    if ($batch['selection'] === 'no_persons') addSQLWhere($where, 'NOT EXISTS (SELECT 1 FROM crashpersons cp WHERE cp.crashid = c.id)');
    if ($batch['selection'] === 'no_place') addSQLWhere($where, 'c.latitude IS NULL');

    $doneStatus = $batch['skip_done'] ? '1, 2' : '1';
    addSQLWhere($where, "NOT EXISTS (SELECT 1 FROM ai_tasks tc WHERE tc.crash_id = c.id AND tc.task_type = 'crash_analysis' AND tc.task_status IN ($doneStatus))");

    [$where, $params] = getCrashesWhere($batch['filter'], $where, $params);

    return ['NULL AS article_id, c.id AS crash_id', "FROM crashes c $where", $params, 'c.id DESC'];
  }

  /**
   * The model a batch uses, and the cost and time of one task: the average of the last tasks with this model, or a
   * guess from the price of the model.
   */
  private function aiBatchEstimate(array $batch): array {
    $promptFunction = $batch['task_type'] === 'questionnaire' ? 'questionnaire_answerer' : 'article_analyst';
    $modelId = $batch['model_id'] ?? $this->database->fetchSingleValue('SELECT model_id FROM ai_prompts WHERE `function` = :f', [':f' => $promptFunction]);

    $sql = <<<SQL
SELECT COUNT(*) AS n, AVG(cost) AS cost, AVG(seconds) AS seconds FROM (
  SELECT cost, seconds FROM ai_tasks
  WHERE task_type = :type AND task_status = 2 AND cost IS NOT NULL AND ai_model = :model
  ORDER BY id DESC LIMIT 100
) last
SQL;
    $history = $this->database->fetchObject($sql, [':type' => $batch['task_type'], ':model' => $modelId]);
    if ($history && (int)$history->n >= 3) {
      return ['model_id' => $modelId, 'cost' => (float)$history->cost, 'seconds' => (float)$history->seconds, 'based_on' => "the last {$history->n} tasks"];
    }

    // Rough number of tokens of one task
    [$tokensIn, $tokensOut] = $batch['task_type'] === 'questionnaire' ? [3500, 600] : [2500, 500];
    $price = $this->database->fetchObject('SELECT cost_input, cost_output FROM ai_models WHERE id = :id', [':id' => $modelId]);

    return [
      'model_id' => $modelId,
      'cost' => $price ? $tokensIn * (float)$price->cost_input + $tokensOut * (float)$price->cost_output : null,
      'seconds' => null,
      'based_on' => 'the price of the model',
    ];
  }

  /**
   * How many articles or crashes a new batch can get, and what it would cost.
   * @throws Exception
   */
  private function countAIBatchItems(): array {
    $batch = $this->aiBatchInput();
    [, $fromWhere, $params] = $this->aiBatchSelectSql($batch);

    return [
      'available' => (int)$this->database->fetchSingleValue("SELECT COUNT(*) $fromWhere", $params),
      'estimate' => $this->aiBatchEstimate($batch),
    ];
  }

  /**
   * Makes a batch with its tasks and starts the worker.
   * @throws Exception
   */
  private function createAIBatch(): array {
    $batch = $this->aiBatchInput();
    $count = (int)($this->input['count'] ?? 0);
    if ($count < 1 || $count > 50000) throw new \Exception('Choose a number of articles (1 to 50000)');

    [$select, $fromWhere, $params, $order] = $this->aiBatchSelectSql($batch);

    $this->database->beginTransaction();
    try {
      $this->database->execute(<<<SQL
INSERT INTO ai_batches (task_type, questionnaire_id, model_id, selection, fill_crashes, filter, userid)
VALUES (:task_type, :questionnaire_id, :model_id, :selection, :fill_crashes, :filter, :userid)
SQL, [
        ':task_type' => $batch['task_type'], ':questionnaire_id' => $batch['questionnaire_id'], ':model_id' => $batch['model_id'],
        ':selection' => $batch['selection'], ':fill_crashes' => (int)$batch['fill_crashes'],
        ':filter' => json_encode($batch['filter'] + ['skip_done' => $batch['skip_done']], JSON_UNESCAPED_UNICODE),
        ':userid' => $this->user->id,
      ]);
      $batchId = (int)$this->database->lastInsertID();

      $params[':batch_id'] = $batchId;
      $params[':task_type'] = $batch['task_type'];
      $params[':task_questionnaire_id'] = $batch['questionnaire_id'];
      $this->database->execute(<<<SQL
INSERT INTO ai_tasks (batch_id, task_type, article_id, crash_id, questionnaire_id, task_status)
SELECT :batch_id, :task_type, $select, :task_questionnaire_id, 1
$fromWhere
ORDER BY $order
LIMIT $count
SQL, $params, true);
      $added = $this->database->rowCount;

      if ($added === 0) throw new \Exception('No articles found for this batch');

      $this->database->commit();
    } catch (\Throwable $e) {
      $this->database->rollback();
      throw $e;
    }

    $this->startAITaskWorker();

    return ['batch_id' => $batchId, 'tasks' => $added];
  }

  /**
   * Pause (the worker skips the batch) or continue a batch.
   * @throws Exception
   */
  private function setAIBatchStatus(): array {
    $status = $this->input['status'] ?? '';
    if (! in_array($status, ['active', 'paused'], true)) throw new \Exception('Invalid status');

    $this->database->execute('UPDATE ai_batches SET status = :status WHERE id = :id', [':status' => $status, ':id' => (int)$this->input['batch_id']]);
    if ($status === 'active') $this->startAITaskWorker();

    return [];
  }

  /**
   * The failed tasks of a batch are done again.
   */
  private function retryAIBatchErrors(): array {
    $this->database->execute(
      'UPDATE ai_tasks SET task_status = 1, attempts = 0, info = NULL WHERE batch_id = :id AND task_status = 3',
      [':id' => (int)$this->input['batch_id']], true);
    $count = $this->database->rowCount;

    if ($count > 0) $this->startAITaskWorker();

    return ['tasks' => $count];
  }

  /**
   * Deletes a batch and its tasks. Answers and crash data that the tasks saved stay.
   */
  private function deleteAIBatch(): array {
    $this->database->execute('DELETE FROM ai_batches WHERE id = :id', [':id' => (int)$this->input['batch_id']]);

    return [];
  }

  private function stopAITaskWorker(): array {
    require_once __DIR__ . '/../workers/task_worker.php';
    if (! TaskWorker::isRunning()) throw new \Exception('The worker is not running');
    TaskWorker::requestStop();

    return [];
  }

  /**
   * The models that can answer in a fixed format (structured outputs), and the models of the prompts.
   */
  private function loadAITaskModels(): array {
    return [
      'models' => $this->database->fetchAll('SELECT id, name, cost_input, cost_output FROM ai_models WHERE structured_outputs = 1 ORDER BY name'),
      'prompt_models' => [
        'questionnaire' => $this->database->fetchSingleValue("SELECT model_id FROM ai_prompts WHERE `function` = 'questionnaire_answerer'") ?: null,
        'crash_analysis' => $this->database->fetchSingleValue("SELECT model_id FROM ai_prompts WHERE `function` = 'article_analyst'") ?: null,
      ],
    ];
  }

  /**
   * @throws Exception
   */
  private function deleteTask(): array {
    $task_id = (int)$this->input['task_id'];
    if (! is_int($task_id)) {
      throw new \Exception("Invalid task_id");
    }

    $sql = "DELETE FROM ai_tasks WHERE id = :id";
    $params = [
      'id' => $task_id,
    ];
    $this->database->execute($sql, $params);

    return [];
  }

  /**
   * Overview of one year in one country, in the order of the UvA paper "Where are the people in road danger".
   * The visitor chooses the year, and the country in the header. The questionnaire and the minimum number of articles
   * per outlet are settings of the administrators (Questionnaires | Setup).
   * Crashes are selected on crash date, country and, if the questionnaire excludes them, without unilateral crashes. The same selection is used for all parts.
   * @throws Exception
   */
  private function getResearch_UVA_2026(): array {
    $year = (int)($this->input['filter']['period'] ?? 0);
    if (($year < 1900) || ($year > (int)date('Y'))) throw new \Exception('No valid year selected');

    $settings = $this->database->getYearOverviewSettings();
    $filter = [
      'questionnaireId' => $settings['questionnaireId'],
      'period'          => (string)$year,
      'minArticles'     => $settings['minArticles'],
      'country'         => $this->user->countryId,
      'public'          => 1,
    ];

    if ($filter['questionnaireId'] <= 0) throw new \Exception('There is no public Bechdel questionnaire');

    $questionnaireInfo = $this->database->fetch(
      'SELECT exclude_unilateral FROM questionnaires WHERE id=:id',
      [':id' => $filter['questionnaireId']]);
    if (! $questionnaireInfo) throw new \Exception('Questionnaire not found');

    $filter['noUnilateral'] = $questionnaireInfo['exclude_unilateral'] === 1? 1 : 0;

    // The crashes of this overview
    $sqlWhere = '';
    $params = [];
    addPeriodWhereSql($sqlWhere, $params, $filter);
    if ($filter['country'] !== 'UN') {
      addSQLWhere($sqlWhere, 'c.countryid=:country');
      $params[':country'] = $filter['country'];
    }
    if ($filter['noUnilateral'] === 1) addSQLWhere($sqlWhere, 'c.unilateral != 1');

    $stats = [];
    $stats['crashes'] = $this->database->fetchSingleValue("SELECT COUNT(*) FROM crashes c $sqlWhere;", $params);
    $stats['articles'] = $this->database->fetchSingleValue("SELECT COUNT(*) FROM articles ar JOIN crashes c ON ar.crashid = c.id $sqlWhere;", $params);

    $sql = <<<SQL
SELECT
  COALESCE(SUM(cp.health=3), 0) AS dead,
  COALESCE(SUM(cp.health=2), 0) AS injured,
  COALESCE(SUM(cp.health=3 AND cp.child=1), 0) AS childDead,
  COALESCE(SUM(cp.health=2 AND cp.child=1), 0) AS childInjured
FROM crashpersons cp
JOIN crashes c ON cp.crashid = c.id
$sqlWhere;
SQL;
    $stats = array_merge($stats, $this->database->fetch($sql, $params));

    // Articles per outlet
    $sql = <<<SQL
SELECT
  ar.sitename,
  COUNT(*) AS articles
FROM articles ar
JOIN crashes c ON ar.crashid = c.id
$sqlWhere
GROUP BY ar.sitename
ORDER BY articles DESC, ar.sitename;
SQL;
    $sources = $this->database->fetchAll($sql, $params);

    // People per transportation mode
    $sql = <<<SQL
SELECT
  cp.transportationmode,
  SUM(cp.health=3) AS dead,
  SUM(cp.health=2) AS injured,
  COUNT(*)         AS total
FROM crashpersons cp
JOIN crashes c ON cp.crashid = c.id
$sqlWhere
GROUP BY cp.transportationmode
ORDER BY dead DESC, injured DESC;
SQL;
    $persons = $this->database->fetchAll($sql, $params);

    // Collision matrix: which transportation modes were involved when people were killed or injured
    $sql = <<<SQL
SELECT
  c.id AS crashid,
  c.unilateral,
  cp.transportationmode,
  cp.health
FROM crashpersons cp
JOIN crashes c ON cp.crashid = c.id
$sqlWhere;
SQL;
    $crashes = $this->database->fetchAllGroup($sql, $params);
    $crashPartners = [
      'dead'    => $this->getCrashPartnerMatrix($crashes, 3),
      'injured' => $this->getCrashPartnerMatrix($crashes, 2),
    ];

    // Crash locations for the map
    $sqlWhereMap = $sqlWhere;
    addSQLWhere($sqlWhereMap, 'c.latitude IS NOT NULL AND c.longitude IS NOT NULL');
    $sql = <<<SQL
SELECT
  c.id,
  c.date,
  ROUND(c.latitude, 5)  AS lat,
  ROUND(c.longitude, 5) AS lng,
  (SELECT COUNT(*) FROM crashpersons cp WHERE cp.crashid = c.id AND cp.health = 3) AS dead,
  (SELECT COUNT(*) FROM crashpersons cp WHERE cp.crashid = c.id AND cp.health = 2) AS injured
FROM crashes c
$sqlWhereMap;
SQL;
    $locations = $this->database->fetchAll($sql, $params);

    // Who scored the articles: the answer to the first question of the questionnaire, as stored with the answer
    $sqlWhereScored = $sqlWhere;
    addSQLWhere($sqlWhereScored, 'qq.question_order = (SELECT MIN(qq2.question_order) FROM questionnaire_questions qq2 WHERE qq2.questionnaire_id = :questionnaire_id2)');
    $sql = <<<SQL
SELECT
  a.answered_by_type,
  a.ai_info,
  COUNT(*) AS articles
FROM answers a
JOIN articles ar ON ar.id = a.articleid
JOIN crashes c   ON c.id = ar.crashid
JOIN questionnaire_questions qq ON qq.question_id = a.questionid AND qq.questionnaire_id = :questionnaire_id
$sqlWhereScored
GROUP BY a.answered_by_type, a.ai_info
ORDER BY articles DESC;
SQL;
    $scoredBy = $this->database->fetchAll($sql, array_merge($params, [
      ':questionnaire_id'  => $filter['questionnaireId'],
      ':questionnaire_id2' => $filter['questionnaireId'],
    ]));

    // Questionnaire results. Months are crash months, like the paper.
    require_once 'Research.php';
    $filterQuestionnaire = $filter;
    unset($filterQuestionnaire['minArticles']);

    $total     = Research::loadQuestionnaireResults($filterQuestionnaire);
    $months    = Research::loadQuestionnaireResults($filterQuestionnaire, 'crash_month');
    $crashType = Research::loadQuestionnaireResults($filterQuestionnaire, 'crash_type');
    $crashDead = Research::loadQuestionnaireResults($filterQuestionnaire, 'crash_dead');
    $medium    = Research::loadQuestionnaireResults($filterQuestionnaire, 'medium');
    $outlets   = Research::loadQuestionnaireResults(array_merge($filterQuestionnaire, ['minArticles' => $filter['minArticles']]), 'source');

    $totalResults = $total['bechdelResults'][0] ?? null;
    $stats['articlesAnswered'] = $totalResults['total_articles'] ?? 0;

    // Names of the transportation modes
    $this->user->getTranslations();

    return [
      'user'          => $this->user->info(),
      'questionnaire' => $total['questionnaire'],
      'filter'        => $filter,
      'country'       => $this->database->getCountryFromId($filter['country'])['name'] ?? $filter['country'],
      'stats'         => $stats,
      'sources'       => $sources,
      'persons'       => $persons,
      'crashPartners' => $crashPartners,
      'locations'     => $locations,
      'scoredBy'      => $scoredBy,
      'bechdel' => [
        'total'     => $totalResults,
        'months'    => $months['bechdelResults'],
        'outlets'   => $outlets['bechdelResults'],
        'crashType' => $crashType['bechdelResults'],
        'crashDead' => $crashDead['bechdelResults'],
        'medium'    => $medium['bechdelResults'],
      ],
    ];
  }

  /**
   * For each transportation mode of the victims (people with this health): how many victims had a crash partner
   * with each other transportation mode. Crash partner -1 is a unilateral crash. Same counting as the crash partner
   * graph of the statistics page.
   */
  private function getCrashPartnerMatrix(array $crashes, int $health): array {
    $matrix = [];

    foreach ($crashes as $crashPersons) {
      $unilateral = false;
      $modes = [];
      $victims = [];

      foreach ($crashPersons as $person) {
        if ($person['unilateral'] === 1) $unilateral = true;
        if (! in_array($person['transportationmode'], $modes)) $modes[] = $person['transportationmode'];
        if ($person['health'] === $health) $victims[] = $person;
      }

      foreach ($victims as $victim) {
        $victimMode = $victim['transportationmode'];

        if ($unilateral) $partnerModes = [-1];
        else if (count($modes) === 1) $partnerModes = [$victimMode];
        else $partnerModes = array_values(array_filter($modes, fn($mode) => $mode !== $victimMode));

        foreach ($partnerModes as $partnerMode) {
          $matrix[$victimMode][$partnerMode] = ($matrix[$victimMode][$partnerMode] ?? 0) + 1;
        }
      }
    }

    $out = [];
    foreach ($matrix as $victimMode => $partners) {
      arsort($partners);
      $partnersOut = [];
      foreach ($partners as $partnerMode => $count) {
        $partnersOut[] = ['transportationMode' => $partnerMode, 'victims' => $count];
      }
      $out[] = ['transportationMode' => $victimMode, 'victims' => array_sum($partners), 'crashPartners' => $partnersOut];
    }

    usort($out, fn($a, $b) => $b['victims'] <=> $a['victims']);

    return $out;
  }

  private function getTaskWorkerStatus(): array {
    $taskWorkerFile = __DIR__ . '/../workers/task_worker.php';
    $statusFile = __DIR__ . '/../workers/task_worker_status.json';

    require_once $taskWorkerFile;

    $response = [
      'running' => TaskWorker::isRunning(),
    ];

    if (file_exists($statusFile)) {
      $fileContent = @file_get_contents($statusFile);
      if ($fileContent !== false) {
        $statusResult = json_decode($fileContent, true);
        if (is_array($statusResult)) {
          $response = array_merge($response, $statusResult);
        }
      }
    }

    $task_ids = $this->input['task_ids']?? [];
    $response['tasks'] = [];
    if (count($task_ids) > 0) {
      $placeholders = implode(',', array_fill(0, count($task_ids), '?'));

      $sql = <<<SQL
SELECT 
  id, 
  task_status, 
  processed_at, 
  COALESCE(ai_model, '') AS ai_model, 
  COALESCE(info, '') AS info,
  attempts,
  cost,
  seconds
FROM ai_tasks 
WHERE id IN ($placeholders);
SQL;
      $tasks = $this->database->fetchAll($sql, array_values($task_ids));

      foreach ($tasks as &$task) {
        $task['processed_at'] = datetimeDBToISO8601($task['processed_at'] ?? '');
      }

      $response['tasks'] = $tasks;
    }

    return $response;
  }


  private function loadArticleFromDatabase($articleId, $command=''): false|stdClass {

    $params = [];
    if ($command === 'latest') {
      $sql = "SELECT id, crashid, title, alltext AS text, DATE(publishedtime) AS date FROM articles WHERE alltext IS NOT NULL AND TRIM(alltext) != '' ORDER BY id DESC LIMIT 1";
    } else if ($command === 'next') {
      $sql = "SELECT id, crashid, title, alltext AS text, DATE(publishedtime) AS date FROM articles WHERE alltext IS NOT NULL AND TRIM(alltext) != '' AND id < :id ORDER BY id DESC LIMIT 1";
      $params[':id'] = $articleId;
    } else if ($command === 'back') {
      $sql = "SELECT id, crashid, title, alltext AS text, DATE(publishedtime) AS date FROM articles WHERE alltext IS NOT NULL AND TRIM(alltext) != '' AND id > :id ORDER BY id LIMIT 1";
      $params[':id'] = $articleId;
    } else {
      $sql = "SELECT id, crashid, title, alltext AS text, DATE(publishedtime) AS date FROM articles WHERE id=:id";
      $params[':id'] = $articleId;
    }

    return $this->database->fetchObject($sql, $params);
  }

  /**
   * @throws Exception
   */
  private function aiRunPrompt(): array {

    $model = $this->input['model'];
    $userPrompt = $this->input['userPrompt'];
    $systemPrompt = $this->input['systemPrompt'];
    $responseFormat = $this->input['responseFormat'];

    if (is_numeric($this->input['articleId'])) {
      $articleId = intval($this->input['articleId']);

      $article = $this->loadArticleFromDatabase($articleId);
      $userPrompt = replaceArticleTags($userPrompt, $article);

      // Load questionnaires if needed
      if (str_contains($userPrompt, '[questionnaires]')) {
        $questionnaires = $this->database->loadQuestionnairesData(true);
        $userPrompt = replaceAI_QuestionnaireTags($userPrompt, $questionnaires);
      }
    }

    require_once '../general/OpenRouterAIClient.php';

    $openrouter = new OpenRouterAIClient();
    return $openrouter->chatWithMeta($userPrompt, $systemPrompt, $model, $responseFormat);
  }

  private function mayEditPrompt($promptId): bool {
    // Only admin can edit other users' queries
    if ($this->user->admin) return true;

    $SQL = "SELECT 1 FROM ai_prompts WHERE id=:id AND user_id=:user_id;";
    $params = [
      'id' => $promptId,
      'user_id' => $this->user->id,
    ];
    $dbResult = $this->database->fetchSingleValue($SQL, $params);

    return $dbResult !== false;
  }

  /**
   * @throws Exception
   */
  private function aiSavePrompt(): array {

    $result = [];

    if (empty($this->input['articleId'])) $this->input['articleId'] = null;
    $title = trim((string)($this->input['title'] ?? ''));
    $title = $title === ''? null : mb_substr($title, 0, 80);

    if (! empty ($this->input['id'])) {

      if (! $this->mayEditPrompt($this->input['id'])) throw new \Exception("You cannot save somebody else's prompt");

      $SQL = <<<SQL
UPDATE ai_prompts SET 
model_id = :model_id,
user_prompt = :user_prompt,
system_prompt = :system_prompt,
response_format = :response_format,
article_id = :article_id,
title = :title
WHERE id = :id;
SQL;

      $params = [
        ':id' => $this->input['id'],
        ':model_id' => $this->input['modelId'],
        ':user_prompt' => $this->input['userPrompt'],
        ':system_prompt' => $this->input['systemPrompt'],
        ':response_format' => $this->input['responseFormat'],
        ':article_id' => $this->input['articleId'],
        ':title' => $title,
      ];

      $dbResponse = $this->database->execute($SQL, $params);

    } else {
      if (! $this->user->isModerator()) throw new \Exception("You have no permission to save a prompt");

      $SQL = <<<SQL
INSERT INTO ai_prompts (user_id, model_id, user_prompt, system_prompt, response_format, article_id, title)
VALUES (:user_id, :model_id, :user_prompt, :system_prompt, :response_format, :article_id, :title);
SQL;

      $params = [
        ':user_id' => $this->user->id,
        ':model_id' => $this->input['modelId'],
        ':user_prompt' => $this->input['userPrompt'],
        ':system_prompt' => $this->input['systemPrompt'],
        ':response_format' => $this->input['responseFormat'],
        ':article_id' => $this->input['articleId'],
        ':title' => $title,
      ];

      $dbResponse = $this->database->execute($SQL, $params);
      $result['id'] = $this->database->lastInsertID();
    }

    if ($dbResponse === false) throw new \Exception('Internal error: Can not update prompt');

    return $result;
  }

  /**
   * Makes a prompt the prompt that the website uses for a place (function). The prompt that has the place now loses it,
   * but stays in the list. Both changes happen together: the website never has a place without a prompt.
   * @throws Exception
   */
  private function aiUseOnLive(): array {
    require_once '../general/AiPromptFunctions.php';

    $promptId = (int)($this->input['promptId'] ?? 0);
    $function = (string)($this->input['function'] ?? '');

    if (! AiPromptFunctions::exists($function)) throw new \Exception('Unknown place on the website');

    $sql = "SELECT COALESCE(`function`, '') FROM ai_prompts WHERE id=:id;";
    $currentFunction = $this->database->fetchSingleValue($sql, [':id' => $promptId]);
    if ($currentFunction === false || $currentFunction === null) throw new \Exception('Prompt not found');

    // A prompt has one place. Moving a prompt that the website uses would leave its place without a prompt.
    if ($currentFunction === $function) return ['previousId' => null];
    if ($currentFunction !== '') throw new \Exception('The website already uses this prompt for another place. Use another prompt for this place.');

    $previousId = $this->database->fetchSingleValue("SELECT id FROM ai_prompts WHERE `function`=:function;", [':function' => $function]);

    $this->database->beginTransaction();
    try {
      // The function is unique: first free it, then give it to this prompt
      $this->database->execute("UPDATE ai_prompts SET `function` = NULL WHERE `function` = :function;", [':function' => $function]);
      $this->database->execute("UPDATE ai_prompts SET `function` = :function WHERE id = :id;", [':function' => $function, ':id' => $promptId]);
      $this->database->commit();
    } catch (\Throwable $e) {
      $this->database->rollback();
      throw $e;
    }

    return ['previousId' => $previousId === false? null : (int)$previousId];
  }

  /**
   * @throws Exception
   */
  private function aiDeletePrompt(): array {

    // AI prompt with a function cannot be deleted
    $sql = "SELECT `function` FROM ai_prompts WHERE id=:id;";
    $params = [':id' => $this->input['id']];
    $function = $this->database->fetchSingleValue($sql, $params);
    if (! empty($function)) throw new \Exception("Cannot delete a prompt that the website uses. Use another prompt on the live website for this place first.");

    if (! $this->mayEditPrompt($this->input['id'])) throw new \Exception("You cannot delete somebody else's prompt");

    $SQL = "DELETE FROM ai_prompts WHERE id=:id;";

    $this->database->execute($SQL, ['id' => $this->input['id']]);

    return [];
  }

  private function aiGetPromptList(): array {
    $sql = <<<SQL
SELECT 
q.id, 
q.model_id, 
q.user_prompt, 
COALESCE(q.`function`, '') AS `function`,  
q.system_prompt, 
q.article_id, 
q.response_format,
q.title,
CONCAT(u.firstname, ' ', u.lastname) AS user
FROM ai_prompts q
LEFT JOIN users u ON u.id = q.user_id;
SQL;

    $queries = $this->database->fetchAll($sql);

    return [
      'queries' => $queries,
    ];
  }

  private function loadArticle(): array {
    $articleId = $this->input['id'];
    $command = $this->input['command']?? null;

    $article = $this->loadArticleFromDatabase($articleId, $command);
    if ($article === false) throw new \Exception('Article not found');

    return [
      'article' => $article,
    ];
  }

  /**
   * The articles to test a prompt on: the latest ones, or a random selection from the recent ones.
   * Only the data to show a list. The prompt test loads the text of the article itself.
   */
  private function aiFindTestArticles(): array {
    $count = max(1, min(50, (int)($this->input['count'] ?? 10)));
    $mode = $this->input['mode'] ?? 'latest';

    $where = "alltext IS NOT NULL AND LENGTH(alltext) >= 300";
    $params = [];
    if ($mode === 'random') {
      $maxId = (int)$this->database->fetchSingleValue("SELECT MAX(id) FROM articles;");
      $where .= " AND id > :minId";
      $params[':minId'] = $maxId - 5000;
      $order = 'RAND()';
    } else {
      $order = 'id DESC';
    }

    $sql = "SELECT id, crashid, title, DATE(publishedtime) AS date FROM articles WHERE $where ORDER BY $order LIMIT $count;";

    return [
      'articles' => $this->database->fetchAll($sql, $params),
    ];
  }

  /**
   * @throws Exception
   */
  private function aiGetCredits(): array {
    require_once '../general/OpenRouterAIClient.php';

    $openrouter = new OpenRouterAIClient();

    return ['credits' => $openrouter->getCredits()];
  }

  /**
   * @throws Exception
   */
  private function aiGetGenerationInfo(): array {
    $generationId = $this->input['id'];

    require_once '../general/OpenRouterAIClient.php';

    $openrouter = new OpenRouterAIClient();
    $generation = $openrouter->getGenerationInfo($generationId);

    return [
      'generation' => $generation,
      'credits' => $openrouter->getCredits(),
    ];
  }

  /**
   * @throws Exception
   */
  private function getOpenRouterModels(): array {
    require_once '../general/OpenRouterAIClient.php';

    $openrouter = new OpenRouterAIClient();

    return $openrouter->getAllModels();
  }

  private function aiGetAvailableModels(): array {;
    return ['models' => $this->getOpenRouterModels()];
  }

  private function selectAiModel(): array {
    $modelId = $this->input['model_id'];

    $modelsAvailable = $this->getOpenRouterModels();

    $models = array_filter($modelsAvailable, fn($m) => $m['id'] === $modelId);

    if (count($models) === 0) throw new \Exception('Model ID not found: ' . $modelId);

    $model = reset($models);

    $SQL = <<<SQL
INSERT INTO ai_models (id, name, description, context_length, created, cost_input, cost_output, structured_outputs) 
VALUES (:id, :name, :description, :context_length, :created, :cost_input, :cost_output, :structured_outputs);
SQL;

    $params = [
      ':id' => $model['id'],
      ':name' => substr($model['name'], 0, 100),
      ':description' => substr($model['description'], 0, 1000),
      ':context_length' => $model['context_length'],
      ':created' => $model['created'],
      ':cost_input' => $model['cost_input'],
      ':cost_output' => $model['cost_output'],
      ':structured_outputs' => $model['structured_outputs'] === true? 1 : 0,
    ];

    $this->database->execute($SQL, $params);

    return [];
  }

  private function updateModelsDatabase(): array {
    $models = $this->getOpenRouterModels();

    $sql = <<<SQL
UPDATE ai_models SET 
name = :name,
description = :description,
context_length = :context_length,
created = :created,
cost_input = :cost_input,
cost_output = :cost_output,
structured_outputs = :structured_outputs
WHERE id = :id;
SQL;
    $prompt = $this->database->prepare($sql);

    foreach ($models as $model) {
      $params = [
        ':id' => $model['id'],
        ':name' => $model['name'],
        ':description' => $model['description'],
        ':context_length' => $model['context_length'],
        ':created' => $model['created'],
        ':cost_input' => $model['cost_input'],
        ':cost_output' => $model['cost_output'],
        ':structured_outputs' => (int)$model['structured_outputs'],
      ];

      $this->database->executePrepared($prompt, $params);
    }

    return [];
  }

  /**
   * @throws Exception
   */
  private function removeAiModel(): array {
    // Check if the model is still used in prompts
    $modelId = $this->input['model_id'];

    $sql = "SELECT COUNT(*) FROM ai_prompts WHERE model_id=:model_id;";
    $count = $this->database->fetchSingleValue($sql, [':model_id' => $modelId]);

    if ($count > 0) throw new \Exception("Model is still used in $count prompts. Remove it from existing prompts first.");

    $SQL = "DELETE FROM ai_models WHERE id=:model_id;";
    $this->database->execute($SQL, ['model_id' => $modelId]);

    return [];
  }

  private function getAIModels(): array {
    $sql = "SELECT * FROM ai_models ORDER BY created DESC;";
    $models = $GLOBALS['database']->fetchAll($sql);

    foreach ($models as &$model) {
      $model['cost_input'] = (float)$model['cost_input'];
      $model['cost_output'] = (float)$model['cost_output'];
    }

    return $models;
  }

  /**
   * @throws Exception
   */
  private function aiInit(): array {
    // The credits come from OpenRouter and are slow: the page asks for them separately (aiGetCredits)
    $models = $this->getAIModels();

    require_once '../general/AiPromptFunctions.php';

    return [
      'models' => $models,
      'functions' => AiPromptFunctions::all(),
    ];
  }

}
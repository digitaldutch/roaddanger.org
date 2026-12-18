<?php

require_once '../general/utils.php';
require_once '../general/OpenRouterAIClient.php';
require_once '../general/AiCrashAnalysis.php';

define ('TASK_WORKER_LOCK_FILE', realpath(dirname(__FILE__)) . DIRECTORY_SEPARATOR . 'task_worker.lock');
define ('TASK_WORKER_STATUS_FILE', realpath(dirname(__FILE__)) . DIRECTORY_SEPARATOR . 'task_worker_status.json');
// If this file exists, the worker stops after the task it is doing
define ('TASK_WORKER_STOP_FILE', realpath(dirname(__FILE__)) . DIRECTORY_SEPARATOR . 'task_worker.stop');

abstract class TaskStatus {
  const int pending = 1;
  const int completed = 2;
  const int error = 3;
}

abstract class TaskType {
  const string questionnaire = 'questionnaire';
  const string crash_analysis = 'crash_analysis';
}

class TaskWorker
{
  private const int TASK_TIMEOUT_SECONDS = 300;
  private const int MAX_ATTEMPTS = 3;
  private const array RETRY_WAIT_SECONDS = [5, 20];

  private Database $database;
  private string $startTime = '';
  private string $endTime = '';
  public array $status = [];

  public function __construct(Database $database) {
    $this->database = $database;
  }

  public static function isRunning(): bool {
    $handle = fopen(TASK_WORKER_LOCK_FILE, 'w') or dieWithJSONErrorMessage('Cannot open or create task worker lock file');

    if (flock($handle, LOCK_EX | LOCK_NB, $wouldBlock)) {
      // Lock obtained -> worker not running -> release it immediately.
      flock($handle, LOCK_UN);
      fclose($handle);
      return false;
    }

    fclose($handle);

    // Another process holds the lock.
    return $wouldBlock;
  }

  /**
   * @throws Exception
   */
  public function start(): void {
    $lockHandle = $this->acquireLock();

    if ($lockHandle === null) {
      // Task worker is already running.
      return;
    }

    if (file_exists(TASK_WORKER_STOP_FILE)) unlink(TASK_WORKER_STOP_FILE);

    $this->startTime = $this->getCurrentTimestamp();
    $this->saveStatusFile('Preparing tasks to be executed');

    $done = 0;
    while (true) {
      if (file_exists(TASK_WORKER_STOP_FILE)) {
        unlink(TASK_WORKER_STOP_FILE);
        $this->stop("Stopped after $done tasks");
        return;
      }

      // Read the queue again before every task: a batch can be paused or added meanwhile
      $task = $this->getNextTask();
      if (! $task) {
        $this->stop($done === 0 ? 'No tasks found' : "ready ($done tasks)");
        return;
      }

      // The status of the last task could not be saved: stop instead of doing it again and again
      if ($task->id === ($lastTaskId ?? null)) {
        $this->stop("Stopped: task $task->id stays pending");
        return;
      }
      $lastTaskId = $task->id;

      $pending = $this->countPendingTasks();
      $this->saveStatusFile("Executing task $task->id (batch $task->batch_id). $pending tasks to do");

      $this->executeTask($task);
      $done++;
    }
  }

  public static function requestStop(): void {
    file_put_contents(TASK_WORKER_STOP_FILE, '1');
  }

  private function acquireLock(): mixed {
    $handle = fopen(TASK_WORKER_LOCK_FILE, 'w') or dieWithJSONErrorMessage('Cannot open or create task worker lock file');

    if (flock($handle, LOCK_EX | LOCK_NB)) {
      fwrite($handle, '1');
      return $handle;
    }

    fclose($handle);
    return null;
  }

  private function executeTask(object $task): void {
    // A task gets a few minutes, retries included. After that the PHP script is killed.
    set_time_limit(self::TASK_TIMEOUT_SECONDS);

    $attempt = 0;
    while (true) {
      $attempt++;
      try {
        $this->runTask($task);
        $task->attempts = $attempt;
        $this->updateTaskStatus($task, TaskStatus::completed, $task->info ?? '');
        return;

      } catch (\Throwable $e) {
        $task->attempts = $attempt;
        if ($attempt < self::MAX_ATTEMPTS && self::isTemporaryError($e->getMessage())) {
          $wait = self::RETRY_WAIT_SECONDS[$attempt - 1] ?? 20;
          $this->saveStatusFile("Task $task->id: temporary error, again in $wait seconds: " . $e->getMessage());
          sleep($wait);
          continue;
        }

        $this->saveStatusFile("Task $task->id failed: " . $e->getMessage());
        $this->updateTaskStatus($task, TaskStatus::error, 'Error: ' . $e->getMessage());
        return;
      }
    }
  }

  /**
   * Runs the AI and saves the result. Fills $task->ai_model, cost, tokens, seconds, info and result.
   * @throws Exception
   */
  private function runTask(object $task): void {
    $modelId = $task->model_id ?: null;

    if ($task->task_type === TaskType::crash_analysis) {
      $analysis = AiCrashAnalysis::analyze($this->database, (int)$task->crash_id, $task->article_id ? (int)$task->article_id : null,
        $modelId, (bool)$task->fill_crashes);
      $task->ai_model = $analysis['model'];
      $task->info = $analysis['info'];
      $task->result = json_encode($analysis['result'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      $task->article_id = $analysis['result']['article_id'];
      $meta = $analysis;
    } else {
      $openrouter = new OpenRouterAIClient();
      $meta = $openrouter->chatAnswerArticleQuestionnaires($task->article_id, $task->questionnaire_id, $modelId);
      $task->ai_model = $meta['model_id'];
      $task->info = '';
    }

    $task->cost = $meta['cost'] ?? null;
    $task->tokens_in = $meta['tokens_prompt'] ?? null;
    $task->tokens_out = $meta['tokens_completion'] ?? null;
    $task->seconds = isset($meta['latency_ms']) ? round($meta['latency_ms'] / 1000, 1) : null;
  }

  /**
   * Errors that may be gone a little later: too busy, rate limits, time-outs, no connection.
   */
  public static function isTemporaryError(string $message): bool {
    return (bool)preg_match('/temporar|unavailable|overloaded|high demand|rate.?limit|too many requests|timed? ?out|timeout|no response|HTTP (408|429|5\d\d)|\b(429|502|503|504)\b|connection|Invalid openrouter response/i', $message);
  }

  private function stop(string $statusMessage = ''): void {
    $this->endTime = $this->getCurrentTimestamp();
    $this->saveStatusFile($statusMessage);
  }

  private function getNextTask(): object|false {
    $sql = <<<SQL
SELECT t.id, t.batch_id, t.task_type, t.article_id, t.crash_id, t.questionnaire_id, b.model_id, COALESCE(b.fill_crashes, 0) AS fill_crashes
FROM ai_tasks t
LEFT JOIN ai_batches b ON b.id = t.batch_id
WHERE t.task_status = :status
  AND (b.id IS NULL OR b.status = 'active')
ORDER BY t.id
LIMIT 1
SQL;
    return $this->database->fetchObject($sql, [':status' => TaskStatus::pending]);
  }

  private function countPendingTasks(): int {
    $sql = <<<SQL
SELECT COUNT(*) FROM ai_tasks t LEFT JOIN ai_batches b ON b.id = t.batch_id
WHERE t.task_status = :status AND (b.id IS NULL OR b.status = 'active')
SQL;
    return (int)$this->database->fetchSingleValue($sql, [':status' => TaskStatus::pending]);
  }

  private function updateTaskStatus(object $task, int $status, string $info=''): void {
    $params = [
      ':status' => $status,
      ':info' => mb_substr($info, 0, 1000),
      ':ai_model' => isset($task->ai_model) ? mb_substr($task->ai_model, 0, 100) : null,
      ':attempts' => $task->attempts ?? 1,
      ':cost' => $task->cost ?? null,
      ':tokens_in' => $task->tokens_in ?? null,
      ':tokens_out' => $task->tokens_out ?? null,
      ':seconds' => $task->seconds ?? null,
      ':result' => $task->result ?? null,
      ':article_id' => $task->article_id,
      ':id' => $task->id,
    ];

    $sql = <<<SQL
UPDATE ai_tasks SET task_status = :status, ai_model = :ai_model, info = :info, attempts = :attempts, cost = :cost,
  tokens_in = :tokens_in, tokens_out = :tokens_out, seconds = :seconds, result = :result, article_id = :article_id,
  processed_at = current_timestamp
WHERE id = :id;
SQL;

    $this->database->execute($sql, $params);
  }

  private function getCurrentTimestamp(): string {
    return gmdate('c'); // c = ISO 8601 format. e.g.: 2026-02-12T15:19:21+00:00
  }

  private function saveStatusFile(string $statusMessage): void {
    $this->status = [
      'updated' => $this->getCurrentTimestamp(),
      'start_time' => $this->startTime,
      'end_time' => $this->endTime,
      'info' => $statusMessage,
    ];
    file_put_contents(TASK_WORKER_STATUS_FILE, json_encode($this->status));
  }
}


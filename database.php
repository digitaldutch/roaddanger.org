<?php


enum LogLevel: int {
  case info = 1;
  case warning = 2;
  case error = 3;
}


class Database {
  private PDO $pdo;
  public  ?array $countries;
  public  int $rowCount = 0;

  /**
   * @throws Exception
   */
  public function open(): void {
    // To debug on localhost with the remote database, use port forwarding use port forwarding:
    // ssh -L 3306:localhost:3306 loginname@databaseserver.com
    try {
      $options = [
        // Forces native MySQL prepares. Required before PHP 8.1 to return native fields (integer & float instead of strings)
        // See: https://stackoverflow.com/questions/10113562/pdo-mysql-use-pdoattr-emulate-prepares-or-not
        PDO::ATTR_EMULATE_PREPARES => false,

        // Unicode support. utf8mb4 also supports emojis, which UTF8 does not.
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",

        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      ];

      $this->pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASSWORD, $options);

      // Limit queries to 30 seconds.
      // If we don't do this, bad queries will hang on the server until manually terminated :(
      // MariaDB: max_statement_time in seconds. MySQL: max_execution_time in milliseconds (SELECT only).
      if ($this->isMariaDB()) {
        $this->pdo->exec("SET SESSION max_statement_time = 30");
      } else {
        $this->pdo->exec("SET SESSION max_execution_time = 30000");

        // The site is developed for MariaDB. Use its default sql_mode on MySQL as well.
        // MySQL 8 defaults include ONLY_FULL_GROUP_BY and NO_ZERO_DATE, which break existing queries and table defaults.
        $this->pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
      }

    } catch (Throwable $e) {
      throw new \Exception('Database error: ' . $e->getMessage());
    }
  }

  /**
   * True if the connected server is MariaDB, false if it is MySQL.
   */
  public function isMariaDB(): bool {
    return str_contains($this->pdo->getAttribute(PDO::ATTR_SERVER_VERSION), 'MariaDB');
  }

  public function close(): void {
    unset($this->pdo);
  }

  public function beginTransaction(): void {
    $this->pdo->beginTransaction();
  }

  public function rollback(): void {
    $this->pdo->rollBack();
  }

  public function commit(): void {
    $this->pdo->commit();
  }

  public function inTransaction(): void {
    $this->pdo->inTransaction();
  }

  public function fetchAll($sql, $params=null): bool|array {
    $statement = $this->pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
  }

  public function fetchAllObjects($sql, $params=null): bool|array {
    $statement = $this->pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_OBJ);
  }

  public function fetchAllValues($sql, $params=null): false|array {
    try {
      $statement = $this->pdo->prepare($sql);
      $statement->execute($params);
      return $statement->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
      return false;
    }
  }

  public function fetchAllGroup($sql, $params=null): false|array {
    try {
      $statement = $this->pdo->prepare($sql);
      $statement->execute($params);
      return $statement->fetchAll(PDO::FETCH_GROUP);
    } catch (Exception $e) {
      return false;
    }
  }

  public function fetchObject($sql, $params=null) {
    try {
      $statement = $this->pdo->prepare($sql);
      $statement->execute($params);
      return $statement->fetchObject();
    } catch (Exception $e) {
      return false;
    }
  }

  public function fetch($sql, $params=null) {
    try {
      $statement = $this->pdo->prepare($sql);
      $statement->execute($params);
      return $statement->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
      return false;
    }
  }

  public function fetchSingleValue(string $sql, ?array $params=null): mixed{
    $statement = $this->pdo->prepare($sql);
    $statement->execute($params);
    return $statement->fetchColumn();
  }

  public function lastInsertID(): bool|string {
    return $this->pdo->lastInsertId();
  }

  public function execute(string $sql, array|null $params=null, bool $doRowCount=false): bool {
    $statement = $this->pdo->prepare($sql);
    $result = $statement->execute($params);

    if ($doRowCount) $this->rowCount = $statement->rowCount();

    return $result;
  }

  public function prepare($sql): PDOStatement|false {
    return $this->pdo->prepare($sql);
  }

  public function executePrepared(PDOStatement $statement, array|null $params=null, $doRowCount=false): bool {
    $result = $statement->execute($params);
    if ($doRowCount) $this->rowCount = $statement->rowCount();
    return $result;
  }

  public function fetchAllPrepared(PDOStatement $statement, mixed $params=null): array|false {
    $statement->execute($params);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
  }

  public function log(?int $userId, LogLevel $level=LogLevel::info, string $info=''): bool {
    $ip = substr(getCallerIP(), 0, 45);

    $sql = 'INSERT INTO logs (userid, level, ip, info) VALUES (:userId, :level, :ip, :info)';
    $params = [
      ':userId' => $userId,
      ':level' => $level->value,
      ':ip' => $ip,
      ':info' => substr($info, 0, 500),
      ];
    return $this->execute($sql, $params);
  }

  public function loadQuestionnairesData($activeOnly=false, ?int $questionnaire_id=null): array {
    $sqlWhere = '';
    $params = [];

    if (isset($questionnaire_id)) {
      addSQLWhere($sqlWhere, "id=:id");
      $params = [':id' => $questionnaire_id];
    }

    // Return active questionnaires if no specific id is provided
    if ($activeOnly) {
      addSQLWhere($sqlWhere, "active=1");
    }

    $sql = "SELECT id, title, type, country_id, active, public, exclude_unilateral FROM questionnaires $sqlWhere ORDER BY id;";
    $questionnaires = $this->fetchAll($sql, $params);

    // Get question ids for each questionnaire
    $sql = "SELECT questionnaire_id, question_id FROM questionnaire_questions ORDER BY question_order;";
    $relations = $this->fetchAll($sql);

    foreach ($questionnaires as &$questionnaire) {
      $questionnaire['question_ids'] = array_column(
        array_filter($relations, fn($r) => $r['questionnaire_id'] == $questionnaire['id']),
        'question_id'
      );
    }

    $sql = "SELECT id, text, explanation FROM questions ORDER BY question_order;";
    $questions = $this->fetchAll($sql);

    return [
      'questionnaires' => $questionnaires,
      'questions' => $questions];
  }

  public function loadCountries(): array {
    if (empty($this->countries)) {
      $sql = "SELECT id, name, defaultlanguageid FROM countries ORDER BY CASE WHEN id='UN' THEN 0 ELSE 1 END, name;";
      $dbCountries = $this->fetchAll($sql);
      $this->countries = [];
      foreach ($dbCountries as $country) {
        $flagId = strtolower($country['id']);
        $country['flagFile'] = "/images/flags/$flagId.svg";

        $this->countries[] = $country;
      }
    }

    return $this->countries;
  }

  public function getCountryLanguage(string $countryId): ?string {
    $country = $this->getCountryFromId($countryId);
    return $country? $country['defaultlanguageid'] : DEFAULT_LANGUAGE;
  }

  public function getCountryFromId(string $countryId): ?array {
    $countryId = mb_strtoupper($countryId);
    
    $countries = $this->loadCountries();
    foreach ($countries as $country) {
      if ($country['id'] === $countryId) {
        return $country;
      }
    }
    return null;
  }


  public function getSetting(string $name, ?string $default=null): ?string {
    $value = $this->fetchSingleValue('SELECT value FROM settings WHERE name=:name;', [':name' => $name]);
    return ($value === false) || ($value === null)? $default : (string)$value;
  }

  public function saveSetting(string $name, string $value): void {
    $sql = 'INSERT INTO settings (name, value) VALUES (:name, :value) ON DUPLICATE KEY UPDATE value=:value2;';
    $this->execute($sql, [':name' => $name, ':value' => $value, ':value2' => $value]);
  }

  /**
   * The choices of the administrators for the year overview. Only a public Bechdel questionnaire can be used.
   * If the chosen one is not public anymore or is deleted, it is questionnaire 7 (the public media humanization test).
   */
  public function getYearOverviewSettings(): array {
    $sql = 'SELECT id FROM questionnaires WHERE public=1 AND type=1 ORDER BY id=:id DESC, id=7 DESC, id LIMIT 1;';
    $questionnaireId = $this->fetchSingleValue($sql, [':id' => (int)$this->getSetting('year_overview_questionnaire_id', '7')]);

    return [
      'questionnaireId' => (int)$questionnaireId,
      'minArticles'     => max(1, (int)$this->getSetting('year_overview_min_articles', '25')),
    ];
  }

  public function getQuestionnaires($publicOnly=false): bool|array {
    $where = $publicOnly? ' WHERE public=1 ' : '';
    $sql = "SELECT id, type, title, country_id, public, active, exclude_unilateral FROM questionnaires $where ORDER BY title;";
    return $this->fetchAll($sql);
  }

  public function getQuestionnaireCountries(): false|array {
    return $this->fetchAllValues("SELECT DISTINCT country_id FROM questionnaires WHERE active=1 ORDER BY country_id;");
  }

  /**
   * Saves the answer in answers (one per article and question) and adds it to answers_log, which keeps every answer.
   * $source: form (a person), ai or import.
   */
  public function saveAnswer($articleId, $questionId, $answer, $answerJustification=null, $answeredWithAI=false, $aiInfo=null,
                             ?int $userId=null, string $source='form'): void {
    $params = [
      ':articleid' => $articleId,
      ':questionid' => $questionId,
      ':answer' => $answer,
      ':answer2' => $answer,
      ':answered_by_type' => $answeredWithAI? 2 : 1,
      ':answered_by_type2' => $answeredWithAI? 2 : 1,
      ':ai_info' => $aiInfo,
      ':ai_info2' => $aiInfo,
    ];

    $sql = <<<SQL
INSERT INTO answers (articleid, questionid, answer, answered_by_type, ai_info, answered_at) 
VALUES(:articleid, :questionid, :answer, :answered_by_type, :ai_info, NOW()) 
ON DUPLICATE KEY UPDATE 
  answer=:answer2,
  answered_by_type=:answered_by_type2,
  answered_at=NOW(),
  ai_info=:ai_info2;
SQL;

    $this->execute($sql, $params);

    if ($answerJustification !== null) {
      $params = [
        ':articleid' => $articleId,
        ':questionid' => $questionId,
        ':justification' => substr($answerJustification ?? '', 0, 200),
      ];

      $sql = "UPDATE answers SET explanation=:justification WHERE articleid=:articleid AND questionid=:questionid;";
      $this->execute($sql, $params);
    }

    $this->logAnswer($articleId, $questionId, $answer, $answerJustification, $answeredWithAI? 2 : 1,
      $answeredWithAI? $aiInfo : null, $userId, $source);
  }

  /**
   * Adds an answer to answers_log. An empty explanation is saved as NULL.
   */
  public function logAnswer($articleId, $questionId, $answer, ?string $explanation, int $answeredByType, ?string $aiInfo,
                            ?int $userId, string $source): void {
    $explanation = trim($explanation ?? '');

    $sql = <<<SQL
INSERT INTO answers_log (articleid, questionid, answer, explanation, answered_by_type, userid, ai_info, source)
VALUES (:articleid, :questionid, :answer, :explanation, :answered_by_type, :userid, :ai_info, :source);
SQL;

    $this->execute($sql, [
      ':articleid'        => $articleId,
      ':questionid'       => $questionId,
      ':answer'           => $answer,
      ':explanation'      => $explanation === '' ? null : mb_substr($explanation, 0, 200),
      ':answered_by_type' => $answeredByType,
      ':userid'           => $userId,
      ':ai_info'          => $aiInfo === null ? null : mb_substr($aiInfo, 0, 100),
      ':source'           => $source,
    ]);
  }

  /**
   * A person types the explanation after choosing the answer: it is added to their last answer in answers_log.
   */
  public function logAnswerExplanation($articleId, $questionId, ?string $explanation, int $userId): void {
    $explanation = trim($explanation ?? '');

    $sql = <<<SQL
UPDATE answers_log SET explanation = :explanation
WHERE articleid = :articleid AND questionid = :questionid AND answered_by_type = 1 AND userid = :userid
ORDER BY id DESC
LIMIT 1;
SQL;

    $this->execute($sql, [
      ':explanation' => $explanation === '' ? null : mb_substr($explanation, 0, 200),
      ':articleid'   => $articleId,
      ':questionid'  => $questionId,
      ':userid'      => $userId,
    ]);
  }

}

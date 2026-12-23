<?php

require_once 'AjaxHandler.php';
require_once __DIR__ . '/RateLimit.php';
require_once __DIR__ . '/ArticleTextCleaner.php';
require_once __DIR__ . '/SimilarCrashes.php';

class GeneralHandler extends AjaxHandler {

  // Above this number of crashes the map shows bins instead of crashes. Also the most crashes that one request can load.
  private const MAP_MAX_CRASHES = 3000;

  public function handleRequest(): void {
    try {

      $response = match ($this->command) {
        'login' => $this->login(),
        'logout' => $this->logout(),
        'register' => $this->register(),
        'loadUserData' => $this->loadUserData(),
        'sendPasswordResetInstructions' => $this->sendPasswordResetInstructions(),
        'saveNewPassword' => $this->saveNewPassword(),
        'saveUser' => $this->saveUser(),
        'changePassword' => $this->changePassword(),
        'extractDataFromArticle' => $this->extractDataFromArticle(),
        'findSimilarCrashes' => $this->findSimilarCrashes(),
        'answerQuestionnairesForArticleWithAI' => $this->answerQuestionnairesForArticleWithAI(),
        'loadCountryMapOptions' => $this->loadCountryMapOptions(),
        'loadCrashes' => $this->loadCrashes(),
        'loadMapCrashes' => $this->loadMapCrashes(),
        'loadMapSpot' => $this->loadMapSpot(),
        'loadMapCountryStats' => $this->loadMapCountryStats(),
        'getArticleText' => $this->getArticleText(),
        'saveArticleCrash' => $this->saveArticleCrash(),
        'deleteArticle' => $this->deleteArticle(),
        'deleteCrash' => $this->deleteCrash(),
        'crashToStreamTop' => $this->crashToStreamTop(),
        'crashModerateOK' => $this->crashModerateOK(),
        'articleModerateOK' => $this->articleModerateOK(),
        'getArticleWebpageMetaData' => $this->getArticleWebpageMetaData(),
        'cleanArticleText' => $this->cleanArticleText(),
        'cleanArticleTextWithAI' => $this->cleanArticleTextWithAI(),
        'mergeCrashes' => $this->mergeCrashes(),
        'saveLanguage' => $this->saveLanguage(),
        'saveAnswer' => $this->saveAnswer(),
        'saveJustification' => $this->saveJustification(),
        'getArticleQuestionnairesAndText' => $this->getArticleQuestionnairesAndText(),
        'getStatistics' => $this->getStatistics(),
        'getMediaHumanizationData' => $this->getMediaHumanizationData(),
        default => throw new \Exception('Invalid command'),
      };

      $this->respondWithSucces($response);

    } catch (Exception $e) {
      $this->respondWithError(publicErrorMessage($e));
    }
  }

  private function login(): array {
    // Credentials are only accepted in the request body, never in the url: urls end up in logs and browser history
    $email    = $this->input['email']    ?? null;
    $password = $this->input['password'] ?? null;
    if (! is_string($email) || ! is_string($password)) dieWithJSONErrorMessage('Invalid AJAX login call.');

    $stayLoggedIn = (int)($this->input['stayLoggedIn'] ?? 0) === 1;

    // Too many failed attempts for this account or from this network: do not even check the password
    $wait = RateLimit::loginWaitSeconds($this->database, $email);
    if ($wait > 0) {
      http_response_code(429);
      dieWithJSONErrorMessage('Too many login attempts. Please try again in ' . RateLimit::formatWait($wait) . '.');
    }

    $this->user->login($email, $password, $stayLoggedIn);

    // Unknown email addresses count too, so this cannot be used to find out which addresses are registered
    if ($this->user->loggedIn) RateLimit::clearLoginFailures($this->database, $email);
    else RateLimit::record($this->database, RateLimit::LOGIN_FAILED, RateLimit::subjectHash($email));

    return $this->user->info();
  }

  private function logout(): array {
    $this->user->logout();

    return $this->user->info();
  }

  /**
   * The answer is always the same, whether or not the email address belongs to a user.
   * Otherwise this form can be used to find out which email addresses are registered.
   *
   * @throws Exception
   */
  private function sendPasswordResetInstructions(): array {
    $email = strtolower(trim((string)($this->input['email'] ?? '')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \Exception('No valid email address');

    $wait = RateLimit::resetWaitSeconds($this->database);
    if ($wait > 0) {
      http_response_code(429);
      dieWithJSONErrorMessage('Too many password reset requests. Please try again in ' . RateLimit::formatWait($wait) . '.');
    }
    RateLimit::record($this->database, RateLimit::RESET);

    $reset = $this->user->resetPasswordRequest($email);

    if ($reset) {
      // Not the address that the visitor typed. See resetPasswordRequest.
      $email = $reset['email'];

      // The host comes from the website configuration, not from the request: the Host header can be faked
      $host = getTrustedHost();
      $subject = $host . ' password reset';
      $emailEncoded = urlencode($email);
      $emailHtml = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
      $tokenEncoded = urlencode($reset['token']);
      $body = <<<HTML
<p>Hi,</p>

<p>We received a request to reset the password for $emailHtml. To reset your password, click the link below.
The link is valid for one hour:</p>

<p><a href="https://$host/account/resetpassword?email=$emailEncoded&recoveryid=$tokenEncoded">Reset password</a></p>

<p>If you did not ask for this, you can ignore this email.</p>

<p>Greetings,<br>
$host</p>
HTML;

      try {
        sendEmail($email, $subject, $body);
      } catch (\Throwable $e) {
        // Do not tell the visitor: that would show that the address is registered
        error_log('Password reset email failed: ' . $e->getMessage());
      }
    }

    return [];
  }

  /**
   * @throws Exception
   */
  private function saveNewPassword(): array {
    $password   = (string)($this->input['password']   ?? '');
    $recoveryId = (string)($this->input['recoveryid'] ?? '');
    $email      = (string)($this->input['email']      ?? '');

    if ($password === '')         throw new \Exception('No password provided');
    if (strlen($password) < 6)    throw new \Exception('Password must be at least 6 characters long');
    if ($recoveryId === '')       throw new \Exception('No recovery id provided');
    if ($email === '')            throw new \Exception('No email address provided');

    // The token can be used once, within an hour. Only a hash of it is stored.
    $sql = <<<SQL
UPDATE users SET
passwordhash=:passwordhash,
passwordrecoveryid = null
WHERE email=:email
AND passwordrecoveryid=:tokenhash
AND passwordrecoverytime > (NOW() - INTERVAL 1 HOUR);
SQL;

    $params = [
      ':passwordhash' => password_hash($password, PASSWORD_DEFAULT),
      ':email'        => $email,
      ':tokenhash'    => hash('sha256', $recoveryId),
    ];

    if (! $this->database->execute($sql, $params, true) || ($this->database->rowCount !== 1)) {
      throw new \Exception('This password reset link has expired, or the email address is unknown');
    }

    // A new password also ends all "stay logged in" logins on other devices
    $sql = "DELETE FROM logins WHERE userid=(SELECT id FROM users WHERE email=:email);";
    $this->database->execute($sql, [':email' => $email]);

    return [];
  }

  /**
   * @throws Exception
   */
  private function saveUser(): array {
    $newUser = $this->input;

    // A new email address needs the current password. Without it, someone who gets into a logged in session
    // (a shared computer, a stolen cookie) could lock the owner out of the account for good.
    if ($this->user->loggedIn && $this->user->isEmailChanged($newUser)) {
      $this->checkCurrentPassword((string)($newUser['currentPassword'] ?? ''));
    }

    $this->user->save($newUser);

    return [];
  }

  /**
   * @throws Exception
   */
  private function changePassword(): array {
    if (! $this->user->loggedIn) throw new \Exception('You are not logged in');

    $this->checkCurrentPassword((string)($this->input['currentPassword'] ?? ''));

    $this->user->changePassword((string)($this->input['password'] ?? ''), (string)($this->input['passwordConfirm'] ?? ''));

    return [];
  }

  /**
   * Stops the request when the current password is not correct. Wrong guesses count as failed logins, so a form that
   * asks for the current password cannot be used to guess the password.
   *
   * @throws Exception
   */
  private function checkCurrentPassword(string $currentPassword): void {
    $wait = RateLimit::loginWaitSeconds($this->database, $this->user->email);
    if ($wait > 0) {
      http_response_code(429);
      dieWithJSONErrorMessage('Too many login attempts. Please try again in ' . RateLimit::formatWait($wait) . '.');
    }

    if ($currentPassword === '') throw new \Exception('Fill in your current password');

    if (! $this->user->checkPassword($currentPassword)) {
      RateLimit::record($this->database, RateLimit::LOGIN_FAILED, RateLimit::subjectHash($this->user->email));
      throw new \Exception('Current password is incorrect');
    }

    RateLimit::clearLoginFailures($this->database, $this->user->email);
  }

  private function loadUserData(): array {
    $this->user->getTranslations();

    $result = [
      'user' => $this->user->info(),
      'countries' => $this->database->loadCountries(),
    ];

    // Number of crashes in the moderation queue (same selection as the moderations page), so moderators see it
    if ($this->user->isModerator()) {
      $sql = "SELECT COUNT(*) FROM crashes c WHERE (c.awaitingmoderation=1) OR (c.id IN (SELECT crashid FROM articles WHERE awaitingmoderation=1));";
      $result['moderationCount'] = intval($this->database->fetchSingleValue($sql));
    }

    if (isset($this->input['getQuestionnaireCountries']) && $this->input['getQuestionnaireCountries'] === true) {
      $result['questionnaireCountries'] = $this->database->getQuestionnaireCountries();
    }

    return $result;
  }
  private function register(): array {
    $wait = RateLimit::registerWaitSeconds($this->database);
    if ($wait > 0) {
      http_response_code(429);
      dieWithJSONErrorMessage('Too many registrations from this network. Please try again in ' . RateLimit::formatWait($wait) . '.');
    }
    RateLimit::record($this->database, RateLimit::REGISTER);

    $this->user->register($this->input['firstname'], $this->input['lastname'],
      $this->input['email'], $this->input['password']);

    return [];
  }

  /**
   * @throws Exception
   */
  private function extractDataFromArticle(): array {
    // Every visitor can add an article, but each AI request costs money. Moderators are not limited.
    if (! $this->user->isModerator()) {
      $wait = RateLimit::aiWaitSeconds($this->database);
      if ($wait > 0) {
        http_response_code(429);
        dieWithJSONErrorMessage(RateLimit::aiWaitMessage($wait));
      }
      RateLimit::record($this->database, RateLimit::AI);
    }

    $article = (object)$this->input;

    require_once '../general/OpenRouterAIClient.php';

    $openrouter = new OpenRouterAIClient();
    $AIResponse = $openrouter->chatAboutArticle('article_analyst', $article);
    $AIResponse = json_decode($AIResponse);

    // Get coordinates also from geocoder as AI is not very good at it yet. When the geocoder finds nothing that fits,
    // the page uses the coordinates of the AI.
    $AIResponse->location->geocoder_coordinates = geocodeAiLocation($AIResponse->location);

    return ['data' => $AIResponse];
  }

  /**
   * Crashes that may be the same as the crash that is being added or edited.
   * @throws Exception
   */
  private function findSimilarCrashes(): array {
    if (! $this->user->loggedIn) throw new \Exception('Not logged in');

    $crash = $this->input ?? [];
    $excludeId = (int)($crash['crashId'] ?? 0) ?: null;

    $limit = max(1, min(SimilarCrashes::MAX_RESULTS, (int)($crash['limit'] ?? SimilarCrashes::MAX_RESULTS)));

    $similar = SimilarCrashes::find($this->database, $crash, $excludeId, $this->user->id, SimilarCrashes::MIN_SCORE, $limit);
    $response = ['crashes' => $similar];

    // The merge window shows the crashes with their articles
    if (! empty($crash['withData']) && count($similar) > 0) {
      $this->input['filter'] = [];
      $data = $this->loadCrashes(array_map(fn($row) => (int)$row['id'], $similar));
      $response['data'] = ['crashes' => $data['crashes'], 'articles' => $data['articles']];
    }

    return $response;
  }

  /**
   * @throws Exception
   */
  private function answerQuestionnairesForArticleWithAI(): array {
    // This costs money and saves the answers in the database, like saveAnswer, which is for moderators only
    if (! $this->user->isModerator()) throw new \Exception('Only moderators can answer questionnaires with AI');

    $articleId = (int)($this->input['articleId'] ?? 0);
    if ($articleId <= 0) throw new \Exception('No article ID provided');

    require_once '../general/OpenRouterAIClient.php';

    $openrouter = new OpenRouterAIClient();

    return $openrouter->chatAnswerArticleQuestionnaires($articleId);
  }

  /**
   * @throws Exception
   */
  private function loadCountryMapOptions(): array {
    $sql = 'SELECT options from countries WHERE id=:id;';
    $params = [':id' => $this->input['countryId']];
    $optionsJson = $this->database->fetchSingleValue($sql, $params);

    if (! isset($optionsJson)) throw new \Exception('No country options found for ' . $this->user->countryId);
    $options = json_decode($optionsJson);

    return [
      'options' => $options,
    ];
  }

  /**
   * The answer for a crash with a pin in another country than the country of the crash, or null when it can be saved.
   * A crash with a place and country that did not change is not checked. The error is for pages with older JavaScript,
   * which would think that the crash is saved.
   */
  private function crashCountryMismatch(array $crash, bool $isNewCrash): ?array {
    if (empty($crash['latitude']) || empty($crash['longitude']) || empty($crash['countryid'])) return null;
    if (! is_numeric($crash['latitude']) || ! is_numeric($crash['longitude'])) return null;

    $latitude = (float)$crash['latitude'];
    $longitude = (float)$crash['longitude'];

    if (! $isNewCrash) {
      $stored = $this->database->fetch('SELECT countryid, latitude, longitude FROM crashes WHERE id=:id', [':id' => $crash['id']]);
      if ($stored && $stored['countryid'] === $crash['countryid'] && $stored['latitude'] !== null && $stored['longitude'] !== null &&
        abs((float)$stored['latitude'] - $latitude) < 0.00001 && abs((float)$stored['longitude'] - $longitude) < 0.00001) return null;
    }

    // The check costs a HERE request. Over the limit the crash is saved without the check.
    if (! $this->user->isModerator()) {
      if (RateLimit::fetchWaitSeconds($this->database) > 0) return null;
      RateLimit::record($this->database, RateLimit::FETCH);
    }

    $pinCountryId = otherCountryOfPlace($latitude, $longitude, $crash['countryid']);
    if (! $pinCountryId) return null;

    $pinCountry = $this->database->getCountryFromId($pinCountryId)['name'] ?? $pinCountryId;
    $crashCountry = $this->database->getCountryFromId($crash['countryid'])['name'] ?? $crash['countryid'];

    return [
      'countryMismatch' => ['pinCountry' => $pinCountry, 'crashCountry' => $crashCountry],
      'error' => "Not saved: the pin is in $pinCountry, but the country of the crash is $crashCountry",
    ];
  }

  /**
   * @throws Throwable
   */
  private function saveArticleCrash(): array {
    try {
      $article = $this->input['article']?? null;
      $crash = $this->input['crash'];

      if ($article) {
        assertHttpUrl($article['url'] ?? null, 'article url');
        assertHttpUrl($article['urlimage'] ?? null, 'image url');
        // Also text that was pasted: remove what does not belong to the article and make tidy paragraphs
        $article['alltext'] = ArticleTextCleaner::clean($article['alltext'] ?? '', $article['url'] ?? '', $article['sitename'] ?? '');
        if (trim($article['alltext']) === '') throw new \Exception('The full text of the article is required');
      }

      $isNewCrash = (! isset($crash['id'])) || ($crash['id'] <= 0);
      $moderationRequired = ! $this->user->isModerator();
      $crashIsAwaitingModeration = $moderationRequired && $isNewCrash;
      $articleIsAwaitingModeration = $moderationRequired && (! $crashIsAwaitingModeration);

      // How exact the place is, in metres. NULL: unknown, and always NULL without a place.
      $locationAccuracy = (! empty($crash['latitude']) && ! empty($crash['longitude']) && is_numeric($crash['locationaccuracy'] ?? null))?
        max(0, min(1000000, (int)$crash['locationaccuracy'])) : null;

      // Only add the article to an existing crash: the data of the crash stays as it is
      $articleOnly = (! $isNewCrash) && ! empty($this->input['articleOnly']) && $article && empty($article['id']);

      // A pin in another country is nearly always a mistake: ask before saving
      if (! $articleOnly && empty($this->input['countryConfirmed'])) {
        $mismatch = $this->crashCountryMismatch($crash, $isNewCrash);
        if ($mismatch) return $mismatch;
      }

      $this->database->beginTransaction();

      // Check if new article url already in the database
      if ($article['id'] < 1) {
        $exists = $this->urlExists($article['url']);
        if ($exists) throw new \Exception("<a href='/{$exists['crashId']}' style='text-decoration: underline;'>There is already a crash with this link</a>", 1);
      }

      $streamToTopType = StreamTopType::new;

      if ($articleOnly) {
        $streamToTopType = StreamTopType::articleAdded;
      } else if (! $isNewCrash) {
        // Update existing crash
        $streamToTopType = StreamTopType::edited;

        // We don't set awaiting moderation for updates because it is unfriendly for helpers. We may need to come back on this policy if it is misused.
        $sqlANDOwnOnly = (! $this->user->isModerator())? ' AND userid=:useridwhere ' : '';
        $sql = <<<SQL
  UPDATE crashes SET
    streamdatetime      = current_timestamp,
    streamtoptype       = 1, 
    streamtopuserid     = :userid,
    date                = :date,
    countryid           = :countryid,
    latitude            = :latitude,
    longitude           = :longitude,
    location            = POINT(:longitude2, :latitude2), 
    locationdescription = :locationdescription,
    locationaccuracy    = :locationaccuracy,
    unilateral          = :unilateral,
    pet                 = :pet,
    trafficjam          = :trafficjam
  WHERE id=:id 
  $sqlANDOwnOnly
SQL;
        $params = [
          ':id' => $crash['id'],
          ':userid' => $this->user->id,
          ':date' => $crash['date'],
          ':countryid' => $crash['countryid'],
          ':latitude' => empty($crash['latitude'])?  null : $crash['latitude'],
          ':longitude' => empty($crash['longitude'])? null : $crash['longitude'],
          ':latitude2' => empty($crash['latitude'])?  null : $crash['latitude'],
          ':longitude2' => empty($crash['longitude'])? null : $crash['longitude'],
          ':locationdescription' => $crash['locationdescription'],
          ':locationaccuracy' => $locationAccuracy,
          ':unilateral' => intval($crash['unilateral']),
          ':pet' => intval($crash['pet']),
          ':trafficjam' => intval($crash['trafficjam']),
        ];

        if (! $this->user->isModerator()) $params[':useridwhere'] = $this->user->id;

        $this->database->execute($sql, $params, true);
        if ($this->database->rowCount === 0) throw new \Exception('Helpers can only edit their own crashes');

      } else {
        // New crash
        $sql = <<<SQL
  INSERT INTO crashes (userid, awaitingmoderation, title, date, countryid, location, latitude, longitude, locationdescription, locationaccuracy, unilateral, pet, trafficjam)
  VALUES (:userid, :awaitingmoderation, :title, :date, :countryId, POINT(:longitude2, :latitude2), :latitude, :longitude, :locationdescription, :locationaccuracy, :unilateral, :pet, :trafficjam);
SQL;

        $params = [
          ':userid' => $this->user->id,
          ':awaitingmoderation' => intval($moderationRequired),
          ':date' => $crash['date'],
          ':title' => $article['title'],
          ':countryId' => $crash['countryid'],
          ':latitude' => $crash['latitude'],
          ':longitude' => $crash['longitude'],
          ':latitude2' => $crash['latitude'],
          ':longitude2' => $crash['longitude'],
          ':locationdescription' => $crash['locationdescription'],
          ':locationaccuracy' => $locationAccuracy,
          ':unilateral' => intval($crash['unilateral']),
          ':pet' => intval($crash['pet']),
          ':trafficjam' => intval($crash['trafficjam']),
        ];

        $this->database->execute($sql, $params);
        $crash['id'] = (int)$this->database->lastInsertID();
      }

      // Save crash persons
      if (! $articleOnly) {
        $sql = "DELETE FROM crashpersons WHERE crashid=:crashId;";
        $params = ['crashId' => $crash['id']];
        $this->database->execute($sql, $params);

        $sql = <<<SQL
INSERT INTO crashpersons (crashid, groupid, transportationmode, health, child, underinfluence, hitrun)
VALUES (:crashid, :groupid, :transportationmode, :health, :child, :underinfluence, :hitrun);
SQL;
        $dbStatement = $this->database->prepare($sql);
        foreach ($crash['persons'] AS $person){
          $params = [
            ':crashid'            => $crash['id'],
            ':groupid'            => $person['groupid']?? null,
            ':transportationmode' => $person['transportationmode'],
            ':health'             => $person['health'],
            ':child'              => intval($person['child']),
            ':underinfluence'     => intval($person['underinfluence']),
            ':hitrun'             => intval($person['hitrun']),
          ];
          $dbStatement->execute($params);
        }
      }

      if ($article['id'] > 0){
        // Update article

        $sqlANDOwnOnly = (! $this->user->isModerator())? ' AND userid=:useridwhere ' : '';

        $sql = <<<SQL
  UPDATE articles SET
    crashid       = :crashId,
    url           = :url,
    title         = :title,
    text          = :text,
    alltext       = :alltext,
    publishedtime = :date,
    sitename      = :sitename,
    urlimage      = :urlimage
    WHERE id=:id $sqlANDOwnOnly
SQL;
        $params = [
          ':crashId'  => $crash['id'],
          ':url'      => $article['url'],
          ':title'    => substr($article['title'], 0 , 500),
          ':text'     => ArticleTextCleaner::makeSummary($article['alltext']),
          ':alltext'  => mb_substr($article['alltext'], 0 , 10000),
          ':sitename' => substr($article['sitename'], 0 , 200),
          ':date'     => $article['date'],
          ':urlimage' => $article['urlimage'],
          ':id'       => $article['id'],
        ];

        if (! $this->user->isModerator()) $params[':useridwhere'] = $this->user->id;
        $this->database->execute($sql, $params, true);

        if (! $isNewCrash) $streamToTopType = StreamTopType::edited;

      } else {
        // New article
        $sql = <<<SQL
  INSERT INTO articles (userid, awaitingmoderation, crashid, url, title, text, alltext, publishedtime, sitename, urlimage)
  VALUES (:userid, :awaitingmoderation, :crashid, :url, :title, :text, :alltext, :publishedtime, :sitename, :urlimage);
SQL;
        // Article moderation is only required if the crash is not awaiting moderation
        $article['userid'] = $this->user->id;
        $article['crashid'] = $crash['id'];
        $article['awaitingmoderation'] = $articleIsAwaitingModeration;
        $params = [
          ':userid'             => $article['userid'],
          ':awaitingmoderation' => intval($article['awaitingmoderation']),
          ':crashid'            => $article['crashid'],
          ':url'                => $article['url'],
          ':title'              => substr($article['title'], 0, 500),
          ':text'               => ArticleTextCleaner::makeSummary($article['alltext']),
          ':alltext'            => mb_substr($article['alltext'], 0, 10000),
          ':sitename'           => substr($article['sitename'], 0, 200),
          ':publishedtime'      => $article['date'],
          ':urlimage'           => $article['urlimage'],
        ];

        $this->database->execute($sql, $params);
        $article['id'] = (int)$this->database->lastInsertID();

        if (! $isNewCrash) $streamToTopType =  StreamTopType::articleAdded;
      }

      $this->setCrashStreamTop($crash['id'], $this->user->id, $streamToTopType);

      $this->database->commit();
      $result = [
        'ok' => true,
        'crashId' => $crash['id'],
      ];

      $sqlArticleSelect = $this->getArticleSelect();
      $sqlArticle = "$sqlArticleSelect WHERE ar.ID=:id";

      $DBArticle = $this->database->fetch($sqlArticle, ['id' => $article['id']]);
      $DBArticle = $this->cleanArticleDBRow($DBArticle);

      $result['article'] = $DBArticle;

    } catch (\Throwable $e){
      $this->database->rollback();
      throw $e;
    }

    return $result;
  }

  private function deleteArticle(): array {
    $crashId = (int)$_REQUEST['id'];

    if ($crashId > 0) {
      $sqlANDOwnOnly = (! $this->user->isModerator())? ' AND userid=:useridwhere ' : '';
      $sql    = "DELETE FROM articles WHERE id=:id $sqlANDOwnOnly ;";
      $params = [':id' => $crashId];
      if (! $this->user->isModerator()) $params[':useridwhere'] = $this->user->id;

      $this->database->execute($sql, $params, true);
      if ($this->database->rowCount === 0) throw new \Exception('Internal error: Cannot delete article.');
    }

    return [];
  }
  private function deleteCrash(): array {
    $crashId = (int)$_REQUEST['id'];

    if ($crashId > 0) {
      $sqlANDOwnOnly = (! $this->user->isModerator())? ' AND userid=:useridwhere ' : '';
      $sql = "DELETE FROM crashes WHERE id=:id $sqlANDOwnOnly ;";
      $params = [':id' => $crashId];
      if (! $this->user->isModerator()) $params[':useridwhere'] = $this->user->id;

      $this->database->execute($sql, $params, true);
      if ($this->database->rowCount === 0) throw new \Exception('Only moderators can delete crashes.');
    }

    return [];
  }

  /**
   * @throws Exception
   */
  private function crashToStreamTop(): array {
    if (! $this->user->isModerator()) throw new \Exception('Only moderators are allowed to put crashes to top of stream.');

    $crashId = (int)$_REQUEST['id'];
    if ($crashId > 0) $this->setCrashStreamTop($crashId, $this->user->id, StreamTopType::placedOnTop);

    return [];
  }

  private function crashModerateOK(): array {
    if (! $this->user->isModerator()) throw new \Exception('Only moderators are allowed to moderate crashes.');

    $crashId = (int)$_REQUEST['id'];
    if ($crashId > 0){
      $sql    = "UPDATE crashes SET awaitingmoderation=0 WHERE id=:id;";
      $params = [':id' => $crashId];
      $this->database->execute($sql, $params);
    }

    return [];
  }
  private function articleModerateOK(): array {
    if (! $this->user->isModerator()) throw new \Exception('Only moderators are allowed to moderate crashes.');

    $crashId = (int)$_REQUEST['id'];
    if ($crashId > 0){
      $sql = "UPDATE articles SET awaitingmoderation=0 WHERE id=:id;";
      $params = [':id' => $crashId];
      $this->database->execute($sql, $params);
    }

    return [];
  }

  private function getArticleWebpageMetaData(): array {
    // Every visitor can add an article, but fetching a web page costs time and bandwidth. Moderators are not limited.
    if (! $this->user->isModerator()) {
      $wait = RateLimit::fetchWaitSeconds($this->database);
      if ($wait > 0) {
        http_response_code(429);
        dieWithJSONErrorMessage(RateLimit::fetchWaitMessage($wait));
      }
      RateLimit::record($this->database, RateLimit::FETCH);
    }

    $url = trim((string)($this->input['url'] ?? ''));
    $newArticle = $this->input['newArticle'] ?? false;

    require_once 'meta_parser_utils.php';
    $resultParser = parseMetaDataFromUrl($url, $this->user->loggedIn);

    // Check if new article url already in the database.
    if ($newArticle) $urlExists = $this->urlExists($url);
    else $urlExists = false;

    $media = addCleanedAllText($resultParser['media'], $url);

    $result = [
      'media' => $media,
      'tagcount' => $resultParser['tagCount'],
      'urlExists' => $urlExists,
      'wrongPage' => $resultParser['wrongPage'],
    ];

    // No article text in the tags of the page: the add window looks for it in the page itself (Readability, see main.js)
    $html = (string)($resultParser['html'] ?? '');
    if (empty($media['alltext']) && $resultParser['tagCount']['total'] > 0 && strlen($html) <= 1500 * 1024) {
      $result['html'] = $html;
    }

    return $result;
  }

  /**
   * The text of an article that was found in the page by the browser (Readability), cleaned like every article text:
   * no repeated first paragraph, no tips, bylines or photo credits, tidy paragraphs. Nothing is saved.
   */
  private function cleanArticleText(): array {
    $text = mb_substr((string)($this->input['text'] ?? ''), 0, 50000);
    $url = (string)($this->input['url'] ?? '');
    $sitename = (string)($this->input['sitename'] ?? '');

    return ['text' => ArticleTextCleaner::clean($text, $url, $sitename)];
  }

  /**
   * The text of an article without what is not part of it, found by AI. The answer is the text; nothing is saved.
   * @throws Exception
   */
  private function cleanArticleTextWithAI(): array {
    // Every visitor can add an article, but each AI request costs money. Moderators are not limited.
    if (! $this->user->isModerator()) {
      $wait = RateLimit::aiWaitSeconds($this->database);
      if ($wait > 0) {
        http_response_code(429);
        dieWithJSONErrorMessage(RateLimit::aiWaitMessage($wait));
      }
      RateLimit::record($this->database, RateLimit::AI);
    }

    require_once '../general/ArticleTextAICleaner.php';

    $result = ArticleTextAICleaner::clean(
      mb_substr((string)($this->input['text'] ?? ''), 0, 50000),
      (string)($this->input['title'] ?? ''),
      (string)($this->input['url'] ?? ''),
      (string)($this->input['sitename'] ?? ''));

    return $result;
  }

  private function mergeCrashes(): array {
    if (! $this->user->isModerator()) throw new \Exception('Only moderators are allowed to merge crashes.');

    $idFrom = (int)$_REQUEST['idFrom'];
    $idTo = (int)$_REQUEST['idTo'];

    // Move articles to the other crash
    $sql = "UPDATE articles set crashid=:idTo WHERE crashid=:idFrom;";
    $params = [':idFrom' => $idFrom, ':idTo' => $idTo];
    $this->database->execute($sql, $params);

    $sql = "DELETE FROM crashes WHERE id=:idFrom;";
    $params = [':idFrom' => $idFrom];
    $this->database->execute($sql, $params);

    $sql = "UPDATE crashes SET streamdatetime=current_timestamp, streamtoptype=1, streamtopuserid=:userId WHERE id=:id";
    $params = [':id' => $idTo, ':userId' => $this->user->id];
    $this->database->execute($sql, $params);

    return [];
  }

  /**
   * @throws Exception
   */
  private function saveLanguage(): array {
    $languageId = getRequest('id');

    $this->user->saveLanguage($languageId);

    return [];
  }

  /**
   * @throws Exception
   */
  private function saveAnswer(): array {
    if (! $this->user->isModerator())  throw new \Exception('Only moderators can save answers');

    $this->database->saveAnswer(
      $this->input['articleId'],
      $this->input['questionId'],
      $this->input['answer'],
      $this->input['justification'],
      userId: $this->user->id,
    );

    return [];
  }
  private function saveJustification(): array {
    if (! $this->user->isModerator())  throw new \Exception('Only moderators can save justifications');

    $params = [
      'articleid' => $this->input['articleId'],
      'questionid' => $this->input['questionId'],
      'justification' => $this->input['justification'],
    ];
    $sql = "UPDATE answers SET explanation= :justification WHERE articleid=:articleid AND questionid=:questionid;";
    $this->database->execute($sql, $params);

    $this->database->logAnswerExplanation($this->input['articleId'], $this->input['questionId'],
      $this->input['justification'], $this->user->id);

    return [];
  }

  /**
   * @throws Exception
   */
  private function getArticleQuestionnairesAndText(): array {
    if (! $this->user->isModerator()) throw new \Exception('Only moderators can edit article questions');

    if ($this->input['articleId'] <= 0) throw new \Exception('No article id found');

    $sql = <<<SQL
SELECT
  id,
  title,
  country_id,
  type,
  exclude_unilateral
FROM questionnaires
WHERE active = 1
ORDER BY id;
SQL;

    $questionnaires = $this->database->fetchAll($sql);

    $sql = <<<SQL
SELECT
  q.id,
  q.text,
  q.explanation,
  a.answer,
  a.answered_by_type,
  a.ai_info,
  a.explanation AS answerJustification
FROM questionnaire_questions qq
LEFT JOIN questions q ON q.id = qq.question_id
LEFT JOIN answers a ON q.id = a.questionid AND articleid=:articleId
WHERE qq.questionnaire_id = :questionnaire_id
ORDER BY qq.question_order;
SQL;

    $statementQuestions = $this->database->prepare($sql);
    $questionnaire['questions'] = [];
    foreach ($questionnaires as &$questionnaire) {
      $params = [':articleId' => $this->input['articleId'], 'questionnaire_id' => $questionnaire['id']];

      $questionnaire['questions'] = $this->database->fetchAllPrepared($statementQuestions, $params);
    }

    $sql = "SELECT alltext FROM articles WHERE id=:id;";
    $params = [':id' => $this->input['articleId']];
    $articleText = $this->database->fetchSingleValue($sql, $params);

    return [
      'text' => $articleText,
      'questionnaires' => $questionnaires
    ];
  }

  /**
   * @throws Exception
   */
  private function getStatistics(): array {
    $type = $this->input['type'] ?? '';
    $filter = $this->input['filter'] ?? '';

    if ($type === 'general') $stats = $this->getStatisticsGeneral($filter);
    else if ($type === 'crashPartners') $stats = $this->getStatisticsCrashPartners( $filter);
    else if ($type === 'childVictims') $stats = $this->getStatisticsChildVictims($filter);
    else if ($type === 'media_humanization') $stats = $this->getStatsMediaHumanization();
    else $stats = $this->getStatsTransportation($filter);

    $this->user->getTranslations();

    return [
      'statistics' => $stats,
      'user' => $this->user->info(),
    ];
  }

  private function getMediaHumanizationData(): array {
    $stats = $this->getStatsMediaHumanization();

    return [
      'statistics' => $stats,
    ];
  }

  /**
   * @throws Exception
   */
  private function getArticleText(): array {
    $articleId = (int)$_REQUEST['id'];
    if ($articleId <= 0) throw new \Exception('No article id found');

    $params = [':id' => $articleId];
    $sql  = "SELECT alltext FROM articles WHERE id=:id;";

    $text = $this->database->fetchSingleValue($sql, $params);

    return ['text' => $text];
  }
  private function loadCrashes($crashIds = []): array {
    $offset = $this->input['offset']?? 0;
    $count = $this->input['count']?? 20;
    $crashId = $this->input['id']?? null;
    $moderations = $this->input['moderations']?? 0;
    $sort = $this->input['sort']?? '';
    $filter = $this->input['filter'];

    if ($count > 1000) throw new \Exception('Internal error: Count to high.');
    if ($moderations && (! $this->user->isModerator())) throw new \Exception('Moderations are only visible to moderators.');

    $crashes = [];

    // Sort on dead=3, injured=2, unknown=0, uninjured=1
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

    $DbStatementCrashPersons = $this->database->prepare($sql);

    $sql = <<<SQL
SELECT
c.id,
c.userid,
c.createtime,
c.streamdatetime,
c.streamtopuserid,     
c.streamtoptype,
c.awaitingmoderation,
c.date,
c.title,
c.countryid,
ST_X(c.location) AS longitude,
ST_Y(c.location) AS latitude,
c.locationdescription,
c.locationaccuracy,
c.unilateral,
c.pet, 
c.trafficjam, 
c.origin,
c.originname,
CONCAT(u.firstname, ' ', u.lastname) AS user, 
CONCAT(tu.firstname, ' ', tu.lastname) AS streamtopuser 
FROM crashes c
LEFT JOIN users u  on u.id  = c.userid 
LEFT JOIN users tu on tu.id = c.streamtopuserid
SQL;

    $params = [];
    $SQLWhere = '';
    if (count($crashIds) > 0) {
      // Search on crash IDs
      $IdsString = implode(', ', $crashIds);
      $SQLWhere = " WHERE c.id IN ($IdsString) ";
    } else if ($crashId !== null) {
      // Single crash
      $params = [':id' => $crashId];
      $SQLWhere = " WHERE c.id=:id ";
    } else {

      [$SQLWhere, $params] = getCrashesWhere($filter, $SQLWhere, $params);

      $sqlModerated = '';
      if ($moderations) {
        $sqlModerated = ' (c.awaitingmoderation=1) OR (c.id IN (SELECT crashid FROM articles WHERE awaitingmoderation=1)) ';
      } else if ($crashId === null) {
        // Individual pages are always shown and *not* moderated.
        $sqlModerated = $this->user->isModerator()? '':  ' ((c.awaitingmoderation=0) || (c.userid=:useridModeration)) ';
        if ($sqlModerated) $params[':useridModeration'] = $this->user->id;
      }

      if ($sqlModerated) addSQLWhere($SQLWhere, $sqlModerated);

      if (! isset($filter['area'])) {
        $orderField = match ($sort) {
          'crashDate' => 'c.date DESC, c.streamdatetime DESC',
          'lastChanged' => 'c.streamdatetime DESC',
          default => 'c.date DESC, c.streamdatetime DESC',
        };
        $SQLWhere .= " ORDER BY $orderField ";

        $params[':offset'] = $offset;
        $params[':count'] = $count;
        $SQLWhere .= " LIMIT :offset, :count ";
      } else {
        // The map asks for all crashes in an area. Without a limit one request could load the whole database.
        $SQLWhere .= ' LIMIT ' . self::MAP_MAX_CRASHES;
      }
    }

    $sql .= $SQLWhere;
    $ids = [];
    $articles = $this->database->fetchAll($sql, $params);
    foreach ($articles as $crash) {
      $crash['createtime'] = datetimeDBToISO8601($crash['createtime']);
      $crash['streamdatetime'] = datetimeDBToISO8601($crash['streamdatetime']);
      $crash['awaitingmoderation'] = $crash['awaitingmoderation'] == 1;

      $crash['unilateral'] = $crash['unilateral'] == 1;
      $crash['pet'] = $crash['pet'] == 1;
      $crash['trafficjam'] = $crash['trafficjam'] == 1;

      $crash['persons'] = $this->database->fetchAllPrepared($DbStatementCrashPersons, ['crashid' => $crash['id']]);

      $ids[] = $crash['id'];
      $crashes[] = $crash;
    }

    if (count($crashes) > 0){
      $params = [];
      $sqlModerated = '';
      // In the moderation and for individual crash pages, all crashes are shown
      if (! $moderations && ($crashId === null)) {
        $sqlModerated = $this->user->isModerator()? '':  ' AND ((ar.awaitingmoderation=0) || (ar.userid=:useridModeration)) ';
        if ($sqlModerated) $params[':useridModeration'] = $this->user->id;
      }

      $commaArrays = implode (", ", $ids);
      $sqlArticleSelect = $this->getArticleSelect();
      $sqlArticles = <<<SQL
$sqlArticleSelect
WHERE ar.crashid IN ($commaArrays)
$sqlModerated
ORDER BY ar.streamdatetime DESC
SQL;

      $articles = $this->database->fetchAll($sqlArticles, $params);
      foreach ($articles as &$article) {
        $article = $this->cleanArticleDBRow($article);
      }
    }

    return [
      'crashes' => $crashes,
      'articles' => $articles
    ];
  }

  public function loadMapCrashes(): array {
    // Using hysteresis to avoid jumping quickly between points and bins.
    $toBinsThreshold = self::MAP_MAX_CRASHES;
    $toPointsThreshold = 2500;

    $filter = $this->input['filter'];

    // Get the number of crashes in the bounding box
    [$SQLWhere, $params] = getCrashesWhere($filter);
    $sql = <<<SQL
SELECT COUNT(*) AS count 
FROM crashes c
$SQLWhere;
SQL;

    $count = $this->database->fetchSingleValue($sql, $params);

    $mode = $filter['map_mode'] ?? 'points';

    if ($mode === 'points') {
      $useBins = ($count > $toBinsThreshold);
    } else { // mode === 'bins'
      $useBins = ($count > $toPointsThreshold);
    }

    if ($useBins) {
      // Show aggregate bins if too many crashes
      $binResults = $this->fetchCrashMapAggregateBins($filter);
      $crashIds = array_column($binResults['crashes'], 'id');
      $crashesResults = $this->loadCrashes($crashIds);
      return [
        'crash_count' => $count,
        'crashes' => $crashesResults['crashes'],
        'articles' => $crashesResults['articles'],
        'bins' => $binResults['bins'],
      ];
    } else {
      $binResults = $this->loadCrashes();
      $binResults['crash_count'] = count($binResults['crashes']);
      return $binResults;
    }
  }

  /**
   * The crashes and articles of one place on the map of the year overview, for the tooltip and the popup.
   */
  private function loadMapSpot(): array {
    $ids = $this->input['ids'] ?? null;
    if (! is_array($ids) || (count($ids) === 0) || (count($ids) > 100)) throw new \Exception('Invalid crash ids');

    $this->input = ['filter' => []];
    return $this->loadCrashes(array_map('intval', array_values($ids)));
  }

  /**
   * The totals in the bar above the map: the crashes of the selected country (UN: the whole world) with the filters of
   * the map, also crashes without a place.
   */
  private function loadMapCountryStats(): array {
    $filter = $this->input['filter'];
    unset($filter['area']);

    [$SQLWhere, $params] = getCrashesWhere($filter);
    $sql = <<<SQL
SELECT
  COUNT(DISTINCT c.id) AS crashes,
  SUM(cp.health=3)     AS dead,
  SUM(cp.health=2)     AS injured
FROM crashes c
LEFT JOIN crashpersons cp ON cp.crashid = c.id
$SQLWhere
SQL;

    $stats = $this->database->fetch($sql, $params);

    return ['stats' => array_map('intval', $stats)];
  }

  // ***** Private functions *****
  private function getBinCellSizeFromBbox(
    float $lonMin, float $lonMax,
    float $latMin, float $latMax,
    int $cols = 25, int $rows = 15
  ): float {
    $w = max(1e-9, $lonMax - $lonMin);
    $h = max(1e-9, $latMax - $latMin);
    return max($w / $cols, $h / $rows);
  }


  // Crashes in and outside the home country get separate bins, as they have another color on the map
  private function makeBinsLatLonCount(array $crashes, float $cell, int $targetBins = 300, int $minBinCount = 3, string $homeCountry = 'UN'): array {
    while (true) {
      $bins = [];

      foreach ($crashes as $crash) {
        if ($crash['longitude'] === null || $crash['latitude'] === null) {
          continue;
        }

        $id  = (int)$crash['id'];
        $lon = (float)$crash['longitude'];
        $lat = (float)$crash['latitude'];

        $ix  = (int)floor($lon / $cell);
        $iy  = (int)floor($lat / $cell);
        $otherCountry = ($homeCountry !== 'UN') && ($crash['countryid'] !== $homeCountry);
        $key = $ix . ':' . $iy . ($otherCountry ? ':other' : '');

        if (!isset($bins[$key])) {
          $bins[$key] = [
            'count'  => 0,
            'otherCountry' => $otherCountry,
            'sumLon' => 0.0,
            'sumLat' => 0.0,
            'points' => [], // store up to ($minBinCount - 1) points for small bins
          ];
        }

        $bins[$key]['count']++;
        $bins[$key]['sumLon'] += $lon;
        $bins[$key]['sumLat'] += $lat;

        // Keep a few raw points so we can return them as individual crashes
        // when the bin is too small to be meaningful (e.g. count 1-2).
        $keep = max(0, $minBinCount - 1);
        if ($keep > 0 && count($bins[$key]['points']) < $keep) {
          $bins[$key]['points'][] = ['id' => $id, 'longitude' => $lon, 'latitude' => $lat];
        }
      }

      // Too many bins? Make cells larger and retry.
      if (count($bins) > $targetBins) {
        $cell *= 1.6;
        continue;
      }

      $outBins = [];
      $outCrashes = [];

      foreach ($bins as $bin) {
        $count = $bin['count'];

        // For small bins, return the original crash points (exact coords)
        if ($count > 0 && $count < $minBinCount) {
          foreach ($bin['points'] as $p) {
            $outCrashes[] = $p; // {id, longitude, latitude}
          }
          continue;
        }

        // Otherwise return an aggregate bin (centroid + count)
        if ($count > 0) {
          $outBins[] = [
            'latitude'  => $bin['sumLat'] / $count,
            'longitude' => $bin['sumLon'] / $count,
            'count'     => $count,
            'otherCountry' => $bin['otherCountry'],
          ];
        }
      }

      return [
        'bins'    => $outBins,
        'crashes' => $outCrashes,
        'cell'    => $cell, // optional debug
      ];
    }
  }



  private function fetchCrashMapAggregateBins($filter): array {

    [$SQLWhere, $params] = getCrashesWhere($filter);

    $sql = <<<SQL
SELECT 
  c.id,
  c.countryid,
  ST_X(c.location) AS longitude, 
  ST_Y(c.location) AS latitude
FROM crashes c
$SQLWhere
SQL;

    $rows = $this->database->fetchAll($sql, $params);

    $latMin = (float)$filter['area']['latMin'];
    $latMax = (float)$filter['area']['latMax'];
    $lonMin = (float)$filter['area']['lonMin'];
    $lonMax = (float)$filter['area']['lonMax'];

    $cell = $this->getBinCellSizeFromBbox($lonMin, $lonMax, $latMin, $latMax);

    $result = $this->makeBinsLatLonCount($rows, $cell, 200, 20, (string)($filter['homeCountry'] ?? 'UN'));

    return [
      'bins' => $result['bins'],
      'crashes' => $result['crashes'], // singleton crash markers (with id)
    ];
  }

  private function cleanArticleDBRow($article): array {
    $article['awaitingmoderation'] = $article['awaitingmoderation'] == 1;
    $article['hasalltext'] = ($article['hasalltext'] ?? 0) == 1;
    $article['createtime'] = datetimeDBToISO8601($article['createtime']);
    $article['publishedtime'] = isset($article['publishedtime']) ? datetimeDBToISO8601($article['publishedtime']) : null;
    $article['streamdatetime'] = datetimeDBToISO8601($article['streamdatetime']);
    // NOTE: Do not sanitize strings. We handle escaping in JavaScript

    return $article;
  }

  private function getArticleSelect(): string {
    return <<<SQL
SELECT
  ar.id,
  ar.userid,
  ar.awaitingmoderation,
  ar.crashid,
  ar.title,
  ar.text,
  IF(ar.alltext > '', 1, 0) AS hasalltext,
  ar.createtime,
  ar.publishedtime,
  ar.streamdatetime,
  ar.sitename,
  ar.url,
  ar.urlimage,
  ar.origin,
  ar.originname,
  CONCAT(u.firstname, ' ', u.lastname) AS user 
FROM articles ar
JOIN users u on u.id = ar.userid
SQL;
  }

  private function getStatisticsCrashPartners(array $filter): array {
    [$SQLWhere, $params] = getCrashesWhere($filter);

    $sqlCrashesWithDeath = <<<SQL
  SELECT
    c.id
  FROM crashpersons cp
  JOIN crashes c ON cp.crashid = c.id
  $SQLWhere
SQL;

    // Get all persons from crashes with dead
    $sql = <<<SQL
SELECT
  c.id AS crashid,
  c.unilateral,
  cp.id,
  transportationmode,
  health
FROM crashpersons cp
JOIN crashes c ON cp.crashid = c.id
WHERE
  c.id IN ($sqlCrashesWithDeath);
SQL;

    $crashVictims = [];
    $crashes = $this->database->fetchAllGroup($sql, $params);
    foreach ($crashes as $crashPersons) {
      $crashInjured = [];
      $crashTransportationModes = [];
      $unilateralCrash = false;

      // get crash dead persons
      foreach ($crashPersons as $person){
        $person['unilateral'] = $person['unilateral'] === 1;

        if ($person['unilateral'] === true) $unilateralCrash = true;

        if ($person['health'] === 3) $crashInjured[] = $person;
        else if (($filter['healthInjured'] === 1) && ($person['health'] === 2)) $crashInjured[] = $person;

        if (! in_array($person['transportationmode'], $crashTransportationModes)) $crashTransportationModes[] = $person['transportationmode'];
      }

      foreach ($crashInjured as $personInjured){
        if (! isset($crashVictims[$personInjured['transportationmode']])) $crashVictims[$personInjured['transportationmode']] = [];

        // Add the crash partner
        if ($unilateralCrash){
          // Unilateral transportationMode = -1
          if (! isset($crashVictims[$personInjured['transportationmode']][-1])) $crashVictims[$personInjured['transportationmode']][-1] = 0;
          $crashVictims[$personInjured['transportationmode']][-1] += 1;
        } else if (count($crashTransportationModes) === 1){
          if (! isset($crashVictims[$personInjured['transportationmode']][$personInjured['transportationmode']])) $crashVictims[$personInjured['transportationmode']][$personInjured['transportationmode']] = 0;
          $crashVictims[$personInjured['transportationmode']][$personInjured['transportationmode']] += 1;
        } else {
          foreach ($crashTransportationModes as $transportationMode){
            if ($transportationMode !== $personInjured['transportationmode']) {
              if (! isset($crashVictims[$personInjured['transportationmode']][$transportationMode])) $crashVictims[$personInjured['transportationmode']][$transportationMode] = 0;
              $crashVictims[$personInjured['transportationmode']][$transportationMode] += 1;
            }
          }
        }
      }
    }

    $crashVictims2Out = [];
    foreach ($crashVictims as $victimTransportationMode => $partners){
      arsort($partners);
      $partnersOut = [];
      foreach ($partners as $partnerTransportationMode => $victimCount){
        $partnersOut[] = ['transportationMode' => $partnerTransportationMode, 'victimCount' => $victimCount];
      }

      $crashVictims2Out[] = ['transportationMode' => $victimTransportationMode, 'crashPartners' => $partnersOut];
    }

    return ['crashVictims' => $crashVictims2Out];
  }

  private function getStatsTransportation(array $filter): array{
    $stats = [];
    $params = [];
    $SQLWhere = '';

    // Only do full-text search if the text has 3 characters or more
    if (isset($filter['text']) && strlen($filter['text']) > 2) {
      $sqlLocal = <<<SQL
EXISTS (SELECT 1 FROM articles ar 
  WHERE ar.crashid = cp.crashid
  AND MATCH(ar.title, ar.text) AGAINST (:search IN BOOLEAN MODE)
)
SQL;

      addSQLWhere($SQLWhere, $sqlLocal);
      $params[':search']  = $filter['text'];
    }

    if (! empty($filter['siteName'])) {
      $sqlLocal = <<<SQL
EXISTS (
  SELECT 1
  FROM articles ar
  WHERE ar.crashid = cp.crashid
    AND (LOWER(ar.sitename) LIKE :sitename))
SQL;
      addSQLWhere($SQLWhere, $sqlLocal);
      $params[':sitename'] = "%{$filter['siteName']}%";
    }

    addPeriodWhereSql($SQLWhere, $params, $filter);

    if ($filter['child'] === 1){
      addSQLWhere($SQLWhere, " cp.child=1 ");
    }

    if ($filter['country'] !== 'UN') {
      $sqlLocal = "EXISTS(SELECT 1 FROM crashes c WHERE c.id=cp.crashid AND c.countryid=:country)";
      addSQLWhere($SQLWhere, $sqlLocal);
      $params[':country'] = $filter['country'];
    }

    $sql = <<<SQL
SELECT
  transportationmode,
  sum(cp.underinfluence=1) AS underinfluence,
  sum(cp.hitrun=1)         AS hitrun,
  sum(cp.child=1)          AS child,
  sum(cp.health=3)         AS dead,
  sum(cp.health=2)         AS injured,
  sum(cp.health=1)         AS uninjured,
  sum(cp.health=0)         AS healthunknown,
  COUNT(*) AS total
FROM crashpersons cp
LEFT JOIN crashes c ON cp.crashid = c.id
  $SQLWhere
GROUP BY transportationmode
ORDER BY dead DESC, injured DESC
SQL;

    $stats['total'] = $this->database->fetchAll($sql, $params);

    return $stats;
  }

  /**
   * @throws Exception
   */
  private function getStatsMediaHumanization(): array {

    $filter = [
      "questionnaireId" => 7,
      "healthDead" => 0,
      "child" => 0,
      "noUnilateral" =>  1,
      "year" => "",
      "period" => "custom",
      "dateFrom" => "2022-01-01",
      "dateTo" => "",
      "country" => "NL",
      "persons" => [],
      "minArticles" => 5,
      "public" => 1,
    ];

    $group = 'month';

    require_once '../general/Cache.php';
    $cacheResponse = null;
    $cacheResponse = Cache::get('getStatsMediaHumanization', 600);

    if ($cacheResponse === null) {
      require_once '../research/Research.php';
      $response = Research::loadQuestionnaireResults($filter, $group, []);

      Cache::set('getStatsMediaHumanization', json_encode($response));
    } else {
      $response = json_decode($cacheResponse, true);
    }

    return $response;
  }

  /**
   * The number of children killed and injured per year, per transportation mode and per counterparty.
   * Counts the same crashes as the list on the page (see loadCrashes).
   */
  private function getStatisticsChildVictims(array $filter): array {
    $SQLWhere = '';
    $params = [];

    addSQLWhere($SQLWhere, 'cp.child=1 AND cp.health IN (2, 3)');

    $country = $filter['country'] ?? 'UN';
    if ($country !== 'UN') {
      addSQLWhere($SQLWhere, 'c.countryid=:country');
      $params[':country'] = $country;
    }

    if (! $this->user->isModerator()) {
      addSQLWhere($SQLWhere, '(c.awaitingmoderation=0 OR c.userid=:useridModeration)');
      $params[':useridModeration'] = $this->user->id;
    }

    $sql = <<<SQL
SELECT
  YEAR(c.date)      AS year,
  SUM(cp.health=3)  AS dead,
  SUM(cp.health=2)  AS injured
FROM crashpersons cp
JOIN crashes c ON cp.crashid = c.id
$SQLWhere
GROUP BY YEAR(c.date);
SQL;

    $years = $this->database->fetchAll($sql, $params);

    // Every child, with the transportation modes of all people in the crash
    $sql = <<<SQL
SELECT
  cp.transportationmode,
  cp.health,
  c.unilateral,
  (SELECT COUNT(*) FROM crashpersons cp2 WHERE cp2.crashid = c.id) AS personcount,
  (SELECT GROUP_CONCAT(DISTINCT cp3.transportationmode) FROM crashpersons cp3 WHERE cp3.crashid = c.id) AS crashmodes
FROM crashpersons cp
JOIN crashes c ON cp.crashid = c.id
$SQLWhere;
SQL;

    $modes = [];
    $partners = [];
    foreach ($this->database->fetchAll($sql, $params) as $child) {
      $childMode = (int)$child['transportationmode'];
      $health = (int)$child['health'] === 3? 'dead' : 'injured';

      $modes[$childMode] ??= ['transportationmode' => $childMode, 'dead' => 0, 'injured' => 0];
      $modes[$childMode][$health]++;

      // Same rules as getStatisticsCrashPartners. A child with two counterparties counts for both.
      if ((int)$child['unilateral'] === 1) continue;

      $crashModes = array_map('intval', explode(',', $child['crashmodes']));
      if (count($crashModes) > 1) $partnerModes = array_diff($crashModes, [$childMode]);
      else $partnerModes = (int)$child['personcount'] > 1? $crashModes : [];

      foreach ($partnerModes as $partnerMode) {
        $partners[$partnerMode] ??= ['transportationmode' => $partnerMode, 'dead' => 0, 'injured' => 0];
        $partners[$partnerMode][$health]++;
      }
    }

    return [
      'years' => $years,
      'transportation' => array_values($modes),
      'partners' => array_values($partners),
    ];
  }

  private function getStatisticsGeneral(array $filter): array {

    $stats = [];

    [$SQLWhere, $params] = getCrashesWhere($filter);

    $sql = "SELECT COUNT(*) AS count FROM crashes c $SQLWhere";
    $stats['crashes'] = $this->database->fetchSingleValue($sql, $params);

    $sql = "SELECT COUNT(*) AS count FROM articles LEFT JOIN crashes c ON articles.crashid = c.id $SQLWhere";
    $stats['articles'] = $this->database->fetchSingleValue($sql, $params);

    $SQLWhereDead = $SQLWhere;
    addSQLWhere($SQLWhereDead, 'cp.health=3');
    $sql = "SELECT COUNT(*) FROM crashes c JOIN crashpersons cp ON c.id = cp.crashid $SQLWhereDead";
    $stats['dead'] = $this->database->fetchSingleValue($sql, $params);

    $SQLWhereInjured = $SQLWhere;
    addSQLWhere($SQLWhereInjured, 'cp.health=2');
    $sql = "SELECT COUNT(*) FROM crashes c JOIN crashpersons cp ON c.id = cp.crashid $SQLWhereInjured";
    $stats['injured'] = $this->database->fetchSingleValue($sql, $params);

    $SQLWhereChildDead = $SQLWhereDead;
    addSQLWhere($SQLWhereChildDead, 'cp.child=1');
    $sql = "SELECT COUNT(*) FROM crashes c JOIN crashpersons cp ON c.id = cp.crashid $SQLWhereChildDead";
    $stats['childDead'] = $this->database->fetchSingleValue($sql, $params);

    $SQLWhereChildInjured = $SQLWhereInjured;
    addSQLWhere($SQLWhereChildInjured, 'cp.child=1');
    $sql = "SELECT COUNT(*) FROM crashes c JOIN crashpersons cp ON c.id = cp.crashid $SQLWhereChildInjured";
    $stats['childInjured'] = $this->database->fetchSingleValue($sql, $params);

    // Per month, the front end makes years of it. Crashes without a valid date are left out.
    $SQLWhereDate = $SQLWhere;
    addSQLWhere($SQLWhereDate, "c.date >= '1900-01-01'");
    $sql = "SELECT DATE_FORMAT(c.date, '%Y-%m') AS month, COUNT(*) AS crashes FROM crashes c $SQLWhereDate GROUP BY month";
    $crashesPerMonth = $this->database->fetchAll($sql, $params);

    $SQLWhereDeadDate = $SQLWhereDead;
    addSQLWhere($SQLWhereDeadDate, "c.date >= '1900-01-01'");
    $sql = "SELECT DATE_FORMAT(c.date, '%Y-%m') AS month, COUNT(*) AS dead FROM crashes c JOIN crashpersons cp ON c.id = cp.crashid $SQLWhereDeadDate GROUP BY month";
    $deadPerMonth = $this->database->fetchAll($sql, $params);

    $timeline = [];
    foreach ($crashesPerMonth as $row) $timeline[$row['month']] = ['month' => $row['month'], 'crashes' => (int)$row['crashes'], 'dead' => 0];
    foreach ($deadPerMonth as $row) {
      if (isset($timeline[$row['month']])) $timeline[$row['month']]['dead'] = (int)$row['dead'];
    }
    ksort($timeline);
    $stats['timeline'] = array_values($timeline);

    $sql = <<<SQL
SELECT cp.transportationmode, SUM(cp.health=3) AS dead, SUM(cp.health=2) AS injured
FROM crashes c JOIN crashpersons cp ON c.id = cp.crashid $SQLWhere
GROUP BY cp.transportationmode
HAVING dead > 0 OR injured > 0
SQL;
    $stats['transportation'] = $this->database->fetchAll($sql, $params);

    $SQLWhereCountry = $SQLWhere;
    addSQLWhere($SQLWhereCountry, "c.countryid IS NOT NULL AND c.countryid <> 'UN'");
    $sql = <<<SQL
SELECT c.countryid AS id, co.name AS name, COUNT(*) AS count
FROM crashes c LEFT JOIN countries co ON co.id = c.countryid $SQLWhereCountry
GROUP BY c.countryid, co.name
ORDER BY count DESC
LIMIT 10
SQL;
    $stats['topCountries'] = $this->database->fetchAll($sql, $params);

    $SQLWhereMedia = $SQLWhere;
    addSQLWhere($SQLWhereMedia, "a.sitename <> ''");
    $sql = <<<SQL
SELECT a.sitename AS name, COUNT(*) AS count
FROM articles a JOIN crashes c ON a.crashid = c.id $SQLWhereMedia
GROUP BY a.sitename
ORDER BY count DESC
LIMIT 10
SQL;
    $stats['topMedia'] = $this->database->fetchAll($sql, $params);

    return $stats;
  }

  private function urlExists(string $url): array | false {
    $sql = "SELECT id, crashid FROM articles WHERE url=:url LIMIT 1;";
    $params = [':url' => $url];
    $dbResults = $this->database->fetchAll($sql, $params);
    foreach ($dbResults as $found) {
      return [
        'articleId' => $found['id'],
        'crashId'   => $found['crashid'],
      ];
    }
    return false;
  }

  private function setCrashStreamTop(int $crashId, int $userId, StreamTopType $streamTopType): void {
    $sql = <<<SQL
  UPDATE crashes SET
    streamdatetime  = current_timestamp,
    streamtoptype   = :streamTopType, 
    streamtopuserid = :userid
  WHERE id=:id;
SQL;
    $params = [
      ':id' => $crashId,
      ':streamTopType' => $streamTopType->value,
      ':userid' => $userId,
    ];
    $this->database->execute($sql, $params);
  }

}
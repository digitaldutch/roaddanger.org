<?php

require_once '../general/AjaxHandler.php';

class ModeratorHandler extends AjaxHandler {

  public function handleRequest(): void {
    try {

      if (! $this->user->isModerator()) {
        throw new \Exception('Moderators only');
      }

      $response = match($this->command) {
        'loadTranslations' => $this->loadTranslations(),
        'saveTranslations' => $this->saveTranslations(),
        default => throw new \Exception('Invalid command'),
      };

      $this->respondWithSucces($response);

    } catch (Exception $e) {
      $this->respondWithError(publicErrorMessage($e));
    }
  }

  private function loadTranslations(): array {
    $sql = "SELECT translations FROM languages WHERE id='en'";
    $translationsEnglish = json_decode($this->database->fetchSingleValue($sql), true);

    // Sort on key alphabetically
    ksort($translationsEnglish);

    $this->user->getTranslations();

    return [
      'translationsEnglish' => $translationsEnglish,
    ];
  }

  private function saveTranslations(): array {
    $sql = "SELECT translations FROM languages WHERE id=:id";
    $englishTranslations = json_decode($this->database->fetchSingleValue($sql, [':id' => 'en']), true);
    $params = [':id' => $this->input['language']];
    $translations = json_decode($this->database->fetchSingleValue($sql, $params) ?: '{}', true);

    foreach ($this->input['newTranslations'] as $new) {
      User::checkTranslation($new['id'] ?? null, $new['translation'] ?? null);
      // New ids are added by administrators (saveNewTranslation)
      if (! isset($englishTranslations[$new['id']])) throw new \Exception('Unknown translation id: ' . $new['id']);

      // Only lowercase keys are allowed. The first character becomes uppercase if the key is the first character uppercase.
      $translations[$new['id']] = $new['translation'];
    }

    $sql = "UPDATE languages SET translations =:translations WHERE id=:id";
    $params = [':translations' => json_encode($translations), ':id' => $this->input['language']];

    $this->database->execute($sql, $params);

    return [];

  }

}
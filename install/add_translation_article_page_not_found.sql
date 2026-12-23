-- The warning in the article window when the link leads to the home page or an error page (js/main.js), in all five languages.
-- For a website that already exists: run this once. Running it again changes nothing.
-- This file is UTF-8: do not run it in a Windows console with the mysql client (see add_translation_statistics_general.sql).

UPDATE languages SET translations = JSON_SET(translations, '$.article_page_not_found', 'Der Artikel wurde nicht gefunden: Der Link führt zur Startseite oder zu einer Fehlerseite.') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.article_page_not_found', 'The article was not found: the link leads to the home page or to an error page.') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.article_page_not_found', 'No se ha encontrado el artículo: el enlace lleva a la página de inicio o a una página de error.') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.article_page_not_found', 'L’article est introuvable : le lien mène à la page d’accueil ou à une page d’erreur.') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.article_page_not_found', 'Het artikel is niet gevonden: de link gaat naar de homepage of naar een foutpagina.') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.article_fields_not_changed', 'Die Felder wurden nicht geändert.') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.article_fields_not_changed', 'The fields were not changed.') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.article_fields_not_changed', 'Los campos no se han modificado.') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.article_fields_not_changed', 'Les champs n’ont pas été modifiés.') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.article_fields_not_changed', 'De velden zijn niet gewijzigd.') WHERE id = 'nl';

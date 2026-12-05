-- The error text "No article ID found" (js/main.js), in all five languages.
-- For a website that already exists: run this once. Running it again changes nothing.
-- This file is UTF-8: do not run it in a Windows console with the mysql client (see add_translation_statistics_general.sql).

UPDATE languages SET translations = JSON_SET(translations, '$.no_article_id_found', 'Keine Artikel-ID gefunden')         WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.no_article_id_found', 'No article ID found')                WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.no_article_id_found', 'No se encontró el ID del artículo')  WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.no_article_id_found', 'ID de l''article introuvable')       WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.no_article_id_found', 'Geen artikel-ID gevonden')           WHERE id = 'nl';

-- The texts of the page Statistics - General (cards, graph per year or month, transportation modes) in all five languages.
-- For a website that already exists: run this once. Running it again changes nothing.
-- init_data.sql does not have these keys yet: on a new website run this file after the installation.
-- Translations are stored in lower case in languages.translations.

UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Jahr')   WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Year')   WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Año')    WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Année')  WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Jaar')   WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_month', 'Monat') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_month', 'Month') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_month', 'Mes')   WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_month', 'Mois')  WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_month', 'Maand') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_dead', 'Kinder (tot)')        WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_dead', 'Children (dead)')     WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_dead', 'Niños (muertos)')     WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_dead', 'Enfants (morts)')     WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_dead', 'Kinderen (overleden)') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_articles_per_crash', 'Artikel pro Unfall')     WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_articles_per_crash', 'Articles per crash')     WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_articles_per_crash', 'Artículos por accidente') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_articles_per_crash', 'Articles par accident')  WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_articles_per_crash', 'Artikelen per ongeval')  WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_countries', 'Top 10 Länder')        WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_countries', 'Top 10 countries')     WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_countries', 'Top 10 países')        WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_countries', 'Top 10 pays')          WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_countries', 'Top 10 landen')        WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_cities', 'Top 10 Städte')           WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_cities', 'Top 10 cities')           WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_cities', 'Top 10 ciudades')         WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_cities', 'Top 10 villes')           WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_cities', 'Top 10 steden')           WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 Medien')            WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 media')             WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 medios')            WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 médias')            WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 media')             WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_cities_note', 'Nur Unfälle mit einer Ortsbeschreibung ({n})')    WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_cities_note', 'Only crashes with a place description ({n})')    WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_cities_note', 'Solo accidentes con descripción del lugar ({n})') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_cities_note', 'Uniquement les accidents avec une description du lieu ({n})') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_cities_note', 'Alleen ongevallen met een plaatsbeschrijving ({n})') WHERE id = 'nl';

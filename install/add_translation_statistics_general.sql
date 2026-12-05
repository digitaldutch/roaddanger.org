-- The texts of the page Statistics - General (cards, graph per year or month, transportation modes, top 10 countries and media) in all five languages.
-- For a website that already exists: run this once. Running it again changes nothing.
-- init_data.sql does not have these keys yet: on a new website run this file after the installation.
-- Translations are stored in lower case in languages.translations.
-- This file is UTF-8. Do not run it in a Windows console with the mysql client (code page 437 turns n with a tilde into
-- garbage characters): use a database tool, or mysql --default-character-set=utf8mb4 from a UTF-8 terminal.

UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Jahr')   WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Year')   WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'Año')    WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_year', 'An')     WHERE id = 'fr';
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

UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 Medien')            WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 media')             WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 medios')            WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 médias')            WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_top_media', 'Top 10 media')             WHERE id = 'nl';

-- The range buttons of the timeline (Auto, 1 Year ... 10 Year, All). 'all' is a general key.
UPDATE languages SET translations = JSON_SET(translations, '$.all', 'Alle')   WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.all', 'All')    WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.all', 'Todo')   WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.all', 'Tout')   WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.all', 'Alles')  WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_auto', 'Automatisch')  WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_auto', 'Auto')         WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_auto', 'Automático')   WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_auto', 'Automatique')  WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_auto', 'Automatisch')  WHERE id = 'nl';

-- The plural of stats_year, for the range buttons (2 Years, 5 Years, 10 Years).
UPDATE languages SET translations = JSON_SET(translations, '$.stats_years', 'Jahre')  WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_years', 'Years')  WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_years', 'Años')   WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_years', 'Ans')    WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_years', 'Jaar')   WHERE id = 'nl';

-- "dead" and "injured" after a number (tooltips of the bars): the plural, not the adjective of one person.
UPDATE languages SET translations = JSON_SET(translations, '$.stats_dead', 'Tote')     WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_dead', 'dead')     WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_dead', 'muertos')  WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_dead', 'morts')    WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_dead', 'doden')    WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_injured', 'Verletzte') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_injured', 'injured')   WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_injured', 'heridos')   WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_injured', 'blessés')   WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_injured', 'gewonden')  WHERE id = 'nl';

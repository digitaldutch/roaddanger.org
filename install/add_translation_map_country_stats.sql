-- The tooltip of the bar with totals above the map (keys Map_country_stats_info and Map_other_countries_info) in all five languages.
-- For a website that already exists: run this once. Running it again changes nothing.
-- init_data.sql does not have these keys yet: on a new website run this file after the installation.
-- Translations are stored in lower case in languages.translations.

UPDATE languages SET translations = JSON_SET(translations, '$.map_country_stats_info', 'Unfälle auf dieser Website, aus Nachrichten. Das sind nicht die offiziellen Zahlen.') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.map_country_stats_info', 'Crashes on this website, from news reports. These are not the official figures.') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.map_country_stats_info', 'Choques en este sitio web, de noticias. No son las cifras oficiales.') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.map_country_stats_info', 'Crashs sur ce site, issus d\'articles de presse. Ce ne sont pas les chiffres officiels.') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.map_country_stats_info', 'Ongevallen op deze website, uit nieuwsberichten. Dit zijn niet de officiële cijfers.') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.map_other_countries_info', 'Unfälle in anderen Ländern haben auf der Karte eine hellere Farbe.') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.map_other_countries_info', 'Crashes in other countries have a softer color on the map.') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.map_other_countries_info', 'Los choques en otros países tienen un color más suave en el mapa.') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.map_other_countries_info', 'Les crashs dans d\'autres pays ont une couleur plus claire sur la carte.') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.map_other_countries_info', 'Ongevallen in andere landen hebben op de kaart een lichtere tint.') WHERE id = 'nl';

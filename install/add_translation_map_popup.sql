-- The tooltip and popup of a crash on the map (keys Open_crash, Map_crashes_same_place and Map_click_to_zoom) in all five languages.
-- For a website that already exists: run this once. Running it again changes nothing.
-- init_data.sql does not have these keys yet: on a new website run this file after the installation.
-- Translations are stored in lower case in languages.translations. {n} is replaced by a number.

UPDATE languages SET translations = JSON_SET(translations, '$.open_crash', 'unfall öffnen', '$.map_crashes_same_place', '{n} Unfälle an diesem Ort', '$.map_click_to_zoom', '{n} Unfälle. Klicken zum Vergrößern.') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.open_crash', 'open crash', '$.map_crashes_same_place', '{n} crashes at this place', '$.map_click_to_zoom', '{n} crashes. Click to zoom in.') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.open_crash', 'abrir choque', '$.map_crashes_same_place', '{n} choques en este lugar', '$.map_click_to_zoom', '{n} choques. Haz clic para acercar.') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.open_crash', 'ouvrir le crash', '$.map_crashes_same_place', '{n} crashs à cet endroit', '$.map_click_to_zoom', '{n} crashs. Cliquez pour zoomer.') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.open_crash', 'open ongeval', '$.map_crashes_same_place', '{n} ongevallen op deze plek', '$.map_click_to_zoom', '{n} ongevallen. Klik om in te zoomen.') WHERE id = 'nl';

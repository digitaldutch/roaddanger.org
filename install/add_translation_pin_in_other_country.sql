-- The question when the pin of a crash is in another country than the country of the crash (keys Pin_in_other_country and
-- Save_anyway) in all five languages. {pin} and {country} are replaced by the names of the countries.
-- For a website that already exists: run this once. Running it again changes nothing.
-- init_data.sql does not have these keys yet: on a new website run this file after the installation.
-- Translations are stored in lower case in languages.translations.

UPDATE languages SET translations = JSON_SET(translations, '$.pin_in_other_country', 'Die Markierung liegt in {pin}, aber das Land des Unfalls ist {country}. Ändern Sie die Markierung oder das Land, oder speichern Sie trotzdem.') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.pin_in_other_country', 'The pin is in {pin}, but the country of the crash is {country}. Change the pin or the country, or save anyway.') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.pin_in_other_country', 'El marcador está en {pin}, pero el país del choque es {country}. Cambie el marcador o el país, o guarde de todos modos.') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.pin_in_other_country', 'Le marqueur est en {pin}, mais le pays du crash est {country}. Changez le marqueur ou le pays, ou enregistrez quand même.') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.pin_in_other_country', 'De speld staat in {pin}, maar het land van het ongeval is {country}. Pas de speld of het land aan, of sla toch op.') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.save_anyway', 'Trotzdem speichern')       WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.save_anyway', 'Save anyway')              WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.save_anyway', 'Guardar de todos modos')   WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.save_anyway', 'Enregistrer quand même')   WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.save_anyway', 'Toch opslaan')             WHERE id = 'nl';

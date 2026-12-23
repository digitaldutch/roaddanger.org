-- The introduction text of the page with child victims: it also shows injured children, and there are now totals on the page.
-- The Dutch and German texts were empty, the Spanish and French texts are new (v951). The links to /aboutthissite (an old address) become /about/, also on the counterparty page.
-- For a website that already exists: run this once. Running it again changes nothing.

INSERT INTO longtexts (id, language_id, content) VALUES
('child_victims_info', 'de', 'Kinder, die bei Verkehrsunfällen getötet oder verletzt wurden. Wir zählen nur Unfälle aus Nachrichtenartikeln, die auf dieser Website hinzugefügt wurden. Es sind keine amtlichen Zahlen. [Wie können Sie helfen?](/about/)'),
('child_victims_info', 'en', 'Children who were killed or injured in traffic crashes. We only count crashes from news articles that were added to this website. These are not official figures. [How can you help?](/about/)'),
('child_victims_info', 'es', 'Niños que murieron o resultaron heridos en choques de tráfico. Solo contamos los choques de artículos de prensa que se han añadido a este sitio web. No son cifras oficiales. [¿Cómo puedes ayudar?](/about/)'),
('child_victims_info', 'fr', 'Enfants tués ou blessés dans des crashs de la route. Nous comptons uniquement les crashs issus d’articles de presse ajoutés à ce site. Ce ne sont pas des chiffres officiels. [Comment pouvez-vous aider ?](/about/)'),
('child_victims_info', 'nl', 'Kinderen die zijn omgekomen of gewond geraakt bij verkeersongevallen. We tellen alleen ongevallen uit nieuwsberichten die op deze website zijn toegevoegd. Het zijn geen officiële cijfers. [Hoe kun je helpen?](/about/)')
ON DUPLICATE KEY UPDATE content = VALUES(content);

UPDATE longtexts SET content = REPLACE(content, '](/aboutthissite)', '](/about/)')
WHERE id = 'counter_party_info' AND content LIKE '%](/aboutthissite)%';

-- Texts of the same page and of the general statistics page (v952). Run this before uploading v952: the first three are new.

UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_injured', 'Kinder (verletzt)') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_injured', 'Children (injured)') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_injured', 'Niños (heridos)') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_injured', 'Enfants (blessés)') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_children_injured', 'Kinderen (gewond)') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_dead', 'Menschen (tot)') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_dead', 'Humans (dead)') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_dead', 'Personas (muertas)') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_dead', 'Humains (morts)') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_dead', 'Mensen (overleden)') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_injured', 'Menschen (verletzt)') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_injured', 'Humans (injured)') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_injured', 'Personas (heridas)') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_injured', 'Humains (blessés)') WHERE id = 'fr';
UPDATE languages SET translations = JSON_SET(translations, '$.stats_humans_injured', 'Mensen (gewond)') WHERE id = 'nl';

UPDATE languages SET translations = JSON_SET(translations, '$.child_victims', 'verunglückte Kinder') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.child_victims', 'niños víctimas') WHERE id = 'es';

UPDATE languages SET translations = JSON_SET(translations, '$.scooter', 'trottinette (électrique)') WHERE id = 'fr';

UPDATE languages SET translations = JSON_SET(translations, '$.moped_car', 'microcoche') WHERE id = 'es';

UPDATE languages SET translations = JSON_SET(translations, '$.counterparty', 'Gegenpartei') WHERE id = 'de';

UPDATE languages SET translations = JSON_SET(translations, '$.delivery_van', 'Lieferwagen') WHERE id = 'de';

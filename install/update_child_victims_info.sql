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

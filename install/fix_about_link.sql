-- The introduction text (English and Dutch) linked to the about page on the old address nl.roaddanger.org.
-- That address now also switches the visitor to the Netherlands, so the link becomes /about/.
-- For a website that already exists: run this once. Running it again changes nothing.

UPDATE longtexts SET content = REPLACE(content, '](https://nl.roaddanger.org/about/)', '](/about/)')
WHERE id = 'website_info' AND content LIKE '%](https://nl.roaddanger.org/about/)%';

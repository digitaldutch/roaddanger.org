-- The AI also gives the town of the crash (crashes.city), in the same answer as the place.
-- Adds the property "city" to the answer format of two prompts: article_analyst (Add article: extract crash data) and
-- article_location (the script install/backfill_locations.php). It is the last property, so the AI writes it after
-- the address. The system and user prompts stay as they are.
-- For a website that already has the prompts: run this once. Running it again changes nothing.
-- Needs the column crashes.city (install/add_column_crashes_city.sql). Make a copy of the table ai_prompts first.

-- The answer format of article_analyst is already 4,907 of 5,000 characters: the column becomes text (varchar(10000) is too much for the row).
ALTER TABLE ai_prompts MODIFY response_format text NULL;

UPDATE ai_prompts SET response_format = REPLACE(response_format,
  '(two uppercase letters)"}},"required":["description","geocoder_prompt","coordinates","country_code"]',
  '(two uppercase letters)"},"city":{"type":"string","description":"The town or village where the crash happened: the place that the street or road belongs to, not a district, a region or the country. Use the spelling of local road signs and maps (for example Den Haag, Wien, Praha). Only the name, no other words. An empty text if the article gives no place."}},"required":["description","geocoder_prompt","coordinates","country_code","city"]')
WHERE `function` = 'article_analyst' AND response_format NOT LIKE '%"city"%';

UPDATE ai_prompts SET response_format = REPLACE(response_format,
  '"additionalProperties":false}},"required":["description","geocoder_prompt","country_code","coordinates"]',
  '"additionalProperties":false},"city":{"type":"string","description":"The town or village where the crash happened: the place that the street or road belongs to, not a district, a region or the country. Use the spelling of local road signs and maps (for example Den Haag, Wien, Praha). Only the name, no other words. An empty text if the article gives no place."}},"required":["description","geocoder_prompt","country_code","coordinates","city"]')
WHERE `function` = 'article_location' AND response_format NOT LIKE '%"city"%';

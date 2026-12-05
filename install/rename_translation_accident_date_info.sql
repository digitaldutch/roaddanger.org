-- Renames the translation key accident_date_info to crash_date_info (the website says crash, not accident).
-- For a website that already exists: run step 1, upload the version that asks for Crash_date_info, then run step 2.
-- Running a step again changes nothing.

-- Step 1: add the new key with the same text. The old code keeps working.
UPDATE languages SET translations = JSON_SET(translations, '$.crash_date_info', JSON_UNQUOTE(JSON_EXTRACT(translations, '$.accident_date_info')))
WHERE JSON_CONTAINS_PATH(translations, 'one', '$.accident_date_info');

-- Step 2: remove the old key, after the new code is uploaded.
-- UPDATE languages SET translations = JSON_REMOVE(translations, '$.accident_date_info');

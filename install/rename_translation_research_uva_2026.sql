-- Renames the menu text research_uva_2026 to year_overview, with a shorter text.
-- For a website that already exists: run step 1, upload the version that asks for Year_overview, then run step 2.
-- Running a step again changes nothing.

-- Step 1: add the new key. The old code keeps working.
UPDATE languages SET translations = JSON_SET(translations, '$.year_overview', 'year overview') WHERE id = 'en';
UPDATE languages SET translations = JSON_SET(translations, '$.year_overview', 'jaaroverzicht') WHERE id = 'nl';
UPDATE languages SET translations = JSON_SET(translations, '$.year_overview', 'Jahresübersicht') WHERE id = 'de';
UPDATE languages SET translations = JSON_SET(translations, '$.year_overview', 'resumen anual') WHERE id = 'es';
UPDATE languages SET translations = JSON_SET(translations, '$.year_overview', 'bilan annuel') WHERE id = 'fr';

-- Step 2: remove the old key, after the new code is uploaded.
-- UPDATE languages SET translations = JSON_REMOVE(translations, '$.research_uva_2026');

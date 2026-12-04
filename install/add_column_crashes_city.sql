-- The town or city of a crash, found from the coordinates by install/backfill_cities.php. Used by Statistics - General.
-- Run this once on an existing website BEFORE you upload the new code: the statistics page asks for this column.
-- NULL: not looked up yet. Empty text: the geocoder found no town.
-- The table is rebuilt (a few seconds). Old rows have the date 0000-00-00, which the rebuild refuses in strict mode,
-- so strict mode is switched off for this session only.
SET SESSION sql_mode = '';
ALTER TABLE crashes ADD COLUMN city varchar(100) NULL;

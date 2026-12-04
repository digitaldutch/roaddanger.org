-- Adds the name of an AI prompt (shown in the AI prompt builder). Run once on a website that already has the table.
-- A prompt without a title shows the name of its website function, or "Untitled".

ALTER TABLE ai_prompts
  ADD COLUMN title varchar(80) NULL COMMENT 'Name in the AI prompt builder. Empty: the name of the website function' AFTER article_id;

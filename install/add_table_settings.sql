-- Adds the table settings: choices of the administrators for the whole website, for example the questionnaire of the
-- year overview. Run once on an existing website, before uploading the version that uses it.

create table settings
(
  name  varchar(50) not null
    primary key,
  value text        null
) comment 'choices of the administrators for the whole website';

-- The year overview follows the UvA paper. Without this row it uses questionnaire 7.
insert into settings (name, value)
select 'year_overview_questionnaire_id', id
from questionnaires
where title like '%UvA paper%' and type = 1 and public = 1
order by id
limit 1;

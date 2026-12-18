-- AI tasks in batches, with task types (questionnaire, crash_analysis). Run once on a website that already has the table
-- ai_tasks, before uploading the version that uses it. The old tasks get one batch per questionnaire and day.

create table ai_batches
(
  id               int auto_increment
    primary key,
  task_type        varchar(20)                            not null comment 'questionnaire or crash_analysis',
  questionnaire_id int                                    null,
  model_id         varchar(100)                           null comment 'empty: the model of the prompt',
  selection        varchar(20)                            null comment 'crash_analysis: no_persons, no_place or all',
  fill_crashes     tinyint(1)  default 0                  not null comment 'crash_analysis: add persons or a place to crashes that have none',
  filter           text                                   null comment 'json: the filter used to select the articles',
  status           varchar(10) default 'active'           not null comment 'active or paused',
  userid           int                                    null,
  created_at       timestamp   default current_timestamp() not null,
  constraint ai_batches_questionnaires_id_fk
    foreign key (questionnaire_id) references questionnaires (id)
      on update cascade on delete cascade,
  constraint ai_batches_users_id_fk
    foreign key (userid) references users (id)
      on update cascade on delete set null
);

alter table ai_tasks
  add column batch_id   int                                 null after id,
  add column task_type  varchar(20) default 'questionnaire' not null comment 'questionnaire or crash_analysis' after batch_id,
  add column crash_id   int                                 null after article_id,
  add column attempts   smallint    default 0               not null,
  add column cost       decimal(10, 6)                      null comment 'dollars',
  add column tokens_in  int                                 null,
  add column tokens_out int                                 null,
  add column seconds    decimal(6, 1)                       null,
  add column result     text                                null comment 'json: what the AI found and what was changed',
  add constraint ai_tasks_ai_batches_id_fk
    foreign key (batch_id) references ai_batches (id)
      on update cascade on delete cascade,
  add constraint ai_tasks_crashes_id_fk
    foreign key (crash_id) references crashes (id)
      on update cascade on delete cascade;

create index ai_tasks__index_batch_status
  on ai_tasks (batch_id, task_status);

-- The old tasks: one batch per questionnaire and day. processed_at changes on every update: keep it.
insert into ai_batches (task_type, questionnaire_id, created_at)
select 'questionnaire', questionnaire_id, min(created_at)
from ai_tasks
group by questionnaire_id, date(created_at)
order by min(created_at);

update ai_tasks t
join ai_batches b on b.questionnaire_id <=> t.questionnaire_id and date(b.created_at) = date(t.created_at)
set t.batch_id = b.id, t.processed_at = t.processed_at
where t.batch_id is null;

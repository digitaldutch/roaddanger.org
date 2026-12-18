-- Adds the table answers_log: every answer to a question ever given, by a person or an AI. The table answers keeps
-- one answer per article and question; an answer that is overwritten there stays in the log.
-- Run once on a website that already has the table answers, before uploading the version that uses it.

create table answers_log
(
  id               int auto_increment
    primary key,
  articleid        int                                   not null,
  questionid       int                                   not null,
  answer           tinyint(1)                            null,
  explanation      varchar(200)                          null,
  answered_by_type smallint                              not null comment '1: human; 2: AI',
  userid           int                                   null comment 'the person who answered',
  ai_info          varchar(100)                          null comment 'the AI model',
  source           varchar(20)                           not null comment 'form, ai, import or initial (copied from answers when the log was made)',
  answered_at      timestamp default current_timestamp() not null,
  constraint answers_log_articles_id_fk
    foreign key (articleid) references articles (id)
      on update cascade on delete cascade,
  constraint answers_log_questions_id_fk
    foreign key (questionid) references questions (id)
      on update cascade on delete cascade,
  constraint answers_log_users_id_fk
    foreign key (userid) references users (id)
      on update cascade on delete set null
) comment 'every answer ever given, also the ones that were overwritten in answers';

create index answers_log__index_article_question
  on answers_log (articleid, questionid);

-- The answers of today are the start of the log. Who answered is not known for them.
insert into answers_log (articleid, questionid, answer, explanation, answered_by_type, ai_info, source, answered_at)
select articleid, questionid, answer, explanation, coalesce(answered_by_type, 1), ai_info, 'initial',
  coalesce(answered_at, current_timestamp())
from answers
order by answered_at, articleid, questionid;

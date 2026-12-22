-- Requires MySQL/MariaDB with full-text search support.

create table ai_models
(
  id                 varchar(50)                       not null
    primary key,
  name               varchar(100)                      not null,
  description        varchar(1000)                     null,
  context_length     int                               not null,
  created            date                              not null,
  cost_input         decimal(10, 8) default 0.00000000 not null,
  cost_output        decimal(10, 8) default 0.00000000 not null,
  structured_outputs tinyint(1)                        null,
  constraint name
    unique (name)
);

create table countries
(
  id                char(2)     not null
    primary key,
  name              varchar(50) null,
  options           text        null,
  defaultlanguageid char(2)     null
);

create table languages
(
  id           char(2)     not null
    primary key,
  name         varchar(50) null,
  translations mediumtext  null
);

create table logins
(
  id        int auto_increment
    primary key,
  userid    int         null,
  tokenhash varchar(255) null,
  lastlogin timestamp   null
);

create table logs
(
  id        int auto_increment
    primary key,
  userid    int                                   null,
  timestamp timestamp default current_timestamp() null,
  level     tinyint                               null,
  ip        varchar(45)                           null,
  info      varchar(1000)                         not null
);

create table longtexts
(
  id          char(100)            not null,
  language_id char(2) default 'en' not null,
  content     text                 null,
  primary key (id, language_id)
);

create table settings
(
  name  varchar(50) not null
    primary key,
  value text        null
) comment 'choices of the administrators for the whole website';

create table questionnaires
(
  id                 int auto_increment
    primary key,
  active             smallint   default 0 null comment 'Users are asked to answer questions',
  type               smallint   default 0 null comment '0: standard
1: Bechdel test',
  country_id         char(2)              null,
  title              varchar(100)         null,
  public             tinyint(1) default 0 null comment 'Results are publicly available',
  exclude_unilateral tinyint(1) default 0 null
);

create table questions
(
  id             int auto_increment
    primary key,
  text           varchar(200)         null,
  active         tinyint(1) default 0 null,
  question_order smallint             null,
  explanation    varchar(1000)        null
);

create table questionnaire_questions
(
  questionnaire_id int      not null,
  question_id      int      not null,
  question_order   smallint null,
  primary key (questionnaire_id, question_id),
  constraint quest_questions_questionnaires_id_fk
    foreign key (questionnaire_id) references questionnaires (id)
      on update cascade on delete cascade,
  constraint quest_questions_questions_id_fk
    foreign key (question_id) references questions (id)
      on update cascade
);

create table users
(
  id                   int auto_increment
    primary key,
  email                varchar(254)                          not null,
  firstname            varchar(100)                          null,
  lastname             varchar(100)                          null,
  language             char(2)                               null,
  countryid            char(2)                               null,
  registrationtime     timestamp default current_timestamp() not null,
  passwordhash         varchar(255)                          null,
  passwordrecoveryid   varchar(64)                           null comment 'sha256 hash of the password reset token',
  passwordrecoverytime timestamp                             null,
  permission           tinyint   default 0                   null comment '0=helper; 1=admin; 2=moderator',
  lastactive           timestamp default current_timestamp() not null,
  constraint users_email_uindex
    unique (email),
  constraint users_FK
    foreign key (language) references languages (id)
      on update cascade on delete set null,
  constraint users_FK_country
    foreign key (countryid) references countries (id)
      on update cascade on delete set null
);

create table crashes
(
  id                  int auto_increment
    primary key,
  userid              int                                    null,
  awaitingmoderation  tinyint(1) default 1                   null,
  createtime          timestamp  default current_timestamp() not null,
  updatetime          timestamp  default current_timestamp() not null,
  date                date                                   null,
  streamtopuserid     int                                    null,
  streamtoptype       smallint                               null comment '1: edited, 2: article added, 3: placed on top',
  title               varchar(500)                           null,
  text                varchar(500)                           null,
  countryid           char(2)                                null,
  location            point                                  null,
  latitude            decimal(9, 6)                          null,
  longitude           decimal(9, 6)                          null,
  trafficjam          tinyint(1) default 0                   null,
  unilateral          tinyint(1)                             null,
  hitrun              tinyint(1) default 0                   null,
  website             varchar(1000)                          null,
  pet                 tinyint(1) default 0                   null,
  streamdatetime      timestamp  default current_timestamp() not null,
  locationdescription text                                   null,
  locationaccuracy    int unsigned                           null comment 'estimated accuracy of the place in metres. NULL: unknown',
  origin              varchar(10) default 'user'             not null comment 'who entered it: user, api or ai',
  originname          varchar(50)                            null comment 'for api: the source, for example lexisnexis',
  constraint crashes_countries_id_fk
    foreign key (countryid) references countries (id)
      on update cascade on delete set null,
  constraint posts___fk_user
    foreign key (userid) references users (id)
      on update cascade on delete cascade
);

create index crashes__date_streamdate_index
  on crashes (date, streamdatetime);

create index crashes__index_date
  on crashes (date);

create index crashes__index_streamdatetime
  on crashes (streamdatetime);

create fulltext index title
  on crashes (title, text);

create table ai_prompts
(
  id              int auto_increment
    primary key,
  user_id         int           not null,
  `function`      varchar(25)   null comment 'Used in website function calls',
  model_id        varchar(50)   null,
  user_prompt     varchar(5000) null,
  system_prompt   varchar(5000) null comment 'Openrouter.ai style system instructions',
  response_format text          null,
  article_id      int           null,
  title           varchar(80)   null comment 'Name in the AI prompt builder. Empty: the name of the website function',
  constraint web_function
    unique (`function`),
  constraint ai_prompts_users_id_fk
    foreign key (user_id) references users (id)
      on update cascade
);

create table articles
(
  id                      int auto_increment
    primary key,
  crashid                 int                                          null,
  userid                  int                                          null,
  awaitingmoderation      tinyint(1)     default 1                     null,
  createtime              timestamp      default current_timestamp()   null,
  streamdatetime          timestamp      default current_timestamp()   not null,
  publishedtime           timestamp      default current_timestamp()   not null,
  title                   varchar(500)                                 not null,
  text                    varchar(500)                                 not null,
  alltext                 varchar(10000) default ''                    null,
  url                     varchar(1000)                                not null,
  urlimage                varchar(1000)                                not null,
  sitename                varchar(200)                                 not null,
  ai_questionnaire_status smallint                                     null comment '1: pending; 2: completed; 3: error',
  origin                  varchar(10)    default 'user'                not null comment 'who entered it: user, api or ai',
  originname              varchar(50)                                  null comment 'for api: the source, for example lexisnexis',
  constraint articles___fk_crashes
    foreign key (crashid) references crashes (id)
      on update cascade on delete cascade,
  constraint articles___fk_user
    foreign key (userid) references users (id)
      on update cascade on delete cascade
);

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

create table ai_tasks
(
  id               int auto_increment
    primary key,
  batch_id         int                                   null,
  task_type        varchar(20) default 'questionnaire'   not null comment 'questionnaire or crash_analysis',
  article_id       int                                   null,
  crash_id         int                                   null,
  questionnaire_id int                                   null,
  task_status      smallint                              null comment '1: pending; 2: completed; 3: error',
  ai_model         varchar(100)                          null,
  processed_at     timestamp                             null on update current_timestamp(),
  created_at       timestamp default current_timestamp() null,
  info             varchar(1000)                         null,
  attempts         smallint    default 0                 not null,
  cost             decimal(10, 6)                        null comment 'dollars',
  tokens_in        int                                   null,
  tokens_out       int                                   null,
  seconds          decimal(6, 1)                         null,
  result           text                                  null comment 'json: what the AI found and what was changed',
  constraint ai_tasks_ai_batches_id_fk
    foreign key (batch_id) references ai_batches (id)
      on update cascade on delete cascade,
  constraint ai_tasks_articles_id_fk
    foreign key (article_id) references articles (id)
      on update cascade on delete cascade,
  constraint ai_tasks_crashes_id_fk
    foreign key (crash_id) references crashes (id)
      on update cascade on delete cascade,
  constraint ai_tasks_questionnaires_id_fk
    foreign key (questionnaire_id) references questionnaires (id)
      on update cascade on delete cascade
);

create index ai_tasks__index_batch_status
  on ai_tasks (batch_id, task_status);

create table answers
(
  questionid       int                                   not null,
  articleid        int                                   not null,
  answer           tinyint(1)                            null,
  explanation      varchar(200)                          null,
  answered_by_type smallint                              null comment '1: human; 2: AI',
  ai_info          varchar(100)                          null,
  answered_at      timestamp default current_timestamp() null,
  constraint answers_pk
    unique (questionid, articleid),
  constraint answers_articles_id_fk
    foreign key (articleid) references articles (id)
      on update cascade on delete cascade,
  constraint answers_questions_id_fk
    foreign key (questionid) references questions (id)
      on update cascade on delete cascade
);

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

create index articles__index_crashid
  on articles (crashid);

create fulltext index title
  on articles (title, text);

create table crashpersons
(
  id                 int auto_increment
    primary key,
  crashid            int                not null,
  transportationmode smallint default 0 null comment 'unknown: 0, pedestrian: 1, bicycle: 2, scooter: 3, motorcycle: 4, car: 5, taxi: 6, emergencyVehicle: 7, deliveryVan: 8,  tractor: 9,  bus: 10, tram: 11, truck: 12, train: 13, wheelchair: 14, mopedCar: 15, scooter: 16',
  health             smallint           null comment 'unknown: 0, uninjured: 1, injured: 2, dead: 3',
  child              smallint           null,
  underinfluence     tinyint(1)         null,
  hitrun             tinyint(1)         null,
  groupid            int                null,
  constraint crashpersons___fkcrashes
    foreign key (crashid) references crashes (id)
      on update cascade on delete cascade
);

create index crashpersons___fkcrash
  on crashpersons (crashid);

create index crashpersons___fkgroup
  on crashpersons (groupid);

create index idx_cp_crashid_mode
  on crashpersons (crashid, transportationmode);

create index idx_cp_mode_health_crashid
  on crashpersons (transportationmode, health, crashid);

create table rate_limit_events
(
  id         int auto_increment
    primary key,
  kind       varchar(20)                           not null comment 'login_failed, register, reset, ai or fetch',
  ip         varchar(45)                           not null comment 'IPv4 address, or the /64 network of an IPv6 address',
  subject    char(64)                              null comment 'sha256 of the email address',
  created_at timestamp default current_timestamp() not null,
  index rate_limit_events__kind_ip_created (kind, ip, created_at),
  index rate_limit_events__kind_subject_created (kind, subject, created_at)
);

create table api_tokens
(
  id          int auto_increment
    primary key,
  userid      int                                   not null comment 'the user that is the owner of what the token imports',
  name        varchar(100)                          not null,
  tokenhash   char(64)                              not null comment 'sha256 of the token. The token itself is only shown once',
  active      tinyint(1) default 1                  not null,
  autoapprove tinyint(1) default 0                  not null comment '1: imported crashes and articles are published without moderation',
  maxaiperday int        default 200                not null comment 'how many articles per day the AI may read for this token',
  createtime  timestamp  default current_timestamp() not null,
  lastused    timestamp                             null,
  constraint api_tokens_tokenhash_uindex
    unique (tokenhash),
  constraint api_tokens_users_id_fk
    foreign key (userid) references users (id)
      on update cascade on delete cascade
);

create table import_articles
(
  id            int auto_increment
    primary key,
  tokenid       int                                   null,
  source        varchar(50)                           not null comment 'where the article comes from, for example lexisnexis',
  externalid    varchar(100)                          null comment 'id of the article at the source. An article is imported once per source and id',
  status        varchar(20)                           not null comment 'created, attached, duplicate, review or error',
  message       varchar(500)                          null,
  crashid       int                                   null,
  articleid     int                                   null,
  usedai        tinyint(1) default 0                  not null,
  payload       longtext                              null comment 'the article and crash data as received (json)',
  createtime    timestamp  default current_timestamp() not null,
  processedtime timestamp                             null,
  constraint import_articles_source_externalid_uindex
    unique (source, externalid),
  constraint import_articles_api_tokens_id_fk
    foreign key (tokenid) references api_tokens (id)
      on update cascade on delete set null
);

create index import_articles__index_status
  on import_articles (status);

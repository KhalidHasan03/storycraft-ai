# Database Design

> Status: Phase 0 specification (no migrations executed).  
> DB: PostgreSQL 16. Canonical source of truth.  
> Conventions: `snake_case`; UUID PKs (`gen_random_uuid()`); `created_at`/`updated_at` `timestamptz not null default now()`; all project-scoped tables include `workspace_id` for isolation/indexing.

## 1. Design Rules
- Normalize core entities; use JSONB only for schema-validated payloads/metadata.
- Immutable versions: regeneration inserts a new `*_versions`/versioned row; never overwrite approved content.
- Canon promotion: `draft -> approved -> stale/superseded`; only approved becomes canon.
- Workspace isolation: every query must filter by `workspace_id`; enforce in app policies and repository layer; optional Postgres RLS in Phase 2.
- Soft delete only for user-facing containers (`projects`, optionally `workspaces`) via `deleted_at`; versions/messages/audit are retained.
- No secrets in plaintext: provider secrets stored encrypted.

## 2. Extensions / Enums
```sql
CREATE EXTENSION IF NOT EXISTS pgcrypto;   -- gen_random_uuid()
CREATE EXTENSION IF NOT EXISTS citext;
CREATE EXTENSION IF NOT EXISTS pg_trgm;

CREATE TYPE workspace_role AS ENUM ('owner','admin','editor','viewer');
CREATE TYPE project_status AS ENUM ('active','archived');
CREATE TYPE language_mode AS ENUM ('bn','en','mixed');
CREATE TYPE artifact_status AS ENUM ('draft','approved','stale','rejected');
CREATE TYPE message_role AS ENUM ('user','assistant','system','tool');
CREATE TYPE run_status AS ENUM ('queued','running','validating','needs_repair','awaiting_approval','completed','failed','cancelled','failed_recoverable');
CREATE TYPE export_format AS ENUM ('md','pdf','docx','json');
CREATE TYPE job_status AS ENUM ('queued','running','completed','failed','cancelled');
CREATE TYPE prompt_target AS ENUM ('character_image','scene_image','background','video','thumbnail');
CREATE TYPE fact_status AS ENUM ('active','superseded');
```

## 3. Column-Level Schema

### 3.1 Identity / Workspace
| Table | Column | Type | Null | Default/Constraint |
|---|---|---|---:|---|
| users | id | uuid | N | PK |
|  | email | citext | N | UNIQUE |
|  | name | varchar(120) | N |  |
|  | password_hash | text | N |  |
|  | locale | varchar(8) | N | `'bn'` |
|  | avatar_url | text | Y |  |
|  | is_active | boolean | N | true |
|  | last_login_at | timestamptz | Y |  |
|  | created_at/updated_at | timestamptz | N | now() |
| workspaces | id | uuid | N | PK |
|  | name | varchar(120) | N |  |
|  | slug | varchar(80) | N | UNIQUE |
|  | owner_id | uuid | N | FK users(id) RESTRICT |
|  | settings_json | jsonb | N | `'{}'` |
|  | created_at/updated_at | timestamptz | N | now() |
| workspace_users | workspace_id | uuid | N | PK/FK workspaces(id) CASCADE |
|  | user_id | uuid | N | PK/FK users(id) CASCADE |
|  | role | workspace_role | N | `'editor'` |
|  | invited_by | uuid | Y | FK users(id) SET NULL |
|  | joined_at | timestamptz | N | now() |

Indexes: `users(email) unique`, `workspace_users(user_id)`, `workspaces(owner_id)`.

### 3.2 Projects / Conversations
| Table | Column | Type | Null | Default/Constraint |
|---|---|---|---:|---|
| projects | id | uuid | N | PK |
|  | workspace_id | uuid | N | FK workspaces(id) CASCADE |
|  | title | varchar(200) | N |  |
|  | slug | varchar(140) | N | UNIQUE(workspace_id,slug) |
|  | type | varchar(40) | N | e.g. story/short/reel/educational |
|  | language_mode | language_mode | N | `'bn'` |
|  | status | project_status | N | `'active'` |
|  | current_brief_version_id | uuid | Y | FK creative_briefs(id) SET NULL |
|  | created_by | uuid | N | FK users(id) RESTRICT |
|  | deleted_at | timestamptz | Y |  |
|  | created_at/updated_at | timestamptz | N | now() |
| conversations | id | uuid | N | PK |
|  | workspace_id | uuid | N | FK workspaces(id) CASCADE |
|  | project_id | uuid | N | FK projects(id) CASCADE |
|  | title | varchar(200) | N |  |
|  | stage | varchar(60) | Y | current UI stage |
|  | created_by | uuid | N | FK users(id) RESTRICT |
|  | last_message_at | timestamptz | Y |  |
|  | created_at/updated_at | timestamptz | N | now() |
| messages | id | uuid | N | PK |
|  | workspace_id | uuid | N | FK workspaces(id) CASCADE |
|  | conversation_id | uuid | N | FK conversations(id) CASCADE |
|  | project_id | uuid | N | FK projects(id) CASCADE |
|  | role | message_role | N |  |
|  | content_md | text | N | sanitized markdown |
|  | content_json | jsonb | Y | structured blocks |
|  | token_est | integer | Y | CHECK >=0 |
|  | model_profile | jsonb | Y |  |
|  | meta_json | jsonb | N | `'{}'` |
|  | created_at | timestamptz | N | now() |

Indexes: `projects(workspace_id, updated_at desc)`, `conversations(project_id, updated_at desc)`, `messages(conversation_id, created_at)`, `messages(project_id, created_at desc)`.

### 3.3 Memory / Canon
| Table | Column | Type | Null | Default/Constraint |
|---|---|---|---:|---|
| conversation_summaries | id | uuid | N | PK |
|  | workspace_id | uuid | N | FK workspaces CASCADE |
|  | project_id | uuid | N | FK projects CASCADE |
|  | conversation_id | uuid | N | FK conversations CASCADE |
|  | version | integer | N | UNIQUE(conversation_id,version) |
|  | summary_text | text | N |  |
|  | covers_message_until_id | uuid | Y | FK messages(id) SET NULL |
|  | token_est | integer | Y |  |
|  | created_at | timestamptz | N | now() |
| canon_facts | id | uuid | N | PK |
|  | workspace_id | uuid | N | FK workspaces CASCADE |
|  | project_id | uuid | N | FK projects CASCADE |
|  | fact_type | varchar(40) | N | character/setting/timeline/rule/term/tone |
|  | subject_type | varchar(40) | Y | character/scene/project |
|  | subject_id | uuid | Y |  |
|  | fact_key | varchar(120) | N |  |
|  | fact_value_json | jsonb | N |  |
|  | source_artifact_type | varchar(40) | Y |  |
|  | source_artifact_id | uuid | Y |  |
|  | status | fact_status | N | `'active'` |
|  | version | integer | N | default 1 |
|  | created_at/updated_at | timestamptz | N | now() |

Indexes: `canon_facts(project_id, fact_type, status)`, partial unique active fact `(project_id,fact_type,fact_key,coalesce(subject_id,'00000000-0000-0000-0000-000000000000')) WHERE status='active'`.

### 3.4 Creative Artifacts (Versioned)
| Table | Column | Type | Null | Default/Constraint |
|---|---|---|---:|---|
| creative_briefs | id | uuid | N | PK |
|  | workspace_id/project_id | uuid | N | FKs CASCADE |
|  | version | integer | N | UNIQUE(project_id,version) |
|  | status | artifact_status | N | `'draft'` |
|  | content_json | jsonb | N | schema-validated |
|  | content_md | text | Y |  |
|  | source_run_id | uuid | Y | FK agent_runs(id) SET NULL |
|  | parent_version_id | uuid | Y | FK creative_briefs(id) SET NULL |
|  | created_by | uuid | Y | FK users(id) SET NULL |
|  | approved_by | uuid | Y | FK users(id) SET NULL |
|  | approved_at | timestamptz | Y |  |
|  | created_at/updated_at | timestamptz | N | now() |

`story_versions` and `script_versions` share same shape plus:
- `story_versions`: `title varchar(200)`, `logline text`, `content_json`, `content_md`.
- `script_versions`: `title varchar(200)`, `format varchar(40)`, `language_mode language_mode`, `content_json`, `content_md`.

`characters` (container): `id, workspace_id, project_id, slug varchar(120), display_name varchar(120), current_version_id uuid null, is_active bool default true, timestamps`; UNIQUE `(project_id,slug)`.
`character_versions`: `id, workspace_id, project_id, character_id fk characters cascade, version int, status artifact_status, profile_json jsonb, portrait_prompt text, voice_notes text, source_run_id, parent_version_id, created_by/approved_by, timestamps`; UNIQUE `(character_id,version)`.

### 3.5 Storyboard / Scenes / Shots
| Table | Column | Type | Null | Default/Constraint |
|---|---|---|---:|---|
| storyboards | id | uuid | N | PK |
|  | workspace_id/project_id | uuid | N | FKs CASCADE |
|  | script_version_id | uuid | Y | FK script_versions(id) SET NULL |
|  | version | integer | N | UNIQUE(project_id,version) |
|  | status | artifact_status | N | draft |
|  | title | varchar(200) | N |  |
|  | content_json | jsonb | N |  |
|  | source_run_id | uuid | Y | FK agent_runs SET NULL |
|  | created_by/approved_by | uuid | Y |  |
|  | created_at/updated_at | timestamptz | N | now() |
| scenes | id | uuid | N | PK |
|  | workspace_id/project_id/storyboard_id | uuid | N | FKs; storyboard CASCADE |
|  | scene_no | integer | N | UNIQUE(storyboard_id,scene_no) |
|  | duration_seconds | integer | Y | CHECK > 0 |
|  | location | text | Y |  |
|  | time_of_day | varchar(60) | Y |  |
|  | mood | varchar(80) | Y |  |
|  | summary | text | Y |  |
|  | content_json | jsonb | N | scene payload |
|  | created_at/updated_at | timestamptz | N | now() |
| shots | id | uuid | N | PK |
|  | workspace_id/project_id/scene_id | uuid | N | FKs; scene CASCADE |
|  | shot_no | integer | N | UNIQUE(scene_id,shot_no) |
|  | camera_shot | varchar(60) | Y |  |
|  | camera_move | varchar(60) | Y |  |
|  | duration_seconds | integer | Y | CHECK > 0 |
|  | content_json | jsonb | N | shot payload |
|  | created_at/updated_at | timestamptz | N | now() |

### 3.6 Prompts / Documents / Exports
| Table | Key columns | Notes |
|---|---|---|
| prompt_templates | id, key varchar(120), agent varchar(60), locale varchar(8), version int, body_md text, schema_version int, is_active bool | UNIQUE(key,version) |
| generated_prompts | id, workspace_id, project_id, source_artifact_type varchar(40), source_artifact_id uuid, scene_id uuid null FK scenes SET NULL, character_id uuid null FK characters SET NULL, target prompt_target, provider_hint varchar(60) null, title varchar(200), prompt_text text, negative_prompt text null, meta_json jsonb, version int, status artifact_status, source_run_id uuid | idx (project_id,target), (project_id,source_artifact_id) |
| production_documents | id, workspace_id, project_id, doc_type varchar(60), title varchar(200), version int, status artifact_status, content_json jsonb, content_md text, source_run_id uuid, created_by/approved_by | UNIQUE(project_id,doc_type,version) |
| export_jobs | id, workspace_id, project_id, requested_by fk users, format export_format, status job_status, idempotency_key varchar(120), artifact_refs jsonb, options_json jsonb, file_disk varchar(40), file_path text, file_name varchar(255), file_size_bytes bigint, error_code varchar(80), error_detail text, expires_at timestamptz, started_at/finished_at | UNIQUE(workspace_id,idempotency_key); idx (project_id,created_at desc) |

### 3.7 Agent / Workflow / Provider / Audit
| Table | Key columns | Notes |
|---|---|---|
| agent_runs | id, workspace_id, project_id, conversation_id uuid null, stage varchar(60), agent_name varchar(60), status run_status, idempotency_key varchar(120), input_json jsonb, output_json jsonb null, output_artifact_type varchar(40), output_artifact_id uuid, prompt_version varchar(80), model_profile_json jsonb, token_usage_json jsonb, error_code varchar(80), error_detail text, attempt int default 1, started_at, finished_at | UNIQUE(workspace_id,idempotency_key); idx (project_id,created_at desc), (status,updated_at) |
| workflow_checkpoints | id, workspace_id, project_id, run_id fk agent_runs cascade, graph_name varchar(80), node_name varchar(80), state_json jsonb, schema_version int, created_at | idx (run_id,created_at desc) |
| ai_provider_configs | id, workspace_id, provider varchar(40), display_name varchar(80), is_enabled bool default false, is_default bool default false, config_json jsonb, encrypted_secret text null, secret_last4 varchar(8) null, license_status varchar(20) default 'unverified', created_by fk users, timestamps | UNIQUE(workspace_id,provider,display_name) |
| usage_records | id, workspace_id, project_id null, run_id fk agent_runs set null, provider varchar(40), model varchar(120), prompt_tokens int, completion_tokens int, total_tokens int, latency_ms int, estimated_cost_usd numeric(10,4) default 0, measured bool default false, meta_json jsonb, created_at | idx (workspace_id,created_at desc) |
| audit_logs | id, workspace_id null, actor_user_id fk users set null, action varchar(120), entity_type varchar(60), entity_id uuid null, request_id varchar(100), ip inet null, user_agent text, meta_json jsonb, created_at | idx (workspace_id,created_at desc), (entity_type,entity_id) |

## 4. Relationships & Cascade Summary
- `workspaces` cascade to workspace-owned rows.
- `projects` cascade to conversations/artifacts/runs/exports.
- `conversations` cascade to messages/summaries.
- `storyboards -> scenes -> shots` cascade.
- `characters -> character_versions` cascade.
- `users` restricted when owner/creator references exist; set null for optional actor references.
- Version parent links use SET NULL (preserve history).
- `agent_runs` set null from artifact `source_run_id` only if run purged (not normal).

## 5. Indexing / Search
- B-tree: all FKs, `(workspace_id, updated_at desc)`, `(project_id, status)`, unique keys above.
- FTS (Phase 1/2): `to_tsvector('simple', coalesce(title,'') || ' ' || coalesce(content_md,''))` on scripts/stories/documents; Bengali stemming not assumed (use `simple` + pg_trgm).
- pg_trgm GIN on `projects.title`, `script_versions.content_md` (optional) for lexical retrieval.
- JSONB GIN only on specific meta paths if needed (avoid blanket GIN).

## 6. Data Integrity Rules
- Application transaction required for: create run + enqueue outbox; finalize run + insert artifact version + audit.
- `approved_by/approved_at` must be set when status=`approved`.
- Only one active canon fact per unique active key (partial unique index).
- `workspace_id` on child rows must match parent workspace (enforced by app service; optional trigger in later hardening).
- Idempotency: duplicate key returns existing run/job, no new artifact.

## 7. Migration Order
1. Extensions + enums.
2. `users`, `workspaces`, `workspace_users`.
3. `projects`, `conversations`, `messages`, `conversation_summaries`.
4. `agent_runs`, `workflow_checkpoints` (runs referenced by artifacts).
5. `creative_briefs`, `story_versions`, `script_versions`, `characters`, `character_versions`.
6. `storyboards`, `scenes`, `shots`.
7. `canon_facts`, `prompt_templates`, `generated_prompts`, `production_documents`.
8. `ai_provider_configs`, `usage_records`, `export_jobs`, `audit_logs`.
9. Indexes, FTS/trgm indexes, partial unique constraints.

## 8. Retention / Backup
- Audit logs: 90 days default (configurable).
- Messages/artifacts: retained until project/workspace deletion policy applies.
- Export files: expire by `expires_at`; cleanup job removes file + marks job expired.
- Backups: nightly `pg_dump` + MinIO backup; restore drill documented (not executed).
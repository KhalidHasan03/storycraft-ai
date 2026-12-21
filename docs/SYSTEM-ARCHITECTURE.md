# System Architecture

> Status: Phase 0 architecture specification. Not implementation-verified.  
> MVP defaults: CPU-only 16GB minimum, GPU optional; Quality Reviewer in MVP; SSE primary + polling fallback; English docs with Bengali examples.

## 1. Architecture Style
**Modular monolith + dedicated AI service + web frontend.**

- `frontend/` (Next.js): premium dark SaaS UI, chat studio, editors.
- `backend/` (Laravel): auth, workspace/project CRUD, policies, versioning, exports, jobs, audit, API gateway.
- `ai-service/` (FastAPI + LangGraph): context assembly, agent orchestration, schema validation/repair, model calls.
- `PostgreSQL`: canonical data.
- `Redis`: queue/cache/rate-limit/ephemeral stream state.
- `MinIO`: export/document file storage.
- `Ollama`: local model runtime.

No microservice sprawl in MVP.

## 2. Component Diagram
```mermaid
flowchart LR
  U[User Browser] -->|HTTPS| N[Nginx]
  N --> FE[Next.js Frontend]
  N --> API[Laravel API]
  API --> PG[(PostgreSQL)]
  API --> R[(Redis Queue/Cache)]
  API --> S3[(MinIO/S3)]
  API -->|Internal HMAC /internal/v1| AI[FastAPI + LangGraph]
  AI --> O[Ollama Local LLM]
  AI --> PG
  API -->|SSE events / polling| U
```

See `docs/diagrams/system-architecture.mmd`.

## 3. Core Responsibilities
| Component | Owns | Must not own |
|---|---|---|
| Next.js | UI state, rendering, SSE client, optimistic UX | secrets, direct DB/AI/Ollama access |
| Laravel | authz, business rules, persistence, versioning, exports, jobs, audit | LLM prompt orchestration |
| FastAPI/LangGraph | agent execution, schema validation, model adapter calls | canonical business persistence decisions |
| PostgreSQL | canonical data, checkpoints metadata refs | binary export storage |
| Redis | ephemeral queue/cache/rate-limit | source of truth |
| MinIO | export files | relational metadata |

## 4. Key Runtime Flows

### 4.1 Chat + Generation (Async)
1. User sends message in Chat Studio (`POST /conversations/{id}/messages` or `/generate/{stage}`).
2. Laravel validates auth/workspace scope, stores user message, creates `agent_run` (`queued`) + idempotency key.
3. Laravel dispatches queue job and returns `202 {job_id, run_id}`.
4. Worker calls AI service internal endpoint with context payload refs.
5. AI service builds context (canon + summary + retrieval + recent messages), runs LangGraph node(s), validates schema, repairs if needed.
6. AI service returns structured draft result; Laravel writes artifact version + run completion + audit in transaction.
7. UI receives progress via SSE; if SSE unavailable, polls job endpoint.

### 4.2 Approval / Canon Promotion
1. User reviews draft in editor/chat artifact panel.
2. `POST /.../{artifact}/approve` validates role + schema + optional review status.
3. Laravel transaction: mark version `approved`, supersede prior canon, update project current pointer, write canon facts, mark downstream artifacts `stale`, audit log.

### 4.3 Export
1. User requests export (`POST /projects/{id}/exports`).
2. Laravel creates export job (idempotent) and enqueues render.
3. ExportService loads selected versions, renders MD/PDF/DOCX/JSON, stores file in MinIO.
4. User downloads via authorized expiring endpoint.

## 5. Memory Architecture
Layers:
- **M1 Immutable log:** `messages`.
- **M2 Working set:** last N messages + active draft.
- **M3 Rolling summary:** `conversation_summaries` (versioned).
- **M4 Canon:** approved brief/story/script/character/storyboard versions + `canon_facts`.
- **M5 Retrieval index:** lexical retrieval over approved artifacts/summaries (`simple` FTS + pg_trgm), optional embeddings Phase 2.

Context assembly order and budget:
1. system + schema + stage instructions (fixed)
2. canon facts/current canon artifacts
3. current stage input artifact
4. retrieved relevant chunks
5. rolling summary
6. recent messages

Overflow policy: drop oldest non-canon first; never drop schema/constraints/canon IDs.

Contradiction control:
- Canon facts extracted on approval.
- Pre-generation constraints include canon facts.
- Post-generation Quality Reviewer + deterministic checks flag contradictions.
- Upstream canon change marks downstream `stale`.

See `docs/diagrams/memory-context-flow.mmd`.

## 6. Agent/Workflow Architecture
- LangGraph graph per stage with checkpointed state.
- Deterministic nodes: ContextBuilder, CanonGuard, SchemaValidator, VersionService adapter.
- LLM nodes: 9 agents (Idea Analyzer, Creative Director, Story Writer, Script Writer, Character Designer, Storyboard, Prompt Engineer, Content Strategist, Quality Reviewer).
- Parallel allowed: Character Designer || Story Writer (post-brief); per-scene prompt batches (bounded). Others dependency-driven.
- Human approval gates: Brief, Story, Script, final production blueprint; reviewer can block approval on critical issues.

See `docs/diagrams/agent-workflow.mmd` and `docs/AGENT-ARCHITECTURE.md`.

## 7. API & Integration Boundaries
- Browser-facing: `/api/v1` REST (Laravel). No direct browser access to AI service/Ollama.
- Internal: `/internal/v1` (FastAPI), private network only, HMAC signature + timestamp + nonce.
- SSE: `GET /api/v1/jobs/{id}/events`; fallback `GET /api/v1/jobs/{id}`.
- Idempotency-Key required on generation/export/review-create endpoints.

## 8. Reliability & Consistency
- Outbox-style dispatch: run + dispatch intent recorded transactionally.
- Idempotent handlers: unique `(workspace_id,idempotency_key)` for runs/exports.
- Checkpoints per node for resume.
- Stale-run sweeper marks timed-out `running` as `failed_recoverable`.
- Transactional completion: artifact version + run status + audit.
- No partial canon promotion.

## 9. Security Architecture
- Sanctum SPA cookies + CSRF.
- Workspace RBAC policies on every resource.
- Encrypted provider secrets at rest.
- Markdown sanitized before render.
- Prompt injection mitigation: delimited inputs, fixed system rules, schema-validated outputs, no tool execution from model text.
- Signed, authorized, expiring export downloads.

## 10. Deployment (MVP)
Single-node Docker Compose: Nginx, Next.js, Laravel, FastAPI, PostgreSQL, Redis, MinIO, Ollama (optional profile).
Persistent volumes for pg/minio/ollama. See `docs/diagrams/deployment.mmd`.

## 11. Observability
- Structured JSON logs with `request_id`, `run_id`, `workspace_id`.
- Health/readiness endpoints per service.
- Metrics: queue depth, run latency, failure rate, token usage.
- Audit logs for approvals, exports, provider config, auth-sensitive actions.
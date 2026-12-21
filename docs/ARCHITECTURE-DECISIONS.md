# Architecture Decisions (ADR)

> Status: Phase 0 approved planning baseline.  
> Language: English (technical). Bengali examples appear in product/eval docs where relevant.  
> Rule: No decision below is implementation-verified unless explicitly marked verified.

## ADR-001 — Modular Monolith + Dedicated AI Service
- **Status:** Accepted (MVP)
- **Date:** 2026-12-21 (planning)
- **Decision:** Use a Laravel modular monolith (`backend/`) for auth, CRUD, policies, jobs, exports, and persistence; a Python FastAPI service (`ai-service/`) for LLM orchestration/validation; Next.js (`frontend/`) for UI.
- **Why:** Matches team-size constraint, keeps transactional business logic in one place, isolates Python/LLM ecosystem, avoids premature microservices.
- **Alternatives:** Single Laravel app with Python subprocess (fragile ops); full microservices (overhead); all-Node stack (weaker fit for requested Laravel/Python).
- **Consequences:** Clear internal API contract required; service-to-service auth/HMAC required; deploy as separate containers.

## ADR-002 — LangGraph for Stateful Agent Orchestration
- **Status:** Accepted
- **Decision:** Use LangGraph for stage workflows that need state, checkpoints, conditional routing, and resumability. Use deterministic services for non-AI concerns (auth, storage, export, versioning, rate limits, templates).
- **Why:** Story generation is multi-step and failure-prone; checkpoints/retries are needed.
- **Consequences:** Explicit state schema, node contracts, checkpoint storage, bounded retries.

## ADR-003 — Local-First Model Strategy (No Mandatory Paid APIs)
- **Status:** Accepted
- **Decision:** Default provider is Ollama (local). External providers are optional adapters, disabled by default. Core product must work with no external API keys.
- **Why:** Open-source/self-hostable/zero-mandatory-cost requirement.
- **Consequences:** Hardware constraints and latency are accepted MVP trade-offs; async jobs/SSE required.

## ADR-004 — PostgreSQL as Canonical Store + Selective JSONB
- **Status:** Accepted
- **Decision:** PostgreSQL is the source of truth. Use normalized tables for entities/relations; JSONB only for validated agent payloads/metadata (`content_json`, `state_jsonb`, config/meta) with schema versioning.
- **Why:** Strong integrity, transactional writes, indexing, easy backup; JSONB supports evolving AI payloads without schema chaos.
- **Consequences:** All JSONB payloads must be schema-validated before persistence.

## ADR-005 — Sanctum SPA Auth + Internal HMAC Service Auth
- **Status:** Accepted
- **Decision:** Browser↔Laravel uses Laravel Sanctum SPA cookie auth (same-origin via Nginx) + CSRF. Laravel↔AI service uses private-network HMAC-signed service requests with timestamp/nonce.
- **Why:** Simple secure SPA auth; AI service must not be public.
- **Consequences:** No direct browser calls to AI/Ollama; rotate service secret; reject stale signatures.

## ADR-006 — SSE Primary, Polling Fallback for Long Runs
- **Status:** Accepted (MVP default)
- **Decision:** Generation/chat progress uses SSE (`text/event-stream`) for live updates; polling `GET /api/v1/jobs/{id}` is mandatory fallback.
- **Why:** Local LLM generation can be slow; users need progress; polling ensures compatibility behind buffering proxies.
- **Consequences:** Nginx buffering disabled for SSE routes; events are idempotent and resumable by `last_event_id`.

## ADR-007 — Immutable Versioned Artifacts + Canon Promotion
- **Status:** Accepted
- **Decision:** Every regeneration creates a new immutable artifact version (`draft`). Only explicit user approval promotes a version to `approved/canonical`. Downstream stages read canonical by default; upstream canon change marks downstream artifacts `stale`.
- **Why:** Human-in-the-loop, auditability, safe regeneration, prevents silent overwrite.
- **Consequences:** Version tables/IDs everywhere; UI diff/history; stale banners.

## ADR-008 — Quality Reviewer Included in MVP
- **Status:** Accepted
- **Decision:** Quality Reviewer agent is available in MVP as on-demand review and pre-approval gate. It returns issues/scores/suggestions and never silently rewrites approved content.
- **Why:** Quality/trust requirement for Bengali/English storytelling.
- **Consequences:** ReviewReport schema, review UI, rubric storage, non-blocking draft save.

## ADR-009 — 16GB CPU-Only Minimum Baseline
- **Status:** Accepted (baseline)
- **Decision:** MVP targets CPU-only 16GB RAM minimum with small quantized local models; 32GB RAM and GPU are optional acceleration profiles.
- **Why:** Accessibility and self-hosting realism.
- **Consequences:** Concurrency capped; async generation; model tiers/profiles; no unverified perf claims.

## ADR-010 — Mandatory Model License Verification Gate
- **Status:** Accepted (hard gate)
- **Decision:** A model/provider may not be enabled in defaults or docs as “ready” until its license, source, tag/digest, and usage restrictions are recorded and approved.
- **Why:** Open-source/free-weight/commercial-term confusion is a real compliance risk.
- **Consequences:** Model registry includes `license_status=verified|unverified|restricted`; unverified models are experimental only.

## ADR-011 — Memory = Log + Summary + Canon + Retrieval
- **Status:** Accepted
- **Decision:** Use hybrid memory: immutable message log, rolling summary, approved project canon, canon facts, and lexical retrieval (Postgres FTS/pg_trgm) first; vector embeddings optional Phase 2.
- **Why:** Controls context window, preserves decisions, avoids vector DB dependency in MVP.
- **Consequences:** Context builder token budget; stale-marking; contradiction checks on approval.

## ADR-012 — Redis Is Ephemeral; PostgreSQL/MinIO Durable
- **Status:** Accepted
- **Decision:** Redis holds queue/cache/rate-limit/ephemeral stream state only. Durable state lives in PostgreSQL; export files in MinIO.
- **Why:** Safe recovery and simple ops.
- **Consequences:** Jobs/checkpoints/audits must be reconstructable from DB.
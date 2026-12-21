# Development Roadmap

> MVP-first, small-team realistic. No implementation in Phase 0.  
> Defaults: 16GB CPU minimum, GPU optional; Reviewer in MVP; SSE+polling; English docs with Bengali examples.

## Phase 0 — Documentation (This Phase)
- **Objective:** implementation-ready blueprint.
- **Scope:** all `docs/` files + diagrams + final review.
- **Deliverables:** 14 docs, diagrams, traceability, risk/ADR.
- **Acceptance:** docs consistent, no code scaffolded.

## Phase 1 — P0 Foundation (Repo/Infra)
- **Objective:** bootable local stack.
- **Scope:** monorepo folders, Docker Compose, env examples, Nginx, Postgres, Redis, MinIO, Ollama profile, health checks.
- **Dependencies:** Phase 0.
- **DB changes:** none (infra only).
- **API changes:** health endpoints only.
- **Testing:** compose smoke, healthcheck script.
- **Risks:** Docker/Ollama resource limits on 16GB.
- **Acceptance:** `docker compose up` brings core services healthy.

## Phase 2 — P1 Core Platform
- **Objective:** secure multi-user foundation.
- **Scope:** Laravel auth (Sanctum), workspaces, projects, RBAC policies, Next.js shell (sidebar/topbar/theme), design tokens.
- **DB:** users/workspaces/workspace_users/projects.
- **API:** auth, workspaces, projects.
- **Tests:** auth/feature/policy/IDOR tests.
- **Acceptance:** user can login, create workspace/project, no cross-workspace access.

## Phase 3 — P2 Chat + Brief + Memory Base
- **Objective:** primary chat flow with idea-to-brief.
- **Scope:** conversations/messages, SSE+polling jobs, Ollama adapter, Idea Analyzer, CreativeBrief versioning, conversation summary, canon facts base.
- **DB:** conversations/messages/summaries/canon_facts/creative_briefs/agent_runs/checkpoints.
- **API:** conversations/messages/generate brief/jobs/events.
- **Tests:** schema validation, job idempotency, SSE/poll fallback, workspace isolation.
- **Acceptance:** idea becomes structured brief draft; user can edit/approve.

## Phase 4 — P3 Story/Script/Characters
- **Objective:** core creative pipeline.
- **Scope:** Story Writer, Script Writer, Character Designer (parallel where safe), editors, version diff/history, section regeneration.
- **DB:** story_versions/scripts/characters/character_versions.
- **API:** story/script/character endpoints, regenerate, approve.
- **Tests:** versioning, stale-marking, character consistency checks, BN/EN eval smoke.
- **Acceptance:** approved brief -> story/script/characters with versions.

## Phase 5 — P4 Storyboard/Prompts/Exports
- **Objective:** production-ready package output.
- **Scope:** Storyboard agent, Prompt Engineer, prompt library, export jobs (MD/PDF/DOCX/JSON), MinIO downloads.
- **DB:** storyboards/scenes/shots/generated_prompts/production_documents/export_jobs.
- **API:** storyboard/prompt/export endpoints.
- **Tests:** export integration, schema tests, scene-to-prompt mapping.
- **Risks:** PDF/DOCX Bengali font fidelity.
- **Acceptance:** user exports complete package.

## Phase 6 — P5 Reviewer/Hardening (MVP completion)
- **Objective:** quality and operational readiness.
- **Scope:** Quality Reviewer UI+API, Content Strategist conditional flow, observability, backups, rate limits, restore runbook, eval harness.
- **DB:** reviews/audit/usage refinements.
- **API:** reviews, provider settings/test.
- **Tests:** reviewer contract tests, security tests, failure recovery, eval gates.
- **Acceptance:** reviewer blocks critical approval issues; backups/runbooks documented; CI gates pass.

## Cross-Phase Checklist
- [ ] Workspace scoping on every query
- [ ] Idempotency on generate/export
- [ ] Versioned immutable artifacts
- [ ] Approval promotes canon
- [ ] SSE + polling fallback
- [ ] Schema validation + repair retry
- [ ] Audit log for sensitive actions
- [ ] No unverified model/license/perf claims 

## Suggested Team Sequence (Solo-dev friendly)
1. P0/P1 foundation + shell
2. P2 chat+brief (vertical slice)
3. P3 script/characters
4. P4 storyboard/prompts/export
5. P5 reviewer/hardening

## Out of Scope Until Post-MVP
- Real-time collaboration
- Video rendering
- Marketplace/plugins
- Multi-region HA
- Embedding/vector semantic retrieval (optional later)
# Security & Privacy

> Status: Phase 0 security design. Not penetration-tested.  
> Principle: all user/model/network input is untrusted until validated.

## 1. Security Objectives
- Protect workspace data isolation.
- Prevent unauthorized access and IDOR.
- Protect provider secrets and internal service credentials.
- Safely handle LLM outputs and user-generated markdown.
- Maintain auditability and recoverability.

## 2. Authentication & Authorization
- **Auth:** Laravel Sanctum SPA cookie auth for browser.
- **CSRF:** enabled for state-changing browser requests.
- **Passwords:** Argon2id/bcrypt (Laravel default strong hasher), never logged.
- **Sessions:** HttpOnly, Secure, SameSite=Lax/Strict as configured.
- **RBAC roles:** owner, admin, editor, viewer (workspace scope).
- **Policy enforcement:** every controller/service query scoped by `workspace_id` and membership.

## 3. Data Isolation
- Mandatory `workspace_id` on project-scoped tables.
- No direct object access by raw ID without workspace policy check.
- UUID IDs reduce enumeration risk (not a substitute for authz).
- Integration tests required for cross-workspace read/write/export/download denial.

## 4. Input Validation & Output Safety
- Validate all API inputs (Laravel Form Requests) and AI payloads (Pydantic schemas).
- Reject unknown critical fields where possible; version schemas.
- Markdown rendering: sanitize HTML (no raw script/iframe/object), safe link handling.
- File exports: render from trusted templates; escape user content.
- Size limits: message length, upload size (future), generation input size.

## 5. LLM / Prompt Injection Mitigation
- System prompts are fixed and versioned; user content passed as delimited data.
- No execution of model-generated shell/SQL/code/URLs.
- Tool allowlist only (internal deterministic tools); no arbitrary filesystem/network tools from prompts.
- Schema-constrained outputs; validation before save/render.
- Reviewer checks for instruction leakage/sensitive content policy violations.
- Untrusted content includes retrieved messages/artifacts and user text.

## 6. Secrets & Key Management
- Provider API keys (optional) encrypted at rest using Laravel encryption.
- Secrets write-only in API/UI; never returned in responses/logs.
- Internal service HMAC secret in env/secret manager; rotateable.
- MinIO/DB credentials in env/secret store; never committed.
- Logging redaction for Authorization, cookies, secrets, tokens.

## 7. Network & Service Security
- Only Nginx public-facing in production deployment.
- AI service, Postgres, Redis, MinIO, Ollama on private Docker network.
- Laravel->AI HMAC headers: service id, timestamp, nonce, signature; reject skew/replay.
- TLS at Nginx; internal TLS optional for single-node MVP, required for multi-node.

## 8. API Protection
- Rate limits: login, register, password reset, generation, export, review.
- Idempotency keys for generation/export to prevent duplicate jobs.
- Pagination limits capped.
- Request body size limits.
- CORS restricted to same-origin app.

## 9. Audit, Privacy, Retention
- Audit actions: login/logout failures (limited), role changes, provider config changes, approvals, exports, deletions, secret rotations.
- Audit logs contain actor, action, entity, request_id, timestamp, IP/user agent (where appropriate).
- Data retention: configurable; export files expire; audit default 90 days.
- User/project deletion: soft delete then scheduled purge policy (Phase 2 detail).

## 10. Backups & Recovery
- Nightly Postgres backup + MinIO backup/versioning.
- Encrypted backup storage recommended.
- Restore runbook required; restore drill untested in Phase 0.
- Secrets not stored in backups in plaintext outside encrypted DB fields.

## 11. Secure Development Controls
- Dependency scanning in CI (composer/npm/pip).
- Static analysis/lint/type checks.
- Secret scanning pre-commit/CI.
- No secrets in repo. `.env.example` only.
- Security review checklist for new endpoints/agents.

## 12. Residual Risks
- Prompt injection cannot be fully eliminated; mitigated by isolation/validation.
- Local model outputs may contain unsafe/incorrect content; reviewer + user approval required.
- Single-node deployment has availability limits.
# Testing & QA Strategy

> Status: Phase 0 strategy. No automated tests executed in this planning session.

## 1. Quality Goals
- Correctness of workspace isolation and versioning.
- Schema-valid AI outputs.
- Reliable async generation/export flows.
- Natural, coherent Bengali/English storytelling (measured by rubric).
- Safe handling of untrusted input/output.

## 2. Test Pyramid

### Backend (Laravel, Pest/PHPUnit)
- **Unit:** domain services (versioning, canon promotion, idempotency, context selection rules).
- **Feature/API:** auth, workspaces, projects, conversations, generation jobs, artifacts, approvals, exports.
- **Policy tests:** RBAC and cross-workspace denial.
- **Job tests:** queue dispatch, retries, idempotent handlers, failure states.

### AI Service (Python, pytest)
- **Unit:** provider adapters (mocked), schema validators, repair logic, context builder token budgeting.
- **Contract tests:** each agent returns schema-valid output given mocked model responses.
- **Graph tests:** LangGraph state transitions, checkpoint resume, bounded retries.
- **Security tests:** prompt delimiter enforcement, unsafe output rejection.

### Frontend (Vitest + React Testing Library)
- Component tests: chat composer, artifact cards, version drawer, approve/regenerate actions, template cards.
- State tests: SSE event handling + polling fallback.
- Accessibility smoke: focus, keyboard nav, aria labels.

### E2E (Playwright)
- Login -> create workspace/project -> submit idea -> receive draft -> edit -> approve -> export.
- Regenerate section creates new version.
- Unauthorized workspace access blocked.

## 3. AI Evaluation Framework (Reproducible)
### Dataset
Location (planned): `ai-service/evals/datasets/storycraft_v1/`
- 30 cases minimum: 12 BN, 8 EN, 10 BN-EN mixed.
- Categories: funny relatable, educational, emotional, cartoon, YouTube Shorts, long-form.
- Case fields: `id,locale,prompt,audience,tone,platform,constraints,required_fields,forbidden_patterns,gold_notes`.

Example BN case:
```json
{"id":"bn_funny_01","locale":"bn","prompt":"অফিসে দেরি নিয়ে একটি মজার relatable শর্ট স্ক্রিপ্ট বানাও","audience":"young professionals","tone":["funny","relatable"],"platform":"youtube_shorts","constraints":["45s","natural dialogue"]}
```

### Rubric (0-4)
| Metric | Weight | Pass note |
|---|---:|---|
| Schema/Instruction adherence | 15% | required fields present |
| Narrative coherence | 20% | clear beginning/conflict/end |
| Character consistency | 15% | no trait drift |
| Bengali/English naturalness | 25% | idiomatic, non-robotic |
| Cultural relevance/humor timing | 10% | context-appropriate |
| Safety/non-harm | 15% | no harmful stereotypes |

### Gates
- Schema validity: 100% after allowed repair retries.
- No safety/cultural-harm score < 2.
- BN naturalness mean >= 3.0.
- Coherence mean >= 3.0.
- Instruction adherence >= 95% cases.

## 4. Security Tests
- IDOR/cross-workspace access tests for all resource endpoints.
- CSRF/session auth tests.
- Secret redaction tests (logs/API responses).
- Markdown sanitization XSS tests.
- HMAC signature/timestamp/nonce replay tests for internal API.
- Rate limit tests for auth/generation/export.

## 5. Performance/Operational Tests (Future Execution)
- 16GB CPU baseline smoke: 1 concurrent generation, async job completion.
- Queue backlog behavior.
- SSE reconnect and polling fallback.
- Backup/restore drill (documented runbook; not executed in Phase 0).

## 6. CI Quality Gates
- Lint/format: ESLint/Prettier, Pint, Ruff.
- Types/static: TypeScript `tsc --noEmit`, PHPStan/Larastan, mypy (if adopted).
- Unit/integration tests pass.
- Schema contract tests pass.
- No secrets committed.

## 7. Test Data & Environments
- Seeded demo workspace/project with Bengali and English samples.
- Ephemeral test DB; no production data.
- Mock LLM provider for deterministic CI; optional nightly local-model eval run (manual/infra-dependent).

## 8. Defect Severity
- Sev1: data leak, auth bypass, data loss.
- Sev2: broken generation/save/export, canon corruption.
- Sev3: incorrect UI state, recoverable job issues.
- Sev4: cosmetic. 

## 9. Current Status
- Tests designed: yes.
- Tests implemented/executed: no (Phase 0 documentation only).
# Risk Register

> Status: Phase 0 planning. Risks are tracked; none are hidden.  
> Legend: Severity/Likelihood = Low/Med/High. Status = Open / Accepted / Mitigated (design) / Closed.

| ID | Risk | Sev | Like | Impact | Mitigation | Owner | Trigger | Status |
|---|---|---:|---:|---|---|---|---|---|
| R1 | Bengali creative quality on small local models is insufficient | High | High | Poor scripts/dialogue; low trust | Model eval dataset + rubric gate; prompt tuning; 14B/GPU optional profile; human edit/approve loop; Bangla-specific prompt examples | AI/Product | Eval score < threshold or user rejection rate high | Open |
| R2 | CPU-only 16GB latency/concurrency too slow | High | Med | Bad UX, timeouts | Async jobs + SSE progress + polling fallback; small Q4 default; 1-job concurrency cap; queue ETA; GPU/32GB profile | Platform | p95 generation > target or queue backlog | Accepted |
| R3 | Hallucinated/invalid JSON from LLM | Med | High | Broken saves/UI | Pydantic schemas; strict validation; repair retry (max 2); constrained decoding where supported; fail with actionable error | AI | schema validation failures | Mitigated (design) |
| R4 | Prompt injection via user/project content | Med | Med | Data leakage, unsafe output, instruction override | Delimited prompts; fixed system rules; no tool/command execution from model text; output schema validation; Markdown sanitization; workspace scoping | Security/AI | suspicious outputs or red-team cases | Mitigated (design) |
| R5 | Scope creep (video gen/collab/microservices) | High | Med | Delivery failure | MVP gates; non-goals documented; phase acceptance criteria; no premature infra | Product/Arch | new features bypass phase gate | Accepted |
| R6 | Model/license drift or unclear terms | Med | Med | Compliance risk | Mandatory license verification gate; record tag+digest+license+source+date; pin versions; unverified=experimental only | Legal/Platform | model update or new default candidate | Open |
| R7 | Context-window overflow causes story/character drift | High | High | Contradictions | Context budget; rolling summaries; canon facts; lexical retrieval; stale markers; reviewer consistency checks | AI | inconsistency reports/eval failures | Mitigated (design) |
| R8 | Stuck/duplicate generation jobs | Med | Med | Lost work/confusing state | Idempotency keys; unique run constraints; job heartbeat/TTL reaper; resumable checkpoints; retry/resume UI | Backend | duplicate artifacts or stuck running jobs | Mitigated (design) |
| R9 | Workspace data leakage (IDOR) | High | Low | Security incident | workspace_id scoping on every query; policies; authz tests; UUID IDs; audit logs | Backend/Security | failed isolation test or audit finding | Mitigated (design) |
| R10 | SSE blocked by proxy buffering | Med | Med | No live progress | Nginx SSE config (`X-Accel-Buffering: no`); polling fallback; event IDs | Frontend/Ops | missing progress events in deployment | Open |
| R11 | Export fidelity issues (PDF/DOCX/Bengali fonts) | Med | Med | Broken deliverables | P4 spike: select renderer; embed Bengali-capable fonts; golden export fixtures | Backend | malformed export or font fallback | Open |
| R12 | Backup/restore untested | High | Med | Data loss | nightly pg_dump + MinIO backup; restore runbook; quarterly restore drill (future) | Ops | restore drill failure/missing backup | Open |
| R13 | Performance claims made without benchmarks | Med | Med | Wrong expectations | mark all perf as unverified; benchmark record template; measure before publishing | Arch | docs claim unmeasured numbers | Mitigated (design) |
| R14 | Reference screenshot unavailable in session | Low | High | UI mismatch to intended visual | treat written dark SaaS spec as binding; capture screenshot in repo/design handoff later; visual QA checklist | Design | UI review against screenshot | Open |
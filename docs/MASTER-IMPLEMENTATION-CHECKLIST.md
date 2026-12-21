# Master Implementation Checklist

> Phase 0 master checklist + traceability. Use this as implementation gate.

## 1. Documentation Completeness
- [x] PRODUCT-REQUIREMENTS.md
- [x] SYSTEM-ARCHITECTURE.md
- [x] DATABASE-DESIGN.md
- [x] AGENT-ARCHITECTURE.md
- [x] AI-MODEL-AND-PROVIDER-STRATEGY.md
- [x] API-SPECIFICATION.md
- [x] UI-UX-SPECIFICATION.md
- [x] SECURITY-AND-PRIVACY.md
- [x] TESTING-AND-QA-STRATEGY.md
- [x] DEVELOPMENT-ROADMAP.md
- [x] DEPLOYMENT-AND-OPERATIONS.md
- [x] ARCHITECTURE-DECISIONS.md
- [x] RISK-REGISTER.md
- [x] MASTER-IMPLEMENTATION-CHECKLIST.md
- [x] FINAL-ARCHITECTURE-REVIEW.md
- [x] docs/diagrams/* (5 diagrams)

## 2. MVP Defaults (Locked)
- [x] CPU-only 16GB minimum target, GPU optional
- [x] Quality Reviewer in MVP
- [x] SSE primary + polling fallback
- [x] English docs + Bengali examples
- [x] No mandatory paid API
- [x] Model license verification gate mandatory

## 3. Requirement Traceability Matrix
| Requirement | Module | API | DB | Agent/Service | Test | Acceptance Criteria |
|---|---|---|---|---|---|---|
| Idea submission & chat | AI Chat Studio | POST /conversations/{id}/messages, POST /projects/{id}/generate/brief | conversations,messages,agent_runs | ContextBuilder, Idea Analyzer | feature + e2e chat test | Idea saved; structured response returned |
| Idea analysis/brief | Idea Analyzer | POST generate/brief, GET/approve briefs | creative_briefs,canon_facts | Idea Analyzer | schema + BN/EN eval | Valid CreativeBrief draft/approved |
| Story generation | Story Studio | generate/story, story_versions CRUD/approve | story_versions | Story Writer | schema + coherence eval | Versioned story with structure |
| Script generation (BN/EN/mixed) | Script Studio | generate/script, script_versions CRUD/approve | script_versions | Script Writer | BN naturalness rubric | Natural dialogue; versioned |
| Character consistency | Character Studio | characters + versions + approve | characters,character_versions,canon_facts | Character Designer, CanonGuard | consistency/IDOR tests | Stable traits across versions |
| Storyboard generation | Storyboard Studio | generate/storyboard, scenes/shots edit | storyboards,scenes,shots | Storyboard Agent | schema + mapping tests | Scenes/shots linked to script |
| Prompt packs | Prompt Studio | generate/prompts, prompts CRUD | generated_prompts,prompt_templates | Prompt Engineer | schema/template tests | Provider-neutral prompts exportable |
| Quality review | Quality Review Studio | POST /projects/{id}/reviews | agent_runs,audit_logs | Quality Reviewer | contract + rubric tests | Issues reported; no silent rewrite |
| Export package | Export Center | POST/GET exports, download | export_jobs,production_documents | ExportService | export integration test | MD/PDF/DOCX/JSON downloaded |
| Versioning & approval | All studios | approve endpoints | *_versions,canon_facts | VersionService | version/state tests | Draft != canon until approved |
| Memory & contradiction control | Memory system | context build internal | messages,summaries,canon_facts | ContextBuilder,CanonGuard | contradiction tests | No approved canon contradiction |
| Workspace isolation | Platform security | all scoped APIs | all workspace-scoped tables | Policies/middleware | IDOR/authz tests | Cross-workspace denied |
| Async progress | Jobs/UX | jobs/{id}, events SSE | agent_runs,workflow_checkpoints | JobService | SSE/poll fallback tests | Progress visible; fallback works |
| Provider/model governance | Settings/AI | providers endpoints, internal model profile | ai_provider_configs,usage_records | Provider adapters | config/redaction tests | No secret leak; license gate enforced |

## 4. Definition of Done (Implementation)
- [ ] Schema/migration matches DB spec
- [ ] API contract implemented and documented
- [ ] UI matches dark SaaS spec and accessibility baseline
- [ ] Agent outputs schema-validated
- [ ] Idempotency + retry + recovery tested
- [ ] Workspace isolation tests pass
- [ ] Audit logs for sensitive actions
- [ ] CI lint/type/tests pass
- [ ] No unverified perf/license claims published 

## 5. Open Validation Items (Pre-Implementation)
- [ ] Verify model licenses/tags/digests
- [ ] Validate Ollama 16GB CPU baseline with selected model
- [ ] Confirm PDF/DOCX Bengali font stack
- [ ] Capture/attach UI reference screenshot in repo assets
- [ ] Validate SSE behavior behind Nginx config
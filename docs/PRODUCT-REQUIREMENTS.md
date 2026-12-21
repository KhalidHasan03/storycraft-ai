# Product Requirements

> Product: **StoryCraft AI** (open-source, self-hostable)  
> Phase: 0 documentation baseline. No implementation in this phase.  
> Language: English technical documentation with Bengali content examples.

## 1. Vision
StoryCraft AI turns a short idea into a production-ready storytelling package: brief, story, script, characters, storyboard, prompts, and exportable production documents. It is a creative planning/development studio, not a video renderer.

## 2. Goals
- Convert simple ideas into engaging, structured stories.
- Produce natural Bengali and English scripts (including mixed mode).
- Maintain character/story consistency across artifacts.
- Generate reusable, provider-neutral prompt packs for external tools.
- Support human-in-the-loop editing, regeneration, and approval.
- Operate with no mandatory paid API.

## 3. Non-Goals (MVP)
- Video/image generation/rendering.
- Real-time multi-user collaborative editing.
- Native mobile apps.
- Mandatory paid LLM/SaaS dependencies.
- Autonomous publishing to social platforms.

## 4. Personas
| Persona | Need | Primary outcome |
|---|---|---|
| Solo creator | Fast idea-to-script workflow | Short-form script + prompts |
| Educator | Clear educational storytelling | Structured lesson/story script |
| Small media team | Consistent characters/scenes | Storyboard + production blueprint |
| Bengali content creator | Natural Bangla dialogue | Culturally relatable script |

## 5. Core Workflow
`Idea -> Idea Optimization/Brief -> Story -> Script -> Characters -> Storyboard -> Visual/Video Prompts -> Voice/Sound Directions -> Final Production Blueprint -> Export`

Approval gates: Brief, Story, Script, Final Blueprint. Drafts are always editable.

## 6. Functional Requirements

### A. AI Chat Studio (Primary)
- FR-A1: User can create/open project conversation and submit an idea.
- FR-A2: System responds with structured blocks (brief/story/script/etc.), not chat-only text.
- FR-A3: User can ask follow-ups with project context retained.
- FR-A4: User can regenerate full stage or selected section.
- FR-A5: User can edit AI output and save as new version.
- FR-A6: Conversation history and project artifacts are linked.
- FR-A7: SSE shows generation progress; polling fallback available.

### B. Idea Analyzer
- FR-B1: Analyze core concept, audience, objective, tone, genre, originality risks.
- FR-B2: Output structured Creative Brief (schema-validated).
- FR-B3: Produce clarifying questions when input is underspecified.
- Example (BN): idea `"অফিসে দেরি নিয়ে মজার গল্প"` -> brief includes audience `Bangladeshi young professionals`, tone `funny, relatable`.

### C. Story Development Studio
- FR-C1: Generate title, logline, premise, structure, conflict, climax, resolution.
- FR-C2: Provide alternative endings/hooks.
- FR-C3: Versioned and editable.

### D. Script Writing Studio
- FR-D1: Generate scene-based script with dialogue/action/narration.
- FR-D2: Support `bn`, `en`, `mixed`.
- FR-D3: Support short-form and long-form formats.
- FR-D4: Avoid robotic repetition; preserve requested tone.

### E. Character Studio
- FR-E1: Generate character profiles (identity, personality, appearance, voice, arc, relationships).
- FR-E2: Maintain character consistency via canon facts/IDs.
- FR-E3: Character versions and regeneration.

### F. Storyboard Studio
- FR-F1: Scene-by-scene breakdown with scene_id, duration, location, characters, action, dialogue ref, emotion, camera, lighting, transition, SFX/BGM notes.
- FR-F2: Shot-level details.
- FR-F3: Link scenes to script/characters.

### G. Prompt Engineering Studio
- FR-G1: Generate prompt packs for character image, scene image/background, image-to-video, text-to-video, thumbnail.
- FR-G2: Provider-neutral by default; optional provider hints.
- FR-G3: Prompts carry consistency tags/character refs.

### H. Content Strategy Studio (Phase 2 / conditional in MVP UI)
- FR-H1: Generate titles/hooks/captions/descriptions/hashtags/CTA/thumbnail concepts by platform.
- FR-H2: Support YouTube Shorts/long-form, Facebook, Instagram Reels.

### I. Quality Review Studio (MVP)
- FR-I1: On-demand review for selected artifact.
- FR-I2: Return scores/issues/suggestions (no silent rewrite).
- FR-I3: Block approval on critical issues (configurable policy).
- FR-I4: Check schema completeness, coherence, character consistency, BN/EN naturalness.

### J. Export Center
- FR-J1: Export Markdown, PDF, DOCX, JSON.
- FR-J2: Export selected versions/artifact set.
- FR-J3: Async export job with authorized download.

## 7. Non-Functional Requirements
| NFR | Requirement |
|---|---|
| Privacy/Security | Workspace-isolated data; encrypted secrets; no public AI service |
| Reliability | Idempotent generation/export; resumable/recoverable runs |
| Performance | Async UX; local 16GB CPU baseline supported; no unverified latency claims |
| Usability | Premium dark SaaS UI, responsive desktop-first, accessible contrast |
| Quality | Schema-valid outputs; BN/EN eval rubric gate before model default promotion |
| Portability | Docker Compose self-host; no mandatory paid APIs |

## 8. MVP Scope (Must Have)
- Auth/workspaces/projects.
- Chat Studio + idea/brief.
- Story, Script, Character, Storyboard, Prompt studios.
- Quality Reviewer (on-demand/pre-approval).
- Versioning, approvals, canon/stale markers.
- Exports (MD/PDF/DOCX/JSON).
- SSE progress + polling fallback.
- Local Ollama provider adapter + model license gate.

## 9. Acceptance Criteria (MVP)
- User can go from idea to approved script and prompt pack in one project.
- All generated artifacts are schema-validated and versioned.
- Regenerating a section creates a new draft version; approved canon unchanged until approval.
- Workspace user cannot access another workspace's project/artifacts.
- Generation works without external API keys when local model is configured.
- Reviewer returns actionable issues; no silent overwrite.

## 10. Assumptions
- Screenshot reference was not attached in this session; written dark visual spec is binding.
- Local model quality for Bengali requires evaluation before default selection.
- PDF/DOCX Bengali font embedding needs P4 implementation spike.
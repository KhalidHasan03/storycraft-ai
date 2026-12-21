# Agent Architecture

> Status: Phase 0 specification. LangGraph-orchestrated, human-in-the-loop, schema-validated.  
> No agent is allowed to silently overwrite approved canon.

## 1. Orchestration Overview
- **Engine:** LangGraph (Python, FastAPI service).
- **State store:** PostgreSQL checkpoint rows (`workflow_checkpoints`) + run metadata (`agent_runs`); Redis only for queue/stream tokens.
- **Graph:** `CreativePipelineGraph` (per generation request) with deterministic nodes and LLM nodes.
- **Canonical read rule:** downstream nodes read approved/canonical artifacts by default.
- **Write rule:** node output is validated by Pydantic, saved as `draft` version, then awaits approval (or auto-completes only for non-canon internal reports when configured; MVP default: reviewable).

## 2. Common Agent Contract

### Input Envelope (all agents)
```json
{
  "run_id":"uuid","workspace_id":"uuid","project_id":"uuid","conversation_id":"uuid|null",
  "stage":"brief|story|script|characters|storyboard|prompts|content|review",
  "agent":"IdeaAnalyzerAgent","locale":"bn|en|mixed",
  "prompt_version":"idea-analyzer.bn.v1","model_profile":{"provider":"ollama","model":"<verified-tag>","temperature":0.4,"max_tokens":2048},
  "canon_refs":[{"type":"creative_brief","id":"uuid","version":3}],
  "upstream_refs":[{"type":"story_version","id":"uuid"}],
  "user_instruction":"string",
  "constraints":{"tone":"funny","audience":"Bangladeshi youth","duration_sec":45},
  "idempotency_key":"string"
}
```

### Output Envelope (all agents)
```json
{
  "run_id":"uuid","stage":"story","agent":"StoryWriterAgent","schema_version":"1.0",
  "status":"completed|needs_repair|failed","artifact_type":"story_version","artifact_payload":{},
  "canon_citations":["canon_fact:..."],"warnings":[],"quality_hints":[],
  "usage":{"prompt_tokens":0,"completion_tokens":0,"latency_ms":0},
  "model":{"provider":"ollama","name":"<tag>","digest":"<optional>","license_status":"verified"}
}
```

### State Machine
`queued -> running -> validating -> (needs_repair -> running) -> awaiting_approval|completed | failed | cancelled | failed_recoverable`
- Repair retries: max 2 (validation/JSON only). 
- Timeout/network retry: max 2 with backoff (5s, 20s).
- No auto-retry on auth/policy/schema-contract bugs.

## 3. Deterministic Services (Not Agents)
| Service | Responsibility |
|---|---|
| ContextBuilder | Assembles canon + summary + retrieved chunks + recent messages within token budget |
| SchemaValidator | Pydantic/JSON-schema validation and repair prompt construction |
| CanonGuard | Extracts/checks canon facts; marks downstream stale on canon change |
| VersionService | Immutable version writes, approval promotion |
| ExportService | MD/PDF/DOCX/JSON rendering |
| JobService | Idempotency, queue dispatch, status, SSE events |

## 4. Agent Catalog

### A1. Idea Analyzer Agent
- **Responsibility:** Turn raw idea into structured Creative Brief.
- **Inputs:** idea_text, locale, audience/platform/constraints.
- **Output schema `CreativeBrief`:** `title`, `premise`, `target_audience`, `objective`, `tone[]`, `genre`, `themes[]`, `cultural_context`, `language_mode`, `originality_risks[]`, `format_options[]`, `key_beats[]`, `assumptions[]`, `clarifying_questions[]`.
- **Tools:** none (optional glossary lookup).
- **Model:** structured JSON-capable instruction model; temp 0.3-0.5.
- **Gate:** draft saved; user approves brief before downstream canonical use.

### A2. Creative Director Agent
- **Responsibility:** Convert approved brief into production direction and stage plan.
- **Inputs:** approved CreativeBrief, user constraints.
- **Output `CreativeDirection`:** `format`, `duration_target_sec`, `narrative_structure`, `pacing`, `visual_style`, `audio_style`, `language_guidance`, `agent_plan[]`, `required_assets[]`, `approval_points[]`.
- **Dependencies:** A1 approved.
- **Model:** reasoning/JSON, temp 0.2-0.4.
- **Gate:** approval optional but recommended for complex projects.

### A3. Story Writer Agent
- **Responsibility:** Produce coherent story draft/alternatives.
- **Inputs:** Brief, Direction, canon facts, prior story version (if regenerate).
- **Output `StoryDraft`:** `title`, `logline`, `premise`, `theme`, `structure_type`, `acts[{name,summary,beats[]}]`, `conflict`, `climax`, `resolution`, `emotional_arc[]`, `ending_options[]`, `hooks[]`.
- **Dependencies:** approved Brief (+Direction when present).
- **Model:** creative writing profile, temp 0.7.
- **Gate:** user approval required before script/storyboard canon.

### A4. Character Designer Agent
- **Responsibility:** Create consistent character profiles.
- **Inputs:** Brief, Story outline/canon, existing characters.
- **Output `CharacterPack`:** `characters[{character_id_slug,name,role,age_range,gender_expression,personality_traits[],backstory,goals,flaws,appearance,wardrobe,voice_style,speech_patterns,expressions[],relationships[{to,mtype,notes}],arc,consistency_tags[]}]`.
- **Dependencies:** approved Brief.
- **Parallelism:** may run parallel with A3 after Brief.
- **Model:** structured creative, temp 0.5.
- **Gate:** approval before storyboard/prompt canon.

### A5. Script Writer Agent
- **Responsibility:** Generate production-ready script/dialogue.
- **Inputs:** approved Story, CharacterPack, Direction, locale.
- **Output `ScriptDraft`:** `title`, `format`, `language_mode`, `duration_target_sec`, `scenes[{scene_id,heading,location,time,action,dialogue[{character,line,direction}],narration,emotion,notes}]`, `hooks[]`, `cta?`.
- **Dependencies:** Story + Characters (approved preferred).
- **Model:** creative dialogue, temp 0.7; BN examples used in prompt templates.
- **Gate:** approval before storyboard.

### A6. Storyboard Agent
- **Responsibility:** Convert script into scene/shot plan.
- **Inputs:** approved Script, Characters, Direction.
- **Output `StoryboardDraft`:** `scenes[{scene_id,scene_no,duration_seconds,location,time_of_day,characters[],action_summary,dialogue_ref,emotion,camera{shot_type,angle,movement},lighting,background,transition,sfx,bgm,visual_notes,shots[{shot_no,description,camera_shot,camera_move,duration_seconds}]}]`.
- **Dependencies:** approved Script.
- **Model:** structured, temp 0.3.
- **Gate:** approval before prompt pack generation.

### A7. Prompt Engineer Agent
- **Responsibility:** Generate provider-neutral prompt packs from approved artifacts.
- **Inputs:** approved Characters/Storyboard/Direction.
- **Output `PromptPack`:** `items[{id,target,artifact_ref,scene_id?,character_id?,prompt,negative_prompt?,aspect_ratio?,duration_hint?,style_tags[],consistency_tags[],provider_hints{generic,openai?,midjourney?,runway?}}]`.
- **Dependencies:** Characters and/or Storyboard.
- **Parallelism:** per scene/character batches, bounded to 3.
- **Model:** structured, temp 0.2-0.4.
- **Gate:** optional approval; saved as versioned draft.

### A8. Content Strategist Agent (MVP-available, conditional)
- **Responsibility:** Platform packaging (title/hook/caption/hashtags/CTA/thumbnail concepts).
- **Inputs:** approved script/story + target platform.
- **Output `ContentPackage`:** `platform`, `language_mode`, `titles[]`, `hooks[]`, `caption`, `description`, `hashtags[]`, `cta`, `thumbnail_ideas[{title,visual,emotion}]`, `posting_notes`.
- **Dependencies:** approved script/story.
- **Gate:** none beyond draft review.

### A9. Quality Reviewer Agent (MVP, required capability)
- **Responsibility:** Score and report issues; never silently rewrite.
- **Inputs:** artifact payload + rubric + canon facts + brief.
- **Output `ReviewReport`:** `artifact_type`, `artifact_id`, `overall_score`, `pass`, `scores{coherence,character_consistency,dialogue_naturalness_bn_en,cultural_relevance,instruction_adherence,schema_completeness}`, `issues[{severity,field,path,message,suggestion,evidence}]`, `safe_to_approve`.
- **Dependencies:** artifact exists.
- **Model:** strict JSON reasoning, temp 0.1-0.2.
- **Gate:** pre-approval review recommended; blocks “approve” UI when critical issues exist (configurable).

## 5. Execution Graph
```mermaid
flowchart TD
A[Start]-->B[ContextBuilder]
B-->C[Idea Analyzer]
C-->D{Brief Approved?}
D-- no -->Z[Await User Edit/Approval]
D-- yes -->E[Creative Director]
E-->F[Story Writer]
E-->G[Character Designer]
F-->H[Script Writer]
G-->H
H-->I[Storyboard Agent]
I-->J[Prompt Engineer]
H-->K[Content Strategist]
F-->L[Quality Reviewer]
H-->L
I-->L
J-->L
L-->M[Await Approval/Revision]
M-- approve -->N[Promote Canon + Mark Downstream Stale if upstream changed]
M-- revise -->B
```

## 6. Failure Handling / Recovery
- **Validation failure:** repair prompt includes schema errors + original JSON; max 2 retries.
- **Model unavailable:** run `failed_recoverable` with user-facing message; retry when provider healthy.
- **Timeout:** cancel provider call, checkpoint state, mark recoverable.
- **Worker crash:** sweeper marks stale `running` runs as `failed_recoverable` after TTL.
- **Partial downstream stale:** when canon changes, mark dependent artifacts `stale` but do not delete.

## 7. Prompt & Schema Versioning
- Prompts stored as versioned templates (`prompt_templates` / repo-managed docs later) with hash recorded on `agent_runs`.
- Schemas versioned (`schema_version`); breaking schema change requires migration + compatibility note.
- Bengali examples included in BN prompt templates (e.g., natural dialogue tone: “আরে ভাই, এত টেনশন কিসের? চাল শুরু করি!”) as style anchors, not hardcoded outputs.
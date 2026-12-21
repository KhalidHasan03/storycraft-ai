# AI Model & Provider Strategy

> Status: Phase 0 planning. No model benchmarks executed in this phase.  
> Core rule: **No mandatory paid API**. Local-first, open-source, self-hostable.

## 1. Provider Abstraction
All model access goes through a provider adapter interface (Python service):

```text
LLMProvider
  generate(prompt, model_profile, tools?) -> text
  generate_structured(prompt, schema, model_profile) -> json
  stream(prompt, model_profile) -> events
  health() -> status
  list_models() -> metadata
```

Adapters:
- `ollama` (default, MVP) — local HTTP API.
- `openai_compatible` (optional, disabled by default) — for local/remote compatible servers (LM Studio/vLLM/etc.).
- `llama_cpp` (future) — direct local runtime.

Business logic/agents never call vendor SDKs directly.

## 2. Model Selection Policy (MVP)
| Task | Temp | Profile | Notes |
|---|---:|---|---|
| Idea/Brief JSON | 0.3-0.5 | structured 7B-8B | schema adherence priority |
| Story creative | 0.7 | creative 7B-14B | Bengali naturalness priority |
| Script/dialogue | 0.7 | creative 7B-14B | dialogue rhythm; BN examples |
| Character/Storyboard JSON | 0.2-0.4 | structured 7B-8B | consistency |
| Prompt engineering | 0.2-0.4 | structured 7B-8B | deterministic format |
| Review/eval | 0.1-0.2 | strict JSON 7B-8B | no rewrites |

## 3. Candidate Models (UNVERIFIED UNTIL GATE PASSED)
These are candidates for evaluation only. Do not enable by default without license verification.

| Candidate | Intended role | License status | Action required |
|---|---|---|---|
| Qwen2.5 7B Instruct (Ollama) | structured/general | Unverified | verify license/terms, tag, digest, source |
| Qwen2.5 14B Instruct | creative BN/EN | Unverified | verify license/terms, hardware fit |
| Llama 3.1 8B Instruct | EN/general structured | Unverified | verify Llama community license terms |
| Gemma 2 9B Instruct | EN/structured | Unverified | verify Gemma terms/redistribution |
| Phi-3.5 mini/instruct | lightweight utility | Unverified | verify license and BN limits |
| Nomic Embed Text (Phase 2) | embeddings optional | Unverified | verify Apache/source before use |

**No model is "approved" in this document.** Approval occurs only after the gate in section 4.

## 4. Mandatory License Verification Gate (Hard Gate)
Before enabling any model in defaults, UI presets, or deployment scripts:
1. Record official model name, publisher, source URL.
2. Record exact tag and immutable digest.
3. Record license type and redistribution/inference restrictions.
4. Record commercial-use/self-host terms.
5. Record verification date and reviewer.
6. Mark `license_status`: `verified` / `restricted` / `blocked` / `unverified`.
7. If unverified, keep out of defaults and label "Experimental - license unverified".

Suggested registry record:
```json
{"model":"<name>","tag":"<tag>","digest":"<sha256>","source":"<url>","license":"<type>","status":"unverified","verified_by":null,"verified_at":null,"notes":""}
```

## 5. Hardware Profiles (Directional, Not Benchmarked)
| Profile | RAM/VRAM | Recommended model class | Context practical | Concurrency | UX expectation |
|---|---|---|---:|---:|---|
| Minimum (MVP target) | 16GB RAM, CPU-only | 3B-7B Q4 | 4k-8k | 1 | Slow but usable via async jobs + SSE/poll |
| Recommended | 32GB RAM, CPU-only | 7B-14B Q4/Q5 | 8k-16k | 1-2 | Better quality, still async |
| GPU accelerated | 8-12GB VRAM (+16GB RAM) | 7B-14B Q4/Q5 | 8k-32k* | 1-3 | Good interactive latency |
| High | 16-24GB VRAM | 14B+ | 16k-32k* | 2-4 | Best local quality |

\*Context depends on model/runtime; validate per model. Performance numbers intentionally omitted (unverified).

## 6. Context & Memory Budget
- Default generation budget example (8k context): system+schema 15%, canon facts 15%, current artifact 25%, retrieved chunks 15%, summary 10%, recent messages 20%.
- If overflow: drop oldest non-canon messages first, then retrieved chunks; never drop schema/canon IDs/constraints.
- Trigger summarization when estimated tokens > 60% window or >20 turns since last summary.
- Use rolling summaries and canon facts (see `docs/SYSTEM-ARCHITECTURE.md` memory section).

## 7. Reliability Controls
- Structured output: JSON schema validation + repair retry (max 2).
- Timeouts: provider call timeout configurable; worker hard timeout higher.
- Circuit breaker: disable unhealthy provider temporarily; mark runs `failed_recoverable`.
- Caching: optional prompt-template cache; no caching of user-private outputs across workspaces.
- Usage tracking: tokens/latency/model/status per run in `usage_records` (cost 0 for local).

## 8. Bengali/English Quality Strategy
- Prompt templates include Bengali natural-dialogue anchors and cultural/context instructions.
- Example style anchor (BN): `আরে ভাই, এত টেনশন কিসের? কাজটা সহজ করে শুরু করি।`
- Mixed mode allowed (`bn-en`) when user requests; reviewer checks awkward mixing.
- Evaluate with fixed dataset/rubric before promoting model defaults (see Testing/QA).

## 9. Fallback Behavior
- No API key / no external provider: remain on Ollama.
- Model missing: show actionable setup state (“pull model X”) and keep project editable.
- OOM/timeout: fail recoverable, suggest smaller quant/model profile.
- Provider disabled: block new runs, preserve existing artifacts.

## 10. Configuration
Per workspace/provider:
- provider type, base URL (internal/local), enabled, default model per task, timeout, max concurrency, context limit.
- Secrets encrypted at rest, write-only in UI/API.
- Safe defaults: local Ollama only, no external endpoints.
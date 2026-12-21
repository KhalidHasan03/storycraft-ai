# API Specification

> Status: Phase 0 contract (not implemented/tested).  
> Base URL: `/api/v1` (browser-facing, Laravel). Internal AI URL: `/internal/v1` (private network only).  
> Auth: Sanctum SPA cookie + CSRF for browser; HMAC service token for internal.

## 1. Conventions
- **Content-Type:** `application/json` unless file download.
- **Envelope:** success `{ "data": ..., "meta": {...} }`; error `{ "error": { "code": "...", "message": "...", "details": [...] } }`.
- **IDs:** UUID.
- **Pagination:** cursor (`?cursor=&limit=20`, max 100). Meta: `{next_cursor, prev_cursor, limit}`.
- **Idempotency:** `Idempotency-Key` header required for generate/export/retry endpoints.
- **Rate limits:** auth endpoints stricter; generation endpoints per workspace/user (configurable). 429 with retry-after.
- **AuthZ:** every resource scoped by workspace membership/role; project ownership through workspace.

## 2. Authentication
| Method | Path | Purpose | Request | Response |
|---|---|---|---|---|
| POST | /auth/register | Create user | `{name,email,password,locale?}` | 201 user + session |
| POST | /auth/login | Login | `{email,password}` | 200 user |
| POST | /auth/logout | Logout | - | 204 |
| GET | /auth/me | Current user | - | user + workspaces |
| POST | /auth/forgot-password | Reset request | `{email}` | 202 |
| POST | /auth/reset-password | Reset | `{token,email,password,password_confirmation}` | 200 |

Errors: 401 unauthenticated, 422 validation, 429 throttled.

## 3. Workspaces / Projects
| Method | Path | Notes |
|---|---|---|
| GET | /workspaces | list my workspaces |
| POST | /workspaces | create `{name}` |
| GET | /workspaces/{workspaceId} | details + role |
| PATCH | /workspaces/{workspaceId} | admin/owner |
| GET | /workspaces/{workspaceId}/projects | list/filter `?status=&q=&type=` |
| POST | /workspaces/{workspaceId}/projects | `{title,type,language_mode,bn|en|mixed}` |
| GET | /projects/{projectId} | project detail |
| PATCH | /projects/{projectId} | update metadata |
| DELETE | /projects/{projectId} | soft delete/archive |

## 4. Conversations / Messages / Chat
| Method | Path | Notes |
|---|---|---|
| GET | /projects/{projectId}/conversations | list |
| POST | /projects/{projectId}/conversations | `{title?,stage?}` |
| GET | /conversations/{conversationId} | with recent messages summary |
| GET | /conversations/{conversationId}/messages | cursor list |
| POST | /conversations/{conversationId}/messages | `{content_md,content_json?,stage?,locale?}` saves user message; may trigger async generation |

Message response fields: `id,role,content_md,content_json,token_est,meta_json,created_at`.

## 5. Generation / Jobs / SSE
| Method | Path | Purpose |
|---|---|---|
| POST | /projects/{projectId}/generate/{stage} | Start generation. Stages: `brief,story,script,characters,storyboard,prompts,content_package,review` |
| GET | /jobs/{jobId} | Poll status |
| GET | /projects/{projectId}/jobs | List recent jobs |
| POST | /jobs/{jobId}/cancel | Cancel queued/running |
| POST | /jobs/{jobId}/retry | Retry failed/recoverable (new idempotency key required) |
| GET | /jobs/{jobId}/events | SSE stream (primary) |

### Generate Request
```json
{
  "conversation_id":"uuid",
  "input":{"idea_text":"...","instruction":"...","target_platform":"youtube_shorts"},
  "source_artifact_ids":{"brief_version_id":"uuid"},
  "options":{"locale":"bn","tone":"funny","regenerate_section":"scene_2"}
}
```
Response `202`: `{data:{job:{id,status,stage,project_id},run:{id,status}}}`.

### SSE Events (`GET /jobs/{id}/events`)
Headers: `Accept: text/event-stream`, `Last-Event-ID` supported.
Events:
- `job.queued` `{job_id,status,stage}`
- `job.running` `{job_id,node,percent?}`
- `job.token` `{job_id,delta}` (optional, when streaming)
- `job.artifact_draft` `{job_id,artifact_type,artifact_id,version}`
- `job.completed` `{job_id,artifact_type,artifact_id,version}`
- `job.failed` `{job_id,code,message,recoverable}`
Heartbeat: `: ping` every 15s. Nginx must disable buffering.

### Polling Fallback
`GET /jobs/{id}` returns `{id,status,stage,progress,artifact_ref,error,updated_at}`.

## 6. Artifacts (Versioned)
| Method | Path | Notes |
|---|---|---|
| GET | /projects/{projectId}/briefs | list versions |
| GET | /briefs/{id} | detail |
| POST | /briefs/{id}/approve | promote to canon |
| GET | /projects/{projectId}/stories | versions |
| GET/PUT | /stories/{id} | read/edit draft (new draft version on save) |
| POST | /stories/{id}/approve | approve |
| GET/POST/PUT | scripts endpoints | same pattern |
| GET | /projects/{projectId}/characters | list containers |
| POST | /projects/{projectId}/characters | create |
| GET/PUT | /characters/{id} | container/profile |
| GET | /characters/{id}/versions | versions |
| POST | /character-versions/{id}/approve | approve |
| GET | /projects/{projectId}/storyboards | list |
| GET | /storyboards/{id} | includes scenes/shots |
| PUT | /scenes/{id} | edit scene (creates storyboard draft version per policy) |
| GET | /projects/{projectId}/prompts | filter by target/source |
| PUT | /prompts/{id} | edit prompt |
| GET | /projects/{projectId}/documents | production docs |

Versioning rule: edits to approved artifact create new draft version; approve endpoint enforces role and consistency checks.

## 7. Reviews
| Method | Path | Notes |
|---|---|---|
| POST | /projects/{projectId}/reviews | `{artifact_type,artifact_id,rubric_profile?}` async job |
| GET | /projects/{projectId}/reviews | list |
| GET | /reviews/{id} | ReviewReport |

## 8. Exports
| Method | Path | Notes |
|---|---|---|
| POST | /projects/{projectId}/exports | `{format,artifact_refs,options,locale}` returns 202 export job |
| GET | /exports/{id} | status |
| GET | /exports/{id}/download | signed/authorized download stream |

Formats: `md,pdf,docx,json`. Export includes selected approved/draft versions explicitly.

## 9. Settings / Providers
| Method | Path | Notes |
|---|---|---|
| GET | /workspaces/{workspaceId}/settings | workspace settings |
| PATCH | /workspaces/{workspaceId}/settings | update |
| GET | /workspaces/{workspaceId}/providers | list (secrets never returned) |
| POST | /workspaces/{workspaceId}/providers | create config |
| PATCH | /providers/{id} | update/enable; secret write-only |
| POST | /providers/{id}/test | connectivity test (async/sync small) |

## 10. Internal AI Service Contract (`/internal/v1`, private)
Auth: `X-Service-Id`, `X-Timestamp`, `X-Nonce`, `X-Signature` (HMAC-SHA256 over method+path+timestamp+nonce+body hash). Reject skew > 5 min or replayed nonce.

| Method | Path | Purpose |
|---|---|---|
| POST | /runs | Start/execute stage run |
| GET | /runs/{runId} | Run status/result |
| POST | /runs/{runId}/cancel | Cancel |
| POST | /runs/{runId}/resume | Resume from checkpoint |
| GET | /health | liveness/readiness |

### Internal Run Request
```json
{
  "run_id":"uuid","workspace_id":"uuid","project_id":"uuid","stage":"script",
  "locale":"bn","prompt_version":"script.bn.v1",
  "model_profile":{"provider":"ollama","model":"<verified>","temperature":0.7},
  "canon":{"facts":[],"summary":"..."},
  "inputs":{"brief":{},"story":{},"characters":[],"instruction":"..."},
  "callback_url":"https://backend/internal-callback/not-used-in-mvp",
  "idempotency_key":"..."
}
```
MVP delivery: Laravel submits run and polls AI run status OR receives internal callback; final persistence happens in Laravel transaction.

## 11. Error Codes
| HTTP | Code | Meaning |
|---:|---|---|
| 400 | invalid_request | malformed input |
| 401 | unauthenticated | missing/invalid session |
| 403 | forbidden | policy/workspace denied |
| 404 | not_found | resource missing/scoped out |
| 409 | conflict | idempotency/state conflict |
| 422 | validation_failed | field/schema invalid |
| 429 | rate_limited | throttled |
| 500 | internal_error | unexpected |
| 503 | provider_unavailable | model/AI service unavailable |

## 12. Contract Rules
- No browser calls to Ollama or AI service.
- All generation writes are versioned drafts.
- Approval endpoints are explicit and audited.
- Export/download URLs must be authorized and expiring.
- OpenAPI 3.1 spec is a required P1 deliverable (this doc is the source contract).
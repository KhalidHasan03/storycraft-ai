# Deployment & Operations

> Status: Phase 0 runbook/spec. Not executed.

## 1. Deployment Topology (MVP Single Node)
Docker Compose services:
- `nginx` (public 80/443)
- `frontend` (Next.js)
- `backend` (Laravel API + queue worker profile)
- `ai-service` (FastAPI)
- `postgres` (16)
- `redis` (7)
- `minio` (S3-compatible)
- `ollama` (optional profile `with-ollama`)

See `docs/diagrams/deployment.mmd`.

## 2. Network/Ports
- Public: Nginx only.
- Private Docker network: backend, ai-service, postgres, redis, minio, ollama.
- AI service and Ollama must not be directly exposed publicly.

## 3. Environment & Secrets
- Use `.env` files per service (not committed); provide `.env.example` in implementation phase.
- Secrets: DB password, app key, MinIO keys, HMAC service secret, optional provider keys.
- Rotate HMAC/service keys and provider keys; audit rotations.

## 4. Persistent Volumes
- `postgres_data`
- `minio_data`
- `ollama_data`
- `backend_storage` (if local temp files used)

## 5. Startup Order
1. postgres, redis, minio, ollama
2. backend migrations
3. backend API
4. ai-service
5. frontend
6. nginx

Health checks required for all services.

## 6. SSE / Proxy Config
- Nginx location for SSE: disable buffering (`proxy_buffering off;`), set `X-Accel-Buffering: no`, long read timeout.
- Keep polling fallback enabled.

## 7. Observability
- JSON logs with `request_id`, `run_id`, `workspace_id`.
- Metrics: request latency, queue depth, job failures, run duration, token usage.
- Health endpoints: `/health` (liveness), `/ready` (dependencies).
- Alerts (minimum): DB down, queue stuck, AI service unhealthy, disk usage high.

## 8. Backups
- Postgres: nightly `pg_dump` compressed, retain 7 daily / 4 weekly.
- MinIO: bucket versioning or scheduled mirror backup.
- Store backups encrypted off-host.
- Backup metadata: timestamp, checksum, schema version.

## 9. Restore Runbook (Documented)
1. Stop writers (backend workers/ai-service).
2. Restore Postgres dump to new DB.
3. Restore MinIO objects/bucket.
4. Run migrations only if required for forward compatibility.
5. Validate health + sample project read/export.
6. Re-enable workers.

Restore drill status: **not executed**.

## 10. Operations Runbooks
- **Model pull:** `ollama pull <verified-tag>`; record digest/license gate.
- **Stuck jobs:** requeue `failed_recoverable`; never duplicate canon promotion.
- **Secret rotation:** rotate HMAC/provider keys; restart affected services.
- **Disk pressure:** clean expired exports/temp files; expand volume.

## 11. Security Ops
- TLS cert renewal (Let's Encrypt/managed).
- Least-privilege DB/MinIO credentials.
- Regular dependency updates/scans.
- Audit log review for provider config/exports/auth anomalies.

## 12. Scaling Path (Post-MVP)
- Separate worker containers.
- Managed Postgres/Redis/MinIO.
- Horizontal API workers; single-node Ollama remains bottleneck unless GPU node pool added.
- Optional vector retrieval service only if Phase 2 justifies.
import hashlib
import hmac
import json
import time

from fastapi.testclient import TestClient

from app.main import app
from app.store import run_store


SERVICE_ID = "laravel-backend"
SECRET = "replace_with_strong_shared_secret"


def sign(method: str, path: str, body: bytes, timestamp: str, nonce: str, secret: str = SECRET) -> str:
    body_hash = hashlib.sha256(body).hexdigest()
    canonical = f"{method}\n{path}\n{timestamp}\n{nonce}\n{body_hash}"
    return hmac.new(secret.encode("utf-8"), canonical.encode("utf-8"), hashlib.sha256).hexdigest()


def headers(method: str, path: str, body: bytes, timestamp: str | None = None, nonce: str | None = None, signature: str | None = None):
    ts = timestamp or str(int(time.time()))
    n = nonce or f"nonce-{ts}-{method}-{path}"
    sig = signature or sign(method, path, body, ts, n)
    return {
        "X-Service-Id": SERVICE_ID,
        "X-Timestamp": ts,
        "X-Nonce": n,
        "X-Signature": sig,
        "Content-Type": "application/json",
    }


def payload(run_id: str = "11111111-1111-1111-1111-111111111111", idempotency_key: str = "idem-1"):
    return {
        "run_id": run_id,
        "workspace_id": "22222222-2222-2222-2222-222222222222",
        "project_id": "33333333-3333-3333-3333-333333333333",
        "stage": "script",
        "locale": "bn",
        "prompt_version": "script.bn.v1",
        "model_profile": {"provider": "ollama", "model": "<verified>", "temperature": 0.7},
        "canon": {"facts": [], "summary": "..."},
        "inputs": {"brief": {}, "story": {}, "characters": [], "instruction": "..."},
        "callback_url": "https://backend/internal-callback/not-used-in-mvp",
        "idempotency_key": idempotency_key,
    }


def test_health_and_ready():
    client = TestClient(app)
    health = client.get("/health")
    ready = client.get("/ready")
    assert health.status_code == 200
    assert health.json()["data"]["status"] == "ok"
    assert ready.status_code == 200
    assert ready.json()["data"]["status"] == "ready"


def test_missing_signature_rejected():
    client = TestClient(app)
    body = json.dumps(payload()).encode("utf-8")
    response = client.post("/internal/v1/runs", content=body, headers={"Content-Type": "application/json"})
    assert response.status_code == 401
    assert response.json()["error"]["code"] == "unauthenticated"


def test_bad_signature_rejected():
    client = TestClient(app)
    body = json.dumps(payload()).encode("utf-8")
    hdrs = headers("POST", "/internal/v1/runs", body, signature="bad")
    response = client.post("/internal/v1/runs", content=body, headers=hdrs)
    assert response.status_code == 401
    assert response.json()["error"]["code"] == "unauthenticated"


def test_stale_timestamp_rejected():
    client = TestClient(app)
    body = json.dumps(payload()).encode("utf-8")
    old_ts = str(int(time.time()) - 301)
    hdrs = headers("POST", "/internal/v1/runs", body, timestamp=old_ts)
    response = client.post("/internal/v1/runs", content=body, headers=hdrs)
    assert response.status_code == 401
    assert response.json()["error"]["code"] == "unauthenticated"


def test_replay_nonce_rejected():
    client = TestClient(app)
    run_store.reset()
    body = json.dumps(payload(idempotency_key="idem-replay")).encode("utf-8")
    hdrs = headers("POST", "/internal/v1/runs", body, nonce="fixed-nonce")
    first = client.post("/internal/v1/runs", content=body, headers=hdrs)
    second = client.post("/internal/v1/runs", content=body, headers=hdrs)
    assert first.status_code == 202
    assert second.status_code == 409
    assert second.json()["error"]["code"] == "conflict"

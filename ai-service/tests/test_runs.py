import hashlib
import hmac
import json
import time

from fastapi.testclient import TestClient

from app.main import app
from app.store import run_store


SERVICE_ID = "laravel-backend"
SECRET = "replace_with_strong_shared_secret"


def sign(method: str, path: str, body: bytes, timestamp: str, nonce: str) -> str:
    body_hash = hashlib.sha256(body).hexdigest()
    canonical = f"{method}\n{path}\n{timestamp}\n{nonce}\n{body_hash}"
    return hmac.new(SECRET.encode("utf-8"), canonical.encode("utf-8"), hashlib.sha256).hexdigest()


def headers(method: str, path: str, body: bytes, nonce: str | None = None):
    ts = str(int(time.time()))
    n = nonce or f"nonce-{ts}-{path}"
    sig = sign(method, path, body, ts, n)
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


def test_create_run_returns_queued_stub():
    client = TestClient(app)
    run_store.reset()
    body = json.dumps(payload()).encode("utf-8")
    response = client.post("/internal/v1/runs", content=body, headers=headers("POST", "/internal/v1/runs", body, nonce="n1"))
    assert response.status_code == 202
    data = response.json()["data"]["run"]
    assert data["status"] == "queued"
    assert data["run_id"] == payload()["run_id"]
    assert response.json()["meta"]["idempotent_replay"] is False


def test_idempotency_replays_same_run():
    client = TestClient(app)
    run_store.reset()
    body = json.dumps(payload(run_id="aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa", idempotency_key="same-key")).encode("utf-8")
    first = client.post("/internal/v1/runs", content=body, headers=headers("POST", "/internal/v1/runs", body, nonce="n2"))
    second = client.post("/internal/v1/runs", content=body, headers=headers("POST", "/internal/v1/runs", body, nonce="n3"))
    assert first.status_code == 202
    assert second.status_code == 202
    assert first.json()["data"]["run"]["run_id"] == second.json()["data"]["run"]["run_id"]
    assert second.json()["meta"]["idempotent_replay"] is True


def test_same_idempotency_key_different_run_conflicts():
    client = TestClient(app)
    run_store.reset()
    body1 = json.dumps(payload(run_id="aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa", idempotency_key="conflict-key")).encode("utf-8")
    body2 = json.dumps(payload(run_id="bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb", idempotency_key="conflict-key")).encode("utf-8")
    first = client.post("/internal/v1/runs", content=body1, headers=headers("POST", "/internal/v1/runs", body1, nonce="n4"))
    second = client.post("/internal/v1/runs", content=body2, headers=headers("POST", "/internal/v1/runs", body2, nonce="n5"))
    assert first.status_code == 202
    assert second.status_code == 409
    assert second.json()["error"]["code"] == "conflict"


def test_get_cancel_resume_and_not_found():
    client = TestClient(app)
    run_store.reset()
    run_id = "cccccccc-cccc-cccc-cccc-cccccccccccc"
    body = json.dumps(payload(run_id=run_id, idempotency_key="flow-key")).encode("utf-8")
    created = client.post("/internal/v1/runs", content=body, headers=headers("POST", "/internal/v1/runs", body, nonce="n6"))
    assert created.status_code == 202

    get_body = b""
    got = client.get(f"/internal/v1/runs/{run_id}", headers=headers("GET", f"/internal/v1/runs/{run_id}", get_body, nonce="n7"))
    assert got.status_code == 200
    assert got.json()["data"]["run"]["status"] == "queued"

    cancel = client.post(f"/internal/v1/runs/{run_id}/cancel", content=b"", headers={**headers("POST", f"/internal/v1/runs/{run_id}/cancel", b"", nonce="n8"), "Content-Type": "application/json"})
    assert cancel.status_code == 200
    assert cancel.json()["data"]["run"]["status"] == "cancelled"

    resume = client.post(f"/internal/v1/runs/{run_id}/resume", content=b"", headers={**headers("POST", f"/internal/v1/runs/{run_id}/resume", b"", nonce="n9"), "Content-Type": "application/json"})
    assert resume.status_code == 200
    assert resume.json()["data"]["run"]["status"] == "queued"

    missing = client.get("/internal/v1/runs/does-not-exist", headers=headers("GET", "/internal/v1/runs/does-not-exist", b"", nonce="n10"))
    assert missing.status_code == 404
    assert missing.json()["error"]["code"] == "not_found"


def test_validation_error_envelope():
    client = TestClient(app)
    run_store.reset()
    body = json.dumps({"run_id": "only-this"}).encode("utf-8")
    response = client.post("/internal/v1/runs", content=body, headers=headers("POST", "/internal/v1/runs", body, nonce="n11"))
    assert response.status_code == 422
    err = response.json()["error"]
    assert err["code"] == "validation_failed"
    assert isinstance(err["details"], list)

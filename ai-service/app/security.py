import hashlib
import hmac
import threading
import time
from typing import Dict

from fastapi import HTTPException, Request

from .config import Settings


class NonceStore:
    def __init__(self) -> None:
        self._items: Dict[str, float] = {}
        self._lock = threading.Lock()

    def add_if_new(self, key: str, ttl_seconds: int) -> bool:
        now = time.time()
        expires_at = now + ttl_seconds
        with self._lock:
            expired = [k for k, v in self._items.items() if v <= now]
            for k in expired:
                del self._items[k]
            if key in self._items:
                return False
            self._items[key] = expires_at
            return True


nonce_store = NonceStore()


def _body_sha256(body: bytes) -> str:
    return hashlib.sha256(body).hexdigest()


def _canonical_string(method: str, path: str, timestamp: str, nonce: str, body_hash: str) -> str:
    return f"{method.upper()}\n{path}\n{timestamp}\n{nonce}\n{body_hash}"


def _signature(secret: str, canonical: str) -> str:
    return hmac.new(secret.encode("utf-8"), canonical.encode("utf-8"), hashlib.sha256).hexdigest()


def verify_internal_request(request: Request, body: bytes, settings: Settings) -> None:
    service_id = request.headers.get("X-Service-Id")
    timestamp = request.headers.get("X-Timestamp")
    nonce = request.headers.get("X-Nonce")
    provided_signature = request.headers.get("X-Signature")

    if not service_id or not timestamp or not nonce or not provided_signature:
        raise HTTPException(
            status_code=401,
            detail={"code": "unauthenticated", "message": "Missing authentication headers", "details": []},
        )

    if service_id != settings.ai_service_id:
        raise HTTPException(
            status_code=401,
            detail={"code": "unauthenticated", "message": "Invalid service identity", "details": []},
        )

    try:
        ts_int = int(timestamp)
    except ValueError as exc:
        raise HTTPException(
            status_code=401,
            detail={"code": "unauthenticated", "message": "Invalid timestamp", "details": []},
        ) from exc

    now = int(time.time())
    if abs(now - ts_int) > settings.ai_service_hmac_max_skew_seconds:
        raise HTTPException(
            status_code=401,
            detail={"code": "unauthenticated", "message": "Timestamp skew too large", "details": []},
        )

    path = request.url.path
    canonical = _canonical_string(request.method, path, timestamp, nonce, _body_sha256(body))
    expected = _signature(settings.ai_service_hmac_secret, canonical)
    if not hmac.compare_digest(expected, provided_signature):
        raise HTTPException(
            status_code=401,
            detail={"code": "unauthenticated", "message": "Invalid signature", "details": []},
        )

    nonce_key = f"{service_id}:{nonce}"
    if not nonce_store.add_if_new(nonce_key, settings.ai_service_nonce_ttl_seconds):
        raise HTTPException(
            status_code=409,
            detail={"code": "conflict", "message": "Replay detected", "details": []},
        )

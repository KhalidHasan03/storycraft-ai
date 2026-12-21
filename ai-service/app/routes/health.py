from fastapi import APIRouter

from ..config import get_settings

router = APIRouter(tags=["health"])


@router.get("/health")
def health():
    return {"data": {"status": "ok"}, "meta": {}}


@router.get("/ready")
def ready():
    settings = get_settings()
    checks = {
        "config_loaded": bool(settings.ai_service_id),
        "hmac_secret_configured": bool(settings.ai_service_hmac_secret),
    }
    ready_state = all(checks.values())
    return {"data": {"status": "ready" if ready_state else "not_ready", "checks": checks}, "meta": {}}

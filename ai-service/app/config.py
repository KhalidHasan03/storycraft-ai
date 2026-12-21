from pydantic import BaseModel


class Settings(BaseModel):
    app_env: str = "local"
    ai_service_id: str = "laravel-backend"
    ai_service_hmac_secret: str = "replace_with_strong_shared_secret"
    ai_service_hmac_max_skew_seconds: int = 300
    ai_service_nonce_ttl_seconds: int = 600


def get_settings() -> Settings:
    import os

    return Settings(
        app_env=os.getenv("APP_ENV", "local"),
        ai_service_id=os.getenv("AI_SERVICE_ID", "laravel-backend"),
        ai_service_hmac_secret=os.getenv("AI_SERVICE_HMAC_SECRET", "replace_with_strong_shared_secret"),
        ai_service_hmac_max_skew_seconds=int(os.getenv("AI_SERVICE_HMAC_MAX_SKEW_SECONDS", "300")),
        ai_service_nonce_ttl_seconds=int(os.getenv("AI_SERVICE_NONCE_TTL_SECONDS", "600")),
    )

from fastapi import FastAPI, HTTPException, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse

from .routes.health import router as health_router
from .routes.runs import router as runs_router

app = FastAPI(title="StoryCraft AI Service", version="0.1.0")
app.include_router(health_router)
app.include_router(runs_router)


@app.exception_handler(HTTPException)
async def http_exception_handler(_: Request, exc: HTTPException):
    detail = exc.detail
    if isinstance(detail, dict) and "code" in detail and "message" in detail:
        error = {
            "code": detail.get("code", "invalid_request"),
            "message": detail.get("message", "Request failed"),
            "details": detail.get("details", []),
        }
    else:
        code = "invalid_request"
        if exc.status_code == 401:
            code = "unauthenticated"
        elif exc.status_code == 403:
            code = "forbidden"
        elif exc.status_code == 404:
            code = "not_found"
        elif exc.status_code == 409:
            code = "conflict"
        elif exc.status_code == 429:
            code = "rate_limited"
        elif exc.status_code >= 500:
            code = "internal_error"
        error = {"code": code, "message": str(detail), "details": []}
    return JSONResponse(status_code=exc.status_code, content={"error": error})


@app.exception_handler(RequestValidationError)
async def validation_exception_handler(_: Request, exc: RequestValidationError):
    return JSONResponse(
        status_code=422,
        content={
            "error": {
                "code": "validation_failed",
                "message": "Validation failed",
                "details": exc.errors(),
            }
        },
    )

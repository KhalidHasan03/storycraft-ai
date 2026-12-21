from fastapi import APIRouter, Depends, HTTPException, Request

from ..config import Settings, get_settings
from ..schemas import InternalRunRequest
from ..security import verify_internal_request
from ..store import run_store

router = APIRouter(prefix="/internal/v1", tags=["internal-runs"])


async def require_internal_auth(request: Request, settings: Settings = Depends(get_settings)) -> None:
    body = await request.body()
    verify_internal_request(request, body, settings)


@router.post("/runs", status_code=202)
async def create_run(payload: InternalRunRequest, _: None = Depends(require_internal_auth)):
    record, created = run_store.create_or_get(payload)
    if not created and record.run_id != payload.run_id:
        raise HTTPException(
            status_code=409,
            detail={
                "code": "conflict",
                "message": "Idempotency key already used for a different run",
                "details": [],
            },
        )
    response = {
        "data": {
            "run": record.model_dump(),
        },
        "meta": {"idempotent_replay": not created},
    }
    return response


@router.get("/runs/{run_id}")
async def get_run(run_id: str, _: None = Depends(require_internal_auth)):
    record = run_store.get(run_id)
    if record is None:
        raise HTTPException(
            status_code=404,
            detail={"code": "not_found", "message": "Run not found", "details": []},
        )
    return {"data": {"run": record.model_dump()}, "meta": {}}


@router.post("/runs/{run_id}/cancel")
async def cancel_run(run_id: str, _: None = Depends(require_internal_auth)):
    record = run_store.cancel(run_id)
    if record is None:
        raise HTTPException(
            status_code=404,
            detail={"code": "not_found", "message": "Run not found", "details": []},
        )
    return {"data": {"run": record.model_dump()}, "meta": {}}


@router.post("/runs/{run_id}/resume")
async def resume_run(run_id: str, _: None = Depends(require_internal_auth)):
    record = run_store.resume(run_id)
    if record is None:
        raise HTTPException(
            status_code=404,
            detail={"code": "not_found", "message": "Run not found", "details": []},
        )
    return {"data": {"run": record.model_dump()}, "meta": {}}

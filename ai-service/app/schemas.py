from typing import Any, Dict, List, Literal, Optional

from pydantic import BaseModel, ConfigDict, Field


class ErrorBody(BaseModel):
    code: str
    message: str
    details: List[Any] = Field(default_factory=list)


class ErrorEnvelope(BaseModel):
    error: ErrorBody


class Meta(BaseModel):
    model_config = ConfigDict(extra="allow")


class SuccessEnvelope(BaseModel):
    data: Dict[str, Any]
    meta: Dict[str, Any] = Field(default_factory=dict)


class ModelProfile(BaseModel):
    model_config = ConfigDict(extra="forbid")

    provider: str
    model: str
    temperature: Optional[float] = None


class Canon(BaseModel):
    model_config = ConfigDict(extra="allow")

    facts: List[Any] = Field(default_factory=list)
    summary: Optional[str] = None


class RunInputs(BaseModel):
    model_config = ConfigDict(extra="allow")

    brief: Optional[Dict[str, Any]] = None
    story: Optional[Dict[str, Any]] = None
    characters: Optional[List[Any]] = None
    instruction: Optional[str] = None


class InternalRunRequest(BaseModel):
    model_config = ConfigDict(extra="forbid")

    run_id: str
    workspace_id: str
    project_id: str
    stage: str
    locale: Optional[str] = None
    prompt_version: Optional[str] = None
    model_profile: ModelProfile
    canon: Canon
    inputs: RunInputs
    callback_url: Optional[str] = None
    idempotency_key: str


class RunRecord(BaseModel):
    run_id: str
    workspace_id: str
    project_id: str
    stage: str
    status: Literal["queued", "running", "cancelled", "completed", "failed"]
    idempotency_key: str
    locale: Optional[str] = None
    prompt_version: Optional[str] = None

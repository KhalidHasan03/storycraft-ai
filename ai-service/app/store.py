import threading
from typing import Dict, Optional, Tuple

from .schemas import InternalRunRequest, RunRecord


class RunStore:
    def __init__(self) -> None:
        self._by_id: Dict[str, RunRecord] = {}
        self._by_idempotency: Dict[str, str] = {}
        self._lock = threading.Lock()

    def create_or_get(self, payload: InternalRunRequest) -> Tuple[RunRecord, bool]:
        with self._lock:
            existing_run_id = self._by_idempotency.get(payload.idempotency_key)
            if existing_run_id:
                return self._by_id[existing_run_id], False
            record = RunRecord(
                run_id=payload.run_id,
                workspace_id=payload.workspace_id,
                project_id=payload.project_id,
                stage=payload.stage,
                status="queued",
                idempotency_key=payload.idempotency_key,
                locale=payload.locale,
                prompt_version=payload.prompt_version,
            )
            self._by_id[record.run_id] = record
            self._by_idempotency[payload.idempotency_key] = record.run_id
            return record, True

    def get(self, run_id: str) -> Optional[RunRecord]:
        with self._lock:
            return self._by_id.get(run_id)

    def cancel(self, run_id: str) -> Optional[RunRecord]:
        with self._lock:
            record = self._by_id.get(run_id)
            if record is None:
                return None
            updated = record.model_copy(update={"status": "cancelled"})
            self._by_id[run_id] = updated
            return updated

    def resume(self, run_id: str) -> Optional[RunRecord]:
        with self._lock:
            record = self._by_id.get(run_id)
            if record is None:
                return None
            updated = record.model_copy(update={"status": "queued"})
            self._by_id[run_id] = updated
            return updated

    def reset(self) -> None:
        with self._lock:
            self._by_id.clear()
            self._by_idempotency.clear()


run_store = RunStore()

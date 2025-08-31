from __future__ import annotations

import json
from pathlib import Path
from typing import Any, Dict

from fastapi import APIRouter, Depends
from pydantic import BaseModel

from app.core.rbac import Role, require_role


router = APIRouter(prefix="/admin", tags=["admin"]) 


CONFIG_PATH = Path("/app/storage/config.json")


class SettingsPayload(BaseModel):
	temperature: float = 0.2
	max_tokens: int = 1024
	system_prompt: str = "You are a helpful assistant that only uses provided context."


def read_config() -> Dict[str, Any]:
	if CONFIG_PATH.exists():
		return json.loads(CONFIG_PATH.read_text())
	return {}


def write_config(data: Dict[str, Any]) -> None:
	CONFIG_PATH.parent.mkdir(parents=True, exist_ok=True)
	CONFIG_PATH.write_text(json.dumps(data, indent=2))


@router.get("/settings", dependencies=[Depends(require_role(Role.ADMIN))])
def get_settings():
	return read_config()


@router.put("/settings", dependencies=[Depends(require_role(Role.ADMIN))])
def update_settings(payload: SettingsPayload):
	data = read_config()
	data.update(payload.model_dump())
	write_config(data)
	return {"ok": True}


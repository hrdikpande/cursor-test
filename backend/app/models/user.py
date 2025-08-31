from __future__ import annotations

from typing import Optional

from pydantic import BaseModel, Field


class User(BaseModel):
	username: str
	full_name: Optional[str] = None
	role: int = 0
	is_active: bool = True


class UserInDB(User):
	password_hash: str = Field(repr=False)


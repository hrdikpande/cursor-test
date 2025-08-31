from __future__ import annotations

from enum import IntEnum
from typing import Optional

from fastapi import Depends, HTTPException, status

from app.dependencies import get_current_user


class Role(IntEnum):
	OWNER = 3
	ADMIN = 2
	EDITOR = 1
	USER = 0


def require_role(min_role: Role):
	def dependency(user = Depends(get_current_user)):
		role_value: int = int(user.get("role", Role.USER))
		if role_value < int(min_role):
			raise HTTPException(status_code=status.HTTP_403_FORBIDDEN, detail="Insufficient role")
		return user
	return dependency


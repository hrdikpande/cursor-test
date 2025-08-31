from __future__ import annotations

from typing import Any, Dict, Optional

from fastapi import APIRouter, HTTPException
from pydantic import BaseModel

from app.core.config import settings
from app.core.security import create_access_token, hash_password, verify_password


router = APIRouter(prefix="/auth", tags=["auth"])


class LoginRequest(BaseModel):
	username: str
	password: str


class TokenResponse(BaseModel):
	access_token: str
	token_type: str = "bearer"


# Demo: single admin user from env. Replace with DB lookup in production.
_admin_username = settings.admin_username or "admin"
_admin_password_hash = hash_password(settings.admin_password or "admin")


@router.post("/login", response_model=TokenResponse)
def login(payload: LoginRequest):
	if payload.username != _admin_username or not verify_password(payload.password, _admin_password_hash):
		raise HTTPException(status_code=401, detail="Invalid username or password")
	claims: Dict[str, Any] = {"role": 3}
	token = create_access_token(subject=payload.username, claims=claims)
	return TokenResponse(access_token=token)


# OAuth2PasswordBearer compatibility token endpoint
@router.post("/token", response_model=TokenResponse)
def token(payload: LoginRequest):
	return login(payload)


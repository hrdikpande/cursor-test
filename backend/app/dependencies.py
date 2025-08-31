from functools import lru_cache
from typing import Any, Dict

from fastapi import Depends, HTTPException, status
from fastapi.security import OAuth2PasswordBearer

from app.core.security import decode_token
from app.services.rag_service import RAGService


oauth2_scheme = OAuth2PasswordBearer(tokenUrl="/api/v1/auth/token")


@lru_cache(maxsize=1)
def get_rag_service() -> RAGService:
	return RAGService()


def get_current_user(token: str = Depends(oauth2_scheme)) -> Dict[str, Any]:
	try:
		payload = decode_token(token)
		username: str = payload.get("sub")
		if not username:
			raise ValueError("No subject")
		return {
			"username": username,
			"role": payload.get("role", 0),
		}
	except Exception:
		raise HTTPException(status_code=status.HTTP_401_UNAUTHORIZED, detail="Invalid credentials")


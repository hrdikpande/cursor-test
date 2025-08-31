from __future__ import annotations

from typing import Any, Dict, Optional

from fastapi import APIRouter, Depends, HTTPException
from fastapi_limiter.depends import RateLimiter

from app.dependencies import get_rag_service
from app.services.rag_service import RAGService


router = APIRouter(prefix="/chat", tags=["chat"])


@router.post("", dependencies=[Depends(RateLimiter(times=60, seconds=60))])
def chat(payload: Dict[str, Any], rag: RAGService = Depends(get_rag_service)):
	question: Optional[str] = payload.get("question")
	if not question:
		raise HTTPException(status_code=400, detail="question is required")
	response = rag.query(question)
	return response


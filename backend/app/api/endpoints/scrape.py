from __future__ import annotations

from typing import Any, Dict, List

from fastapi import APIRouter, Depends, HTTPException
from fastapi_limiter.depends import RateLimiter

from app.dependencies import get_rag_service
from app.services.rag_service import RAGService
from app.services.scraper import scrape_urls
from urllib.parse import urlparse


router = APIRouter(prefix="/scrape", tags=["scrape"])


@router.post("", dependencies=[Depends(RateLimiter(times=30, seconds=60))])
async def scrape(payload: Dict[str, Any], rag: RAGService = Depends(get_rag_service)):
	urls: List[str] = payload.get("urls", [])
	if not urls:
		raise HTTPException(status_code=400, detail="urls is required")
	for u in urls:
		parts = urlparse(u)
		if parts.scheme not in {"http", "https"} or not parts.netloc:
			raise HTTPException(status_code=400, detail=f"invalid url: {u}")
	results = await scrape_urls(urls)
	added_total = 0
	for url, text in results.items():
		if text.strip():
			added_total += rag.add_raw_text(text, metadata={"url": url})
	return {"chunks_indexed": added_total, "pages": len(urls)}


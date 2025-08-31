from __future__ import annotations

from typing import List

from app.celery_app import celery_app
from app.services.rag_service import RAGService
from app.services.scraper import scrape_urls


@celery_app.task(name="scrape_and_index")
def scrape_and_index(urls: List[str]) -> int:
	import anyio

	async def run() -> int:
		results = await scrape_urls(urls)
		rag = RAGService()
		added = 0
		for url, text in results.items():
			if text.strip():
				added += rag.add_raw_text(text, metadata={"url": url})
		return added

	return anyio.run(run)


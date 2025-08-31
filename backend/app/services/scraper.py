from __future__ import annotations

from typing import Dict, List

import httpx
from bs4 import BeautifulSoup


def extract_visible_text(html: str) -> str:
	soup = BeautifulSoup(html, "html.parser")
	for tag in soup(["script", "style", "noscript", "iframe", "svg", "img", "video", "audio"]):
		tag.decompose()
	text = soup.get_text(separator="\n")
	lines = [line.strip() for line in text.splitlines()]
	return "\n".join([line for line in lines if line])


async def fetch_url(url: str, timeout_s: int = 20) -> str:
	async with httpx.AsyncClient(follow_redirects=True, timeout=timeout_s) as client:
		resp = await client.get(url, headers={"User-Agent": "RAGBot/1.0"})
		resp.raise_for_status()
		return resp.text


async def scrape_urls(urls: List[str]) -> Dict[str, str]:
	results: Dict[str, str] = {}
	for url in urls:
		try:
			html = await fetch_url(url)
			results[url] = extract_visible_text(html)
		except Exception:
			results[url] = ""
	return results


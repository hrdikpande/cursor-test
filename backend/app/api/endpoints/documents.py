from __future__ import annotations

from typing import Optional

from fastapi import APIRouter, Depends, File, HTTPException, UploadFile

from app.dependencies import get_rag_service
from app.services import document_processor
from app.services.rag_service import RAGService


router = APIRouter(prefix="/documents", tags=["documents"])


@router.post("/upload")
async def upload_document(
	file: UploadFile = File(...),
	rag: RAGService = Depends(get_rag_service),
):
	content = await file.read()
	text: Optional[str] = None
	filename = file.filename or "uploaded"
	lower = filename.lower()
	if lower.endswith(".pdf"):
		text = document_processor.read_pdf(content)
	elif lower.endswith(".docx"):
		text = document_processor.read_docx(content)
	elif lower.endswith((".png", ".jpg", ".jpeg", ".webp", ".tif", ".tiff")):
		text = document_processor.read_image_ocr(content)
	else:
		text = document_processor.read_txt(content)

	if not text or not text.strip():
		raise HTTPException(status_code=400, detail="Could not extract text from file")

	added = rag.add_raw_text(text, metadata={"filename": filename})
	return {"chunks_indexed": added}


from __future__ import annotations

from io import BytesIO
from typing import Optional

from docx import Document as DocxDocument
from pdfminer.high_level import extract_text as pdf_extract_text
from PIL import Image
import pytesseract


def read_txt(content: bytes, encoding: str = "utf-8") -> str:
	return content.decode(encoding, errors="ignore")


def read_pdf(content: bytes) -> str:
	return pdf_extract_text(BytesIO(content))


def read_docx(content: bytes) -> str:
	doc = DocxDocument(BytesIO(content))
	return "\n".join([para.text for para in doc.paragraphs])


def read_image_ocr(content: bytes, lang: Optional[str] = None) -> str:
	image = Image.open(BytesIO(content))
	config = ""
	return pytesseract.image_to_string(image, lang=lang, config=config)


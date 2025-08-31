from __future__ import annotations

from typing import Any, Dict, List, Optional

from langchain_community.embeddings import OllamaEmbeddings
from langchain_community.vectorstores import Chroma
from langchain_community.llms import Ollama
from langchain.chains import RetrievalQA
from langchain.text_splitter import RecursiveCharacterTextSplitter
from langchain_core.documents import Document

from app.core.config import settings


class RAGService:
	def __init__(self, persist_directory: Optional[str] = None, model_name: str = "llama3.1"):
		self.persist_directory = persist_directory or settings.chroma_path
		self.embeddings = OllamaEmbeddings(base_url=settings.ollama_base_url, model="nomic-embed-text")
		self.vectorstore = Chroma(
			embedding_function=self.embeddings,
			persist_directory=self.persist_directory,
		)
		self.text_splitter = RecursiveCharacterTextSplitter(
			chunk_size=800,
			chunk_overlap=120,
			separators=["\n\n", "\n", ". ", ".", "!", "?", ",", " "]
		)
		self.llm = Ollama(model=model_name, base_url=settings.ollama_base_url)
		self.qa_chain: Optional[RetrievalQA] = None
		self._ensure_chain()

	def _ensure_chain(self) -> None:
		self.qa_chain = RetrievalQA.from_chain_type(
			llm=self.llm,
			chain_type="stuff",
			retriever=self.vectorstore.as_retriever(search_kwargs={"k": 4}),
			return_source_documents=True,
		)

	def add_raw_text(self, text: str, metadata: Optional[Dict[str, Any]] = None) -> int:
		metadata = metadata or {}
		chunks = self.text_splitter.split_text(text)
		documents = [Document(page_content=chunk, metadata=metadata) for chunk in chunks]
		self.vectorstore.add_documents(documents)
		self.vectorstore.persist()
		return len(documents)

	def add_documents(self, documents: List[Document]) -> int:
		self.vectorstore.add_documents(documents)
		self.vectorstore.persist()
		return len(documents)

	def query(self, question: str, top_k: int = 4) -> Dict[str, Any]:
		if not self.qa_chain:
			self._ensure_chain()
		result = self.qa_chain.invoke({"query": question})
		answer = result.get("result") or result.get("answer")
		sources = [
			{
				"metadata": doc.metadata,
				"content": doc.page_content[:5000],
			}
			for doc in result.get("source_documents", [])
		]
		return {"answer": answer, "sources": sources}


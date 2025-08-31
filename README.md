## Enterprise RAG Chatbot - Monorepo (Backend scaffolded)

### Overview
An enterprise-grade AI chatbot that indexes website content and uploaded documents, and answers strictly from those sources via a Retrieval-Augmented Generation (RAG) pipeline.

### Key Components
- Backend API: FastAPI service providing ingestion, scraping, and chat endpoints
- Vector Store: ChromaDB persisted to disk
- LLM: Ollama-hosted models (e.g., Llama 3.1, Mistral, Phi-3)
- Queue/Cache: Redis for async/background processing (worker placeholder)
- Databases: PostgreSQL (config/state), MongoDB (conversations/telemetry) [planned]
- Frontend: React Admin + Chat UI [planned]

### Run with Docker
1) Copy env: `cp backend/.env.example backend/.env`
2) Start services: `docker compose up -d --build`
3) API available at: `http://localhost:8000` (health: `/healthz`, `/api/v1/health`)

Make sure you have Ollama running with at least one model pulled (e.g. `ollama pull llama3.1`). The compose file runs an `ollama` service, but first run may require model download which can take time.

### API Endpoints (initial)
- POST `/api/v1/chat` { question }: Query RAG over indexed data
- POST `/api/v1/documents/upload` (multipart file): Upload and index document (pdf/docx/txt/image with OCR)
- POST `/api/v1/scrape` { urls: string[] }: Fetch pages, extract text, index
- GET `/healthz` and GET `/api/v1/health`: Health checks

### Security (initial baseline)
- CORS configured from env
- Next milestones: JWT auth, RBAC, rate limiting, input sanitization, audit logging

### Tech Decisions
- Python FastAPI for backend due to rich AI/data ecosystem
- LangChain for modular RAG pipeline; ChromaDB for embedded vector store
- Ollama to run models locally or on-prem
- Redis for caching/queues; Postgres + Mongo for structured + semi-structured data

### Roadmap (Phases)
1. MVP: Ingestion (scrape/upload), RAG chat, persistence, Dockerization
2. Security: JWT, RBAC, rate limiting, input sanitization, secrets management
3. Admin Panel: Configure sites, prompts, parameters; manage users and documents
4. Observability: Analytics dashboards, trace spans, structured logs, metrics
5. Scalability: Background workers, horizontal scaling, caching strategy, SLOs
6. Enterprise Hardening: Backups, retention, data deletion, compliance checks

### Development
- Backend dev server: `uvicorn app.main:app --reload --host 0.0.0.0 --port 8000`
- Python deps in `backend/requirements.txt`

# cursor-test

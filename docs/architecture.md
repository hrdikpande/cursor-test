## System Architecture

### High-Level Diagram (textual)
- Client (Web widget/Admin) -> FastAPI API Gateway
- FastAPI -> RAG Service -> Vector DB (Chroma)
- FastAPI -> Ingestion Service (Scraper + Document Processor + OCR)
- FastAPI -> Databases: PostgreSQL (config), MongoDB (conversations)
- FastAPI/Worker -> Redis (cache, queues)
- FastAPI/Worker -> Ollama (LLM inference)

### RAG Pipeline
1) Ingest content (scrape/upload)
2) Clean, normalize, chunk via RecursiveCharacterTextSplitter
3) Embed with sentence-transformers
4) Store in Chroma with metadata (url, filename, timestamps)
5) Retrieve k chunks per query
6) Generate answer with Ollama LLM constrained to retrieved context

### Data Model (initial)
- Collections/Indexes (Chroma): documents with metadata: { source_type, url|filename, hash, created_at }
- Postgres (planned): sites, users, roles, API keys, parameters, rate limits
- Mongo (planned): conversations, messages, telemetry

### Security & Privacy
- JWT-based auth, role-based access control
- Strict prompt/system message to constrain model to provided context
- Input sanitization for URLs/uploads; content-type and size checks
- TLS termination at ingress; secrets via env or vault
- Rate limiting per tenant/user; audit logging

### Scalability
- Stateless API replicas behind a load balancer
- Redis-backed task queues for long-running ingestion
- Separate vector store volumes per tenant when needed
- Horizontal shard/vector replicas using Chroma/Qdrant/Weaviate as needed


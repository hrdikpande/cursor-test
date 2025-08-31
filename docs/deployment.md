## Deployment

### Local (Docker Compose)
1) `cp backend/.env.example backend/.env`
2) `docker compose up -d --build`

### Kubernetes (outline)
- Build and push images: backend, worker
- Manifests: Deployments, Services, Ingress, ConfigMaps/Secrets, PersistentVolumeClaims for Chroma and Postgres
- HPA for API/worker; node selectors for inference nodes
- Externalized Ollama or GPU-enabled nodes for LLM inference

### Observability
- Structured JSON logs with request IDs and tenant IDs
- Metrics: request latency, RPS, cache hits, vector recall@k, token usage
- Tracing: OpenTelemetry pipeline to collector (Jaeger/Tempo)


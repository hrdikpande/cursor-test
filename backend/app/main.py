from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from redis.asyncio import from_url as redis_from_url
from fastapi_limiter import FastAPILimiter

from app.core.config import settings
from app.api.routes import api_router


app = FastAPI(title=settings.app_name, version="0.1.0")

app.add_middleware(
	CORSMiddleware,
	allow_origins=settings.cors_origins,
	allow_credentials=True,
	allow_methods=["*"],
	allow_headers=["*"],
)


@app.get("/healthz")
def health_check():
	return {"status": "ok", "env": settings.app_env}


app.include_router(api_router, prefix="/api/v1")


@app.on_event("startup")
async def _init_rate_limiter():
	if settings.redis_url:
		redis = redis_from_url(settings.redis_url, encoding="utf-8", decode_responses=True)
		await FastAPILimiter.init(redis)


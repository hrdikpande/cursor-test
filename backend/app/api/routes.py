from fastapi import APIRouter
from app.api.endpoints.chat import router as chat_router
from app.api.endpoints.documents import router as documents_router
from app.api.endpoints.scrape import router as scrape_router
from app.api.endpoints.auth import router as auth_router
from app.api.endpoints.admin import router as admin_router


api_router = APIRouter()


@api_router.get("/health")
def api_health():
	return {"ok": True}

api_router.include_router(chat_router)
api_router.include_router(documents_router)
api_router.include_router(scrape_router)
api_router.include_router(auth_router)
api_router.include_router(admin_router)


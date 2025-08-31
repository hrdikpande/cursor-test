from typing import List, Optional

from pydantic import field_validator
from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
	app_name: str = "Enterprise RAG Chatbot"
	app_env: str = "dev"
	secret_key: str = "change-me"
	cors_origins: List[str] = ["*"]

	postgres_url: Optional[str] = None
	mongo_url: Optional[str] = None
	redis_url: Optional[str] = None

	chroma_path: str = "./storage/chroma"
	ollama_base_url: str = "http://localhost:11434"

	# Security
	jwt_algorithm: str = "HS256"
	access_token_expire_minutes: int = 60

	# Admin demo user (replace with DB-backed auth in production)
	admin_username: Optional[str] = None
	admin_password: Optional[str] = None

	model_config = SettingsConfigDict(
		env_file=".env",
		env_file_encoding="utf-8",
		case_sensitive=False,
		extra="ignore",
	)

	@field_validator("cors_origins", mode="before")
	@classmethod
	def split_cors_origins(cls, value):
		if isinstance(value, str):
			return [origin.strip() for origin in value.split(",") if origin.strip()]
		return value


settings = Settings()


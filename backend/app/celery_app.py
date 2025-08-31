from __future__ import annotations

import os

from celery import Celery

broker_url = os.getenv("REDIS_URL", "redis://redis:6379/0")
backend_url = broker_url

celery_app = Celery(
	"rag_backend",
	broker=broker_url,
	backend=backend_url,
)

celery_app.conf.update(
	result_expires=3600,
	worker_prefetch_multiplier=1,
)


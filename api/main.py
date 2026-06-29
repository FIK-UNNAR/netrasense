# api/main.py
from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from slowapi import Limiter, _rate_limit_exceeded_handler
from slowapi.util import get_remote_address
from slowapi.errors import RateLimitExceeded

from api.routers import auth, sensor, devices

limiter = Limiter(key_func=get_remote_address)

app = FastAPI(
    title="NetraSense API",
    description="API universal untuk semua modul sensor ESP",
    version="1.0.0",
    docs_url="/docs",
    redoc_url="/redoc",
)

app.state.limiter = limiter
app.add_exception_handler(RateLimitExceeded, _rate_limit_exceeded_handler)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],    # Ganti dengan domain dashboard di production
    allow_methods=["*"],
    allow_headers=["*"],
)

# Daftarkan semua router
app.include_router(auth.router,    prefix="/api/v1")
app.include_router(sensor.router,  prefix="/api/v1")
app.include_router(devices.router, prefix="/api/v1")


@app.get("/")
def root():
    return {
        "service": "NetraSense API",
        "version": "1.0.0",
        "docs": "/docs",
        "status": "running"
    }


@app.get("/health")
def health():
    return {"status": "ok"}
# api/models.py
from pydantic import BaseModel, Field
from typing import Optional, Any
import re

# ── Request dari ESP ──────────────────────────────────────
class SensorDataIn(BaseModel):
    """
    Payload yang dikirim ESP ke API.
    'values' berisi data sesuai modul sensor yang dipakai.
    Contoh DHT: {"suhu": 28.5, "kelembaban": 72.0}
    Contoh Gas: {"ppm": 450, "gas_type": "CO"}
    """
    device_id: str = Field(..., min_length=4, max_length=32, pattern=r'^[a-zA-Z0-9_-]+$')
    values: dict[str, Any]

# ── Response umum ─────────────────────────────────────────
class APIResponse(BaseModel):
    success: bool
    message: str
    data: Optional[Any] = None

# ── Registrasi device baru (admin only) ───────────────────
class DeviceCreate(BaseModel):
    device_id: str = Field(..., min_length=4, max_length=32, pattern=r'^[a-zA-Z0-9_-]+$')
    name: str = Field(..., min_length=2, max_length=100)
    module_code: str = Field(..., min_length=2, max_length=30)
    description: Optional[str] = None

# ── Login dashboard ───────────────────────────────────────
class DashboardLogin(BaseModel):
    username: str
    password: str
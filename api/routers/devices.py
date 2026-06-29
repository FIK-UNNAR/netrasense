# api/routers/devices.py
from fastapi import APIRouter, HTTPException, Header
from api.database import get_connection
from api.models import DeviceCreate, APIResponse
from api.routers.auth import decode_jwt

router = APIRouter(prefix="/devices", tags=["Devices"])


def require_admin(authorization: str):
    token = authorization.replace("Bearer ", "")
    payload = decode_jwt(token)
    if payload["role"] != "admin":
        raise HTTPException(status_code=403, detail="Hanya admin yang bisa mengakses ini")
    return payload


@router.get("", response_model=APIResponse)
def list_devices(authorization: str = Header(...)):
    """List semua device terdaftar (admin only)."""
    require_admin(authorization)
    with get_connection() as conn:
        with conn.cursor() as cur:
            cur.execute(
                """SELECT d.*, sm.name AS module_name
                   FROM devices d
                   JOIN sensor_modules sm ON sm.code = d.module_code
                   ORDER BY d.created_at DESC"""
            )
            rows = cur.fetchall()
    for row in rows:
        for ts in ("created_at", "last_seen"):
            if row.get(ts):
                row[ts] = row[ts].isoformat()
    return APIResponse(success=True, message="OK", data=rows)


@router.post("", response_model=APIResponse)
def create_device(body: DeviceCreate, authorization: str = Header(...)):
    """Daftarkan ESP baru ke sistem."""
    require_admin(authorization)
    with get_connection() as conn:
        with conn.cursor() as cur:
            # Cek modul valid
            cur.execute("SELECT 1 FROM sensor_modules WHERE code=%s", (body.module_code,))
            if not cur.fetchone():
                raise HTTPException(status_code=400, detail="Modul sensor tidak dikenal")
            # Insert device
            cur.execute(
                """INSERT INTO devices (device_id, name, module_code, description)
                   VALUES (%s, %s, %s, %s)""",
                (body.device_id, body.name, body.module_code, body.description)
            )
        conn.commit()
    return APIResponse(success=True, message=f"Device '{body.device_id}' berhasil didaftarkan")


@router.delete("/{device_id}", response_model=APIResponse)
def deactivate_device(device_id: str, authorization: str = Header(...)):
    """Nonaktifkan device (soft delete)."""
    require_admin(authorization)
    with get_connection() as conn:
        with conn.cursor() as cur:
            cur.execute(
                "UPDATE devices SET is_active=0 WHERE device_id=%s", (device_id,)
            )
        conn.commit()
    return APIResponse(success=True, message=f"Device '{device_id}' dinonaktifkan")


@router.post("/{device_id}/grant/{user_id}", response_model=APIResponse)
def grant_access(device_id: str, user_id: int, authorization: str = Header(...)):
    """Berikan akses user dashboard ke suatu device."""
    require_admin(authorization)
    with get_connection() as conn:
        with conn.cursor() as cur:
            cur.execute(
                """INSERT IGNORE INTO device_access (user_id, device_id)
                   VALUES (%s, %s)""",
                (user_id, device_id)
            )
        conn.commit()
    return APIResponse(success=True, message="Akses diberikan")
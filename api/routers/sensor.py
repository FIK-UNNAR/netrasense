# api/routers/sensor.py
import json
from fastapi import APIRouter, HTTPException, Header, Query
from datetime import datetime, timedelta
from api.database import get_connection
from api.models import SensorDataIn, APIResponse
from api.routers.auth import verify_api_key, decode_jwt

router = APIRouter(prefix="/sensor", tags=["Sensor Data"])


def get_module_info(conn, module_code: str) -> dict:
    with conn.cursor() as cur:
        cur.execute("SELECT * FROM sensor_modules WHERE code=%s AND is_active=1", (module_code,))
        row = cur.fetchone()
    if not row:
        raise HTTPException(status_code=404, detail=f"Modul sensor '{module_code}' tidak dikenal")
    return row


# ── ESP mengirim data ─────────────────────────────────────────────
@router.post("/{module_code}/data", response_model=APIResponse)
def post_sensor_data(
    module_code: str,
    body: SensorDataIn,
    x_api_key: str = Header(...),
):
    """
    Endpoint untuk ESP mengirim data sensor.
    URL: POST /sensor/dht/data
         POST /sensor/soil/data
         POST /sensor/gas/data
    Header: X-API-Key: <device_api_key>
    """
    key_info = verify_api_key(x_api_key, ["device"])

    # Pastikan API key sesuai dengan device_id yang diklaim
    if key_info["device_id"] != body.device_id:
        raise HTTPException(status_code=403, detail="Device ID tidak cocok dengan API key")

    with get_connection() as conn:
        # Validasi modul sensor
        get_module_info(conn, module_code)

        # Cek device terdaftar dan aktif
        with conn.cursor() as cur:
            cur.execute(
                "SELECT * FROM devices WHERE device_id=%s AND is_active=1",
                (body.device_id,)
            )
            device = cur.fetchone()
        if not device:
            raise HTTPException(status_code=404, detail="Device tidak terdaftar atau nonaktif")

        # Simpan data
        with conn.cursor() as cur:
            cur.execute(
                """INSERT INTO sensor_data (device_id, module_code, values)
                   VALUES (%s, %s, %s)""",
                (body.device_id, module_code, json.dumps(body.values))
            )
            cur.execute(
                "UPDATE devices SET last_seen=NOW() WHERE device_id=%s",
                (body.device_id,)
            )
        conn.commit()

    return APIResponse(success=True, message="Data tersimpan")


# ── Dashboard membaca data ────────────────────────────────────────
@router.get("/{module_code}/data", response_model=APIResponse)
def get_sensor_data(
    module_code: str,
    esp_id: str = Query(..., description="Device ID yang ingin dibaca"),
    limit: int = Query(100, ge=1, le=1000),
    hours: int = Query(24, ge=1, le=720),
    authorization: str = Header(...),
):
    """
    Endpoint untuk dashboard membaca data sensor.
    URL: GET /sensor/dht/data?esp_id=ESP-KEBUN-01&limit=50&hours=24
    Header: Authorization: Bearer <jwt_token>
    """
    token = authorization.replace("Bearer ", "")
    payload = decode_jwt(token)
    user_id = int(payload["sub"])
    role = payload["role"]

    with get_connection() as conn:
        # Admin bisa akses semua device, viewer hanya yang diizinkan
        if role != "admin":
            with conn.cursor() as cur:
                cur.execute(
                    "SELECT 1 FROM device_access WHERE user_id=%s AND device_id=%s",
                    (user_id, esp_id)
                )
                if not cur.fetchone():
                    raise HTTPException(status_code=403, detail="Anda tidak punya akses ke device ini")

        since = datetime.utcnow() - timedelta(hours=hours)
        with conn.cursor() as cur:
            cur.execute(
                """SELECT id, device_id, module_code, values, received_at
                   FROM sensor_data
                   WHERE device_id=%s AND module_code=%s AND received_at >= %s
                   ORDER BY received_at DESC
                   LIMIT %s""",
                (esp_id, module_code, since, limit)
            )
            rows = cur.fetchall()

    # Parse JSON values
    for row in rows:
        if isinstance(row["values"], str):
            row["values"] = json.loads(row["values"])
        row["received_at"] = row["received_at"].isoformat()

    return APIResponse(success=True, message="OK", data={"count": len(rows), "records": rows})


# ── List data terbaru semua device yang diizinkan ────────────────
@router.get("/latest", response_model=APIResponse)
def get_latest_all(authorization: str = Header(...)):
    """
    Ambil data terbaru dari semua device yang boleh diakses user.
    """
    token = authorization.replace("Bearer ", "")
    payload = decode_jwt(token)
    user_id = int(payload["sub"])
    role = payload["role"]

    with get_connection() as conn:
        with conn.cursor() as cur:
            if role == "admin":
                cur.execute(
                    """SELECT d.device_id, d.name, d.module_code,
                              sd.values, sd.received_at
                       FROM devices d
                       LEFT JOIN sensor_data sd ON sd.id = (
                           SELECT id FROM sensor_data
                           WHERE device_id = d.device_id
                           ORDER BY received_at DESC LIMIT 1
                       )
                       WHERE d.is_active=1"""
                )
            else:
                cur.execute(
                    """SELECT d.device_id, d.name, d.module_code,
                              sd.values, sd.received_at
                       FROM devices d
                       JOIN device_access da ON da.device_id = d.device_id AND da.user_id=%s
                       LEFT JOIN sensor_data sd ON sd.id = (
                           SELECT id FROM sensor_data
                           WHERE device_id = d.device_id
                           ORDER BY received_at DESC LIMIT 1
                       )
                       WHERE d.is_active=1""",
                    (user_id,)
                )
            rows = cur.fetchall()

    for row in rows:
        if row["values"] and isinstance(row["values"], str):
            row["values"] = json.loads(row["values"])
        if row["received_at"]:
            row["received_at"] = row["received_at"].isoformat()

    return APIResponse(success=True, message="OK", data=rows)
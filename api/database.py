# api/database.py
import pymysql
import pymysql.cursors
from dotenv import load_dotenv
import os

load_dotenv()

def get_connection():
    """
    Mengembalikan koneksi MySQL baru.
    Gunakan sebagai context manager di setiap endpoint.
    """
    return pymysql.connect(
        host=os.getenv("DB_HOST", "localhost"),
        port=int(os.getenv("DB_PORT", 3306)),
        user=os.getenv("DB_USER"),
        password=os.getenv("DB_PASS"),
        database=os.getenv("DB_NAME"),
        charset="utf8mb4",
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=False,
    )
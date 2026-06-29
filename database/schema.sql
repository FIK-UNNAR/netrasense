-- ============================================
-- NetraSense Database Schema — FIXED
-- Compatible: MySQL 5.7+ / MySQL 8.0+ / MariaDB 10.3+
-- ============================================

CREATE DATABASE IF NOT EXISTS netrasense
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE netrasense;

-- -----------------------------------------------
-- FIX #1: Nonaktifkan strict mode sementara
-- agar INSERT default lebih toleran di MySQL 5.7
-- -----------------------------------------------
SET SESSION sql_mode = '';

-- -----------------------------------------------
-- Tabel: sensor_modules
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS sensor_modules (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    code        VARCHAR(30)     NOT NULL,
    name        VARCHAR(100)    NOT NULL,
    unit_fields JSON            NOT NULL,
    is_active   TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- FIX #2: Gunakan DATETIME bukan TIMESTAMP untuk
    --         menghindari konflik "only one TIMESTAMP" di MySQL 5.6
    PRIMARY KEY (id),
    UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO sensor_modules (code, name, unit_fields) VALUES
('dht',        'DHT Temperature & Humidity',  '{"suhu":"°C","kelembaban":"%"}'),
('soil',       'Soil Moisture',               '{"kelembaban_tanah":"%"}'),
('gas',        'MQ Gas Sensor',               '{"ppm":"ppm","gas_type":"string"}'),
('ph',         'pH Meter',                    '{"ph":"pH","voltage":"V"}'),
('ultrasonic', 'Ultrasonic Distance',         '{"jarak":"cm"}'),
('ldr',        'Light Dependent Resistor',    '{"cahaya":"lux"}');

-- -----------------------------------------------
-- Tabel: devices
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS devices (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    device_id   VARCHAR(32)     NOT NULL,
    name        VARCHAR(100)    NOT NULL,
    module_code VARCHAR(30)     NOT NULL,
    description TEXT,
    is_active   TINYINT(1)      NOT NULL DEFAULT 1,
    last_seen   DATETIME        NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_device_id (device_id),
    CONSTRAINT fk_dev_module FOREIGN KEY (module_code)
        REFERENCES sensor_modules(code)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Tabel: api_keys
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS api_keys (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    key_hash    VARCHAR(64)     NOT NULL,
    key_prefix  VARCHAR(10)     NOT NULL,
    device_id   VARCHAR(32)     DEFAULT NULL,
    role        ENUM('device','dashboard','admin') NOT NULL DEFAULT 'device',
    name        VARCHAR(100)    DEFAULT NULL,
    is_active   TINYINT(1)      NOT NULL DEFAULT 1,
    expires_at  DATETIME        NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_key_hash (key_hash),
    KEY idx_prefix (key_prefix),
    CONSTRAINT fk_key_device FOREIGN KEY (device_id)
        REFERENCES devices(device_id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Tabel: dashboard_users
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS dashboard_users (
    id            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    username      VARCHAR(50)     NOT NULL,
    email         VARCHAR(150)    NOT NULL,
    password_hash VARCHAR(255)    NOT NULL,
    role          ENUM('admin','viewer') NOT NULL DEFAULT 'viewer',
    is_active     TINYINT(1)      NOT NULL DEFAULT 1,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login    DATETIME        NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_username (username),
    UNIQUE KEY uq_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Tabel: device_access
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS device_access (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED    NOT NULL,
    device_id  VARCHAR(32)     NOT NULL,
    granted_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_device (user_id, device_id),
    CONSTRAINT fk_da_user   FOREIGN KEY (user_id)
        REFERENCES dashboard_users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_da_device FOREIGN KEY (device_id)
        REFERENCES devices(device_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Tabel: sensor_data
-- FIX #3: Ganti nama kolom 'values' -> 'sensor_values'
--         'values' adalah RESERVED KEYWORD di MySQL 8.0
--         dan menyebabkan syntax error tanpa backtick.
-- FIX #4: Gunakan DATETIME bukan TIMESTAMP (hindari
--         konflik "Incorrect table definition; there can
--         be only one auto initialized TIMESTAMP column")
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS sensor_data (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id     VARCHAR(32)     NOT NULL,
    module_code   VARCHAR(30)     NOT NULL,
    sensor_values JSON            NOT NULL,
    received_at   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_device_time  (device_id, received_at),
    KEY idx_module       (module_code),
    KEY idx_received     (received_at),
    CONSTRAINT fk_sd_device FOREIGN KEY (device_id)
        REFERENCES devices(device_id),
    CONSTRAINT fk_sd_module FOREIGN KEY (module_code)
        REFERENCES sensor_modules(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------
-- Admin default
-- FIX #5: Hash ini digenerate dengan Python bcrypt
--         (prefix $2b$), bukan PHP bcrypt ($2y$).
--         Python passlib/bcrypt hanya bisa verifikasi $2b$.
-- Password: Admin@NetraSense123
-- GANTI PASSWORD INI SETELAH INSTALL!
-- -----------------------------------------------
INSERT IGNORE INTO dashboard_users
    (username, email, password_hash, role)
VALUES
    ('admin', 'admin@netrasense.local',
     '$2b$12$ga/xgffrkesJaWbf0/UfiOxlC3SncaOzqWVlo.atDY28agGHVOi7S',
     'admin');
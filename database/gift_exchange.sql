-- Gift Exchange 2027 : โครงสร้างฐานข้อมูล (MySQL / MariaDB)
-- นำเข้าผ่าน phpMyAdmin > Import หรือ: mysql -uroot < database/gift_exchange.sql
-- รันซ้ำได้ ไม่ลบข้อมูลเดิม

CREATE DATABASE IF NOT EXISTS gift_exchange CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE gift_exchange;

CREATE TABLE IF NOT EXISTS staff (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    pin_hash   VARCHAR(255) NOT NULL,
    role       ENUM('admin','staff') NOT NULL DEFAULT 'staff',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS registrations (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token         CHAR(32) NOT NULL UNIQUE,          -- ลิงก์ตั๋วส่วนตัว
    name          VARCHAR(100) NOT NULL,
    year_level    VARCHAR(50) NOT NULL,
    photo         VARCHAR(80) NOT NULL,              -- ชื่อไฟล์ใน uploads/
    lucky_number  INT UNSIGNED NULL UNIQUE,          -- ออกเมื่อสตาฟรับของ
    verified_at   DATETIME NULL,
    verified_by   VARCHAR(100) NULL,
    drawn_at      DATETIME(6) NULL,                  -- ของชิ้นนี้ถูกจับแล้ว
    receiver_id   INT UNSIGNED NULL UNIQUE,          -- 1 คนได้ของได้ชิ้นเดียว
    receiver_name VARCHAR(150) NULL,
    handed_at     DATETIME NULL,
    handed_by     VARCHAR(100) NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_receiver FOREIGN KEY (receiver_id) REFERENCES registrations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS special_winners (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    registration_id INT UNSIGNED NOT NULL UNIQUE,
    won_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_special FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
    k VARCHAR(50) PRIMARY KEY,
    v MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_attempts (
    ip           VARCHAR(45) PRIMARY KEY,
    fails        INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- บัญชีเริ่มต้น (PIN: แอดมิน 1111, สตาฟ 2222) ** เปลี่ยน PIN ก่อนใช้งานจริง **
INSERT INTO staff (id, name, pin_hash, role) VALUES
    (1, 'สตาฟบาส',     '$2y$12$bQqdoYHNx59cZFodRIPUJeM3CtfzygtbtG4ARSCvq8r1CsMPWxJky', 'admin'),
    (2, 'สตาฟคนที่ 2', '$2y$12$9aKgZlcwUsadXThPsYfX0ORCl6dRjsF4on6X3slO74K.rcpHN/6Lm', 'staff')
ON DUPLICATE KEY UPDATE id = id;

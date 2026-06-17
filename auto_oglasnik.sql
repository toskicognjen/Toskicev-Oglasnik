-- =============================================
-- TOSKICEV OGLASNIK — SQL SCHEMA
-- Importujte ovaj fajl u phpMyAdmin
-- =============================================

-- Kreiranje baze podataka
CREATE DATABASE IF NOT EXISTS auto_oglasnik
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE auto_oglasnik;

-- =============================================
-- TABELA: users (korisnici)
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50) UNIQUE NOT NULL,
    password        VARCHAR(255) NOT NULL,
    gender          ENUM('Muško', 'Žensko', 'Ostalo') DEFAULT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABELA: cars (oglasi za automobile)
-- =============================================
CREATE TABLE IF NOT EXISTS cars (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    brand             VARCHAR(100) NOT NULL,
    model             VARCHAR(100) NOT NULL,
    production_year   YEAR NOT NULL,
    price             DECIMAL(10,2) NOT NULL,
    fuel_type         ENUM('Benzin', 'Dizel', 'Hibrid', 'Električni') NOT NULL,
    engine_volume     INT DEFAULT NULL COMMENT 'Zapremina u kubnim centimetrima (cc)',
    engine_power_kw   INT DEFAULT NULL,
    engine_power_hp   INT DEFAULT NULL,
    doors             ENUM('2/3', '4/5') NOT NULL,
    mileage           INT NOT NULL COMMENT 'Kilometraza',
    damaged           TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0 = Ne, 1 = Da',
    description       TEXT NOT NULL,
    phone_number      VARCHAR(20) DEFAULT NULL COMMENT 'Broj telefona za kontakt',
    created_at        DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- TABELA: car_images (slike oglasa)
-- =============================================
CREATE TABLE IF NOT EXISTS car_images (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    car_id     INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Child Vaccination Tracking System
-- Import via phpMyAdmin or: mysql -u root -p < child_vaccination.sql
-- After import, open install.php once in the browser to seed default users and sample child data.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS child_vaccination CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE child_vaccination;

DROP TABLE IF EXISTS reminders;
DROP TABLE IF EXISTS vaccination_records;
DROP TABLE IF EXISTS children;
DROP TABLE IF EXISTS vaccines;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','parent','health_worker') NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    address TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vaccines (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    recommended_age_value INT NOT NULL DEFAULT 0,
    recommended_age_unit VARCHAR(20) NOT NULL DEFAULT 'day',
    dose_number INT NOT NULL DEFAULT 1,
    protects_against VARCHAR(255) NOT NULL,
    is_mandatory TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE children (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male','female','other') NOT NULL DEFAULT 'other',
    blood_group VARCHAR(10) DEFAULT NULL,
    parent_id INT UNSIGNED NOT NULL,
    parent_name VARCHAR(150) NOT NULL,
    contact_number VARCHAR(50) NOT NULL,
    address TEXT,
    assigned_health_worker INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_children_parent FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_children_worker FOREIGN KEY (assigned_health_worker) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vaccination_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    child_id INT UNSIGNED NOT NULL,
    vaccine_id INT UNSIGNED NOT NULL,
    due_date DATE NOT NULL,
    status ENUM('pending','completed','missed','upcoming') NOT NULL DEFAULT 'pending',
    completed_date DATE DEFAULT NULL,
    administered_by INT UNSIGNED DEFAULT NULL,
    remarks TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_vr_child FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    CONSTRAINT fk_vr_vaccine FOREIGN KEY (vaccine_id) REFERENCES vaccines(id) ON DELETE CASCADE,
    CONSTRAINT fk_vr_admin FOREIGN KEY (administered_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uniq_child_vaccine (child_id, vaccine_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reminders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    child_id INT UNSIGNED NOT NULL,
    parent_id INT UNSIGNED NOT NULL,
    vaccine_id INT UNSIGNED NOT NULL,
    message VARCHAR(500) NOT NULL,
    due_date DATE NOT NULL,
    type ENUM('upcoming','missed') NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rem_child FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    CONSTRAINT fk_rem_parent FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_rem_vaccine FOREIGN KEY (vaccine_id) REFERENCES vaccines(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_reminder (child_id, vaccine_id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO vaccines (name, description, recommended_age_value, recommended_age_unit, dose_number, protects_against, is_mandatory) VALUES
('BCG', 'Given at birth', 0, 'day', 1, 'Tuberculosis (TB)', 1),
('OPV-0', 'Oral Polio Vaccine at birth', 0, 'day', 1, 'Polio', 1),
('Hepatitis B-1', 'First dose of Hepatitis B vaccine', 0, 'day', 1, 'Hepatitis B', 1),
('DPT-1', 'First dose of DPT', 6, 'week', 1, 'Diphtheria, Pertussis, Tetanus', 1),
('OPV-1', 'First OPV dose', 6, 'week', 1, 'Polio', 1),
('Hepatitis B-2', 'Second dose of Hepatitis B vaccine', 6, 'week', 2, 'Hepatitis B', 1),
('DPT-2', 'Second dose of DPT', 10, 'week', 2, 'Diphtheria, Pertussis, Tetanus', 1),
('OPV-2', 'Second OPV dose', 10, 'week', 2, 'Polio', 1),
('DPT-3', 'Third dose of DPT', 14, 'week', 3, 'Diphtheria, Pertussis, Tetanus', 1),
('OPV-3', 'Third OPV dose', 14, 'week', 3, 'Polio', 1),
('Measles', 'Measles containing vaccine', 9, 'month', 1, 'Measles', 1),
('Vitamin A', 'Vitamin A supplementation', 9, 'month', 1, 'Vitamin A deficiency', 0),
('DPT Booster', 'Booster dose (recommended between 16-24 months; schedule uses 18 months)', 18, 'month', 1, 'Diphtheria, Pertussis, Tetanus', 1),
('OPV Booster', 'OPV booster (recommended between 16-24 months; schedule uses 18 months)', 18, 'month', 1, 'Polio', 1);

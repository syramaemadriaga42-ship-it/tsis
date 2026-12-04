-- Tenacity Student Information System (T-SIS)
-- Database initialization script
-- Import via phpMyAdmin or MySQL CLI

CREATE DATABASE IF NOT EXISTS tsis_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tsis_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS assessment_records;
DROP TABLE IF EXISTS attendance_records;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS training_programs;
DROP TABLE IF EXISTS trainees;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role ENUM('admin','trainer','student') NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_by_role VARCHAR(20) NULL,
    deleted_by_name VARCHAR(150) NULL,
    deleted_group CHAR(32) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_users_deleted_at (deleted_at),
    KEY idx_users_deleted_group (deleted_group)
) ENGINE=InnoDB;

CREATE TABLE trainees (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL UNIQUE,
    trainee_code VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(30) NULL,
    address VARCHAR(255) NULL,
    birth_date DATE NULL,
    gender ENUM('Male','Female','Other') NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_by_role VARCHAR(20) NULL,
    deleted_by_name VARCHAR(150) NULL,
    deleted_group CHAR(32) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_trainees_deleted_at (deleted_at),
    KEY idx_trainees_deleted_group (deleted_group),
    CONSTRAINT fk_trainees_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE training_programs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    program_code VARCHAR(30) NOT NULL UNIQUE,
    program_name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    duration VARCHAR(100) NULL,
    trainer_id INT UNSIGNED NULL,
    schedule VARCHAR(150) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_by_role VARCHAR(20) NULL,
    deleted_by_name VARCHAR(150) NULL,
    deleted_group CHAR(32) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_programs_deleted_at (deleted_at),
    KEY idx_programs_deleted_group (deleted_group),
    CONSTRAINT fk_program_trainer FOREIGN KEY (trainer_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE enrollments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trainee_id INT UNSIGNED NOT NULL,
    program_id INT UNSIGNED NOT NULL,
    enrollment_date DATE NOT NULL,
    status ENUM('enrolled','completed','dropped') NOT NULL DEFAULT 'enrolled',
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_by_role VARCHAR(20) NULL,
    deleted_by_name VARCHAR(150) NULL,
    deleted_group CHAR(32) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_enrollments_deleted_at (deleted_at),
    KEY idx_enrollments_deleted_group (deleted_group),
    CONSTRAINT fk_enroll_trainee FOREIGN KEY (trainee_id) REFERENCES trainees(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_enroll_program FOREIGN KEY (program_id) REFERENCES training_programs(id) ON DELETE CASCADE ON UPDATE CASCADE,
    UNIQUE KEY uq_trainee_program (trainee_id, program_id)
) ENGINE=InnoDB;

CREATE TABLE attendance_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNSIGNED NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present','absent','late','excused') NOT NULL,
    remarks VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_by_role VARCHAR(20) NULL,
    deleted_by_name VARCHAR(150) NULL,
    deleted_group CHAR(32) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_attendance_deleted_at (deleted_at),
    KEY idx_attendance_deleted_group (deleted_group),
    CONSTRAINT fk_attendance_enrollment FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_attendance_recorder FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE KEY uq_attendance (enrollment_id, attendance_date)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    email VARCHAR(150) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_password_resets_user (user_id),
    KEY idx_password_resets_email (email),
    KEY idx_password_resets_token_hash (token_hash),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
CREATE TABLE assessment_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNSIGNED NOT NULL,
    assessment_title VARCHAR(150) NOT NULL,
    assessment_date DATE NOT NULL,
    score DECIMAL(5,2) NULL,
    max_score DECIMAL(5,2) NOT NULL DEFAULT 100.00,
    result ENUM('competent','not_yet_competent','pending') NOT NULL DEFAULT 'pending',
    remarks VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NULL,
    deleted_at DATETIME NULL,
    deleted_by INT UNSIGNED NULL,
    deleted_by_role VARCHAR(20) NULL,
    deleted_by_name VARCHAR(150) NULL,
    deleted_group CHAR(32) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_assessments_deleted_at (deleted_at),
    KEY idx_assessments_deleted_group (deleted_group),
    CONSTRAINT fk_assessment_enrollment FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_assessment_recorder FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Default administrator account
-- Password: Admin@123 (change after first login)
INSERT INTO users (role, first_name, last_name, email, password_hash, status) VALUES
('admin', 'System', 'Administrator', 'admin@tsis.local', '$2y$10$R8gKDhrNBX6BVPkkskyDFuSBOWPgIJgDIjSLyXmtMyWDer0hYgphy', 'active');

-- Sample trainer and student accounts for testing
-- Trainer password: Trainer@123, Student password: Student@123
INSERT INTO users (role, first_name, last_name, email, password_hash, status) VALUES
('trainer', 'Juan', 'Dela Cruz', 'trainer@tsis.local', '$2y$10$nPGxGCluBDhunG/dfnQyPOuWJFiYneTOG.1NALOVUhwu1wQGCP6nS', 'active'),
('student', 'Maria', 'Santos', 'student@tsis.local', '$2y$10$ln9/82glE2ZKV943RPsta.zE5otlcnHCAR/HlgKcyW0GDe/BtzpKi', 'active');

-- Sample trainee linked to student user (id=3)
INSERT INTO trainees (user_id, trainee_code, first_name, last_name, middle_name, email, phone, address, birth_date, gender, status) VALUES
(3, 'TRN-0001', 'Maria', 'Santos', 'Reyes', 'student@tsis.local', '09171234567', 'Aringay, La Union, Philippines', '2003-05-12', 'Female', 'active');

-- Sample program assigned to trainer (id=2)
INSERT INTO training_programs (program_code, program_name, description, duration, trainer_id, schedule, status) VALUES
('PRG-001', 'Computer Systems Servicing NC II', 'Basic to intermediate computer hardware and software servicing.', '3 Months', 2, 'Mon-Fri 8:00 AM - 12:00 PM', 'active');

-- Sample enrollment
INSERT INTO enrollments (trainee_id, program_id, enrollment_date, status) VALUES
(1, 1, CURDATE(), 'enrolled');






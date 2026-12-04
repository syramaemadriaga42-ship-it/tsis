-- T-SIS Trash (soft delete) migration
-- Run this once against an existing tsis_db database.
-- New installations already include these columns in database/tsis_db.sql.

USE tsis_db;

ALTER TABLE users
    ADD COLUMN deleted_at DATETIME NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL,
    ADD COLUMN deleted_by_role VARCHAR(20) NULL,
    ADD COLUMN deleted_by_name VARCHAR(150) NULL,
    ADD COLUMN deleted_group CHAR(32) NULL,
    ADD KEY idx_users_deleted_at (deleted_at),
    ADD KEY idx_users_deleted_group (deleted_group);

ALTER TABLE trainees
    ADD COLUMN deleted_at DATETIME NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL,
    ADD COLUMN deleted_by_role VARCHAR(20) NULL,
    ADD COLUMN deleted_by_name VARCHAR(150) NULL,
    ADD COLUMN deleted_group CHAR(32) NULL,
    ADD KEY idx_trainees_deleted_at (deleted_at),
    ADD KEY idx_trainees_deleted_group (deleted_group);

ALTER TABLE training_programs
    ADD COLUMN deleted_at DATETIME NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL,
    ADD COLUMN deleted_by_role VARCHAR(20) NULL,
    ADD COLUMN deleted_by_name VARCHAR(150) NULL,
    ADD COLUMN deleted_group CHAR(32) NULL,
    ADD KEY idx_programs_deleted_at (deleted_at),
    ADD KEY idx_programs_deleted_group (deleted_group);

ALTER TABLE enrollments
    ADD COLUMN deleted_at DATETIME NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL,
    ADD COLUMN deleted_by_role VARCHAR(20) NULL,
    ADD COLUMN deleted_by_name VARCHAR(150) NULL,
    ADD COLUMN deleted_group CHAR(32) NULL,
    ADD KEY idx_enrollments_deleted_at (deleted_at),
    ADD KEY idx_enrollments_deleted_group (deleted_group);

ALTER TABLE attendance_records
    ADD COLUMN deleted_at DATETIME NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL,
    ADD COLUMN deleted_by_role VARCHAR(20) NULL,
    ADD COLUMN deleted_by_name VARCHAR(150) NULL,
    ADD COLUMN deleted_group CHAR(32) NULL,
    ADD KEY idx_attendance_deleted_at (deleted_at),
    ADD KEY idx_attendance_deleted_group (deleted_group);

ALTER TABLE assessment_records
    ADD COLUMN deleted_at DATETIME NULL,
    ADD COLUMN deleted_by INT UNSIGNED NULL,
    ADD COLUMN deleted_by_role VARCHAR(20) NULL,
    ADD COLUMN deleted_by_name VARCHAR(150) NULL,
    ADD COLUMN deleted_group CHAR(32) NULL,
    ADD KEY idx_assessments_deleted_at (deleted_at),
    ADD KEY idx_assessments_deleted_group (deleted_group);

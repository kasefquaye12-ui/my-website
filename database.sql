-- MySQL equivalent schema (reference only).
-- The delivered PHP application currently uses SQLite and creates its own table.
CREATE DATABASE IF NOT EXISTS student_portal
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_portal;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    profile_image VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_name VARCHAR(100) NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    date_of_birth DATE NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    phone_number VARCHAR(40) NOT NULL,
    address TEXT NOT NULL,
    state_of_origin VARCHAR(100) NOT NULL,
    local_government VARCHAR(120) NOT NULL,
    next_of_kin VARCHAR(180) NOT NULL,
    jamb_score SMALLINT UNSIGNED NOT NULL,
    admission_status ENUM('Admitted','Undecided') NOT NULL DEFAULT 'Undecided',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_jamb_score CHECK (jamb_score BETWEEN 0 AND 400)
) ENGINE=InnoDB;

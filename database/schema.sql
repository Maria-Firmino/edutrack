CREATE DATABASE IF NOT EXISTS edutrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edutrack;

CREATE TABLE teachers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 session_version INT NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE classes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 teacher_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 subject VARCHAR(120) NOT NULL,
 period VARCHAR(40) NOT NULL,
 UNIQUE KEY class_owner (id, teacher_id),
 FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE students (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 teacher_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL,
 registration VARCHAR(40) NOT NULL,
 UNIQUE KEY student_owner (id, teacher_id),
 UNIQUE KEY student_registration (teacher_id, registration),
 FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE enrollments (
 teacher_id BIGINT UNSIGNED NOT NULL,
 class_id BIGINT UNSIGNED NOT NULL,
 student_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY (teacher_id, class_id, student_id),
 FOREIGN KEY (class_id, teacher_id) REFERENCES classes(id, teacher_id) ON DELETE CASCADE,
 FOREIGN KEY (student_id, teacher_id) REFERENCES students(id, teacher_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE assessments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 teacher_id BIGINT UNSIGNED NOT NULL,
 class_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL,
 date DATE NOT NULL,
 status ENUM('Planejada','Em andamento','Concluída') NOT NULL DEFAULT 'Planejada',
 UNIQUE KEY assessment_owner (id, teacher_id),
 UNIQUE KEY assessment_class (id, teacher_id, class_id),
 FOREIGN KEY (class_id, teacher_id) REFERENCES classes(id, teacher_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE grades (
 teacher_id BIGINT UNSIGNED NOT NULL,
 class_id BIGINT UNSIGNED NOT NULL,
 assessment_id BIGINT UNSIGNED NOT NULL,
 student_id BIGINT UNSIGNED NOT NULL,
 score DECIMAL(4,2) NOT NULL CHECK (score >= 0 AND score <= 10),
 PRIMARY KEY (teacher_id, assessment_id, student_id),
 FOREIGN KEY (assessment_id, teacher_id, class_id) REFERENCES assessments(id, teacher_id, class_id) ON DELETE CASCADE,
 FOREIGN KEY (teacher_id, class_id, student_id) REFERENCES enrollments(teacher_id, class_id, student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 teacher_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE auth_attempts (
 bucket CHAR(64) PRIMARY KEY,
 attempts INT NOT NULL DEFAULT 0,
 window_start BIGINT NOT NULL
) ENGINE=InnoDB;

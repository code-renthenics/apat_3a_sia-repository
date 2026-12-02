-- BasaLumina sample database. Import into your own database only.
-- Re-importing resets these project tables and sample data.
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS assessments;
DROP TABLE IF EXISTS pupils;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS reading_levels;
DROP TABLE IF EXISTS sections;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE sections (
  id INT AUTO_INCREMENT PRIMARY KEY,
  section_name VARCHAR(100) NOT NULL UNIQUE,
  grade_level TINYINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE reading_levels (
  id INT AUTO_INCREMENT PRIMARY KEY,
  level_name ENUM('frustration','instructional','independent') NOT NULL UNIQUE,
  rank_order TINYINT UNSIGNED NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_reading_level_rank CHECK (
    (level_name='frustration' AND rank_order=1) OR
    (level_name='instructional' AND rank_order=2) OR
    (level_name='independent' AND rank_order=3)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('reading_teacher','school_head') NOT NULL,
  section_id INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_section FOREIGN KEY (section_id) REFERENCES sections(id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pupils (
  id INT AUTO_INCREMENT PRIMARY KEY,
  section_id INT NOT NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(100) NOT NULL,
  gender ENUM('female','male','other','undisclosed') NOT NULL DEFAULT 'undisclosed',
  birth_date DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_pupils_section (section_id),
  CONSTRAINT fk_pupils_section FOREIGN KEY (section_id) REFERENCES sections(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE assessments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pupil_id INT NOT NULL,
  reading_level_id INT NOT NULL,
  teacher_id INT NOT NULL,
  assessment_type ENUM('pre_test','post_test') NOT NULL,
  assessment_date DATE NOT NULL,
  remarks VARCHAR(1000) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pupil_assessment_type (pupil_id, assessment_type),
  INDEX idx_assessments_pupil (pupil_id),
  CONSTRAINT fk_assessments_pupil FOREIGN KEY (pupil_id) REFERENCES pupils(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_assessments_level FOREIGN KEY (reading_level_id) REFERENCES reading_levels(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_assessments_teacher FOREIGN KEY (teacher_id) REFERENCES users(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO sections (id, section_name, grade_level) VALUES
(1, 'Grade 1 - Sampaguita', 1),
(2, 'Grade 1 - Rosal', 1);

INSERT INTO reading_levels (id, level_name, rank_order, description) VALUES
(1, 'frustration', 1, 'Pupil needs substantial reading support'),
(2, 'instructional', 2, 'Pupil can read with guidance'),
(3, 'independent', 3, 'Pupil can read independently');

-- Sample passwords: teacher123 and head123. Passwords are stored as hashes.
INSERT INTO users (id, full_name, username, password_hash, role, section_id) VALUES
(1, 'Sample Reading Teacher', 'teacher1', '$2y$12$KMYmmW1ZnnlIdA4SnSnsru4ffUrMgmudDSKdPVKWrkW4YyR9HiJaq', 'reading_teacher', 1),
(2, 'Sample School Head', 'head', '$2y$12$jGs6lUmdMVAknMGWkY0.fOceSlIN9qh1XoHABLYqBSsth7xubZkWC', 'school_head', NULL),
(3, 'Second Section Teacher', 'teacher2', '$2y$12$KMYmmW1ZnnlIdA4SnSnsru4ffUrMgmudDSKdPVKWrkW4YyR9HiJaq', 'reading_teacher', 2);

INSERT INTO pupils (id, section_id, first_name, last_name, gender, birth_date) VALUES
(1, 1, 'Ana', 'Santos', 'female', '2019-03-10'),
(2, 1, 'Ben', 'Reyes', 'male', '2019-06-21'),
(3, 2, 'Cara', 'Dela Cruz', 'female', '2019-01-15');

-- Ana: PASS progress rule (frustration -> instructional, improved).
-- Ben: FAIL/edge case for frustration rule (post-test remains frustration).
-- Cara has only a pre-test, so progress must be reported as incomplete.
INSERT INTO assessments (id, pupil_id, reading_level_id, teacher_id, assessment_type, assessment_date, remarks) VALUES
(1, 1, 1, 1, 'pre_test', '2026-06-01', 'Sample pre-test'),
(2, 1, 2, 1, 'post_test', '2026-10-15', 'Improved to instructional'),
(3, 2, 2, 1, 'pre_test', '2026-06-01', 'Sample pre-test'),
(4, 2, 1, 1, 'post_test', '2026-10-15', 'Still at frustration level'),
(5, 3, 1, 3, 'pre_test', '2026-06-01', 'Post-test not yet recorded');

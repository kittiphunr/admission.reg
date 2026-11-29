-- ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่ ปีการศึกษา 2570
-- นำเข้าผ่าน phpMyAdmin หรือ: mysql -u USER -p DBNAME < schema.sql
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  full_name VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  email_verified_at DATETIME NULL,
  verify_token_hash CHAR(64) NULL,
  verify_expires DATETIME NULL,
  verify_sent_at DATETIME NULL,
  reset_token_hash CHAR(64) NULL,
  reset_expires DATETIME NULL,
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  created_at DATETIME NOT NULL,
  last_login_at DATETIME NULL,
  INDEX (verify_token_hash),
  INDEX (reset_token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS programs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  level VARCHAR(60) NOT NULL DEFAULT 'ปริญญาตรี',
  faculty VARCHAR(190) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  results_published_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- status: draft=กำลังกรอก, pending=รอตรวจสอบ, approved=ผ่านเอกสาร, revision=แก้ไขเอกสาร, rejected=ไม่ผ่านคุณสมบัติ
CREATE TABLE IF NOT EXISTS applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  app_no VARCHAR(30) NULL UNIQUE,
  status ENUM('draft','pending','approved','revision','rejected') NOT NULL DEFAULT 'draft',
  prefix VARCHAR(30) NOT NULL DEFAULT '',
  first_name VARCHAR(100) NOT NULL DEFAULT '',
  last_name VARCHAR(100) NOT NULL DEFAULT '',
  national_id_enc TEXT NULL,
  national_id_hash CHAR(64) NULL,
  birth_date DATE NULL,
  phone VARCHAR(30) NOT NULL DEFAULT '',
  address TEXT NULL,
  school VARCHAR(190) NOT NULL DEFAULT '',
  gpa DECIMAL(3,2) NULL,
  program_id INT UNSIGNED NULL,
  doc_photo VARCHAR(190) NULL,
  doc_idcard VARCHAR(190) NULL,
  doc_transcript VARCHAR(190) NULL,
  consent_at DATETIME NULL,
  submitted_at DATETIME NULL,
  applicant_note TEXT NULL,
  exam_session_id INT UNSIGNED NULL,
  exam_seat INT UNSIGNED NULL,
  exam_notified_at DATETIME NULL,
  result ENUM('passed','reserve','failed') NULL,
  result_score DECIMAL(6,2) NULL,
  result_rank INT UNSIGNED NULL,
  result_note VARCHAR(255) NULL,
  result_notified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  INDEX (status),
  INDEX (exam_session_id),
  INDEX (program_id),
  INDEX (national_id_hash),
  CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_app_prog FOREIGN KEY (program_id) REFERENCES programs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- รอบสอบ/สัมภาษณ์ (program_id NULL = ทุกสาขา)
CREATE TABLE IF NOT EXISTS exam_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  kind ENUM('written','interview','both') NOT NULL DEFAULT 'both',
  exam_date DATE NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NULL,
  venue VARCHAR(190) NOT NULL,
  room VARCHAR(100) NOT NULL DEFAULT '',
  program_id INT UNSIGNED NULL,
  capacity INT UNSIGNED NULL,
  note TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  INDEX (exam_date),
  INDEX (program_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  failed_logins TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS status_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL,
  status VARCHAR(20) NOT NULL,
  note TEXT NULL,
  admin_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  INDEX (application_id),
  CONSTRAINT fk_hist_app FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  to_email VARCHAR(190) NOT NULL,
  subject VARCHAR(255) NOT NULL,
  ok TINYINT(1) NOT NULL,
  error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO programs (name, level, faculty, sort_order)
SELECT * FROM (
  SELECT 'สาขาวิชาพระพุทธศาสนา' AS name, 'ปริญญาตรี' AS level, 'คณะพุทธศาสตร์' AS faculty, 1 AS sort_order UNION ALL
  SELECT 'สาขาวิชารัฐศาสตร์', 'ปริญญาตรี', 'คณะสังคมศาสตร์', 2 UNION ALL
  SELECT 'สาขาวิชาการสอนภาษาอังกฤษ', 'ปริญญาตรี', 'คณะครุศาสตร์', 3 UNION ALL
  SELECT 'สาขาวิชาพยาบาลศาสตร์', 'ปริญญาตรี', 'คณะพยาบาลศาสตร์', 4
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM programs);

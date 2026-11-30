-- ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่ ปีการศึกษา 2570
-- นำเข้าผ่าน phpMyAdmin หรือ: mysql -u USER -p DBNAME < schema.sql
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  full_name VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  lang CHAR(2) NOT NULL DEFAULT 'th',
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
  name_en VARCHAR(190) NOT NULL DEFAULT '',
  faculty_en VARCHAR(190) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  results_published_at DATETIME NULL,
  seats INT UNSIGNED NULL,
  report_open DATE NULL,
  report_close DATE NULL,
  report_note TEXT NULL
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
  address TEXT NULL,   -- ที่อยู่ปัจจุบัน (ข้อความรวมจาก cur_*) ใช้ร่วมกับหน้าเดิม/ส่งออก
  name_en_first VARCHAR(100) NOT NULL DEFAULT '',
  name_en_last VARCHAR(100) NOT NULL DEFAULT '',
  gender VARCHAR(10) NOT NULL DEFAULT '',
  nationality VARCHAR(60) NOT NULL DEFAULT '',
  ethnicity VARCHAR(60) NOT NULL DEFAULT '',
  religion VARCHAR(60) NOT NULL DEFAULT '',
  monk_name VARCHAR(100) NOT NULL DEFAULT '',
  monk_temple VARCHAR(190) NOT NULL DEFAULT '',
  monk_vassa TINYINT UNSIGNED NULL,
  reg_line VARCHAR(200) NOT NULL DEFAULT '',
  reg_province VARCHAR(100) NOT NULL DEFAULT '',
  reg_district VARCHAR(100) NOT NULL DEFAULT '',
  reg_subdistrict VARCHAR(100) NOT NULL DEFAULT '',
  reg_zip CHAR(5) NOT NULL DEFAULT '',
  cur_line VARCHAR(200) NOT NULL DEFAULT '',
  cur_province VARCHAR(100) NOT NULL DEFAULT '',
  cur_district VARCHAR(100) NOT NULL DEFAULT '',
  cur_subdistrict VARCHAR(100) NOT NULL DEFAULT '',
  cur_zip CHAR(5) NOT NULL DEFAULT '',
  monk_ordain_date DATE NULL,
  monk_preceptor VARCHAR(190) NOT NULL DEFAULT '',
  lay_first_name VARCHAR(100) NOT NULL DEFAULT '',
  lay_last_name VARCHAR(100) NOT NULL DEFAULT '',
  monk_temple_province VARCHAR(100) NOT NULL DEFAULT '',
  monk_temple_addr VARCHAR(255) NOT NULL DEFAULT '',
  naktham VARCHAR(30) NOT NULL DEFAULT '',
  parian VARCHAR(30) NOT NULL DEFAULT '',
  nikaya VARCHAR(30) NOT NULL DEFAULT '',
  doc_abbot VARCHAR(190) NULL,
  monk_stay VARCHAR(20) NOT NULL DEFAULT '',
  monk_stay_note VARCHAR(255) NOT NULL DEFAULT '',
  monk_travel VARCHAR(20) NOT NULL DEFAULT '',
  monk_consent_name VARCHAR(190) NOT NULL DEFAULT '',
  monk_consent_phone VARCHAR(30) NOT NULL DEFAULT '',
  doc_guardian VARCHAR(190) NULL,
  monk_rank VARCHAR(100) NOT NULL DEFAULT '',
  monk_duty VARCHAR(20) NOT NULL DEFAULT '',
  monk_duty_note VARCHAR(190) NOT NULL DEFAULT '',
  special_needs VARCHAR(20) NOT NULL DEFAULT '',
  special_needs_note VARCHAR(255) NOT NULL DEFAULT '',
  line_id VARCHAR(60) NOT NULL DEFAULT '',
  blood_type VARCHAR(10) NOT NULL DEFAULT '',        -- A / B / AB / O / Unknown
  chronic_disease VARCHAR(255) NOT NULL DEFAULT '',  -- โรคประจำตัว (ไม่มี = “ไม่มี”/“None”)
  father_name VARCHAR(190) NOT NULL DEFAULT '',
  mother_name VARCHAR(190) NOT NULL DEFAULT '',
  parent_phone VARCHAR(30) NOT NULL DEFAULT '',   -- (เดิม) โทรศัพท์ผู้ปกครอง — ปัจจุบันใช้ contact_*
  contact_name VARCHAR(190) NOT NULL DEFAULT '',
  contact_relation VARCHAR(60) NOT NULL DEFAULT '',
  contact_phone VARCHAR(30) NOT NULL DEFAULT '',
  contact_email VARCHAR(190) NOT NULL DEFAULT '',
  applicant_type VARCHAR(10) NOT NULL DEFAULT 'thai',
  birth_country VARCHAR(80) NOT NULL DEFAULT '',
  birth_place VARCHAR(100) NOT NULL DEFAULT '',
  passport_no VARCHAR(190) NOT NULL DEFAULT '',   -- เข้ารหัส AES-256-GCM เหมือนเลขบัตรประชาชน
  passport_hash CHAR(64) NULL,
  passport_expiry DATE NULL,
  in_thailand TINYINT(1) NOT NULL DEFAULT 0,
  visa_type VARCHAR(60) NOT NULL DEFAULT '',
  visa_no VARCHAR(30) NOT NULL DEFAULT '',
  visa_expiry DATE NULL,
  home_line VARCHAR(200) NOT NULL DEFAULT '',
  home_city VARCHAR(100) NOT NULL DEFAULT '',
  home_postal VARCHAR(20) NOT NULL DEFAULT '',
  home_country VARCHAR(80) NOT NULL DEFAULT '',
  prev_edu_level VARCHAR(60) NOT NULL DEFAULT '',
  prev_country VARCHAR(80) NOT NULL DEFAULT '',
  grad_year VARCHAR(4) NOT NULL DEFAULT '',
  grade_text VARCHAR(40) NOT NULL DEFAULT '',
  english_test VARCHAR(30) NOT NULL DEFAULT '',
  english_score VARCHAR(30) NOT NULL DEFAULT '',
  thai_level VARCHAR(30) NOT NULL DEFAULT '',
  funding VARCHAR(40) NOT NULL DEFAULT '',
  sponsor_name VARCHAR(190) NOT NULL DEFAULT '',
  doc_passport VARCHAR(190) NULL,
  doc_visa VARCHAR(190) NULL,
  doc_financial VARCHAR(190) NULL,
  doc_english VARCHAR(190) NULL,
  school VARCHAR(190) NOT NULL DEFAULT '',
  gpa DECIMAL(3,2) NULL,
  program_id INT UNSIGNED NULL,
  doc_photo VARCHAR(190) NULL,
  doc_idcard VARCHAR(190) NULL,
  doc_transcript VARCHAR(190) NULL,
  doc_housereg VARCHAR(190) NULL,
  doc_qualification VARCHAR(190) NULL,
  doc_monk VARCHAR(190) NULL,
  doc_namechange VARCHAR(190) NULL,
  name_changed TINYINT(1) NOT NULL DEFAULT 0,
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

-- การชำระเงิน (kind: application=ค่าสมัคร, enrollment=ค่าธรรมเนียมแรกเข้า/รายงานตัว)
CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL,
  kind ENUM('application','enrollment') NOT NULL DEFAULT 'application',
  amount DECIMAL(10,2) NOT NULL,
  paid_at DATETIME NOT NULL,
  bank VARCHAR(60) NOT NULL DEFAULT '',
  slip_file VARCHAR(190) NOT NULL,
  note VARCHAR(255) NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  reject_reason VARCHAR(255) NULL,
  receipt_no VARCHAR(30) NULL UNIQUE,
  verified_by INT UNSIGNED NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  INDEX (application_id, kind),
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- รายงานตัวนิสิตใหม่
CREATE TABLE IF NOT EXISTS reportins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  application_id INT UNSIGNED NOT NULL UNIQUE,
  decision ENUM('confirm','waive') NOT NULL,
  emergency_name VARCHAR(190) NOT NULL DEFAULT '',
  emergency_phone VARCHAR(30) NOT NULL DEFAULT '',
  emergency_relation VARCHAR(60) NOT NULL DEFAULT '',
  health_note VARCHAR(255) NULL,
  doc_house_reg VARCHAR(190) NULL,
  doc_grad_proof VARCHAR(190) NULL,
  status ENUM('submitted','verified','revision') NOT NULL DEFAULT 'submitted',
  admin_note VARCHAR(255) NULL,
  student_no VARCHAR(30) NULL UNIQUE,
  submitted_at DATETIME NOT NULL,
  verified_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL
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

CREATE TABLE IF NOT EXISTS fee_revisions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  note VARCHAR(190) NULL,
  admin_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(60) NOT NULL PRIMARY KEY,
  v MEDIUMTEXT NOT NULL,
  admin_id INT UNSIGNED NULL,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- หลักสูตรที่เปิดสอน: ๓ คณะ ๙ หลักสูตร (รวม ป.บัณฑิต วิชาชีพครู ตามโปสเตอร์รับสมัคร ปีการศึกษา ๒๕๗๐) (ที่มา: ธีมเว็บไซต์ MCUPR หน้า “หลักสูตรและคณะ” ปีงบประมาณ ๒๕๖๙)
INSERT INTO programs (name, level, faculty, name_en, faculty_en, sort_order)
SELECT * FROM (
  SELECT 'สาขาวิชาพระพุทธศาสนา' AS name, 'ปริญญาตรี' AS level, 'คณะพุทธศาสตร์' AS faculty, 'Buddhism' AS name_en, 'Faculty of Buddhism' AS faculty_en, 1 AS sort_order UNION ALL
  SELECT 'สาขาวิชาสังคมศึกษา', 'ปริญญาตรี', 'คณะครุศาสตร์', 'Social Studies Education', 'Faculty of Education', 2 UNION ALL
  SELECT 'สาขาวิชาการสอนภาษาอังกฤษ', 'ปริญญาตรี', 'คณะครุศาสตร์', 'Teaching English', 'Faculty of Education', 3 UNION ALL
  SELECT 'สาขาวิชารัฐศาสตร์', 'ปริญญาตรี', 'คณะสังคมศาสตร์', 'Political Science', 'Faculty of Social Sciences', 4 UNION ALL
  SELECT 'สาขาวิชานิติศาสตร์', 'ปริญญาตรี', 'คณะสังคมศาสตร์', 'Law', 'Faculty of Social Sciences', 5 UNION ALL
  SELECT 'สาขาวิชาพระพุทธศาสนา', 'ปริญญาโท', 'คณะพุทธศาสตร์', 'Buddhism', 'Graduate School', 6 UNION ALL
  SELECT 'สาขาวิชารัฐศาสตร์', 'ปริญญาโท', 'คณะสังคมศาสตร์', 'Political Science', 'Graduate School', 7 UNION ALL
  SELECT 'สาขาวิชาพระพุทธศาสนา', 'ปริญญาเอก', 'คณะพุทธศาสตร์', 'Buddhism', 'Graduate School', 8 UNION ALL
  SELECT 'ป.บัณฑิต (วิชาชีพครู)', 'ประกาศนียบัตรบัณฑิต', 'คณะครุศาสตร์', 'Graduate Diploma in Teaching Profession', 'Faculty of Education', 9
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM programs);

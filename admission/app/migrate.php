<?php
declare(strict_types=1);

/**
 * อัปเดตโครงสร้างฐานข้อมูลสำหรับระบบที่ติดตั้งไว้ก่อนมีฟีเจอร์ใหม่ (กำหนดการสอบ/ประกาศผล/ชำระเงิน/รายงานตัว) (รันซ้ำได้ ปลอดภัย)
 * @return string[] รายการที่ดำเนินการ
 */
/** คอลัมน์ข้อมูลส่วนบุคคลที่เพิ่มในใบสมัคร (ชื่อ → นิยาม SQL) */
const PERSONAL_COLS = [
    'name_en_first' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'name_en_last' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'gender' => "VARCHAR(10) NOT NULL DEFAULT ''",
    'nationality' => "VARCHAR(60) NOT NULL DEFAULT ''",
    'ethnicity' => "VARCHAR(60) NOT NULL DEFAULT ''",
    'religion' => "VARCHAR(60) NOT NULL DEFAULT ''",
    'monk_name' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'monk_temple' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'monk_vassa' => "TINYINT UNSIGNED NULL",
    'reg_line' => "VARCHAR(200) NOT NULL DEFAULT ''",
    'reg_province' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'reg_district' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'reg_subdistrict' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'reg_zip' => "CHAR(5) NOT NULL DEFAULT ''",
    'cur_line' => "VARCHAR(200) NOT NULL DEFAULT ''",
    'cur_province' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'cur_district' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'cur_subdistrict' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'cur_zip' => "CHAR(5) NOT NULL DEFAULT ''",
    'blood_type' => "VARCHAR(10) NOT NULL DEFAULT ''",
    'chronic_disease' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'monk_ordain_date' => "DATE NULL",
    'monk_preceptor' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'lay_first_name' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'lay_last_name' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'monk_temple_province' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'monk_temple_addr' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'naktham' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'parian' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'nikaya' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'doc_abbot' => "VARCHAR(190) NULL",
    'monk_stay' => "VARCHAR(20) NOT NULL DEFAULT ''",
    'monk_stay_note' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'monk_travel' => "VARCHAR(20) NOT NULL DEFAULT ''",
    'monk_consent_name' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'monk_consent_phone' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'doc_guardian' => "VARCHAR(190) NULL",
    'monk_rank' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'monk_duty' => "VARCHAR(20) NOT NULL DEFAULT ''",
    'monk_duty_note' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'special_needs' => "VARCHAR(20) NOT NULL DEFAULT ''",
    'special_needs_note' => "VARCHAR(255) NOT NULL DEFAULT ''",
    'line_id' => "VARCHAR(60) NOT NULL DEFAULT ''",
    'father_name' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'mother_name' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'parent_phone' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'contact_name' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'contact_relation' => "VARCHAR(60) NOT NULL DEFAULT ''",
    'contact_phone' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'contact_email' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'applicant_type' => "VARCHAR(10) NOT NULL DEFAULT 'thai'",
    'birth_country' => "VARCHAR(80) NOT NULL DEFAULT ''",
    'birth_place' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'passport_no' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'passport_hash' => "CHAR(64) NULL",
    'passport_expiry' => "DATE NULL",
    'in_thailand' => "TINYINT(1) NOT NULL DEFAULT 0",
    'visa_type' => "VARCHAR(60) NOT NULL DEFAULT ''",
    'visa_no' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'visa_expiry' => "DATE NULL",
    'home_line' => "VARCHAR(200) NOT NULL DEFAULT ''",
    'home_city' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'home_postal' => "VARCHAR(20) NOT NULL DEFAULT ''",
    'home_country' => "VARCHAR(80) NOT NULL DEFAULT ''",
    'prev_edu_level' => "VARCHAR(60) NOT NULL DEFAULT ''",
    'prev_country' => "VARCHAR(80) NOT NULL DEFAULT ''",
    'grad_year' => "VARCHAR(4) NOT NULL DEFAULT ''",
    'grade_text' => "VARCHAR(40) NOT NULL DEFAULT ''",
    'english_test' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'english_score' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'thai_level' => "VARCHAR(30) NOT NULL DEFAULT ''",
    'funding' => "VARCHAR(40) NOT NULL DEFAULT ''",
    'sponsor_name' => "VARCHAR(190) NOT NULL DEFAULT ''",
    'doc_passport' => "VARCHAR(190) NULL",
    'doc_visa' => "VARCHAR(190) NULL",
    'doc_financial' => "VARCHAR(190) NULL",
    'doc_english' => "VARCHAR(190) NULL",
];
/** คอลัมน์อื่นที่เพิ่มภายหลัง (ตาราง => [คอลัมน์ => นิยาม]) */
const EXTRA_COLS = [
    'users' => ['lang' => "CHAR(2) NOT NULL DEFAULT 'th'"],
    'programs' => ['name_en' => "VARCHAR(190) NOT NULL DEFAULT ''", 'faculty_en' => "VARCHAR(190) NOT NULL DEFAULT ''"],
];
/** ชื่อสาขาภาษาอังกฤษของสาขาเริ่มต้น (ชื่อไทย + ระดับ => [ชื่ออังกฤษ, คณะอังกฤษ]) ใช้เติมให้ระบบเดิมตอนเพิ่มคอลัมน์ */
const PROGRAM_EN = [
    'สาขาวิชาพระพุทธศาสนา|ปริญญาตรี' => ['Buddhism', 'Faculty of Buddhism'], 'สาขาวิชาสังคมศึกษา|ปริญญาตรี' => ['Social Studies Education', 'Faculty of Education'], 'สาขาวิชาการสอนภาษาอังกฤษ|ปริญญาตรี' => ['Teaching English', 'Faculty of Education'],
    'สาขาวิชารัฐศาสตร์|ปริญญาตรี' => ['Political Science', 'Faculty of Social Sciences'], 'สาขาวิชานิติศาสตร์|ปริญญาตรี' => ['Law', 'Faculty of Social Sciences'],
    'สาขาวิชาพระพุทธศาสนา|ปริญญาโท' => ['Buddhism', 'Graduate School'], 'สาขาวิชารัฐศาสตร์|ปริญญาโท' => ['Political Science', 'Graduate School'], 'สาขาวิชาพระพุทธศาสนา|ปริญญาเอก' => ['Buddhism', 'Graduate School'], 'ป.บัณฑิต (วิชาชีพครู)|ประกาศนียบัตรบัณฑิต' => ['Graduate Diploma in Teaching Profession', 'Faculty of Education'],
];

function schema_pending(): array
{
    $todo = [];
    $has = fn(string $t, string $c) => (bool)row('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', [db_table($t), $c]);
    $tbl = fn(string $t) => (bool)row('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [db_table($t)]);
    if (!$tbl('exam_sessions')) $todo[] = 'table:exam_sessions';
    if (!$tbl('payments')) $todo[] = 'table:payments';
    if (!$tbl('reportins')) $todo[] = 'table:reportins';
    if (!$tbl('fee_revisions')) $todo[] = 'table:fee_revisions';
    if (!$tbl('settings')) $todo[] = 'table:settings';
    foreach (['seats', 'report_open', 'report_close', 'report_note'] as $c) if (!$has('programs', $c)) $todo[] = "programs.$c";
    if (!$has('programs', 'results_published_at')) $todo[] = 'programs.results_published_at';
    foreach (['doc_housereg', 'doc_qualification', 'doc_monk', 'doc_namechange', 'name_changed'] as $c) if (!$has('applications', $c)) $todo[] = "applications.$c";
    foreach (PERSONAL_COLS as $c => $_) if (!$has('applications', $c)) $todo[] = "applications.$c";   // ข้อมูลส่วนบุคคลเพิ่มเติม (ใบสมัครเวอร์ชันใหม่)
    foreach (EXTRA_COLS as $tb => $cols) foreach ($cols as $c => $_) if (!$has($tb, $c)) $todo[] = "$tb.$c";
    foreach (['exam_session_id', 'exam_seat', 'exam_notified_at', 'result', 'result_score', 'result_rank', 'result_note', 'result_notified_at'] as $c) {
        if (!$has('applications', $c)) $todo[] = "applications.$c";
    }
    return $todo;
}

function schema_migrate(): array
{
    $done = [];
    foreach (schema_pending() as $item) {
        [$tb0, $col0] = array_pad(explode('.', $item, 2), 2, '');
        if (isset(EXTRA_COLS[$tb0][$col0])) {
            db_exec("ALTER TABLE $tb0 ADD COLUMN $col0 " . EXTRA_COLS[$tb0][$col0]);
            if ($item === 'programs.name_en') foreach (PROGRAM_EN as $k => [$ne, $fe]) { [$nm, $lv] = explode('|', $k); q('UPDATE programs SET name_en=?, faculty_en=? WHERE name=? AND level=? AND name_en=\'\'', [$ne, $fe, $nm, $lv]); }
            $done[] = $item; continue;
        }
        if (str_starts_with($item, 'applications.') && isset(PERSONAL_COLS[substr($item, 13)])) {
            db_exec('ALTER TABLE applications ADD COLUMN ' . substr($item, 13) . ' ' . PERSONAL_COLS[substr($item, 13)]);
            $done[] = $item; continue;
        }
        switch ($item) {
            case 'table:exam_sessions':
                db_exec("CREATE TABLE IF NOT EXISTS exam_sessions (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(190) NOT NULL,
                  kind ENUM('written','interview','both') NOT NULL DEFAULT 'both', exam_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NULL,
                  venue VARCHAR(190) NOT NULL, room VARCHAR(100) NOT NULL DEFAULT '', program_id INT UNSIGNED NULL, capacity INT UNSIGNED NULL,
                  note TEXT NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, INDEX (exam_date), INDEX (program_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                break;
            case 'table:payments':
                db_exec("CREATE TABLE IF NOT EXISTS payments (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id INT UNSIGNED NOT NULL,
                  kind ENUM('application','enrollment') NOT NULL DEFAULT 'application', amount DECIMAL(10,2) NOT NULL, paid_at DATETIME NOT NULL,
                  bank VARCHAR(60) NOT NULL DEFAULT '', slip_file VARCHAR(190) NOT NULL, note VARCHAR(255) NULL,
                  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending', reject_reason VARCHAR(255) NULL, receipt_no VARCHAR(30) NULL UNIQUE,
                  verified_by INT UNSIGNED NULL, verified_at DATETIME NULL, created_at DATETIME NOT NULL, INDEX (application_id, kind), INDEX (status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                break;
            case 'table:reportins':
                db_exec("CREATE TABLE IF NOT EXISTS reportins (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, application_id INT UNSIGNED NOT NULL UNIQUE, decision ENUM('confirm','waive') NOT NULL,
                  emergency_name VARCHAR(190) NOT NULL DEFAULT '', emergency_phone VARCHAR(30) NOT NULL DEFAULT '', emergency_relation VARCHAR(60) NOT NULL DEFAULT '',
                  health_note VARCHAR(255) NULL, doc_house_reg VARCHAR(190) NULL, doc_grad_proof VARCHAR(190) NULL,
                  status ENUM('submitted','verified','revision') NOT NULL DEFAULT 'submitted', admin_note VARCHAR(255) NULL, student_no VARCHAR(30) NULL UNIQUE,
                  submitted_at DATETIME NOT NULL, verified_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                break;
            case 'table:fee_revisions':
                db_exec("CREATE TABLE IF NOT EXISTS fee_revisions (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, data MEDIUMTEXT NOT NULL, note VARCHAR(190) NULL, admin_id INT UNSIGNED NULL, created_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                break;
            case 'table:settings':
                db_exec("CREATE TABLE IF NOT EXISTS settings (
                  k VARCHAR(60) NOT NULL PRIMARY KEY, v MEDIUMTEXT NOT NULL, admin_id INT UNSIGNED NULL, updated_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                break;
            case 'programs.seats': db_exec('ALTER TABLE programs ADD COLUMN seats INT UNSIGNED NULL'); break;
            case 'programs.report_open': db_exec('ALTER TABLE programs ADD COLUMN report_open DATE NULL'); break;
            case 'programs.report_close': db_exec('ALTER TABLE programs ADD COLUMN report_close DATE NULL'); break;
            case 'programs.report_note': db_exec('ALTER TABLE programs ADD COLUMN report_note TEXT NULL'); break;
            case 'programs.results_published_at': db_exec('ALTER TABLE programs ADD COLUMN results_published_at DATETIME NULL'); break;
            case 'applications.doc_housereg': case 'applications.doc_qualification': case 'applications.doc_monk': case 'applications.doc_namechange':
                db_exec('ALTER TABLE applications ADD COLUMN ' . substr($item, 13) . ' VARCHAR(190) NULL'); break;
            case 'applications.name_changed': db_exec('ALTER TABLE applications ADD COLUMN name_changed TINYINT(1) NOT NULL DEFAULT 0'); break;
            case 'applications.exam_session_id': db_exec('ALTER TABLE applications ADD COLUMN exam_session_id INT UNSIGNED NULL, ADD INDEX (exam_session_id)'); break;
            case 'applications.exam_seat': db_exec('ALTER TABLE applications ADD COLUMN exam_seat INT UNSIGNED NULL'); break;
            case 'applications.exam_notified_at': db_exec('ALTER TABLE applications ADD COLUMN exam_notified_at DATETIME NULL'); break;
            case 'applications.result': db_exec("ALTER TABLE applications ADD COLUMN result ENUM('passed','reserve','failed') NULL"); break;
            case 'applications.result_score': db_exec('ALTER TABLE applications ADD COLUMN result_score DECIMAL(6,2) NULL'); break;
            case 'applications.result_rank': db_exec('ALTER TABLE applications ADD COLUMN result_rank INT UNSIGNED NULL'); break;
            case 'applications.result_note': db_exec('ALTER TABLE applications ADD COLUMN result_note VARCHAR(255) NULL'); break;
            case 'applications.result_notified_at': db_exec('ALTER TABLE applications ADD COLUMN result_notified_at DATETIME NULL'); break;
        }
        $done[] = $item;
    }
    return $done;
}

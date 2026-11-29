<?php
declare(strict_types=1);

/**
 * อัปเดตโครงสร้างฐานข้อมูลสำหรับระบบที่ติดตั้งไว้ก่อนมีฟีเจอร์ "กำหนดการสอบ/ประกาศผล" (รันซ้ำได้ ปลอดภัย)
 * @return string[] รายการที่ดำเนินการ
 */
function schema_pending(): array
{
    $todo = [];
    $has = fn(string $t, string $c) => (bool)row('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?', [$t, $c]);
    $tbl = fn(string $t) => (bool)row('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?', [$t]);
    if (!$tbl('exam_sessions')) $todo[] = 'table:exam_sessions';
    if (!$has('programs', 'results_published_at')) $todo[] = 'programs.results_published_at';
    foreach (['exam_session_id', 'exam_seat', 'exam_notified_at', 'result', 'result_score', 'result_rank', 'result_note', 'result_notified_at'] as $c) {
        if (!$has('applications', $c)) $todo[] = "applications.$c";
    }
    return $todo;
}

function schema_migrate(): array
{
    $done = [];
    $pdo = db();
    foreach (schema_pending() as $item) {
        switch ($item) {
            case 'table:exam_sessions':
                $pdo->exec("CREATE TABLE IF NOT EXISTS exam_sessions (
                  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, title VARCHAR(190) NOT NULL,
                  kind ENUM('written','interview','both') NOT NULL DEFAULT 'both', exam_date DATE NOT NULL, start_time TIME NOT NULL, end_time TIME NULL,
                  venue VARCHAR(190) NOT NULL, room VARCHAR(100) NOT NULL DEFAULT '', program_id INT UNSIGNED NULL, capacity INT UNSIGNED NULL,
                  note TEXT NULL, active TINYINT(1) NOT NULL DEFAULT 1, created_at DATETIME NOT NULL, INDEX (exam_date), INDEX (program_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                break;
            case 'programs.results_published_at': $pdo->exec('ALTER TABLE programs ADD COLUMN results_published_at DATETIME NULL'); break;
            case 'applications.exam_session_id': $pdo->exec('ALTER TABLE applications ADD COLUMN exam_session_id INT UNSIGNED NULL, ADD INDEX (exam_session_id)'); break;
            case 'applications.exam_seat': $pdo->exec('ALTER TABLE applications ADD COLUMN exam_seat INT UNSIGNED NULL'); break;
            case 'applications.exam_notified_at': $pdo->exec('ALTER TABLE applications ADD COLUMN exam_notified_at DATETIME NULL'); break;
            case 'applications.result': $pdo->exec("ALTER TABLE applications ADD COLUMN result ENUM('passed','reserve','failed') NULL"); break;
            case 'applications.result_score': $pdo->exec('ALTER TABLE applications ADD COLUMN result_score DECIMAL(6,2) NULL'); break;
            case 'applications.result_rank': $pdo->exec('ALTER TABLE applications ADD COLUMN result_rank INT UNSIGNED NULL'); break;
            case 'applications.result_note': $pdo->exec('ALTER TABLE applications ADD COLUMN result_note VARCHAR(255) NULL'); break;
            case 'applications.result_notified_at': $pdo->exec('ALTER TABLE applications ADD COLUMN result_notified_at DATETIME NULL'); break;
        }
        $done[] = $item;
    }
    return $done;
}

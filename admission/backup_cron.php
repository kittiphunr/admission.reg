<?php
/**
 * ตัวกระตุ้นสำรองข้อมูลผ่าน URL สำหรับโฮสต์ที่ตั้ง cron ได้เฉพาะแบบเรียก URL (wget/curl)
 *   ตัวอย่างบรรทัด cron:  0 2 * * *  curl -fsS "https://โดเมน/admission/backup_cron.php?token=XXXX"
 * ต้องมีโทเคน backup.cron_token ใน config.php (ตัวติดตั้งสร้างให้) — ไม่ตรง = 403
 */
require __DIR__ . '/app/bootstrap.php';
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');

$tok = (string)cfg('backup.cron_token', '');
if (strlen($tok) < 16 || !hash_equals($tok, (string)($_GET['token'] ?? ''))) { usleep(500000); http_response_code(403); exit("forbidden\n"); }

// กันถูกเรียกถี่เกินไป (ค่าเริ่มต้น: ห่างกันอย่างน้อย 30 นาที เว้นแต่ ?force=1)
$age = bk_age_hours();
if ($age !== null && $age < 0.5 && empty($_GET['force'])) { echo "skip: backup ล่าสุดเมื่อ " . round($age * 60) . " นาทีที่แล้ว\n"; exit; }
$r = bk_run(['source' => 'web-cron']);
if (!$r['ok']) { http_response_code(500); echo "FAIL: {$r['msg']}\n"; exit; }
echo "OK {$r['id']}\n" . implode("\n", $r['steps']) . "\n";

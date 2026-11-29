<?php
// พิมพ์ database/schema.sql พร้อมใส่ข้อความนำหน้าชื่อตาราง (Table prefix) สำหรับติดตั้งด้วยมือผ่าน phpMyAdmin
//   php bin/schema_sql.php ams_ > schema_ams.sql       (เว้นว่าง = ไม่ใส่คำนำหน้า)
// แล้วนำเข้าไฟล์ผลลัพธ์ใน phpMyAdmin และตั้ง 'prefix' => 'ams_' ใน config/config.php ส่วน db
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('APP_ROOT_BIN', dirname(__DIR__));
require APP_ROOT_BIN . '/app/db.php';
$prefix = (string)($argv[1] ?? '');
if (!preg_match('/^[A-Za-z0-9_]{0,20}$/', $prefix)) { fwrite(STDERR, "คำนำหน้าใช้ได้เฉพาะ A-Z a-z 0-9 _ ไม่เกิน 20 ตัว\n"); exit(1); }
echo sql_prefix((string)file_get_contents(APP_ROOT_BIN . '/database/schema.sql'), $prefix);

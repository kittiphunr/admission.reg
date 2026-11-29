<?php
// อัปเดตโครงสร้างฐานข้อมูล:  php bin/migrate.php   (หรือกดปุ่มในหลังบ้าน → "อัปเดตฐานข้อมูล")
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
$d = schema_migrate();
echo $d ? "อัปเดตแล้ว: " . implode(', ', $d) . "\n" : "ฐานข้อมูลเป็นปัจจุบันแล้ว\n";

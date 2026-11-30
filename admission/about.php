<?php
// หน้าต่าง “เกี่ยวกับ” (ผู้พัฒนา เทคโนโลยี เครดิต) — ข้อมูลสาธารณะ ส่งเป็น JSON ให้ปุ่มท้ายเว็บแสดงเป็นป๊อปอัป (ไม่ใช่หน้าแยก)
require __DIR__ . '/app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=300');
echo json_encode(['html' => about_html(true)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

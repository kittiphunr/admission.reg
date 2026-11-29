<?php
// เสิร์ฟภาพโปรโมตหน้าแรก (สาธารณะ) — อ่านเฉพาะไฟล์ปัจจุบันตามค่าตั้ง ไม่รับชื่อไฟล์จากผู้เรียก
require __DIR__ . '/app/bootstrap.php';
session_write_close(); header_remove('Set-Cookie'); header_remove('Pragma'); header_remove('Expires');   // ภาพสาธารณะ: ไม่ผูกเซสชัน/คุกกี้ เพื่อให้แคชได้
$p = promo_get();
$path = $p ? promo_path($p) : '';
if (!$p || !is_file($path)) { http_response_code(404); exit; }
$mime = in_array($p['mime'] ?? '', ['image/webp', 'image/jpeg'], true) ? $p['mime'] : 'application/octet-stream';
$etag = '"' . md5((string)($p['file'] ?? '') . filesize($path)) . '"';
header('Content-Type: ' . $mime);
header('Cache-Control: public, max-age=31536000, immutable');   // เปลี่ยนภาพ = เปลี่ยน ?v= ในหน้าแรก
header('ETag: ' . $etag);
header('X-Content-Type-Options: nosniff');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
header('Content-Length: ' . filesize($path));
readfile($path);

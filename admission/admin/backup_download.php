<?php
// ดาวน์โหลดไฟล์ในชุดสำรอง (เฉพาะเจ้าหน้าที่) — ตรวจชื่อชุด/ไฟล์อย่างเข้มงวดตาม manifest
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();

$id = (string)($_GET['b'] ?? '');
$name = (string)($_GET['f'] ?? '');
$dir = bk_dir() . '/' . $id;
$mf = bk_valid_id($id) && is_file("$dir/manifest.json") ? json_decode((string)file_get_contents("$dir/manifest.json"), true) : null;
$allowed = $mf ? array_merge(array_keys($mf['artifacts']), ['manifest.json']) : [];
if (!$mf || !in_array($name, $allowed, true) || !is_file("$dir/$name")) { http_response_code(404); exit('ไม่พบไฟล์'); }
audit('backup_download', "$id/$name");

$type = str_ends_with($name, '.json') ? 'application/json' : 'application/octet-stream';
header('Content-Type: ' . $type);
header('Content-Length: ' . filesize("$dir/$name"));
header('Content-Disposition: attachment; filename="admission_' . $id . '_' . $name . '"');
header('Cache-Control: private, no-store');
readfile("$dir/$name");

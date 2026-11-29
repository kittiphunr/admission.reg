<?php
// ส่งไฟล์เอกสารแนบ: เฉพาะเจ้าของใบสมัคร หรือเจ้าหน้าที่ที่เข้าสู่ระบบ
require __DIR__ . '/app/bootstrap.php';

$map = ['photo' => 'doc_photo', 'idcard' => 'doc_idcard', 'transcript' => 'doc_transcript'];
$id = (int)($_GET['a'] ?? 0);
$t = (string)($_GET['t'] ?? '');
if (!isset($map[$t])) { http_response_code(404); exit('ไม่พบไฟล์'); }

$app = row('SELECT * FROM applications WHERE id=?', [$id]);
$u = current_user();
$allowed = $app && (current_admin() || ($u && (int)$app['user_id'] === (int)$u['id']));
if (!$allowed || empty($app[$map[$t]])) { http_response_code(404); exit('ไม่พบไฟล์'); }

$path = APP_ROOT . '/storage/uploads/' . $app['id'] . '/' . basename($app[$map[$t]]);
if (!is_file($path)) { http_response_code(404); exit('ไม่พบไฟล์'); }
if (current_admin()) audit('view_doc', "app {$app['id']} $t");

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . $t . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
readfile($path);

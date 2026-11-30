<?php
// ส่งไฟล์เอกสารแนบ: เฉพาะเจ้าของใบสมัคร หรือเจ้าหน้าที่ที่เข้าสู่ระบบ
//   t = photo | idcard | housereg | qualification | transcript | monk | namechange  (เอกสารใบสมัคร)
//   t = slip & p = รหัสการชำระเงิน             (สลิปการโอน)
//   t = house_reg | grad_proof                  (เอกสารรายงานตัว)
require __DIR__ . '/app/bootstrap.php';

$id = (int)($_GET['a'] ?? 0);
$t = (string)($_GET['t'] ?? '');
$app = row('SELECT * FROM applications WHERE id=?', [$id]);
$u = current_user();
$allowed = $app && (current_admin() || ($u && (int)$app['user_id'] === (int)$u['id']));
if (!$allowed) { http_response_code(404); exit('ไม่พบไฟล์'); }

$fileName = null;
$appDocCols = ['photo' => 'doc_photo', 'idcard' => 'doc_idcard', 'transcript' => 'doc_transcript', 'housereg' => 'doc_housereg', 'qualification' => 'doc_qualification', 'monk' => 'doc_monk', 'namechange' => 'doc_namechange', 'passport' => 'doc_passport', 'visa' => 'doc_visa', 'financial' => 'doc_financial', 'english' => 'doc_english', 'abbot' => 'doc_abbot', 'guardian' => 'doc_guardian'];
if (isset($appDocCols[$t])) {
    $fileName = $app[$appDocCols[$t]] ?? null;
} elseif ($t === 'slip') {
    $p = row('SELECT slip_file FROM payments WHERE id=? AND application_id=?', [(int)($_GET['p'] ?? 0), $id]);
    $fileName = $p['slip_file'] ?? null;
} elseif (in_array($t, ['house_reg', 'grad_proof'], true)) {
    $r = row('SELECT doc_house_reg, doc_grad_proof FROM reportins WHERE application_id=?', [$id]);
    $fileName = $r ? $r['doc_' . $t] : null;
}
if (empty($fileName)) { http_response_code(404); exit('ไม่พบไฟล์'); }

$path = storage_dir('uploads') . '/' . $app['id'] . '/' . basename($fileName);
if (!is_file($path)) { http_response_code(404); exit('ไม่พบไฟล์'); }
if (current_admin()) audit('view_doc', "app {$app['id']} $t");

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="' . $t . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
header('Cache-Control: private, no-store');
readfile($path);

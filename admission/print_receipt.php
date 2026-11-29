<?php
// หลักฐานการรับชำระเงิน (เฉพาะรายการที่ยืนยันแล้ว) — เจ้าของใบสมัครหรือเจ้าหน้าที่
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/print_form.php';

$pay = row('SELECT * FROM payments WHERE id=? AND status="verified"', [(int)($_GET['id'] ?? 0)]);
$app = $pay ? row('SELECT a.*, p.name AS program_name FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.id=?', [$pay['application_id']]) : null;
$u = current_user();
$isAdmin = (bool)current_admin();
if (!$pay || !$app || (!$isAdmin && !($u && (int)$app['user_id'] === (int)$u['id']))) {
    if (!$isAdmin && !$u) { flash('info', 'กรุณาเข้าสู่ระบบก่อน'); redirect('login.php'); }
    http_response_code(404); exit('ไม่พบเอกสาร');
}
if ($isAdmin) audit('print_receipt', 'payment ' . $pay['id']);
render_receipt($app, $pay, $isAdmin ? href('admin/payments.php') : href('dashboard.php'));

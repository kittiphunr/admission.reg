<?php
// หลักฐานการรับชำระเงิน (เฉพาะรายการที่ยืนยันแล้ว) — เจ้าของใบสมัครหรือเจ้าหน้าที่
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/print_form.php';

$pay = row('SELECT * FROM payments WHERE id=? AND status="verified"', [(int)($_GET['id'] ?? 0)]);
$app = $pay ? row('SELECT a.*, p.name AS program_name, p.name_en, p.faculty_en FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.id=?', [$pay['application_id']]) : null;
$u = current_user();
$isAdmin = (bool)current_admin();
if ($isAdmin) lang_force('th');   // เจ้าหน้าที่ใช้ภาษาไทยเสมอ (ไฟล์นี้ใช้ร่วมกับฝั่งเจ้าหน้าที่)
if (!$pay || !$app || (!$isAdmin && !($u && (int)$app['user_id'] === (int)$u['id']))) {
    if (!$isAdmin && !$u) { flash('info', t('กรุณาเข้าสู่ระบบก่อน', 'Please log in first')); redirect('login.php'); }
    http_response_code(404); exit(t('ไม่พบเอกสาร', 'Document not found'));
}
if ($isAdmin) audit('print_receipt', 'payment ' . $pay['id']);
render_receipt($app, $pay, $isAdmin ? href('admin/payments.php') : href('dashboard.php'));

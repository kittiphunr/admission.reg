<?php
// บัตรประจำตัวผู้เข้าสอบของผู้สมัคร (ต้องผ่านการตรวจเอกสารและได้รับการจัดรอบสอบแล้ว)
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/print_form.php';
$user = require_user();

$app = row('SELECT a.*, p.name AS program_name, p.name_en, p.faculty_en FROM applications a LEFT JOIN programs p ON p.id=a.program_id
            WHERE a.user_id=? AND a.status="approved" AND a.exam_session_id IS NOT NULL', [$user['id']]);
$session = $app ? row('SELECT * FROM exam_sessions WHERE id=? AND active=1', [$app['exam_session_id']]) : null;
if (!$app || !$session) {
    flash('info', 'ยังไม่มีกำหนดการสอบของท่าน ระบบจะแจ้งทางอีเมลเมื่อจัดรอบสอบแล้ว');
    redirect('dashboard.php');
}
render_admit_card($app, $session, href('dashboard.php'));

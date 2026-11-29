<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/print_form.php';
$user = require_user();

$app = row('SELECT a.*, u.email, p.name AS program_name, p.faculty, p.level, p.name_en, p.faculty_en
            FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id
            WHERE a.user_id=? AND a.status<>"draft"', [$user['id']]);
if (!$app) {
    flash('info', 'ต้องส่งใบสมัครก่อน จึงจะพิมพ์ใบสมัครได้');
    redirect('dashboard.php');
}
render_print_page($app, href('dashboard.php'));

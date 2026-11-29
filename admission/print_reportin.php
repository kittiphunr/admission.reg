<?php
require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/print_form.php';
$user = require_user();

$app = row('SELECT a.*, u.email, p.name AS program_name, p.faculty, p.name_en, p.faculty_en FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id WHERE a.user_id=?', [$user['id']]);
$ri = $app ? row('SELECT * FROM reportins WHERE application_id=? AND decision="confirm"', [$app['id']]) : null;
if (!$app || !$ri) { flash('info', 'ยังไม่มีข้อมูลการรายงานตัว'); redirect('dashboard.php'); }
render_reportin_form($app, $ri, href('reportin.php'));

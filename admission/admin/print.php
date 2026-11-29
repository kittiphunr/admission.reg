<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/print_form.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$app = row('SELECT a.*, u.email, p.name AS program_name, p.faculty, p.level
            FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id
            WHERE a.id=? AND a.status<>"draft"', [$id]);
if (!$app) { flash('error', 'ไม่พบใบสมัคร'); redirect('admin/index.php'); }
audit('print_app', 'app ' . $app['id']);
render_print_page($app, href('admin/view.php?id=' . $app['id']));

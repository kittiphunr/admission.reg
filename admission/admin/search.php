<?php
// ค้นหาด่วนใบสมัครสำหรับเจ้าหน้าที่ (Ctrl/Cmd K ในแถบค้นหา) — คืน JSON ไม่เกิน 8 รายการ เฉพาะใบสมัครที่ส่งแล้ว
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$q = trim((string)($_GET['q'] ?? ''));
$items = [];
if ($q !== '' && mb_strlen($q) <= 60) {
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    foreach (rows('SELECT a.id, a.app_no, a.prefix, a.first_name, a.last_name, a.status FROM applications a JOIN users u ON u.id=a.user_id
                   WHERE a.status <> "draft" AND (a.app_no LIKE ? OR a.first_name LIKE ? OR a.last_name LIKE ? OR u.email LIKE ? OR a.phone LIKE ?) ORDER BY a.id DESC LIMIT 8', [$like, $like, $like, $like, $like]) as $r)
        $items[] = ['name' => trim($r['prefix'] . ' ' . $r['first_name'] . ' ' . $r['last_name']), 'code' => $r['app_no'] . ' · ' . (STATUS_LABELS[$r['status']] ?? $r['status']), 'url' => href('admin/view.php?id=' . (int)$r['id'])];
}
echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

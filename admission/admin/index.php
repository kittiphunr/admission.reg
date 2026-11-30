<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

$fStatus = (string)($_GET['status'] ?? '');
$fProg = (int)($_GET['program'] ?? 0);
$fQ = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 20;

$where = ['a.status <> "draft"'];
$par = [];
if (isset(STATUS_LABELS[$fStatus]) && $fStatus !== 'draft') { $where[] = 'a.status=?'; $par[] = $fStatus; }
if ($fProg) { $where[] = 'a.program_id=?'; $par[] = $fProg; }
if ($fQ !== '') {
    $where[] = '(a.app_no LIKE ? OR a.first_name LIKE ? OR a.last_name LIKE ? OR u.email LIKE ? OR a.phone LIKE ?)';
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $fQ) . '%';
    array_push($par, $like, $like, $like, $like, $like);
}
$W = implode(' AND ', $where);

if (($_GET['export'] ?? '') === 'csv') {
    audit('export_csv', "q=$fQ status=$fStatus program=$fProg");
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="applications_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['เลขที่ใบสมัคร', 'คำนำหน้า', 'ชื่อ', 'นามสกุล', 'เลขบัตร ปชช. (ปกปิด)', 'วันเกิด', 'โทรศัพท์', 'อีเมล', 'สถานศึกษา', 'GPA', 'สาขา', 'สถานะ', 'วันที่ส่ง']);
    foreach (rows("SELECT a.*, u.email, p.name AS pname FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id WHERE $W ORDER BY a.id", $par) as $r) {
        $csvSafe = fn($s) => preg_match('/^[=+\-@\t\r]/', (string)$s) ? "'" . $s : $s;   // กัน CSV injection
        fputcsv($out, array_map($csvSafe, [$r['app_no'], $r['prefix'], $r['first_name'], $r['last_name'], mask_nid(dec_value($r['national_id_enc'])), $r['birth_date'],
            $r['phone'], $r['email'], $r['school'], $r['gpa'], $r['pname'], STATUS_LABELS[$r['status']], $r['submitted_at']]));
    }
    exit;
}

$total = (int)row("SELECT COUNT(*) c FROM applications a JOIN users u ON u.id=a.user_id WHERE $W", $par)['c'];
$list = rows("SELECT a.id, a.app_no, a.prefix, a.first_name, a.last_name, a.status, a.submitted_at, u.email, p.name AS pname
              FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id
              WHERE $W ORDER BY a.submitted_at DESC, a.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $par);
$counts = array_column(rows('SELECT status, COUNT(*) c FROM applications GROUP BY status'), 'c', 'status');
$programs = rows('SELECT id, name FROM programs ORDER BY sort_order, id');
$pages = max(1, (int)ceil($total / $per));
$qs = fn(array $o = []) => '?' . http_build_query(array_merge(['status' => $fStatus, 'program' => $fProg ?: '', 'q' => $fQ], $o));

$pageTitle = 'รายการใบสมัคร';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-5">
  <h2 class="text-2xl font-bold text-maroon">รายการใบสมัคร</h2>
  <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <?php $sum = 0; foreach (['pending', 'approved', 'revision', 'rejected'] as $s) { $sum += $counts[$s] ?? 0; } ?>
    <a href="<?= e(href('admin/index.php')) ?>" class="<?= CARD_CLS ?> !p-4 block hover:shadow"><b class="text-3xl text-maroon"><?= $sum ?></b><div class="text-sm text-muted">ส่งแล้วทั้งหมด</div></a>
    <?php foreach (['pending', 'approved', 'revision', 'rejected'] as $s): ?>
      <a href="<?= e(href('admin/index.php?status=' . $s)) ?>" class="<?= CARD_CLS ?> !p-4 block hover:shadow"><b class="text-3xl text-maroon"><?= (int)($counts[$s] ?? 0) ?></b><div class="text-sm text-muted"><?= e(STATUS_LABELS[$s]) ?></div></a>
    <?php endforeach; ?>
  </div>

  <form method="get" class="flex flex-wrap gap-2 items-center">
    <input class="<?= INPUT_CLS ?> !w-64" name="q" value="<?= e($fQ) ?>" placeholder="ค้นหาเลขที่/ชื่อ/อีเมล/โทรศัพท์">
    <select class="<?= INPUT_CLS ?> !w-auto" name="status" aria-label="สถานะ"><option value="">ทุกสถานะ</option>
      <?php foreach (['pending', 'approved', 'revision', 'rejected'] as $s): ?><option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e(STATUS_LABELS[$s]) ?></option><?php endforeach; ?></select>
    <select class="<?= INPUT_CLS ?> !w-auto" name="program" aria-label="สาขา"><option value="">ทุกสาขา</option>
      <?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>" <?= $fProg === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select>
    <button class="<?= BTN_CLS ?> !py-2.5">ค้นหา</button>
    <a class="<?= BTN2_CLS ?> !py-2.5 ml-auto" href="<?= e(href('admin/check.php')) ?>"><?= icon('search') ?> ตรวจจาก QR / เลขที่ใบสมัคร</a>
    <a class="<?= BTN2_CLS ?> !py-2.5" href="<?= e(href('admin/index.php') . $qs(['export' => 'csv'])) ?>"><?= icon('download') ?> ส่งออก CSV</a>
  </form>

  <div class="overflow-x-auto bg-white border border-line rounded-2xl">
    <table class="w-full min-w-[720px] text-left">
      <thead class="bg-[#F6E9EF] text-maroon"><tr>
        <th class="p-3">เลขที่</th><th class="p-3">ชื่อ-นามสกุล</th><th class="p-3">สาขา</th><th class="p-3">สถานะ</th><th class="p-3">ส่งเมื่อ</th><th class="p-3"></th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): ?>
        <tr class="border-t border-line hover:bg-cream">
          <td class="p-3 font-bold whitespace-nowrap"><?= e($r['app_no']) ?></td>
          <td class="p-3"><?= e($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']) ?><div class="text-xs text-muted"><?= e($r['email']) ?></div></td>
          <td class="p-3 text-sm"><?= e($r['pname']) ?></td>
          <td class="p-3 whitespace-nowrap"><?= status_badge($r['status']) ?></td>
          <td class="p-3 text-sm whitespace-nowrap"><?= e(thai_date($r['submitted_at'], true)) ?></td>
          <td class="p-3"><a class="<?= BTN_CLS ?> !py-1.5 !px-4 text-sm" href="<?= e(href('admin/view.php?id=' . $r['id'])) ?>">ตรวจ</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="6" class="p-8 text-center text-muted">ไม่พบรายการ</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($pages > 1): ?>
    <div class="flex gap-1 flex-wrap justify-center">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="<?= e(href('admin/index.php') . $qs(['page' => $i])) ?>" class="px-3 py-1 rounded border <?= $i === $page ? 'bg-maroon text-white border-maroon' : 'bg-white border-line' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

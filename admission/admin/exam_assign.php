<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$admin = require_admin();
$adminArea = true;

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = row('SELECT s.*, p.name AS pname FROM exam_sessions s LEFT JOIN programs p ON p.id=s.program_id WHERE s.id=?', [$id]);
if (!$s) { flash('error', 'ไม่พบรอบสอบ'); redirect('admin/exams.php'); }

$progCond = $s['program_id'] ? ' AND a.program_id=' . (int)$s['program_id'] : '';
$eligCond = $progCond . ' AND ' . sql_paid('a');   // ต้องผ่านเอกสาร และชำระค่าสมัครแล้ว (ถ้าเปิดเก็บค่าสมัคร)
$assignedCount = fn() => (int)row('SELECT COUNT(*) c FROM applications WHERE exam_session_id=?', [$id])['c'];
$nextSeat = fn() => (int)row('SELECT COALESCE(MAX(exam_seat),0)+1 n FROM applications WHERE exam_session_id=?', [$id])['n'];
$room = fn() => $s['capacity'] ? max(0, (int)$s['capacity'] - $assignedCount()) : PHP_INT_MAX;

if (is_post()) {
    csrf_check();
    $act = post('act');
    $notify = !empty($_POST['notify']);
    $msg = '';
    if ($act === 'auto') {
        $cand = rows('SELECT a.id FROM applications a WHERE a.status="approved" AND a.exam_session_id IS NULL' . $eligCond . ' ORDER BY a.app_no');
        $take = array_slice($cand, 0, min(count($cand), $room()));
        db()->beginTransaction();
        $seat = $nextSeat();
        foreach ($take as $c) q('UPDATE applications SET exam_session_id=?, exam_seat=?, exam_notified_at=NULL WHERE id=? AND exam_session_id IS NULL', [$id, $seat++, $c['id']]);
        db()->commit();
        audit('exam_auto_assign', "session $id n=" . count($take));
        $msg = 'จัดผู้สมัครเข้ารอบแล้ว ' . count($take) . ' คน' . (count($cand) > count($take) ? ' (ที่นั่งเต็ม เหลือรอจัด ' . (count($cand) - count($take)) . ' คน)' : '');
    } elseif ($act === 'add_one') {
        $no = strtoupper(post('app_no'));
        $a = row('SELECT a.* FROM applications a WHERE a.app_no=? AND a.status="approved"' . $progCond, [$no]);
        if (!$a) { flash('error', 'ไม่พบเลขที่ใบสมัครนี้ในกลุ่มที่ผ่านการตรวจเอกสาร (และตรงสาขาของรอบนี้)'); redirect('admin/exam_assign.php?id=' . $id); }
        if (!is_paid((int)$a['id'], 'application')) { flash('error', "$no ยังไม่ได้ชำระค่าสมัคร (หรือยังไม่ได้รับการยืนยัน) จึงจัดรอบสอบไม่ได้"); redirect('admin/exam_assign.php?id=' . $id); }
        if ((int)$a['exam_session_id'] !== $id && $room() < 1) { flash('error', 'ที่นั่งเต็มแล้ว'); redirect('admin/exam_assign.php?id=' . $id); }
        if ((int)$a['exam_session_id'] !== $id) {
            q('UPDATE applications SET exam_session_id=?, exam_seat=?, exam_notified_at=NULL WHERE id=?', [$id, $nextSeat(), $a['id']]);
            audit('exam_assign_one', "app {$a['id']} → session $id");
        }
        $msg = "เพิ่ม $no เข้ารอบสอบแล้ว";
    } elseif ($act === 'remove') {
        q('UPDATE applications SET exam_session_id=NULL, exam_seat=NULL, exam_notified_at=NULL WHERE id=? AND exam_session_id=?', [(int)post('app'), $id]);
        audit('exam_remove', 'app ' . (int)post('app') . " from session $id");
        $msg = 'นำออกจากรอบสอบแล้ว';
        $notify = false;
    } elseif ($act === 'renotify_all') {
        q('UPDATE applications SET exam_notified_at=NULL WHERE exam_session_id=?', [$id]);
        $msg = 'เตรียมแจ้งซ้ำทุกคนแล้ว';
        $notify = true;
    } elseif ($act === 'notify') {
        $notify = true;
    }
    if ($notify) {
        [$ok, $bad, $left] = send_exam_notices($id, 100);
        $msg .= ($msg ? ' · ' : '') . "ส่งอีเมลแจ้งผู้สมัคร $ok ฉบับ" . ($bad ? " (ล้มเหลว $bad)" : '') . ($left ? " · คงเหลือที่ยังไม่ได้แจ้ง $left คน — กด “ส่งอีเมลที่ค้าง” อีกครั้ง" : '');
        flash($bad ? 'warning' : 'success', $msg);
    } elseif ($msg) flash('success', $msg);
    redirect('admin/exam_assign.php?id=' . $id);
}

$list = rows('SELECT a.id, a.app_no, a.prefix, a.first_name, a.last_name, a.exam_seat, a.exam_notified_at, p.name AS pname
              FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.exam_session_id=? ORDER BY a.exam_seat', [$id]);
$waiting = (int)row('SELECT COUNT(*) c FROM applications a WHERE a.status="approved" AND a.exam_session_id IS NULL' . $eligCond)['c'];
$unpaid = fee_enabled('application') ? (int)row('SELECT COUNT(*) c FROM applications a WHERE a.status="approved" AND a.exam_session_id IS NULL' . $progCond . ' AND NOT (' . sql_paid('a') . ')')['c'] : 0;
$unnotified = count(array_filter($list, fn($r) => !$r['exam_notified_at']));

$pageTitle = 'จัดผู้เข้าสอบ';
require dirname(__DIR__) . '/partials/header.php';
?>
<style>@media print{.util,header,nav,footer,.no-print{display:none!important}body{background:#fff}.print-only{display:block!important}}.print-only{display:none}</style>
<div class="max-w-5xl mx-auto px-4 py-8 space-y-5">
  <a class="text-maroon underline no-print" href="<?= e(href('admin/exams.php')) ?>"><?= icon('arrow-left') ?> กลับรายการรอบสอบ</a>
  <section class="<?= CARD_CLS ?>">
    <h2 class="text-xl font-bold text-maroon"><?= e($s['title']) ?> <span class="text-sm font-normal text-muted">(<?= e(EXAM_KINDS[$s['kind']]) ?>)</span></h2>
    <p><?= e(thai_date_long($s['exam_date'])) ?> · <?= e(exam_time_range($s)) ?> · <?= e($s['venue'] . ($s['room'] !== '' ? ' ' . $s['room'] : '')) ?></p>
    <p class="text-sm text-muted">สาขา: <?= e($s['pname'] ?? 'ทุกสาขา') ?> · จัดแล้ว <?= count($list) ?> / <?= $s['capacity'] ? (int)$s['capacity'] : 'ไม่จำกัด' ?> คน</p>
  </section>

  <section class="<?= CARD_CLS ?> no-print space-y-4">
    <h3 class="font-bold text-maroon">จัดผู้เข้าสอบ</h3>
    <p class="text-sm text-muted">รายชื่อที่จัดได้: ผู้สมัครสถานะ “ผ่านการตรวจเอกสาร” ที่ยังไม่มีรอบสอบ<?= $s['program_id'] ? ' และสมัครสาขา ' . e($s['pname']) : '' ?> — รออยู่ <b><?= $waiting ?></b> คน<?= fee_enabled('application') ? ' (เฉพาะที่ชำระค่าสมัครแล้ว' . ($unpaid ? ' · ยังไม่ชำระ/รอตรวจสลิป ' . $unpaid . ' คน' : '') . ')' : '' ?></p>
    <div class="flex flex-wrap gap-3 items-end">
      <form method="post" class="flex items-center gap-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="auto">
        <button class="<?= BTN_CLS ?>" <?= $waiting ? '' : 'disabled style="opacity:.5"' ?> data-confirm="จัดผู้สมัครอัตโนมัติ?" data-confirm-text="จะเรียงตามเลขที่ใบสมัครและกำหนดเลขที่นั่งต่อเนื่อง" data-confirm-yes="จัดเลย"><?= icon('settings') ?> จัดอัตโนมัติ (<?= $waiting ?> คน)</button>
        <label class="flex items-center gap-2"><input type="checkbox" name="notify" value="1" checked class="h-5 w-5 accent-[#B0006A]">ส่งอีเมลแจ้งทันที</label></form>
      <form method="post" class="flex items-end gap-2"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="add_one">
        <div><label class="text-sm font-semibold">เพิ่มรายคน (เลขที่ใบสมัคร)</label><input class="<?= INPUT_CLS ?>" name="app_no" placeholder="MCUPR70-00001" required></div>
        <input type="hidden" name="notify" value="1"><button class="<?= BTN2_CLS ?> !py-2.5">เพิ่ม</button></form>
    </div>
    <div class="flex flex-wrap gap-3 border-t border-line pt-3">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="notify">
        <button class="<?= BTN2_CLS ?> !py-2" <?= $unnotified ? '' : 'disabled style="opacity:.5"' ?>><?= icon('mail') ?> ส่งอีเมลที่ค้าง (<?= $unnotified ?> คน)</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="renotify_all">
        <button class="rounded-lg border-2 border-maroon text-maroon px-4 py-2 font-bold" <?= $list ? '' : 'disabled style="opacity:.5"' ?> data-confirm="แจ้งผู้สมัครทุกคนอีกครั้ง?" data-confirm-text="ใช้เมื่อแก้ไข วัน เวลา หรือสถานที่ — ผู้สมัครทั้ง <?= count($list) ?> คนจะได้รับอีเมลใหม่" data-confirm-yes="ส่งอีเมลซ้ำ"><?= icon('repeat') ?> แจ้งผู้สมัครอีกครั้งทั้งหมด</button></form>
      <button type="button" class="rounded-lg border-2 border-line px-4 py-2 font-bold ml-auto" onclick="window.print()"><?= icon('printer') ?> พิมพ์รายชื่อผู้เข้าสอบ</button>
    </div>
  </section>

  <div class="print-only text-center"><b>รายชื่อผู้เข้าสอบ — <?= e($s['title']) ?></b><br><?= e(thai_date_long($s['exam_date'])) ?> <?= e(exam_time_range($s)) ?> · <?= e($s['venue'] . ' ' . $s['room']) ?></div>
  <div class="overflow-x-auto bg-white border border-line rounded-2xl">
    <table class="w-full min-w-[640px] text-left">
      <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-3 w-16">ที่นั่ง</th><th class="p-3">เลขที่ใบสมัคร</th><th class="p-3">ชื่อ-นามสกุล</th><th class="p-3">สาขา</th><th class="p-3 no-print">แจ้งอีเมล</th><th class="p-3 print-only" style="width:40mm">ลายมือชื่อ</th><th class="p-3 no-print"></th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): ?>
        <tr class="border-t border-line">
          <td class="p-3 font-bold"><?= (int)$r['exam_seat'] ?></td><td class="p-3 font-bold whitespace-nowrap"><?= e($r['app_no']) ?></td>
          <td class="p-3"><?= e($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']) ?></td><td class="p-3 text-sm"><?= e($r['pname']) ?></td>
          <td class="p-3 text-sm no-print"><?= $r['exam_notified_at'] ? '<span class="text-[#1E7A46]">' . icon('check') . ' ' . e(thai_date($r['exam_notified_at'])) . '</span>' : '<span class="text-[#9A6200]">ยังไม่แจ้ง</span>' ?></td>
          <td class="p-3 print-only"></td>
          <td class="p-3 no-print"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="remove"><input type="hidden" name="app" value="<?= $r['id'] ?>">
            <button class="text-red-700 underline text-sm" data-confirm="นำ <?= e($r['app_no']) ?> ออกจากรอบสอบ?" data-confirm-yes="นำออก">นำออก</button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="7" class="p-8 text-center text-muted">ยังไม่มีผู้เข้าสอบในรอบนี้</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

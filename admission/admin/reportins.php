<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

$programs = rows('SELECT * FROM programs ORDER BY sort_order, id');
$pid = (int)($_GET['program'] ?? $_POST['program'] ?? ($programs[0]['id'] ?? 0));
$prog = null;
foreach ($programs as $p) if ((int)$p['id'] === $pid) $prog = $p;
if (!$prog) { flash('error', 'ไม่พบสาขา'); redirect('admin/index.php'); }
$self = 'admin/reportins.php?program=' . $pid;

$list = rows('SELECT a.id, a.app_no, a.prefix, a.first_name, a.last_name, a.phone, u.email, r.status AS rstatus, r.decision, r.student_no, r.submitted_at,
              (SELECT status FROM payments pm WHERE pm.application_id=a.id AND pm.kind="enrollment" ORDER BY (pm.status="verified") DESC, pm.id DESC LIMIT 1) AS epay
              FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN reportins r ON r.application_id=a.id
              WHERE a.program_id=? AND a.status="approved" AND a.result="passed" ORDER BY a.app_no', [$pid]);

if (($_GET['export'] ?? '') === 'csv') {
    audit('export_reportins', "program $pid");
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reportins_' . $pid . '_' . date('Ymd_His') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['รหัสนิสิต', 'เลขที่ใบสมัคร', 'ชื่อ-นามสกุล', 'โทรศัพท์', 'อีเมล', 'สถานะรายงานตัว']);
    foreach ($list as $r) {
        $st = !$r['rstatus'] ? 'ยังไม่รายงานตัว' : ($r['decision'] === 'waive' ? 'สละสิทธิ์' : REPORT_LABELS[$r['rstatus']]);
        $safe = fn($s) => preg_match('/^[=+\-@\t\r]/', (string)$s) ? "'" . $s : $s;
        fputcsv($o, array_map($safe, [$r['student_no'], $r['app_no'], trim($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']), $r['phone'], $r['email'], $st]));
    }
    exit;
}

if (is_post() && post('act') === 'remind') {
    csrf_check();
    @set_time_limit(180);
    $todo = rows('SELECT a.*, u.email, u.full_name AS acct_name FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN reportins r ON r.application_id=a.id
                  WHERE a.program_id=? AND a.status="approved" AND a.result="passed" AND r.id IS NULL ORDER BY a.id LIMIT 100', [$pid]);
    $ok = $bad = 0;
    foreach ($todo as $a) { [$s, $h, $t] = mail_reportin_reminder($a, $prog); send_mail($a['email'], $a['acct_name'], $s, $h, $t) ? $ok++ : $bad++; }
    audit('reportin_remind', "program $pid ok=$ok");
    flash($bad ? 'warning' : 'success', "ส่งอีเมลเตือน $ok ฉบับ" . ($bad ? " (ล้มเหลว $bad)" : ''));
    redirect($self);
}

$c = ['none' => 0, 'submitted' => 0, 'verified' => 0, 'revision' => 0, 'waived' => 0];
foreach ($list as $r) $c[!$r['rstatus'] ? 'none' : ($r['decision'] === 'waive' ? 'waived' : $r['rstatus'])]++;
$confirmed = $c['submitted'] + $c['verified'] + $c['revision'];
$pageTitle = 'รายงานตัว';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-5">
  <div class="flex flex-wrap items-center gap-3">
    <h2 class="text-2xl font-bold text-maroon">รายงานตัวนิสิตใหม่</h2>
    <form method="get" class="ml-auto"><select name="program" aria-label="เลือกสาขา" class="<?= INPUT_CLS ?> !w-auto" onchange="this.form.submit()"><?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>" <?= (int)$p['id'] === $pid ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></form>
  </div>
  <section class="<?= CARD_CLS ?> flex flex-wrap items-center gap-4">
    <div class="text-sm">ช่วงรายงานตัว: <b><?= $prog['report_open'] ? e(thai_date($prog['report_open'])) : 'ยังไม่กำหนด' ?> – <?= $prog['report_close'] ? e(thai_date($prog['report_close'])) : 'ยังไม่กำหนด' ?></b>
      · <a class="underline text-maroon" href="<?= e(href('admin/programs.php')) ?>">ตั้งค่าที่หน้าสาขา</a></div>
    <div class="text-sm">ผ่านการคัดเลือก <b><?= count($list) ?></b><?= $prog['seats'] ? ' / รับ ' . (int)$prog['seats'] : '' ?> · ยืนยันสิทธิ์ <b><?= $confirmed ?></b> · เรียบร้อย <b><?= $c['verified'] ?></b> · สละสิทธิ์ <b><?= $c['waived'] ?></b> · ยังไม่รายงานตัว <b class="text-[#B3261E]"><?= $c['none'] ?></b></div>
    <div class="ml-auto flex gap-2">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="program" value="<?= $pid ?>"><input type="hidden" name="act" value="remind">
        <button class="<?= BTN2_CLS ?> !py-2.5" <?= $c['none'] ? '' : 'disabled style="opacity:.5"' ?> data-confirm="ส่งอีเมลเตือน?" data-confirm-text="ส่งถึงผู้ผ่านการคัดเลือกที่ยังไม่รายงานตัว <?= $c['none'] ?> คน (สูงสุด 100 ฉบับต่อครั้ง)" data-confirm-yes="ส่งอีเมลเตือน"><?= icon('mail') ?> เตือนผู้ยังไม่รายงานตัว (<?= $c['none'] ?>)</button></form>
      <a class="rounded-lg border-2 border-line px-4 py-2.5 font-bold" href="<?= e(href($self . '&export=csv')) ?>"><?= icon('download') ?> CSV</a>
    </div>
  </section>
  <div class="overflow-x-auto bg-white border border-line rounded-2xl">
    <table class="w-full min-w-[820px] text-left">
      <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-3">เลขที่ใบสมัคร</th><th class="p-3">ชื่อ-นามสกุล</th><th class="p-3">รายงานตัว</th><th class="p-3">รหัสนิสิต</th><?php if (fee_enabled('enrollment')): ?><th class="p-3">ค่าแรกเข้า</th><?php endif; ?><th class="p-3"></th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): ?>
        <tr class="border-t border-line">
          <td class="p-3 font-bold whitespace-nowrap"><?= e($r['app_no']) ?></td>
          <td class="p-3"><?= e($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']) ?><div class="text-xs text-muted"><?= e($r['email']) ?> · <?= e($r['phone']) ?></div></td>
          <td class="p-3"><?= !$r['rstatus'] ? report_badge('none', 'ยังไม่รายงานตัว') : ($r['decision'] === 'waive' ? report_badge('waived', 'สละสิทธิ์') : report_badge($r['rstatus'], REPORT_LABELS[$r['rstatus']])) ?></td>
          <td class="p-3 font-bold"><?= e($r['student_no'] ?: '—') ?></td>
          <?php if (fee_enabled('enrollment')): ?><td class="p-3"><?= $r['epay'] ? pay_badge($r['epay']) : '<span class="text-sm text-muted">ยังไม่ชำระ</span>' ?></td><?php endif; ?>
          <td class="p-3"><?php if ($r['rstatus']): ?><a class="<?= BTN_CLS ?> !py-1.5 !px-4 text-sm" href="<?= e(href('admin/reportin_view.php?id=' . $r['id'])) ?>">ตรวจ</a><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="6" class="p-8 text-center text-muted">ยังไม่มีผู้ผ่านการคัดเลือกในสาขานี้</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

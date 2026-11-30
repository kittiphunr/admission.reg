<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$admin = require_admin();
$adminArea = true;

$fStatus = (string)($_GET['status'] ?? 'pending');
$fKind = (string)($_GET['kind'] ?? '');
$fQ = trim((string)($_GET['q'] ?? ''));
$where = ['1=1']; $par = [];
if (isset(PAY_LABELS[$fStatus])) { $where[] = 'pm.status=?'; $par[] = $fStatus; } else $fStatus = '';
if (isset(PAY_KINDS[$fKind])) { $where[] = 'pm.kind=?'; $par[] = $fKind; } else $fKind = '';
if ($fQ !== '') { $where[] = '(a.app_no LIKE ? OR a.first_name LIKE ? OR a.last_name LIKE ? OR pm.receipt_no LIKE ?)'; $l = '%' . str_replace(['%', '_'], ['\%', '\_'], $fQ) . '%'; array_push($par, $l, $l, $l, $l); }
$W = implode(' AND ', $where);
$base = 'FROM payments pm JOIN applications a ON a.id=pm.application_id JOIN users u ON u.id=a.user_id';

if (is_post()) {
    csrf_check();
    $pid = (int)post('id');
    $pay = row('SELECT * FROM payments WHERE id=?', [$pid]);
    $app = $pay ? row('SELECT a.*, u.email, u.full_name AS acct_name FROM applications a JOIN users u ON u.id=a.user_id WHERE a.id=?', [$pay['application_id']]) : null;
    $back = 'admin/payments.php?' . http_build_query(['status' => $fStatus ?: 'pending', 'kind' => $fKind, 'q' => $fQ]);
    if (!$pay || !$app) { flash('error', 'ไม่พบรายการ'); redirect($back); }
    $act = post('act');
    if ($act === 'verify') {
        if ($pay['status'] === 'verified') { flash('info', 'รายการนี้ยืนยันไปแล้ว'); redirect($back); }
        $receipt = sprintf('RC%s-%05d', cfg('cycle.code', '70'), $pay['id']);
        q('UPDATE payments SET status="verified", receipt_no=?, reject_reason=NULL, verified_by=?, verified_at=? WHERE id=?', [$receipt, $admin['id'], now(), $pid]);
        audit('pay_verify', "payment $pid $receipt");
        $pay = row('SELECT * FROM payments WHERE id=?', [$pid]);
        [$s, $h, $t] = mail_payment_verified($app, $pay);
        $sent = send_mail($app['email'], $app['acct_name'], $s, $h, $t);
        flash($sent ? 'success' : 'warning', "ยืนยันการชำระเงินแล้ว (เลขที่ $receipt)" . ($sent ? ' และส่งอีเมลแจ้งผู้สมัครแล้ว' : ' แต่ส่งอีเมลไม่สำเร็จ'));
    } elseif ($act === 'reject') {
        $reason = mb_substr(post('reason'), 0, 250);
        if ($reason === '') { flash('warning', 'กรุณาระบุเหตุผลที่ปฏิเสธหลักฐาน'); redirect($back); }
        if ($pay['status'] === 'verified') { flash('error', 'รายการนี้ยืนยันไปแล้ว ไม่สามารถปฏิเสธได้'); redirect($back); }
        q('UPDATE payments SET status="rejected", reject_reason=?, verified_by=?, verified_at=? WHERE id=?', [$reason, $admin['id'], now(), $pid]);
        audit('pay_reject', "payment $pid");
        $pay['status'] = 'rejected'; $pay['reject_reason'] = $reason;
        [$s, $h, $t] = mail_payment_rejected($app, $pay);
        $sent = send_mail($app['email'], $app['acct_name'], $s, $h, $t);
        flash($sent ? 'success' : 'warning', 'ปฏิเสธหลักฐานแล้ว' . ($sent ? ' และส่งอีเมลแจ้งผู้สมัครแล้ว' : ' แต่ส่งอีเมลไม่สำเร็จ'));
    }
    redirect($back);
}

if (($_GET['export'] ?? '') === 'csv') {
    audit('export_payments', "status=$fStatus kind=$fKind");
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="payments_' . date('Ymd_His') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['เลขที่หลักฐาน', 'วันที่ยืนยัน', 'เลขที่ใบสมัคร', 'ชื่อ-นามสกุล', 'รายการ', 'จำนวนเงิน', 'วันเวลาที่โอน', 'ธนาคาร', 'สถานะ']);
    foreach (rows("SELECT pm.*, a.app_no, a.prefix, a.first_name, a.last_name $base WHERE $W ORDER BY pm.id", $par) as $r) {
        $safe = fn($s) => preg_match('/^[=+\-@\t\r]/', (string)$s) ? "'" . $s : $s;
        fputcsv($o, array_map($safe, [$r['receipt_no'], $r['verified_at'], $r['app_no'], trim($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']), PAY_KINDS[$r['kind']], $r['amount'], $r['paid_at'], $r['bank'], PAY_LABELS[$r['status']]]));
    }
    exit;
}

$list = rows("SELECT pm.*, a.app_no, a.prefix, a.first_name, a.last_name, u.email $base WHERE $W ORDER BY pm.status='pending' DESC, pm.id DESC LIMIT 300", $par);
$cnt = array_column(rows('SELECT status, COUNT(*) c FROM payments GROUP BY status'), 'c', 'status');
$sum = array_column(rows('SELECT kind, SUM(amount) s FROM payments WHERE status="verified" GROUP BY kind'), 's', 'kind');
$qs = fn(array $o = []) => '?' . http_build_query(array_merge(['status' => $fStatus, 'kind' => $fKind, 'q' => $fQ], $o));

$pageTitle = 'การชำระเงิน';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-5">
  <h2 class="text-2xl font-bold text-maroon">ตรวจสอบการชำระเงิน</h2>
  <?php if (!fee_enabled('application') && !fee_enabled('enrollment')): ?>
    <div class="rounded-xl border-l-8 border-saffron bg-[#FFF5DB] p-4">ขณะนี้ยังไม่ได้เปิดเก็บค่าใช้จ่าย (ตั้งค่าสมัครสอบหรือค่าแรกเข้าได้ที่เมนู <a class="underline font-semibold" href="<?= e(href('admin/fees.php')) ?>#payment">ค่าธรรมเนียม</a> ให้มากกว่า 0)</div>
  <?php endif; ?>
  <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
    <?php foreach (['pending', 'verified', 'rejected'] as $s): ?><a href="<?= e(href('admin/payments.php?status=' . $s)) ?>" class="<?= CARD_CLS ?> !p-4 block hover:shadow"><b class="text-3xl text-maroon"><?= (int)($cnt[$s] ?? 0) ?></b><div class="text-sm text-muted"><?= e(PAY_LABELS[$s]) ?></div></a><?php endforeach; ?>
    <?php foreach (PAY_KINDS as $k => $l): ?><div class="<?= CARD_CLS ?> !p-4"><b class="text-2xl text-[#17633A]"><?= e(money($sum[$k] ?? 0)) ?></b><div class="text-sm text-muted">รับแล้ว: <?= e($l) ?></div></div><?php endforeach; ?>
  </div>

  <form method="get" class="flex flex-wrap gap-2 items-center">
    <select name="status" aria-label="สถานะการชำระเงิน" class="<?= INPUT_CLS ?> !w-auto"><option value="all">ทุกสถานะ</option><?php foreach (PAY_LABELS as $k => $l): ?><option value="<?= $k ?>" <?= $fStatus === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <select name="kind" aria-label="รายการชำระ" class="<?= INPUT_CLS ?> !w-auto"><option value="">ทุกรายการ</option><?php foreach (PAY_KINDS as $k => $l): ?><option value="<?= $k ?>" <?= $fKind === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
    <input name="q" value="<?= e($fQ) ?>" class="<?= INPUT_CLS ?> !w-64" placeholder="ค้นหาเลขที่ใบสมัคร/ชื่อ/เลขหลักฐาน">
    <button class="<?= BTN_CLS ?> !py-2.5">ค้นหา</button>
    <a class="<?= BTN2_CLS ?> !py-2.5 ml-auto" href="<?= e(href('admin/payments.php') . $qs(['export' => 'csv'])) ?>"><?= icon('download') ?> ส่งออก CSV</a>
  </form>

  <div class="overflow-x-auto bg-white border border-line rounded-2xl">
    <table class="w-full min-w-[980px] text-left">
      <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-3">ใบสมัคร</th><th class="p-3">รายการ</th><th class="p-3">จำนวนเงิน</th><th class="p-3">โอนเมื่อ</th><th class="p-3">สลิป</th><th class="p-3">สถานะ</th><th class="p-3">ดำเนินการ</th></tr></thead>
      <tbody>
      <?php foreach ($list as $r): $exp = fee_amount($r['kind']); $mis = abs((float)$r['amount'] - $exp) > 0.001; ?>
        <tr class="border-t border-line align-top">
          <td class="p-3"><b><?= e($r['app_no']) ?></b><div class="text-sm"><?= e($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']) ?></div></td>
          <td class="p-3 text-sm"><?= e(PAY_KINDS[$r['kind']]) ?></td>
          <td class="p-3 whitespace-nowrap"><b><?= e(money($r['amount'])) ?></b><?= $mis ? '<div class="text-xs text-[#B3261E]">ต้องชำระ ' . e(money($exp)) . '</div>' : '' ?></td>
          <td class="p-3 text-sm whitespace-nowrap"><?= e(thai_date($r['paid_at'], true)) ?><div class="text-muted"><?= e($r['bank']) ?></div></td>
          <td class="p-3"><a class="<?= BTN2_CLS ?> !py-1.5 !px-3 text-sm" target="_blank" href="<?= e(href('file.php?a=' . $r['application_id'] . '&t=slip&p=' . $r['id'])) ?>">ดูสลิป</a>
            <?php if ($r['note']): ?><div class="text-xs text-muted mt-1">โน้ต: <?= e($r['note']) ?></div><?php endif; ?></td>
          <td class="p-3"><?= pay_badge($r['status']) ?><?= $r['receipt_no'] ? '<div class="text-xs mt-1"><a class="underline text-maroon" target="_blank" href="' . e(href('print_receipt.php?id=' . $r['id'])) . '">' . e($r['receipt_no']) . '</a></div>' : '' ?>
            <?= $r['status'] === 'rejected' ? '<div class="text-xs text-[#B3261E] mt-1">' . e($r['reject_reason']) . '</div>' : '' ?></td>
          <td class="p-3">
            <?php if ($r['status'] !== 'verified'): ?>
              <form method="post" class="space-y-1.5"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
                <input name="reason" class="<?= INPUT_CLS ?> !py-1.5 text-sm" placeholder="เหตุผล (กรอกเมื่อปฏิเสธ)" maxlength="250" <?= $r['status'] === 'rejected' ? 'disabled' : '' ?>>
                <div class="flex gap-1.5">
                  <button name="act" value="verify" class="<?= BTN_CLS ?> !py-1.5 !px-3 text-sm" data-confirm="ยืนยันการชำระเงิน <?= e(money($r['amount'])) ?> บาท?" data-confirm-text="ระบบจะออกเลขที่หลักฐานและส่งอีเมลแจ้ง <?= e($r['app_no']) ?>" data-confirm-yes="ยืนยัน"><?= icon('check') ?> ยืนยัน</button>
                  <?php if ($r['status'] === 'pending'): ?><button name="act" value="reject" class="rounded-lg border border-red-300 text-red-700 px-3 py-1.5 text-sm font-bold hover:bg-red-50" data-confirm="ปฏิเสธหลักฐานนี้?" data-confirm-text="ต้องกรอกเหตุผลในช่องก่อน — ผู้สมัครจะได้รับอีเมลให้ส่งหลักฐานใหม่" data-confirm-icon="warning" data-confirm-yes="ปฏิเสธ"><?= icon('x') ?> ปฏิเสธ</button><?php endif; ?></div></form>
            <?php else: ?><span class="text-sm text-muted">ยืนยันเมื่อ <?= e(thai_date($r['verified_at'])) ?></span><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="7" class="p-8 text-center text-muted">ไม่พบรายการ</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

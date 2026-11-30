<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

$today = date('Y-m-d');
$cnt = fn(string $sql, array $p = []): int => (int)(row($sql, $p)['c'] ?? 0);
$waited = fn(?string $dt): string => $dt ? (($d = (int)floor((time() - strtotime($dt)) / 86400)) <= 0 ? 'วันนี้' : "$d วัน") : '-';

// งานค้าง ๓ คิวหลัก
$nPending = $cnt('SELECT COUNT(*) c FROM applications WHERE status="pending"');
$nSlips = $cnt('SELECT COUNT(*) c FROM payments WHERE status="pending"');
$nReport = $cnt('SELECT COUNT(*) c FROM reportins WHERE status="submitted"');
$nNotYet = $cnt('SELECT COUNT(*) c FROM applications a WHERE a.status="approved" AND a.result="passed" AND NOT EXISTS (SELECT 1 FROM reportins r WHERE r.application_id=a.id)');
// ตัวเลขวันนี้
$newToday = $cnt('SELECT COUNT(*) c FROM applications WHERE status<>"draft" AND DATE(submitted_at)=?', [$today]);
$paidToday = $cnt('SELECT COUNT(*) c FROM payments WHERE status="verified" AND DATE(verified_at)=?', [$today]);
$revision = $cnt('SELECT COUNT(*) c FROM applications WHERE status="revision"');

$apps = rows('SELECT a.id, a.app_no, a.prefix, a.first_name, a.last_name, a.submitted_at, p.name AS pname FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.status="pending" ORDER BY a.submitted_at, a.id LIMIT 10');
$slips = rows('SELECT pm.id, pm.kind, pm.amount, pm.created_at, a.app_no, a.prefix, a.first_name, a.last_name FROM payments pm JOIN applications a ON a.id=pm.application_id WHERE pm.status="pending" ORDER BY pm.created_at, pm.id LIMIT 10');
$reps = rows('SELECT a.id, a.app_no, a.prefix, a.first_name, a.last_name, r.submitted_at, p.name AS pname FROM reportins r JOIN applications a ON a.id=r.application_id LEFT JOIN programs p ON p.id=a.program_id WHERE r.status="submitted" ORDER BY r.submitted_at, r.id LIMIT 10');

$pageTitle = 'งานของงานทะเบียน';
require dirname(__DIR__) . '/partials/header.php';

$card = fn(string $label, int $n, string $href, string $icon, string $hint = '') => '<a href="' . e(href($href)) . '" class="' . CARD_CLS . ' !p-4 block hover:shadow focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon">'
    . '<div class="flex items-center gap-2 text-muted text-sm">' . icon($icon) . ' ' . e($label) . '</div><b class="block text-3xl ' . ($n > 0 ? 'text-maroon' : 'text-[#1E7A46]') . '">' . $n . '</b>'
    . ($hint !== '' ? '<div class="text-xs text-muted">' . e($hint) . '</div>' : '') . '</a>';
$th = 'p-3 text-left font-semibold'; $td = 'p-3';
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
  <div><h2 class="text-2xl font-bold text-maroon">งานของงานทะเบียน</h2>
    <p class="text-muted text-sm">สรุปงานที่รอดำเนินการ เรียงจากที่รอนานที่สุด · ข้อมูล ณ <?= e(thai_date(now(), true)) ?> · กดการ์ดเพื่อไปหน้าทำงาน · <a class="underline font-semibold text-maroon" href="<?= e(href('admin/mail_check.php')) ?>">ตรวจระบบอีเมล</a> · <a class="underline font-semibold text-maroon" href="<?= e(href('admin/staff.php')) ?>">เจ้าหน้าที่</a></p></div>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
    <?= $card('ใบสมัครรอตรวจเอกสาร', $nPending, 'admin/index.php?status=pending', 'file-text', 'สถานะ “รอตรวจสอบ”') ?>
    <?= $card('สลิปรอยืนยัน', $nSlips, 'admin/payments.php?status=pending', 'credit-card', 'ค่าสมัครสอบ/ค่าแรกเข้า') ?>
    <?= $card('รายงานตัวรอตรวจ', $nReport, 'admin/reportins.php', 'check-circle', 'เอกสารรายงานตัวที่ส่งแล้ว') ?>
    <?= $card('ผู้ผ่านคัดเลือกที่ยังไม่รายงานตัว', $nNotYet, 'admin/reportins.php', 'user', 'ติดตามได้จากหน้ารายงานตัว') ?>
  </div>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-sm">
    <div class="<?= CARD_CLS ?> !p-3"><b class="text-xl text-maroon"><?= $newToday ?></b> <span class="text-muted">ใบสมัครที่ส่งวันนี้</span></div>
    <div class="<?= CARD_CLS ?> !p-3"><b class="text-xl text-[#1E7A46]"><?= $paidToday ?></b> <span class="text-muted">ยืนยันการชำระวันนี้</span></div>
    <a class="<?= CARD_CLS ?> !p-3 block hover:shadow" href="<?= e(href('admin/index.php?status=revision')) ?>"><b class="text-xl text-maroon"><?= $revision ?></b> <span class="text-muted">รอผู้สมัครแก้ไขเอกสาร</span></a>
    <a class="<?= CARD_CLS ?> !p-3 block hover:shadow" href="<?= e(href('admin/check.php')) ?>"><?= icon('search') ?> <span class="font-semibold text-maroon">ตรวจสอบบัตร/QR ผู้สมัคร</span></a>
  </div>

  <section class="<?= CARD_CLS ?> !p-0 overflow-hidden"><h3 class="font-bold text-maroon p-4 pb-2">ใบสมัครรอตรวจเอกสาร <span class="text-sm font-normal text-muted">(รอนานที่สุด 10 รายการ)</span></h3>
    <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="ใบสมัครรอตรวจเอกสาร (เลื่อนซ้าย-ขวาได้)"><table class="w-full text-sm min-w-[40rem]"><thead class="bg-[#F6E9EF] text-maroon-dk"><tr><th class="<?= $th ?>">เลขที่</th><th class="<?= $th ?>">ผู้สมัคร</th><th class="<?= $th ?>">สาขา</th><th class="<?= $th ?>">รอมาแล้ว</th><th class="<?= $th ?>"><span class="sr-only">ทำรายการ</span></th></tr></thead><tbody>
    <?php foreach ($apps as $r): ?><tr class="border-t border-line"><td class="<?= $td ?> font-bold whitespace-nowrap"><?= e($r['app_no']) ?></td><td class="<?= $td ?>"><?= e($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']) ?></td><td class="<?= $td ?>"><?= e($r['pname']) ?></td><td class="<?= $td ?> whitespace-nowrap"><?= e($waited($r['submitted_at'])) ?></td><td class="<?= $td ?>"><a class="<?= BTN_CLS ?> !py-1.5 !px-4 text-sm inline-flex items-center min-h-[44px]" href="<?= e(href('admin/view.php?id=' . $r['id'])) ?>">ตรวจ</a></td></tr><?php endforeach; ?>
    <?php if (!$apps): ?><tr><td colspan="5" class="p-6 text-center text-muted">ไม่มีใบสมัครค้างตรวจ</td></tr><?php endif; ?></tbody></table></div>
    <?php if ($nPending > 10): ?><p class="p-3 text-sm"><a class="underline font-semibold text-maroon" href="<?= e(href('admin/index.php?status=pending')) ?>">ดูทั้งหมด <?= $nPending ?> รายการ</a></p><?php endif; ?>
  </section>

  <section class="<?= CARD_CLS ?> !p-0 overflow-hidden"><h3 class="font-bold text-maroon p-4 pb-2">สลิปรอยืนยัน <span class="text-sm font-normal text-muted">(รอนานที่สุด 10 รายการ)</span></h3>
    <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="สลิปรอยืนยัน (เลื่อนซ้าย-ขวาได้)"><table class="w-full text-sm min-w-[40rem]"><thead class="bg-[#F6E9EF] text-maroon-dk"><tr><th class="<?= $th ?>">เลขที่</th><th class="<?= $th ?>">ผู้สมัคร</th><th class="<?= $th ?>">รายการ</th><th class="<?= $th ?>">จำนวนเงิน</th><th class="<?= $th ?>">รอมาแล้ว</th><th class="<?= $th ?>"><span class="sr-only">ทำรายการ</span></th></tr></thead><tbody>
    <?php foreach ($slips as $r): ?><tr class="border-t border-line"><td class="<?= $td ?> font-bold whitespace-nowrap"><?= e($r['app_no']) ?></td><td class="<?= $td ?>"><?= e($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']) ?></td><td class="<?= $td ?>"><?= e(PAY_KINDS[$r['kind']] ?? $r['kind']) ?></td><td class="<?= $td ?> tabular-nums"><?= e(money($r['amount'])) ?></td><td class="<?= $td ?> whitespace-nowrap"><?= e($waited($r['created_at'])) ?></td><td class="<?= $td ?>"><a class="<?= BTN_CLS ?> !py-1.5 !px-4 text-sm inline-flex items-center min-h-[44px]" href="<?= e(href('admin/payments.php?status=pending&q=' . urlencode($r['app_no']))) ?>">ตรวจ</a></td></tr><?php endforeach; ?>
    <?php if (!$slips): ?><tr><td colspan="6" class="p-6 text-center text-muted">ไม่มีสลิปค้างตรวจ</td></tr><?php endif; ?></tbody></table></div>
    <?php if ($nSlips > 10): ?><p class="p-3 text-sm"><a class="underline font-semibold text-maroon" href="<?= e(href('admin/payments.php?status=pending')) ?>">ดูทั้งหมด <?= $nSlips ?> รายการ</a></p><?php endif; ?>
  </section>

  <section class="<?= CARD_CLS ?> !p-0 overflow-hidden"><h3 class="font-bold text-maroon p-4 pb-2">รายงานตัวรอตรวจ <span class="text-sm font-normal text-muted">(รอนานที่สุด 10 รายการ)</span></h3>
    <div class="relative overflow-x-auto" tabindex="0" role="region" aria-label="รายงานตัวรอตรวจ (เลื่อนซ้าย-ขวาได้)"><table class="w-full text-sm min-w-[40rem]"><thead class="bg-[#F6E9EF] text-maroon-dk"><tr><th class="<?= $th ?>">เลขที่</th><th class="<?= $th ?>">ผู้สมัคร</th><th class="<?= $th ?>">สาขา</th><th class="<?= $th ?>">รอมาแล้ว</th><th class="<?= $th ?>"><span class="sr-only">ทำรายการ</span></th></tr></thead><tbody>
    <?php foreach ($reps as $r): ?><tr class="border-t border-line"><td class="<?= $td ?> font-bold whitespace-nowrap"><?= e($r['app_no']) ?></td><td class="<?= $td ?>"><?= e($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']) ?></td><td class="<?= $td ?>"><?= e($r['pname']) ?></td><td class="<?= $td ?> whitespace-nowrap"><?= e($waited($r['submitted_at'])) ?></td><td class="<?= $td ?>"><a class="<?= BTN_CLS ?> !py-1.5 !px-4 text-sm inline-flex items-center min-h-[44px]" href="<?= e(href('admin/reportin_view.php?id=' . $r['id'])) ?>">ตรวจ</a></td></tr><?php endforeach; ?>
    <?php if (!$reps): ?><tr><td colspan="5" class="p-6 text-center text-muted">ไม่มีรายงานตัวค้างตรวจ</td></tr><?php endif; ?></tbody></table></div>
    <?php if ($nReport > 10): ?><p class="p-3 text-sm"><a class="underline font-semibold text-maroon" href="<?= e(href('admin/reportins.php')) ?>">ดูทั้งหมด <?= $nReport ?> รายการ</a></p><?php endif; ?>
  </section>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

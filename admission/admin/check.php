<?php
// หน้าตรวจสอบใบสมัครจาก QR Code (เจ้าหน้าที่สแกนใบสมัคร/บัตรสอบ/ใบเสร็จ/แบบรายงานตัว)
//   ?no=เลขที่ใบสมัคร&k=ลายเซ็น  — ลายเซ็นถูกต้อง = ใช้เอกสารที่ระบบพิมพ์ออกมาจริง
//   ไม่มี k = เจ้าหน้าที่พิมพ์เลขที่ใบสมัครค้นหาเอง (แสดงผลเหมือนกัน แต่ระบุว่าไม่ได้มาจาก QR)
require dirname(__DIR__) . '/app/bootstrap.php';
$admin = require_admin();
$adminArea = true;

$no = strtoupper(trim((string)($_GET['no'] ?? '')));
$k = trim((string)($_GET['k'] ?? ''));
$app = $no !== '' ? row('SELECT a.*, u.email, p.name AS program_name, p.faculty, p.level, es.title AS exam_title, es.exam_date, es.start_time, es.end_time, es.venue, es.room
        FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id LEFT JOIN exam_sessions es ON es.id=a.exam_session_id
        WHERE a.app_no=? AND a.status<>"draft"', [$no]) : null;
$sigOk = $app && $k !== '' && app_qr_valid((string)$app['app_no'], $k);
$bad = $no !== '' && $k !== '' && (!$app || !$sigOk);   // มี QR แต่ลายเซ็นไม่ตรง = ปลอม/แก้ไข
if ($app && $sigOk) audit('qr_check', 'app ' . $app['id'] . ' ' . $app['app_no']);

$pays = $app ? rows('SELECT kind, amount, status, receipt_no FROM payments WHERE application_id=? ORDER BY id', [$app['id']]) : [];
$ri = $app ? row('SELECT status, decision, student_no FROM reportins WHERE application_id=?', [$app['id']]) : null;
$pageTitle = 'ตรวจสอบใบสมัครด้วย QR';
require dirname(__DIR__) . '/partials/header.php';
$tone = $sigOk ? ['#E2F1E8', '#1E7A46', 'check-circle', 'QR Code ถูกต้อง — ออกโดยระบบนี้'] : ($bad ? ['#F9DEDC', '#B3261E', 'alert-triangle', 'QR Code ไม่ถูกต้อง — อาจถูกแก้ไขหรือปลอมแปลง'] : ['#FFF3D6', '#9A6200', 'search', 'ค้นหาด้วยเลขที่ใบสมัคร / สแกนบาร์โค้ด (ไม่ได้สแกนจาก QR)']);
?>
<div class="max-w-3xl mx-auto px-4 py-8 space-y-5">
  <h2 class="text-2xl font-bold text-maroon">ตรวจสอบใบสมัครด้วย QR Code</h2>

  <p class="text-muted -mt-2">สแกน QR Code ด้วยกล้องมือถือ หรือใช้เครื่องสแกนบาร์โค้ด (USB/Bluetooth) ยิงที่บาร์โค้ดเลขที่ใบสมัคร — เคอร์เซอร์อยู่ในช่องด้านล่างอยู่แล้ว เครื่องสแกนจะกรอกและค้นหาให้ทันที</p>
  <form method="get" class="<?= CARD_CLS ?> flex flex-wrap gap-3 items-end">
    <div class="flex-1 min-w-[14rem]"><label class="font-semibold" for="no">เลขที่ใบสมัคร</label>
      <input class="<?= INPUT_CLS ?>" id="no" name="no" value="<?= e($no) ?>" placeholder="เช่น MCUPR<?= e(cfg('cycle.code', '70')) ?>-00001" autocomplete="off" autofocus onfocus="this.select()"></div>
    <button class="<?= BTN_CLS ?>"><?= icon('search') ?> ตรวจสอบ</button>
  </form>

<?php if ($no !== '' && !$app): ?>
  <div class="<?= CARD_CLS ?> text-center" data-anim>
    <div class="text-5xl text-[#B3261E]"><?= icon('alert-triangle', '1em') ?></div>
    <p class="font-bold mt-2">ไม่พบใบสมัครเลขที่ “<?= e($no) ?>” (หรือยังเป็นฉบับร่าง)</p>
    <?php if ($k !== ''): ?><p class="text-[#B3261E] font-semibold mt-1">QR Code นี้ไม่ตรงกับข้อมูลในระบบ — ไม่ควรรับเอกสารฉบับนี้</p><?php endif; ?>
  </div>
<?php elseif ($app): ?>
  <div class="rounded-xl p-4 flex items-center gap-3 font-bold text-lg" data-anim style="background:<?= $tone[0] ?>;color:<?= $tone[1] ?>"><span class="text-3xl"><?= icon($tone[2], '1em') ?></span><?= e($tone[3]) ?></div>
<?php if ($bad): ?><p class="text-[#B3261E] font-semibold">ลายเซ็นใน QR ไม่ตรงกับเลขที่ใบสมัครนี้ — ตรวจสอบเอกสารต้นฉบับกับผู้สมัครก่อนดำเนินการ</p><?php endif; ?>

  <section class="<?= CARD_CLS ?>" data-anim>
    <div class="flex flex-wrap items-center gap-3 mb-3"><h3 class="text-xl font-bold text-maroon"><?= e($app['app_no']) ?></h3><?= status_badge($app['status']) ?></div>
    <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2">
      <dt class="text-muted">ชื่อ–สกุล</dt><dd class="font-semibold"><?= e($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']) ?></dd>
      <dt class="text-muted">เลขบัตรประชาชน</dt><dd class="font-semibold"><?= e(mask_nid(dec_value($app['national_id_enc']))) ?></dd>
      <dt class="text-muted">สาขา</dt><dd class="font-semibold"><?= e(($app['level'] ? $app['level'] . ' · ' : '') . $app['program_name']) ?> <span class="text-muted font-normal">(<?= e($app['faculty']) ?>)</span></dd>
      <dt class="text-muted">ส่งใบสมัคร</dt><dd><?= e(thai_date($app['submitted_at'], true)) ?></dd>
      <dt class="text-muted">การสอบ</dt><dd><?= $app['exam_session_id'] ? e($app['exam_title'] . ' · ' . thai_date_long($app['exam_date']) . ' ' . exam_time_range($app) . ' · ' . $app['venue'] . ($app['room'] ? ' ห้อง ' . $app['room'] : '') . ($app['exam_seat'] ? ' ที่นั่ง ' . $app['exam_seat'] : '')) : '<span class="text-muted">ยังไม่ได้จัดรอบสอบ</span>' ?></dd>
      <dt class="text-muted">การชำระเงิน</dt><dd><?php if (!$pays): ?><span class="text-muted">ไม่มีรายการ</span><?php endif; foreach ($pays as $p): ?><div><?= e($p['kind'] === 'enrollment' ? 'แรกเข้า' : 'ค่าสมัคร') ?> <?= e(number_format((float)$p['amount'], 2)) ?> บาท — <b><?= e(['pending' => 'รอตรวจสอบ', 'verified' => 'ยืนยันแล้ว' . ($p['receipt_no'] ? ' (' . $p['receipt_no'] . ')' : ''), 'rejected' => 'ไม่ผ่าน'][$p['status']] ?? $p['status']) ?></b></div><?php endforeach; ?></dd>
      <dt class="text-muted">รายงานตัว</dt><dd><?= $ri ? e(['verified' => 'รับรองแล้ว' . ($ri['student_no'] ? ' · รหัสนิสิต ' . $ri['student_no'] : ''), 'submitted' => 'ส่งข้อมูลแล้ว รอตรวจ', 'revision' => 'ให้แก้ไข'][$ri['status']] ?? $ri['status']) : '<span class="text-muted">ยังไม่รายงานตัว</span>' ?></dd>
    </dl>
  </section>

  <section class="<?= CARD_CLS ?>" data-anim>
    <h3 class="font-bold text-maroon mb-3">เอกสารแนบ (<?= count(array_filter(application_docs(($app['applicant_type'] ?? 'thai') === 'foreign' ? 'foreign' : 'thai'), fn($d) => $d['col'] || true)) ?> รายการ)</h3>
    <ul class="grid sm:grid-cols-2 gap-2">
<?php foreach (application_docs(($app['applicant_type'] ?? 'thai') === 'foreign' ? 'foreign' : 'thai') as $d):
        $has = $d['col'] ? !empty($app[$d['col']]) : true;
        $req = doc_required($d, (string)$app['prefix'], !empty($app['name_changed']), !empty($app['in_thailand'])); ?>
      <li class="flex items-start gap-2"><span class="mt-0.5 <?= $has ? 'text-[#1E7A46]' : ($req ? 'text-[#B3261E]' : 'text-muted') ?>"><?= icon($has ? 'check' : ($req ? 'x' : 'alert-triangle')) ?></span>
        <span><?= (int)$d['n'] ?>. <?= e($d['label']) ?> <small class="text-muted"><?= $has ? ($d['col'] ? 'แนบแล้ว' : 'ระบบสร้างให้') : ($req ? '— ขาด (จำเป็น)' : '— ไม่ได้แนบ') ?></small></span></li>
<?php endforeach; ?>
    </ul>
  </section>

  <div class="flex flex-wrap gap-3">
    <a class="<?= BTN_CLS ?>" href="<?= e(href('admin/view.php?id=' . $app['id'])) ?>"><?= icon('file-text') ?> เปิดตรวจเอกสารและเปลี่ยนสถานะ</a>
    <a class="<?= BTN2_CLS ?>" target="_blank" href="<?= e(href('admin/print.php?id=' . $app['id'])) ?>"><?= icon('printer') ?> พิมพ์ใบสมัคร</a>
  </div>
<?php endif; ?>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$kind = ($_GET['kind'] ?? $_POST['kind'] ?? 'application') === 'enrollment' ? 'enrollment' : 'application';
$app = row('SELECT a.*, p.name AS program_name, p.results_published_at FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.user_id=?', [$user['id']]);

// ---- เงื่อนไขการเข้าหน้านี้ ----
$why = null;
if (!$app || $app['status'] !== 'approved') $why = 'ชำระเงินได้เมื่อใบสมัครผ่านการตรวจเอกสารแล้ว';
elseif (!fee_enabled($kind)) $why = 'รายการนี้ไม่มีค่าใช้จ่าย';
elseif ($kind === 'enrollment' && !($app['result'] === 'passed' && results_published($app))) $why = 'ชำระค่าธรรมเนียมแรกเข้าได้เมื่อประกาศผลและท่านผ่านการคัดเลือก';
if ($why) { flash('info', $why); redirect('dashboard.php'); }

$amount = fee_amount($kind);
$latest = latest_payment((int)$app['id'], $kind);
$pending = row('SELECT * FROM payments WHERE application_id=? AND kind=? AND status="pending" LIMIT 1', [$app['id'], $kind]);
$verified = $latest && $latest['status'] === 'verified' ? $latest : null;
$errors = [];
$f = ['amount' => money($amount), 'paid_date' => date('Y-m-d'), 'paid_time' => date('H:i'), 'bank' => '', 'note' => ''];

if (is_post() && !$verified && !$pending) {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = post($k);
    $amt = (float)str_replace(',', '', $f['amount']);
    if ($amt + 0.001 < $amount) $errors['amount'] = 'จำนวนเงินต้องไม่น้อยกว่า ' . money($amount) . ' บาท';
    $ts = strtotime($f['paid_date'] . ' ' . $f['paid_time']);
    if (!$ts || $ts > time() + 300) $errors['paid_date'] = 'วันและเวลาที่โอนไม่ถูกต้อง';
    elseif ($ts < strtotime('-60 days')) $errors['paid_date'] = 'วันที่โอนย้อนหลังเกิน 60 วัน โปรดติดต่อเจ้าหน้าที่';
    if (mb_strlen($f['bank']) < 2) $errors['bank'] = 'กรุณาระบุธนาคารที่โอน';
    $slip = store_upload($_FILES['slip'] ?? null, 'slip', (int)$app['id'], ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'], $upErr);
    if ($upErr) $errors['slip'] = $upErr;
    elseif (!$slip) $errors['slip'] = 'กรุณาแนบหลักฐานการโอนเงิน (สลิป)';
    if (!$errors) {
        q('INSERT INTO payments (application_id, kind, amount, paid_at, bank, slip_file, note, created_at) VALUES (?,?,?,?,?,?,?,?)',
            [$app['id'], $kind, number_format($amt, 2, '.', ''), date('Y-m-d H:i:s', $ts), mb_substr($f['bank'], 0, 60), $slip, mb_substr($f['note'], 0, 250) ?: null, now()]);
        flash('success', 'ส่งหลักฐานการชำระเงินแล้ว เจ้าหน้าที่จะตรวจสอบและแจ้งผลทางอีเมล', 'ส่งหลักฐานแล้ว');
        redirect('pay.php?kind=' . $kind);
    }
    if (isset($slip) && $slip) @unlink(storage_dir('uploads') . '/' . $app['id'] . '/' . $slip);   // ฟอร์มไม่ผ่าน ไม่เก็บไฟล์ค้าง
    flash('error', 'กรุณาตรวจสอบข้อมูลที่ขึ้นข้อความสีแดง', 'ข้อมูลยังไม่ถูกต้อง');
}

$pp = cfg('payment.promptpay_id') ? promptpay_payload((string)cfg('payment.promptpay_id'), $amount) : null;
$history = rows('SELECT * FROM payments WHERE application_id=? AND kind=? ORDER BY id DESC', [$app['id'], $kind]);
$pageTitle = 'ชำระเงิน' . PAY_KINDS[$kind];
require __DIR__ . '/partials/header.php';
$err = fn($k) => field_err($errors, $k);
?>
<div class="max-w-3xl mx-auto px-4 py-8 space-y-6">
  <div>
    <h2 class="text-2xl font-bold text-maroon">ชำระเงิน — <?= e(PAY_KINDS[$kind]) ?></h2>
    <p class="text-muted">ใบสมัครเลขที่ <b><?= e($app['app_no']) ?></b> · <?= e($app['program_name']) ?></p>
  </div>

  <?php if ($verified): ?>
    <section class="rounded-2xl border-2 border-[#1E7A46] bg-[#DDF0E4] p-6 text-center">
      <div class="text-5xl"><?= icon('check-circle') ?></div>
      <h3 class="text-xl font-extrabold text-[#1E7A46] mt-1">ชำระเงินเรียบร้อยแล้ว</h3>
      <p class="mt-1">จำนวน <b><?= e(money($verified['amount'])) ?></b> บาท · เลขที่หลักฐาน <b><?= e($verified['receipt_no']) ?></b></p>
      <a class="<?= BTN2_CLS ?> mt-4" target="_blank" href="<?= e(href('print_receipt.php?id=' . $verified['id'])) ?>"><?= icon('file-text') ?> พิมพ์หลักฐานการชำระเงิน</a>
    </section>
  <?php elseif ($pending): ?>
    <section class="rounded-2xl border-2 border-[#C99D21] bg-[#FFF5DB] p-6 text-center">
      <div class="text-5xl"><?= icon('clock') ?></div>
      <h3 class="text-xl font-extrabold text-[#9A6200] mt-1">อยู่ระหว่างตรวจสอบหลักฐาน</h3>
      <p class="mt-1">ส่งเมื่อ <?= e(thai_date($pending['created_at'], true)) ?> · <?= e(money($pending['amount'])) ?> บาท — เจ้าหน้าที่จะแจ้งผลทางอีเมล</p>
      <a class="underline text-maroon" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=slip&p=' . $pending['id'])) ?>">ดูสลิปที่ส่ง</a>
    </section>
  <?php else: ?>
    <?php if ($latest && $latest['status'] === 'rejected'): ?>
      <div class="rounded-xl border-l-8 border-[#B3261E] bg-[#FDECEA] p-4"><b>หลักฐานครั้งก่อนไม่ถูกต้อง:</b> <?= e($latest['reject_reason']) ?><br><span class="text-sm">กรุณาโอนเงิน (ถ้ายังไม่ได้โอนถูกต้อง) และแนบหลักฐานใหม่</span></div>
    <?php endif; ?>

    <section class="<?= CARD_CLS ?>">
      <h3 class="font-bold text-maroon mb-3">1. โอนเงินตามรายละเอียดนี้</h3>
      <div class="text-center py-3"><div class="text-sm text-muted">จำนวนเงินที่ต้องชำระ</div><div class="text-4xl font-extrabold text-maroon"><?= e(money($amount)) ?> <span class="text-lg">บาท</span></div>
        <div class="text-sm text-muted">(<?= e(thai_baht_text($amount)) ?>)</div></div>
      <div class="grid sm:grid-cols-2 gap-5 items-center">
        <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-1.5">
          <dt class="text-muted">ธนาคาร</dt><dd class="font-semibold"><?= e(cfg('payment.bank_name', '-')) ?></dd>
          <dt class="text-muted">ชื่อบัญชี</dt><dd class="font-semibold"><?= e(cfg('payment.account_name', '-')) ?></dd>
          <dt class="text-muted">เลขที่บัญชี</dt><dd class="font-extrabold text-maroon text-lg tracking-wide"><?= e(cfg('payment.account_no', '-')) ?>
            <button type="button" class="ml-2 text-sm font-normal underline" onclick="navigator.clipboard&&navigator.clipboard.writeText('<?= e(preg_replace('/\D/', '', (string)cfg('payment.account_no'))) ?>').then(()=>Swal.fire({icon:'success',title:'คัดลอกเลขบัญชีแล้ว',timer:1200,showConfirmButton:false}))">คัดลอก</button></dd>
        </dl>
        <?php if ($pp): ?>
          <div class="text-center"><div id="qr" class="inline-block p-2 bg-white border border-line rounded-xl"></div>
            <div class="text-sm text-muted mt-1">สแกนจ่ายผ่านแอปธนาคาร (พร้อมเพย์)<br>จำนวนเงินระบุให้แล้ว</div></div>
        <?php endif; ?>
      </div>
      <?php if (cfg('payment.note')): ?><p class="mt-3 text-sm text-[#9A6200]"><?= nl2br(e(cfg('payment.note'))) ?></p><?php endif; ?>
    </section>

    <form method="post" enctype="multipart/form-data" class="<?= CARD_CLS ?> space-y-4" data-lock novalidate>
      <?= csrf_field() ?><input type="hidden" name="kind" value="<?= $kind ?>">
      <h3 class="font-bold text-maroon">2. แจ้งการชำระเงินและแนบสลิป</h3>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="font-semibold">จำนวนเงินที่โอน (บาท) *</label><input class="<?= INPUT_CLS ?>" name="amount" inputmode="decimal" value="<?= e($f['amount']) ?>"><?= $err('amount') ?></div>
        <div><label class="font-semibold">ธนาคารที่โอน *</label><input class="<?= INPUT_CLS ?>" name="bank" value="<?= e($f['bank']) ?>" placeholder="เช่น กสิกรไทย / SCB"><?= $err('bank') ?></div>
        <div><label class="font-semibold">วันที่โอน *</label><input class="<?= INPUT_CLS ?>" type="date" name="paid_date" value="<?= e($f['paid_date']) ?>" max="<?= date('Y-m-d') ?>"><?= $err('paid_date') ?></div>
        <div><label class="font-semibold">เวลาที่โอน *</label><input class="<?= INPUT_CLS ?>" type="time" name="paid_time" value="<?= e($f['paid_time']) ?>"></div>
      </div>
      <div><label class="font-semibold">สลิปการโอนเงิน *</label><input class="<?= INPUT_CLS ?>" type="file" name="slip" accept="image/jpeg,image/png,application/pdf"><p class="text-sm text-muted mt-1">JPG/PNG/PDF ไม่เกิน <?= (int)cfg('upload.max_mb', 5) ?> MB · ต้องเห็นจำนวนเงิน วันที่ และเลขอ้างอิงชัดเจน</p><?= $err('slip') ?></div>
      <div><label class="font-semibold">หมายเหตุ</label><input class="<?= INPUT_CLS ?>" name="note" maxlength="250" value="<?= e($f['note']) ?>"></div>
      <button type="submit" class="<?= BTN_CLS ?>" data-confirm="ส่งหลักฐานการชำระเงิน?" data-confirm-text="ตรวจสอบจำนวนเงินและสลิปให้ถูกต้องก่อนส่ง" data-confirm-yes="ส่งหลักฐาน"><?= icon('send') ?> ส่งหลักฐานการชำระเงิน</button>
    </form>
  <?php endif; ?>

  <?php if (count($history) > 1 || ($history && !$verified && !$pending)): ?>
    <section class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-2">ประวัติการส่งหลักฐาน</h3>
      <ul class="space-y-2 text-sm"><?php foreach ($history as $h): ?><li><?= pay_badge($h['status']) ?> <?= e(money($h['amount'])) ?> บาท · <?= e(thai_date($h['created_at'], true)) ?><?= $h['reject_reason'] ? ' — ' . e($h['reject_reason']) : '' ?></li><?php endforeach; ?></ul></section>
  <?php endif; ?>
  <p><a class="text-maroon underline" href="<?= e(href('dashboard.php')) ?>"><?= icon('arrow-left') ?> กลับหน้าสถานะ</a></p>
</div>
<?php if (!empty($pp)): ?>
<script src="<?= e(href('assets/vendor/qrcode/qrcode.js')) ?>"></script>
<script>(function(){var qr=qrcode(0,'M');qr.addData(<?= json_encode($pp) ?>,'Byte');qr.make();var cv=document.createElement('canvas'),n=qr.getModuleCount(),px=8,m=2,s=(n+m*2)*px,x;cv.width=cv.height=s;cv.style.cssText='width:180px;height:180px;image-rendering:pixelated';cv.setAttribute('role','img');cv.setAttribute('aria-label','QR พร้อมเพย์');x=cv.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,s,s);x.fillStyle='#000';for(var r=0;r<n;r++)for(var c=0;c<n;c++)if(qr.isDark(r,c))x.fillRect((c+m)*px,(r+m)*px,px,px);document.getElementById('qr').appendChild(cv)})();</script>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>

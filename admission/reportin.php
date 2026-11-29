<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$app = row('SELECT a.*, p.name AS program_name, p.results_published_at, p.report_open, p.report_close, p.report_note
            FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.user_id=?', [$user['id']]);
if (!$app || $app['status'] !== 'approved' || $app['result'] !== 'passed' || !results_published($app)) {
    flash('info', 'การรายงานตัวสำหรับผู้ที่ผ่านการคัดเลือกและมีการประกาศผลแล้วเท่านั้น');
    redirect('dashboard.php');
}
$ri = row('SELECT * FROM reportins WHERE application_id=?', [$app['id']]);
$inWindow = in_report_window($app);
$editable = !$ri || $ri['status'] === 'revision';
$canSubmit = $editable && $inWindow;
$enrollDue = fee_enabled('enrollment');
$enrollPay = $enrollDue ? latest_payment((int)$app['id'], 'enrollment') : null;

$errors = [];
$f = ['decision' => $ri['decision'] ?? 'confirm', 'emergency_name' => $ri['emergency_name'] ?? '', 'emergency_phone' => $ri['emergency_phone'] ?? '', 'emergency_relation' => $ri['emergency_relation'] ?? '', 'health_note' => $ri['health_note'] ?? ''];

if (is_post() && $canSubmit) {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = post($k);
    if (!in_array($f['decision'], ['confirm', 'waive'], true)) $f['decision'] = 'confirm';
    $mimes = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $new = [];
    if ($f['decision'] === 'confirm') {
        if (mb_strlen($f['emergency_name']) < 3) $errors['emergency_name'] = 'กรุณากรอกชื่อผู้ติดต่อฉุกเฉิน';
        if (strlen(preg_replace('/\D/', '', $f['emergency_phone'])) < 9) $errors['emergency_phone'] = 'เบอร์โทรศัพท์ไม่ถูกต้อง';
        if ($f['emergency_relation'] === '') $errors['emergency_relation'] = 'กรุณาระบุความสัมพันธ์';
        foreach (['house_reg' => 'สำเนาทะเบียนบ้าน', 'grad_proof' => 'หลักฐานการสำเร็จการศึกษา'] as $k => $label) {
            $n = store_upload($_FILES[$k] ?? null, $k, (int)$app['id'], $mimes, $upErr);
            if ($upErr) $errors[$k] = $upErr;
            elseif ($n) $new[$k] = $n;
            elseif (empty($ri['doc_' . $k]) && empty($app[$k === 'house_reg' ? 'doc_housereg' : 'doc_qualification'])) $errors[$k] = "กรุณาแนบ{$label}";   // มีเอกสารเดียวกันที่แนบตอนสมัครแล้ว ถือว่าครบ
        }
        if (empty($_POST['truth'])) $errors['truth'] = 'กรุณายืนยันความถูกต้องของข้อมูล';
    }
    if ($errors) {
        foreach ($new as $n) @unlink(storage_dir('uploads') . '/' . $app['id'] . '/' . $n);
        flash('error', 'กรุณาตรวจสอบข้อมูลที่ขึ้นข้อความสีแดง', 'ข้อมูลยังไม่ถูกต้อง');
    } else {
        $dir = storage_dir('uploads') . '/' . $app['id'] . '/';
        foreach ($new as $k => $n) if (!empty($ri['doc_' . $k])) @unlink($dir . basename($ri['doc_' . $k]));
        $house = $new['house_reg'] ?? ($ri['doc_house_reg'] ?? null);
        $grad = $new['grad_proof'] ?? ($ri['doc_grad_proof'] ?? null);
        if ($f['decision'] === 'waive') { $house = $grad = null; }
        if ($ri) {
            q('UPDATE reportins SET decision=?, emergency_name=?, emergency_phone=?, emergency_relation=?, health_note=?, doc_house_reg=?, doc_grad_proof=?, status="submitted", admin_note=NULL, submitted_at=?, updated_at=? WHERE id=?',
                [$f['decision'], $f['emergency_name'], $f['emergency_phone'], $f['emergency_relation'], $f['health_note'] ?: null, $house, $grad, now(), now(), $ri['id']]);
        } else {
            q('INSERT INTO reportins (application_id, decision, emergency_name, emergency_phone, emergency_relation, health_note, doc_house_reg, doc_grad_proof, submitted_at, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$app['id'], $f['decision'], $f['emergency_name'], $f['emergency_phone'], $f['emergency_relation'], $f['health_note'] ?: null, $house, $grad, now(), now(), now()]);
        }
        flash('success', $f['decision'] === 'waive' ? 'บันทึกการสละสิทธิ์แล้ว' : 'ส่งข้อมูลรายงานตัวแล้ว เจ้าหน้าที่จะตรวจเอกสารและแจ้งผลทางอีเมล', $f['decision'] === 'waive' ? 'สละสิทธิ์แล้ว' : 'รายงานตัวแล้ว');
        redirect('reportin.php');
    }
}

$pageTitle = 'รายงานตัวนิสิตใหม่';
require __DIR__ . '/partials/header.php';
$err = fn($k) => field_err($errors, $k);
$req = '<span class="text-[#B3261E]">*</span>';
?>
<div class="max-w-3xl mx-auto px-4 py-8 space-y-6">
  <div><h2 class="text-2xl font-bold text-maroon">รายงานตัวนิสิตใหม่</h2>
    <p class="text-muted">ใบสมัคร <b><?= e($app['app_no']) ?></b> · <?= e($app['program_name']) ?> · ช่วงรายงานตัว:
      <b><?= $app['report_open'] ? e(thai_date($app['report_open'])) : 'เปิดแล้ว' ?> – <?= $app['report_close'] ? e(thai_date($app['report_close'])) : 'ตามประกาศ' ?></b></p></div>

  <?php if ($app['report_note']): ?><div class="rounded-xl border-l-8 border-saffron bg-[#FFF5DB] p-4 whitespace-pre-line"><b>ประกาศจากมหาวิทยาลัย:</b><br><?= e($app['report_note']) ?></div><?php endif; ?>

  <?php if ($enrollDue): ?>
    <section class="<?= CARD_CLS ?> flex flex-wrap items-center gap-3">
      <div><div class="font-bold text-maroon">ค่าธรรมเนียมแรกเข้า <?= e(money(fee_amount('enrollment'))) ?> บาท</div>
        <div class="text-sm text-muted">ต้องชำระและได้รับการยืนยัน ก่อนที่เจ้าหน้าที่จะรับรองการรายงานตัว</div></div>
      <div class="ml-auto"><?= $enrollPay ? pay_badge($enrollPay['status']) : '<span class="text-sm text-[#B3261E] font-bold">ยังไม่ได้ชำระ</span>' ?>
        <?php if (!$enrollPay || $enrollPay['status'] === 'rejected'): ?><a class="<?= BTN2_CLS ?> !py-2 ml-2" href="<?= e(href('pay.php?kind=enrollment')) ?>">ชำระเงิน</a><?php endif; ?>
        <?php if ($enrollPay && $enrollPay['status'] === 'pending'): ?><a class="underline text-maroon ml-2" href="<?= e(href('pay.php?kind=enrollment')) ?>">ดูรายละเอียด</a><?php endif; ?></div>
    </section>
  <?php endif; ?>

  <?php if ($ri && !$editable): ?>
    <?php if ($ri['decision'] === 'waive'): ?>
      <section class="<?= CARD_CLS ?> text-center"><div class="text-5xl"><?= icon('heart') ?></div><h3 class="text-xl font-bold mt-1">ท่านสละสิทธิ์เข้าศึกษาแล้ว</h3><p class="text-muted">เมื่อ <?= e(thai_date($ri['submitted_at'], true)) ?> — หากเป็นความผิดพลาด โปรดติดต่อเจ้าหน้าที่โดยด่วน</p></section>
    <?php else: ?>
      <section class="rounded-2xl border-2 p-6 text-center <?= $ri['status'] === 'verified' ? 'border-[#1E7A46] bg-[#DDF0E4]' : 'border-[#C99D21] bg-[#FFF5DB]' ?>">
        <div class="text-5xl"><?= $ri['status'] === 'verified' ? icon('award') : icon('clock') ?></div>
        <h3 class="text-xl font-extrabold mt-1"><?= e(REPORT_LABELS[$ri['status']]) ?></h3>
        <?php if ($ri['student_no']): ?><p class="mt-1">รหัสนิสิต <b class="text-maroon text-xl"><?= e($ri['student_no']) ?></b></p><?php endif; ?>
        <p class="text-sm text-muted mt-1">ส่งเมื่อ <?= e(thai_date($ri['submitted_at'], true)) ?></p>
        <a class="<?= BTN2_CLS ?> mt-4" target="_blank" href="<?= e(href('print_reportin.php')) ?>"><?= icon('printer') ?> พิมพ์แบบรายงานตัว / PDF / PNG</a>
      </section>
    <?php endif; ?>
  <?php elseif (!$inWindow): ?>
    <section class="<?= CARD_CLS ?> text-center text-muted">ขณะนี้อยู่นอกช่วงรายงานตัว (<?= $app['report_open'] ? e(thai_date($app['report_open'])) : '-' ?> – <?= $app['report_close'] ? e(thai_date($app['report_close'])) : '-' ?>) หากพลาดกำหนด โปรดติดต่อเจ้าหน้าที่</section>
  <?php else: ?>
    <?php if ($ri && $ri['status'] === 'revision'): ?><div class="rounded-xl border-l-8 border-[#1F5E8C] bg-[#E8F1F8] p-4"><b>เจ้าหน้าที่ให้แก้ไข:</b> <?= e($ri['admin_note']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="space-y-6" data-lock novalidate id="rf">
      <?= csrf_field() ?>
      <section class="<?= CARD_CLS ?>">
        <h3 class="font-bold text-maroon mb-3">1. ยืนยันสิทธิ์</h3>
        <label class="flex gap-3 items-start p-3 rounded-xl border border-line mb-2 cursor-pointer"><input type="radio" name="decision" value="confirm" class="mt-1.5 h-5 w-5 accent-[#B0006A]" <?= $f['decision'] === 'confirm' ? 'checked' : '' ?>><span><b>ยืนยันสิทธิ์ — ขอรายงานตัวเข้าศึกษา</b></span></label>
        <label class="flex gap-3 items-start p-3 rounded-xl border border-line cursor-pointer"><input type="radio" name="decision" value="waive" class="mt-1.5 h-5 w-5 accent-[#B0006A]" <?= $f['decision'] === 'waive' ? 'checked' : '' ?>><span><b>สละสิทธิ์</b> <span class="text-sm text-muted">— ไม่ประสงค์เข้าศึกษา (ที่นั่งจะเปิดให้ผู้สำรอง)</span></span></label>
      </section>

      <div id="confirmFields" class="space-y-6">
        <section class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-3">2. ผู้ติดต่อกรณีฉุกเฉินและสุขภาพ</h3>
          <div class="grid sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2"><label class="font-semibold">ชื่อ-นามสกุลผู้ติดต่อ <?= $req ?></label><input class="<?= INPUT_CLS ?>" name="emergency_name" value="<?= e($f['emergency_name']) ?>"><?= $err('emergency_name') ?></div>
            <div><label class="font-semibold">ความสัมพันธ์ <?= $req ?></label><input class="<?= INPUT_CLS ?>" name="emergency_relation" value="<?= e($f['emergency_relation']) ?>" placeholder="เช่น มารดา"><?= $err('emergency_relation') ?></div>
            <div><label class="font-semibold">โทรศัพท์ <?= $req ?></label><input class="<?= INPUT_CLS ?>" type="tel" name="emergency_phone" value="<?= e($f['emergency_phone']) ?>"><?= $err('emergency_phone') ?></div>
            <div class="sm:col-span-2"><label class="font-semibold">โรคประจำตัว / แพ้ยา (ถ้ามี)</label><input class="<?= INPUT_CLS ?>" name="health_note" maxlength="250" value="<?= e($f['health_note']) ?>"></div>
          </div></section>
        <section class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-1">3. เอกสารรายงานตัว</h3>
          <p class="text-sm text-muted mb-3">PDF/JPG/PNG ไม่เกิน <?= (int)cfg('upload.max_mb', 5) ?> MB ต่อไฟล์ — สำเนาทะเบียนบ้านและหลักฐานคุณวุฒิที่แนบไว้ตอนสมัครถือว่าใช้ได้แล้ว แนบใหม่เฉพาะเมื่อต้องการเปลี่ยนหรือเป็นฉบับสำเร็จการศึกษา</p>
          <?php foreach (['house_reg' => 'สำเนาทะเบียนบ้าน', 'grad_proof' => 'หลักฐานการสำเร็จการศึกษา (ปพ.1 / ใบรับรอง / ใบแสดงผลการเรียนฉบับสำเร็จการศึกษา)'] as $k => $label): ?>
            <div class="mb-4"><label class="font-semibold"><?= e($label) ?> <?= (!empty($ri['doc_' . $k]) || !empty($app[$k === 'house_reg' ? 'doc_housereg' : 'doc_qualification'])) ? '' : $req ?></label>
              <input class="<?= INPUT_CLS ?>" type="file" name="<?= $k ?>" accept="application/pdf,image/jpeg,image/png">
              <?php if (empty($ri['doc_' . $k]) && !empty($app[$k === 'house_reg' ? 'doc_housereg' : 'doc_qualification'])): ?><p class="text-sm text-[#1E7A46] mt-1"><?= icon('check') ?> ใช้เอกสารที่แนบตอนสมัคร — <a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . ($k === 'house_reg' ? 'housereg' : 'qualification'))) ?>">ดูไฟล์</a></p><?php endif; ?>
              <?php if (!empty($ri['doc_' . $k])): ?><p class="text-sm text-[#1E7A46] mt-1"><?= icon('check') ?> แนบแล้ว — <a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . $k)) ?>">ดูไฟล์</a></p><?php endif; ?><?= $err($k) ?></div>
          <?php endforeach; ?>
          <label class="flex gap-3 items-start mt-2"><input type="checkbox" name="truth" value="1" class="mt-1.5 h-5 w-5 accent-[#B0006A]"><span>ข้าพเจ้ารับรองว่าข้อมูลและเอกสารข้างต้นเป็นความจริงทุกประการ <?= $req ?></span></label><?= $err('truth') ?>
        </section>
      </div>
      <div><button class="<?= BTN_CLS ?>" id="sendBtn" data-confirm="ส่งข้อมูลรายงานตัว?" data-confirm-text="โปรดตรวจสอบข้อมูลและเอกสารให้ถูกต้อง" data-confirm-yes="ส่งข้อมูล"><?= icon('send') ?> ส่งข้อมูลรายงานตัว</button></div>
    </form>
    <script>
    (function(){
      var f=document.getElementById('rf'),box=document.getElementById('confirmFields'),btn=document.getElementById('sendBtn');
      function sync(){var w=f.decision.value==='waive';box.style.display=w?'none':'';
        btn.dataset.confirm=w?'ยืนยันการสละสิทธิ์?':'ส่งข้อมูลรายงานตัว?';
        btn.dataset.confirmText=w?'เมื่อสละสิทธิ์แล้ว ท่านจะไม่สามารถกลับมารายงานตัวได้เอง และที่นั่งจะเปิดให้ผู้สำรอง':'โปรดตรวจสอบข้อมูลและเอกสารให้ถูกต้อง';
        btn.dataset.confirmIcon=w?'warning':'question';btn.dataset.confirmYes=w?'สละสิทธิ์':'ส่งข้อมูล';
        btn.innerHTML=w?<?= json_encode(icon('heart') . ' ยืนยันการสละสิทธิ์', JSON_UNESCAPED_UNICODE) ?>:<?= json_encode(icon('send') . ' ส่งข้อมูลรายงานตัว', JSON_UNESCAPED_UNICODE) ?>}
      f.addEventListener('change',sync);sync();
    })();
    </script>
  <?php endif; ?>
  <p><a class="text-maroon underline" href="<?= e(href('dashboard.php')) ?>"><?= icon('arrow-left') ?> กลับหน้าสถานะ</a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

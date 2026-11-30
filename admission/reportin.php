<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$app = row('SELECT a.*, p.name AS program_name, p.name_en, p.faculty_en, p.results_published_at, p.report_open, p.report_close, p.report_note
            FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.user_id=?', [$user['id']]);
if (!$app || $app['status'] !== 'approved' || $app['result'] !== 'passed' || !results_published($app)) {
    flash('info', t('การรายงานตัวสำหรับผู้ที่ผ่านการคัดเลือกและมีการประกาศผลแล้วเท่านั้น', 'Report-in is only available to applicants who have been selected after the results are announced.'));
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
$isForeign = ($app['applicant_type'] ?? 'thai') === 'foreign';
// ยังไม่มีข้อมูลผู้ติดต่อฉุกเฉินในแบบรายงานตัว: เติมจากผู้ติดต่อในใบสมัคร (เฉพาะเติมค่าเริ่มต้น)
foreach (['emergency_name' => 'contact_name', 'emergency_relation' => 'contact_relation', 'emergency_phone' => 'contact_phone'] as $rk => $ak)
    if ($f[$rk] === '' && trim((string)($app[$ak] ?? '')) !== '') $f[$rk] = (string)$app[$ak];
$docLabels = ['house_reg' => $isForeign ? t('หน้าหนังสือเดินทาง / วีซ่า', 'Passport / visa page') : t('สำเนาทะเบียนบ้าน', 'Copy of house registration'),
              'grad_proof' => t('หลักฐานการสำเร็จการศึกษา (ปพ.1 / ใบรับรอง / ใบแสดงผลการเรียนฉบับสำเร็จการศึกษา)', 'Proof of graduation / certificate')];

if (is_post() && $canSubmit) {
    csrf_check();
    foreach ($f as $k => $_) $f[$k] = post($k);
    if (!in_array($f['decision'], ['confirm', 'waive'], true)) $f['decision'] = 'confirm';
    $mimes = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
    $new = [];
    if ($f['decision'] === 'confirm') {
        if (mb_strlen($f['emergency_name']) < 3) $errors['emergency_name'] = t('กรุณากรอกชื่อผู้ติดต่อฉุกเฉิน', 'Please enter the emergency contact name');
        if (strlen(preg_replace('/\D/', '', $f['emergency_phone'])) < 9) $errors['emergency_phone'] = t('เบอร์โทรศัพท์ไม่ถูกต้อง', 'Invalid phone number');
        if ($f['emergency_relation'] === '') $errors['emergency_relation'] = t('กรุณาระบุความสัมพันธ์', 'Please enter the relationship');
        foreach (['house_reg' => $isForeign ? t('หน้าหนังสือเดินทาง / วีซ่า', 'Passport / visa page') : t('สำเนาทะเบียนบ้าน', 'Copy of house registration'), 'grad_proof' => t('หลักฐานการสำเร็จการศึกษา', 'Proof of graduation / certificate')] as $k => $label) {
            $n = store_upload($_FILES[$k] ?? null, $k, (int)$app['id'], $mimes, $upErr);
            if ($upErr) $errors[$k] = $upErr;
            elseif ($n) $new[$k] = $n;
            elseif (empty($ri['doc_' . $k]) && empty($app[$k === 'house_reg' ? 'doc_housereg' : 'doc_qualification'])) $errors[$k] = t("กรุณาแนบ{$label}", "Please attach: {$label}");   // มีเอกสารเดียวกันที่แนบตอนสมัครแล้ว ถือว่าครบ
        }
        if (empty($_POST['truth'])) $errors['truth'] = t('กรุณายืนยันความถูกต้องของข้อมูล', 'Please confirm that the information is correct');
    }
    if ($errors) {
        foreach ($new as $n) @unlink(storage_dir('uploads') . '/' . $app['id'] . '/' . $n);
        flash('error', t('กรุณาตรวจสอบข้อมูลที่ขึ้นข้อความสีแดง', 'Please check the fields marked in red.'), t('ข้อมูลยังไม่ถูกต้อง', 'Some information is incorrect'));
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
        flash('success', $f['decision'] === 'waive' ? t('บันทึกการสละสิทธิ์แล้ว', 'Your decision to decline the place has been recorded.') : t('ส่งข้อมูลรายงานตัวแล้ว เจ้าหน้าที่จะตรวจเอกสารและแจ้งผลทางอีเมล', 'Your report-in information has been submitted. The staff will check your documents and notify you by e-mail.'), $f['decision'] === 'waive' ? t('สละสิทธิ์แล้ว', 'Place declined') : t('รายงานตัวแล้ว', 'Reported in'));
        redirect('reportin.php');
    }
}

$pageTitle = t('รายงานตัวนิสิตใหม่', 'New student report-in');
require __DIR__ . '/partials/header.php';
$err = fn($k) => field_err($errors, $k);
$req = '<span class="text-[#B3261E]">*</span>';
?>
<div class="max-w-3xl mx-auto px-4 py-8 space-y-6">
  <div><h2 class="text-2xl font-bold text-maroon"><?= e(t('รายงานตัวนิสิตใหม่', 'New student report-in')) ?></h2>
    <p class="text-muted"><?= e(t('ใบสมัคร', 'Application')) ?> <b><?= e($app['app_no']) ?></b> · <?= e(prog_name($app)) ?> · <?= e(t('ช่วงรายงานตัว:', 'Report-in period:')) ?>
      <b><?= $app['report_open'] ? e(thai_date($app['report_open'])) : e(t('เปิดแล้ว', 'Open now')) ?> – <?= $app['report_close'] ? e(thai_date($app['report_close'])) : e(t('ตามประกาศ', 'As announced')) ?></b></p></div>

  <?php if ($app['report_note']): ?><div class="rounded-xl border-l-8 border-saffron bg-[#FFF5DB] p-4 whitespace-pre-line"><b><?= e(t('ประกาศจากมหาวิทยาลัย:', 'Announcement from the university:')) ?></b><br><?= e($app['report_note']) ?></div><?php endif; ?>

  <?php if ($enrollDue): ?>
    <section class="<?= CARD_CLS ?> flex flex-wrap items-center gap-3">
      <div><div class="font-bold text-maroon"><?= e(t('ค่าธรรมเนียมแรกเข้า', 'Enrolment fee')) ?> <?= e(money(fee_amount('enrollment'))) ?> <?= e(t('บาท', 'THB')) ?></div>
        <div class="text-sm text-muted"><?= e(t('ต้องชำระและได้รับการยืนยัน ก่อนที่เจ้าหน้าที่จะรับรองการรายงานตัว', 'Payment must be made and confirmed before the staff can approve your report-in.')) ?></div></div>
      <div class="ml-auto"><?= $enrollPay ? pay_badge($enrollPay['status']) : '<span class="text-sm text-[#B3261E] font-bold">' . e(t('ยังไม่ได้ชำระ', 'Not paid yet')) . '</span>' ?>
        <?php if (!$enrollPay || $enrollPay['status'] === 'rejected'): ?><a class="<?= BTN2_CLS ?> !py-2 ml-2" href="<?= e(href('pay.php?kind=enrollment')) ?>"><?= e(t('ชำระเงิน', 'Pay now')) ?></a><?php endif; ?>
        <?php if ($enrollPay && $enrollPay['status'] === 'pending'): ?><a class="underline text-maroon ml-2" href="<?= e(href('pay.php?kind=enrollment')) ?>"><?= e(t('ดูรายละเอียด', 'View details')) ?></a><?php endif; ?></div>
    </section>
  <?php endif; ?>

  <?php if ($ri && !$editable): ?>
    <?php if ($ri['decision'] === 'waive'): ?>
      <section class="<?= CARD_CLS ?> text-center"><div class="text-5xl"><?= icon('heart') ?></div><h3 class="text-xl font-bold mt-1"><?= e(t('ท่านสละสิทธิ์เข้าศึกษาแล้ว', 'You have declined your place')) ?></h3><p class="text-muted"><?= e(t('เมื่อ', 'On')) ?> <?= e(thai_date($ri['submitted_at'], true)) ?> — <?= e(t('หากเป็นความผิดพลาด โปรดติดต่อเจ้าหน้าที่โดยด่วน', 'if this was a mistake, please contact the staff immediately.')) ?></p></section>
    <?php else: ?>
      <section class="rounded-2xl border-2 p-6 text-center <?= $ri['status'] === 'verified' ? 'border-[#17633A] bg-[#DDF0E4]' : 'border-[#C99D21] bg-[#FFF5DB]' ?>">
        <div class="text-5xl"><?= $ri['status'] === 'verified' ? icon('award') : icon('clock') ?></div>
        <h3 class="text-xl font-extrabold mt-1"><?= e(report_label($ri['status'])) ?></h3>
        <?php if ($ri['student_no']): ?><p class="mt-1"><?= e(t('รหัสนิสิต', 'Student ID')) ?> <b class="text-maroon text-xl"><?= e($ri['student_no']) ?></b></p><?php endif; ?>
        <p class="text-sm text-muted mt-1"><?= e(t('ส่งเมื่อ', 'Submitted')) ?> <?= e(thai_date($ri['submitted_at'], true)) ?></p>
        <a class="<?= BTN2_CLS ?> mt-4" target="_blank" href="<?= e(href('print_reportin.php')) ?>"><?= icon('printer') ?> <?= e(t('พิมพ์แบบรายงานตัว / PDF / PNG', 'Print report-in form / PDF / PNG')) ?></a>
      </section>
    <?php endif; ?>
  <?php elseif (!$inWindow): ?>
    <section class="<?= CARD_CLS ?> text-center text-muted"><?= e(t('ขณะนี้อยู่นอกช่วงรายงานตัว', 'The report-in period is not open at the moment')) ?> (<?= $app['report_open'] ? e(thai_date($app['report_open'])) : '-' ?> – <?= $app['report_close'] ? e(thai_date($app['report_close'])) : '-' ?>) <?= e(t('หากพลาดกำหนด โปรดติดต่อเจ้าหน้าที่', 'If you have missed the deadline, please contact the staff.')) ?></section>
  <?php else: ?>
    <?php if ($ri && $ri['status'] === 'revision'): ?><div class="rounded-xl border-l-8 border-[#1F5E8C] bg-[#E8F1F8] p-4"><b><?= e(t('เจ้าหน้าที่ให้แก้ไข:', 'Staff requested corrections:')) ?></b> <?= e($ri['admin_note']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="space-y-6" data-lock novalidate id="rf">
      <?= csrf_field() ?>
      <section class="<?= CARD_CLS ?>">
        <h3 class="font-bold text-maroon mb-3"><?= e(t('1. ยืนยันสิทธิ์', '1. Confirm your place')) ?></h3>
        <label class="flex gap-3 items-start p-3 rounded-xl border border-line mb-2 cursor-pointer"><input type="radio" name="decision" value="confirm" class="mt-1.5 h-5 w-5 accent-[#B0006A]" <?= $f['decision'] === 'confirm' ? 'checked' : '' ?>><span><b><?= e(t('ยืนยันสิทธิ์ — ขอรายงานตัวเข้าศึกษา', 'Confirm my place — I wish to report in and enrol')) ?></b></span></label>
        <label class="flex gap-3 items-start p-3 rounded-xl border border-line cursor-pointer"><input type="radio" name="decision" value="waive" class="mt-1.5 h-5 w-5 accent-[#B0006A]" <?= $f['decision'] === 'waive' ? 'checked' : '' ?>><span><b><?= e(t('สละสิทธิ์', 'Decline my place')) ?></b> <span class="text-sm text-muted">— <?= e(t('ไม่ประสงค์เข้าศึกษา (ที่นั่งจะเปิดให้ผู้สำรอง)', 'I do not wish to enrol (the seat will be offered to waiting-list applicants)')) ?></span></span></label>
      </section>

      <div id="confirmFields" class="space-y-6">
        <section class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-3"><?= e(t('2. ผู้ติดต่อกรณีฉุกเฉินและสุขภาพ', '2. Emergency contact and health')) ?></h3>
          <div class="grid sm:grid-cols-3 gap-4">
            <div class="sm:col-span-2"><label class="font-semibold"><?= e(t('ชื่อ-นามสกุลผู้ติดต่อ', 'Contact full name')) ?> <?= $req ?></label><input class="<?= INPUT_CLS ?>" name="emergency_name" value="<?= e($f['emergency_name']) ?>"><?= $err('emergency_name') ?></div>
            <div><label class="font-semibold"><?= e(t('ความสัมพันธ์', 'Relationship')) ?> <?= $req ?></label><input class="<?= INPUT_CLS ?>" name="emergency_relation" value="<?= e($f['emergency_relation']) ?>" placeholder="<?= e(t('เช่น มารดา', 'e.g. Mother')) ?>"><?= $err('emergency_relation') ?></div>
            <div><label class="font-semibold"><?= e(t('โทรศัพท์', 'Phone')) ?> <?= $req ?></label><input class="<?= INPUT_CLS ?>" type="tel" name="emergency_phone" value="<?= e($f['emergency_phone']) ?>"><?= $err('emergency_phone') ?></div>
            <div class="sm:col-span-2"><label class="font-semibold"><?= e(t('โรคประจำตัว / แพ้ยา (ถ้ามี)', 'Medical conditions / drug allergies (if any)')) ?></label><input class="<?= INPUT_CLS ?>" name="health_note" maxlength="250" value="<?= e($f['health_note']) ?>"></div>
          </div></section>
        <section class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-1"><?= e(t('3. เอกสารรายงานตัว', '3. Report-in documents')) ?></h3>
          <p class="text-sm text-muted mb-3"><?= is_en() ? 'PDF/JPG/PNG, max ' . (int)cfg('upload.max_mb', 5) . ' MB per file — documents you already attached with your application are accepted. Upload a new file only if you want to replace one, or to provide the final graduation version.' : 'PDF/JPG/PNG ไม่เกิน ' . (int)cfg('upload.max_mb', 5) . ' MB ต่อไฟล์ — สำเนาทะเบียนบ้านและหลักฐานคุณวุฒิที่แนบไว้ตอนสมัครถือว่าใช้ได้แล้ว แนบใหม่เฉพาะเมื่อต้องการเปลี่ยนหรือเป็นฉบับสำเร็จการศึกษา' ?></p>
          <?php foreach ($docLabels as $k => $label): ?>
            <div class="mb-4"><label class="font-semibold"><?= e($label) ?> <?= (!empty($ri['doc_' . $k]) || !empty($app[$k === 'house_reg' ? 'doc_housereg' : 'doc_qualification'])) ? '' : $req ?></label>
              <input class="<?= INPUT_CLS ?>" type="file" name="<?= $k ?>" accept="application/pdf,image/jpeg,image/png">
              <?php if (empty($ri['doc_' . $k]) && !empty($app[$k === 'house_reg' ? 'doc_housereg' : 'doc_qualification'])): ?><p class="text-sm text-[#17633A] mt-1"><?= icon('check') ?> <?= e(t('ใช้เอกสารที่แนบตอนสมัคร', 'Using the document attached with your application')) ?> — <a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . ($k === 'house_reg' ? 'housereg' : 'qualification'))) ?>"><?= e(t('ดูไฟล์', 'View file')) ?></a></p><?php endif; ?>
              <?php if (!empty($ri['doc_' . $k])): ?><p class="text-sm text-[#17633A] mt-1"><?= icon('check') ?> <?= e(t('แนบแล้ว', 'Attached')) ?> — <a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . $k)) ?>"><?= e(t('ดูไฟล์', 'View file')) ?></a></p><?php endif; ?><?= $err($k) ?></div>
          <?php endforeach; ?>
          <label class="flex gap-3 items-start mt-2"><input type="checkbox" name="truth" value="1" class="mt-1.5 h-5 w-5 accent-[#B0006A]"><span><?= e(t('ข้าพเจ้ารับรองว่าข้อมูลและเอกสารข้างต้นเป็นความจริงทุกประการ', 'I certify that the information and documents above are true and correct in every respect.')) ?> <?= $req ?></span></label><?= $err('truth') ?>
        </section>
      </div>
      <div><button class="<?= BTN_CLS ?>" id="sendBtn" data-confirm="<?= e(t('ส่งข้อมูลรายงานตัว?', 'Submit report-in information?')) ?>" data-confirm-text="<?= e(t('โปรดตรวจสอบข้อมูลและเอกสารให้ถูกต้อง', 'Please check your information and documents before submitting.')) ?>" data-confirm-yes="<?= e(t('ส่งข้อมูล', 'Submit')) ?>"><?= icon('send') ?> <?= e(t('ส่งข้อมูลรายงานตัว', 'Submit report-in information')) ?></button></div>
    </form>
    <script>
    (function(){
      var f=document.getElementById('rf'),box=document.getElementById('confirmFields'),btn=document.getElementById('sendBtn');
      function sync(){var w=f.decision.value==='waive';box.style.display=w?'none':'';
        btn.dataset.confirm=w?<?= json_encode(t('ยืนยันการสละสิทธิ์?', 'Confirm declining your place?'), JSON_UNESCAPED_UNICODE) ?>:<?= json_encode(t('ส่งข้อมูลรายงานตัว?', 'Submit report-in information?'), JSON_UNESCAPED_UNICODE) ?>;
        btn.dataset.confirmText=w?<?= json_encode(t('เมื่อสละสิทธิ์แล้ว ท่านจะไม่สามารถกลับมารายงานตัวได้เอง และที่นั่งจะเปิดให้ผู้สำรอง', 'Once you decline, you cannot report in again on your own and the seat will be offered to waiting-list applicants.'), JSON_UNESCAPED_UNICODE) ?>:<?= json_encode(t('โปรดตรวจสอบข้อมูลและเอกสารให้ถูกต้อง', 'Please check your information and documents before submitting.'), JSON_UNESCAPED_UNICODE) ?>;
        btn.dataset.confirmIcon=w?'warning':'question';btn.dataset.confirmYes=w?<?= json_encode(t('สละสิทธิ์', 'Decline place'), JSON_UNESCAPED_UNICODE) ?>:<?= json_encode(t('ส่งข้อมูล', 'Submit'), JSON_UNESCAPED_UNICODE) ?>;
        btn.innerHTML=w?<?= json_encode(icon('heart') . ' ' . t('ยืนยันการสละสิทธิ์', 'Confirm declining'), JSON_UNESCAPED_UNICODE) ?>:<?= json_encode(icon('send') . ' ' . t('ส่งข้อมูลรายงานตัว', 'Submit report-in information'), JSON_UNESCAPED_UNICODE) ?>}
      f.addEventListener('change',sync);sync();
    })();
    </script>
  <?php endif; ?>
  <p><a class="text-maroon underline" href="<?= e(href('dashboard.php')) ?>"><?= icon('arrow-left') ?> <?= e(t('กลับหน้าสถานะ', 'Back to status page')) ?></a></p>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

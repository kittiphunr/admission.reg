<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$admin = require_admin();
$adminArea = true;

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$app = row('SELECT a.*, u.email, u.full_name AS acct_name, p.name AS program_name FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id WHERE a.id=?', [$id]);
$ri = $app ? row('SELECT * FROM reportins WHERE application_id=?', [$id]) : null;
if (!$app || !$ri) { flash('error', 'ไม่พบข้อมูลรายงานตัว'); redirect('admin/index.php'); }
$back = 'admin/reportins.php?program=' . (int)$app['program_id'];
$epay = latest_payment($id, 'enrollment');

if (is_post()) {
    csrf_check();
    $act = post('act');
    $note = mb_substr(post('note'), 0, 250);
    if ($act === 'verify') {
        $sn = mb_substr(post('student_no'), 0, 30);
        if ($ri['decision'] !== 'confirm') flash('error', 'ผู้สมัครรายนี้สละสิทธิ์');
        elseif (fee_enabled('enrollment') && !is_paid($id, 'enrollment')) flash('warning', 'ยังไม่ได้ยืนยันการชำระค่าธรรมเนียมแรกเข้า — ตรวจที่เมนู “การชำระเงิน” ก่อน');
        elseif ($sn !== '' && row('SELECT 1 FROM reportins WHERE student_no=? AND id<>?', [$sn, $ri['id']])) flash('error', 'รหัสนิสิตนี้ถูกใช้แล้ว');
        else {
            q('UPDATE reportins SET status="verified", student_no=?, admin_note=?, verified_at=?, updated_at=? WHERE id=?', [$sn ?: null, $note ?: null, now(), now(), $ri['id']]);
            audit('reportin_verify', "app $id student_no=$sn");
            [$s, $h, $t] = mail_reportin_ok($app, $app['program_name'], $sn ?: null, $note ?: null);
            $sent = !empty($_POST['notify']) ? send_mail($app['email'], $app['acct_name'], $s, $h, $t) : null;
            flash($sent === false ? 'warning' : 'success', 'บันทึกการรายงานตัวเรียบร้อย' . ($sent === null ? ' (ไม่ได้ส่งอีเมล)' : ($sent ? ' และส่งอีเมลแจ้งนิสิตแล้ว' : ' แต่ส่งอีเมลไม่สำเร็จ')));
        }
    } elseif ($act === 'revision') {
        if ($note === '') flash('warning', 'กรุณาระบุสิ่งที่ต้องแก้ไข');
        else {
            q('UPDATE reportins SET status="revision", admin_note=?, updated_at=? WHERE id=?', [$note, now(), $ri['id']]);
            audit('reportin_revision', "app $id");
            [$s, $h, $t] = mail_reportin_revision($app, $note);
            $sent = send_mail($app['email'], $app['acct_name'], $s, $h, $t);
            flash($sent ? 'success' : 'warning', 'ส่งกลับให้แก้ไขแล้ว' . ($sent ? ' และส่งอีเมลแจ้งนิสิตแล้ว' : ' แต่ส่งอีเมลไม่สำเร็จ'));
        }
    } elseif ($act === 'reset') {
        foreach (['doc_house_reg', 'doc_grad_proof'] as $c) if ($ri[$c]) @unlink(storage_dir('uploads') . '/' . $id . '/' . basename($ri[$c]));
        q('DELETE FROM reportins WHERE id=?', [$ri['id']]);
        audit('reportin_reset', "app $id");
        flash('success', 'รีเซ็ตการรายงานตัวแล้ว ผู้สมัครสามารถรายงานตัวใหม่ได้');
        redirect($back);
    }
    redirect('admin/reportin_view.php?id=' . $id);
}

$pageTitle = 'ตรวจรายงานตัว';
require dirname(__DIR__) . '/partials/header.php';
$row = fn($k, $v) => '<dt class="text-muted">' . e($k) . '</dt><dd class="font-semibold">' . $v . '</dd>';
?>
<div class="max-w-4xl mx-auto px-4 py-8 space-y-5">
  <a class="text-maroon underline" href="<?= e(href($back)) ?>"><?= icon('arrow-left') ?> กลับรายการรายงานตัว</a>
  <div class="flex flex-wrap items-center gap-3"><h2 class="text-2xl font-bold text-maroon"><?= e($app['app_no']) ?></h2>
    <?= $ri['decision'] === 'waive' ? report_badge('waived', 'สละสิทธิ์') : report_badge($ri['status'], REPORT_LABELS[$ri['status']]) ?></div>
  <div class="grid md:grid-cols-2 gap-5">
    <section class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-3">ข้อมูล</h3>
      <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2">
        <?= $row('ชื่อ-นามสกุล', e($app['prefix'] . $app['first_name'] . ' ' . $app['last_name'])) ?>
        <?= $row('สาขา', e($app['program_name'])) ?><?= $row('โทรศัพท์/อีเมล', e($app['phone'] . ' · ' . $app['email'])) ?>
        <?= $row('ส่งเมื่อ', e(thai_date($ri['submitted_at'], true))) ?>
        <?php if ($ri['decision'] === 'confirm'): ?>
          <?= $row('ผู้ติดต่อฉุกเฉิน', e($ri['emergency_name'] . ' (' . $ri['emergency_relation'] . ')')) ?><?= $row('โทรศัพท์ฉุกเฉิน', e($ri['emergency_phone'])) ?>
          <?= $row('โรคประจำตัว/แพ้ยา', e($ri['health_note'] ?: 'ไม่มี')) ?>
        <?php endif; ?>
        <?php if (fee_enabled('enrollment')): ?><?= $row('ค่าแรกเข้า', $epay ? pay_badge($epay['status']) : '<span class="text-[#B3261E]">ยังไม่ชำระ</span>') ?><?php endif; ?>
      </dl>
      <?php if ($ri['decision'] === 'confirm'): ?><div class="flex flex-wrap gap-2 mt-4">
        <?php foreach (['house_reg' => ['สำเนาทะเบียนบ้าน', 'doc_house_reg'], 'grad_proof' => ['หลักฐานการศึกษา', 'doc_grad_proof']] as $t => [$l, $c]): if ($ri[$c]): ?>
          <a target="_blank" class="<?= BTN2_CLS ?> !py-2 !px-4 text-sm" href="<?= e(href('file.php?a=' . $id . '&t=' . $t)) ?>"><?= icon('file-text') ?> <?= e($l) ?></a><?php endif; endforeach; ?></div><?php endif; ?>
    </section>
    <section class="<?= CARD_CLS ?>">
      <?php if ($ri['decision'] === 'confirm'): ?>
        <h3 class="font-bold text-maroon mb-2">ตรวจและรับรอง</h3>
        <form method="post" class="space-y-3" data-lock><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <div><label class="text-sm font-semibold">รหัสนิสิต (ถ้ามี)</label><input class="<?= INPUT_CLS ?>" name="student_no" value="<?= e($ri['student_no']) ?>" maxlength="30" placeholder="เช่น 7012345601"></div>
          <div><label class="text-sm font-semibold">ข้อความถึงนิสิต (บังคับเมื่อส่งกลับแก้ไข)</label><textarea class="<?= INPUT_CLS ?>" rows="3" name="note" maxlength="250"><?= e($ri['admin_note']) ?></textarea></div>
          <label class="flex gap-2 items-center"><input type="checkbox" name="notify" value="1" checked class="h-5 w-5 accent-[#B0006A]"> ส่งอีเมลแจ้งนิสิต (เมื่อรับรอง)</label>
          <div class="flex flex-wrap gap-2">
            <button name="act" value="verify" class="<?= BTN_CLS ?> !py-2.5" data-confirm="รับรองการรายงานตัว?" data-confirm-text="ตรวจเอกสารครบถ้วนแล้ว และ<?= fee_enabled('enrollment') ? 'ยืนยันค่าแรกเข้าแล้ว' : 'ไม่มีค่าแรกเข้า' ?>" data-confirm-yes="รับรอง"><?= icon('check') ?> รับรองการรายงานตัว</button>
            <button name="act" value="revision" class="<?= BTN2_CLS ?> !py-2.5" data-confirm="ส่งกลับให้แก้ไข?" data-confirm-text="นิสิตจะได้รับอีเมลพร้อมข้อความที่ระบุ" data-confirm-yes="ส่งกลับ"><?= icon('corner-up-left') ?> ส่งกลับให้แก้ไข</button></div></form>
      <?php else: ?><p class="text-muted">ผู้สมัครสละสิทธิ์เมื่อ <?= e(thai_date($ri['submitted_at'], true)) ?> — พิจารณาเรียกผู้สำรองที่เมนู “ผลการคัดเลือก”</p><?php endif; ?>
      <form method="post" class="mt-5 border-t border-line pt-4"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="reset">
        <button class="text-red-700 underline text-sm" data-confirm="รีเซ็ตการรายงานตัวของ <?= e($app['app_no']) ?>?" data-confirm-text="ลบข้อมูลและไฟล์รายงานตัว แล้วให้ผู้สมัครรายงานตัวใหม่ (ใช้เมื่อสละสิทธิ์ผิดพลาด)" data-confirm-icon="warning" data-confirm-yes="รีเซ็ต">รีเซ็ตการรายงานตัว</button></form>
    </section>
  </div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

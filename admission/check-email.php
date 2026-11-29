<?php
require __DIR__ . '/app/bootstrap.php';
$email = $_SESSION['pending_email'] ?? '';
if ($email === '') redirect('login.php');

if (is_post()) {   // ส่งลิงก์ยืนยันอีกครั้ง
    csrf_check();
    $u = row('SELECT * FROM users WHERE email=?', [$email]);
    if ($u && !$u['email_verified_at']) {
        if (send_verification($u)) flash('success', t('ส่งอีเมลยืนยันอีกครั้งแล้ว กรุณาตรวจสอบกล่องจดหมาย (รวมถึงอีเมลขยะ)', 'We have sent the verification e-mail again. Please check your inbox (including the spam folder).'));
        else flash('warning', t('เพิ่งส่งอีเมลไปเมื่อสักครู่ กรุณารอ 1 นาทีแล้วลองใหม่', 'An e-mail was just sent. Please wait 1 minute and try again.'));
    }
    redirect('check-email.php');
}
$pageTitle = t('ตรวจสอบอีเมลของท่าน', 'Check your e-mail');
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-xl mx-auto px-4 py-12 text-center">
  <div class="<?= CARD_CLS ?>">
    <div class="text-6xl mb-2"><?= icon('mail') ?></div>
    <h2 class="text-2xl font-bold text-maroon"><?= e(t('กรุณาตรวจสอบอีเมลของท่าน', 'Please check your e-mail')) ?></h2>
    <p class="mt-3"><?= e(t('เราได้ส่งลิงก์ยืนยันไปที่', 'We have sent a verification link to')) ?><br><b class="text-maroon"><?= e($email) ?></b></p>
    <p class="text-muted mt-3 text-sm"><?= e(t('กดลิงก์ในอีเมลภายใน 24 ชั่วโมงเพื่อเปิดใช้งานบัญชี หากไม่พบอีเมล ให้ตรวจสอบโฟลเดอร์อีเมลขยะ (Spam)', 'Click the link in the e-mail within 24 hours to activate your account. If you cannot find it, check your spam folder.')) ?></p>
    <form method="post" class="mt-6" data-lock>
      <?= csrf_field() ?>
      <button class="<?= BTN2_CLS ?>" type="submit"><?= e(t('ส่งอีเมลยืนยันอีกครั้ง', 'Resend verification e-mail')) ?></button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

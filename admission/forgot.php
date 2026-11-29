<?php
require __DIR__ . '/app/bootstrap.php';
if (is_post()) {
    csrf_check();
    $email = mb_strtolower(post('email'));
    $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? row('SELECT * FROM users WHERE email=? AND email_verified_at IS NOT NULL', [$email]) : null;
    if ($u) send_password_reset($u);
    // ตอบเหมือนกันทุกกรณี เพื่อไม่เปิดเผยว่ามีอีเมลนี้ในระบบหรือไม่
    flash('success', t('หากอีเมลนี้อยู่ในระบบ เราได้ส่งลิงก์ตั้งรหัสผ่านใหม่ไปให้แล้ว (ใช้ได้ 1 ชั่วโมง)', 'If this e-mail address is registered, we have sent you a link to set a new password (valid for 1 hour).'), t('ตรวจสอบอีเมลของท่าน', 'Check your e-mail'));
    redirect('login.php');
}
$pageTitle = t('ลืมรหัสผ่าน', 'Forgot password');
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-md mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold text-maroon"><?= e(t('ลืมรหัสผ่าน', 'Forgot your password?')) ?></h2>
  <p class="text-muted mb-6"><?= e(t('กรอกอีเมลที่ใช้สมัคร เราจะส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ให้', 'Enter the e-mail address you registered with and we will send you a link to set a new password.')) ?></p>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?>
    <div>
      <label class="font-semibold" for="email"><?= e(t('อีเมล', 'E-mail')) ?></label>
      <input class="<?= INPUT_CLS ?>" type="email" id="email" name="email" required>
    </div>
    <button type="submit" class="<?= BTN_CLS ?> w-full"><?= e(t('ส่งลิงก์ตั้งรหัสผ่านใหม่', 'Send reset link')) ?></button>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

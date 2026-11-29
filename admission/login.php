<?php
require __DIR__ . '/app/bootstrap.php';
if (current_user()) redirect('dashboard.php');

$email = '';
if (is_post()) {
    csrf_check();
    $email = mb_strtolower(post('email'));
    [$ok, $code, $u] = user_login($email, (string)($_POST['password'] ?? ''));
    if ($ok) redirect('dashboard.php');
    if ($code === 'unverified') {
        $_SESSION['pending_email'] = $email;
        flash('warning', t('บัญชีนี้ยังไม่ได้ยืนยันอีเมล กรุณากดลิงก์ในอีเมลที่เราส่งให้ หรือขอส่งลิงก์ใหม่', 'This account has not been verified yet. Please click the link in the e-mail we sent you, or request a new link.'), t('ยังไม่ได้ยืนยันอีเมล', 'E-mail not verified'));
        redirect('check-email.php');
    }
    flash('error', $code === 'locked'
        ? t('ใส่รหัสผ่านผิดหลายครั้ง บัญชีถูกล็อกชั่วคราว 15 นาที', 'Too many incorrect password attempts. Your account is locked for 15 minutes.')
        : t('อีเมลหรือรหัสผ่านไม่ถูกต้อง', 'Incorrect e-mail or password.'), t('เข้าสู่ระบบไม่สำเร็จ', 'Sign-in failed'));
}
$pageTitle = t('เข้าสู่ระบบ', 'Sign in');
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-md mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold text-maroon"><?= e(t('เข้าสู่ระบบ', 'Sign in')) ?></h2>
  <p class="text-muted mb-6"><?= e(t('เข้าสู่ระบบเพื่อกรอกใบสมัครต่อ หรือตรวจสอบสถานะการสมัครของท่าน', 'Sign in to continue your application or check your application status.')) ?></p>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?>
    <div>
      <label class="font-semibold" for="email"><?= e(t('อีเมล', 'E-mail')) ?></label>
      <input class="<?= INPUT_CLS ?>" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
    </div>
    <div>
      <label class="font-semibold" for="password"><?= e(t('รหัสผ่าน', 'Password')) ?></label>
      <input class="<?= INPUT_CLS ?>" type="password" id="password" name="password" required autocomplete="current-password">
    </div>
    <button type="submit" class="<?= BTN_CLS ?> w-full"><?= e(t('เข้าสู่ระบบ', 'Sign in')) ?></button>
    <div class="flex justify-between text-sm">
      <a class="text-maroon underline" href="<?= e(href('forgot.php')) ?>"><?= e(t('ลืมรหัสผ่าน?', 'Forgot your password?')) ?></a>
      <a class="text-maroon font-semibold underline" href="<?= e(href('register.php')) ?>"><?= e(t('ยังไม่มีบัญชี? สมัครสมาชิก', 'No account yet? Register')) ?></a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

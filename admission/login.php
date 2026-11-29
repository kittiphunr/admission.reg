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
        flash('warning', 'บัญชีนี้ยังไม่ได้ยืนยันอีเมล กรุณากดลิงก์ในอีเมลที่เราส่งให้ หรือขอส่งลิงก์ใหม่', 'ยังไม่ได้ยืนยันอีเมล');
        redirect('check-email.php');
    }
    flash('error', $code === 'locked'
        ? 'ใส่รหัสผ่านผิดหลายครั้ง บัญชีถูกล็อกชั่วคราว 15 นาที'
        : 'อีเมลหรือรหัสผ่านไม่ถูกต้อง', 'เข้าสู่ระบบไม่สำเร็จ');
}
$pageTitle = 'เข้าสู่ระบบ';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-md mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold text-maroon">เข้าสู่ระบบ</h2>
  <p class="text-muted mb-6">เข้าสู่ระบบเพื่อกรอกใบสมัครต่อ หรือตรวจสอบสถานะการสมัครของท่าน</p>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?>
    <div>
      <label class="font-semibold" for="email">อีเมล</label>
      <input class="<?= INPUT_CLS ?>" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
    </div>
    <div>
      <label class="font-semibold" for="password">รหัสผ่าน</label>
      <input class="<?= INPUT_CLS ?>" type="password" id="password" name="password" required autocomplete="current-password">
    </div>
    <button type="submit" class="<?= BTN_CLS ?> w-full">เข้าสู่ระบบ</button>
    <div class="flex justify-between text-sm">
      <a class="text-maroon underline" href="<?= e(href('forgot.php')) ?>">ลืมรหัสผ่าน?</a>
      <a class="text-maroon font-semibold underline" href="<?= e(href('register.php')) ?>">ยังไม่มีบัญชี? สมัครสมาชิก</a>
    </div>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

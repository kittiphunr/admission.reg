<?php
require __DIR__ . '/app/bootstrap.php';

$token = (string)($_GET['t'] ?? $_POST['t'] ?? '');
$u = preg_match('/^[0-9a-f]{64}$/', $token) ? row('SELECT * FROM users WHERE reset_token_hash=?', [hash('sha256', $token)]) : null;
if (!$u || !$u['reset_expires'] || strtotime($u['reset_expires']) < time()) {
    flash('error', t('ลิงก์ตั้งรหัสผ่านไม่ถูกต้องหรือหมดอายุแล้ว กรุณาขอลิงก์ใหม่', 'This password reset link is invalid or has expired. Please request a new one.'), t('ใช้ลิงก์ไม่ได้', 'Link cannot be used'));
    redirect('forgot.php');
}
$err = '';
if (is_post()) {
    csrf_check();
    $pw = (string)($_POST['password'] ?? '');
    if ($m = password_ok($pw)) $err = pw_msg($m);
    elseif ($pw !== (string)($_POST['password2'] ?? '')) $err = t('รหัสผ่านทั้งสองช่องไม่ตรงกัน', 'The two passwords do not match.');
    else {
        q('UPDATE users SET password_hash=?, reset_token_hash=NULL, reset_expires=NULL, failed_logins=0, locked_until=NULL WHERE id=?',
            [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        flash('success', t('ตั้งรหัสผ่านใหม่เรียบร้อยแล้ว กรุณาเข้าสู่ระบบ', 'Your new password has been saved. Please sign in.'));
        redirect('login.php');
    }
}
$pageTitle = t('ตั้งรหัสผ่านใหม่', 'Set a new password');
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-md mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold text-maroon mb-6"><?= e(t('ตั้งรหัสผ่านใหม่', 'Set a new password')) ?></h2>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <div>
      <label class="font-semibold" for="password"><?= e(t('รหัสผ่านใหม่', 'New password')) ?></label>
      <input class="<?= INPUT_CLS ?>" type="password" id="password" name="password" required autocomplete="new-password">
      <p class="text-sm text-muted mt-1"><?= e(t('อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข', 'At least 8 characters, with both letters and numbers')) ?></p>
    </div>
    <div>
      <label class="font-semibold" for="password2"><?= e(t('ยืนยันรหัสผ่านใหม่', 'Confirm new password')) ?></label>
      <input class="<?= INPUT_CLS ?>" type="password" id="password2" name="password2" required autocomplete="new-password">
    </div>
    <?php if ($err): ?><p class="text-[#B3261E]"><?= e($err) ?></p><?php endif; ?>
    <button type="submit" class="<?= BTN_CLS ?> w-full"><?= e(t('บันทึกรหัสผ่านใหม่', 'Save new password')) ?></button>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

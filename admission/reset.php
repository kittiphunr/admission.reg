<?php
require __DIR__ . '/app/bootstrap.php';

$token = (string)($_GET['t'] ?? $_POST['t'] ?? '');
$u = preg_match('/^[0-9a-f]{64}$/', $token) ? row('SELECT * FROM users WHERE reset_token_hash=?', [hash('sha256', $token)]) : null;
if (!$u || !$u['reset_expires'] || strtotime($u['reset_expires']) < time()) {
    flash('error', 'ลิงก์ตั้งรหัสผ่านไม่ถูกต้องหรือหมดอายุแล้ว กรุณาขอลิงก์ใหม่', 'ใช้ลิงก์ไม่ได้');
    redirect('forgot.php');
}
$err = '';
if (is_post()) {
    csrf_check();
    $pw = (string)($_POST['password'] ?? '');
    if ($m = password_ok($pw)) $err = $m;
    elseif ($pw !== (string)($_POST['password2'] ?? '')) $err = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
    else {
        q('UPDATE users SET password_hash=?, reset_token_hash=NULL, reset_expires=NULL, failed_logins=0, locked_until=NULL WHERE id=?',
            [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        flash('success', 'ตั้งรหัสผ่านใหม่เรียบร้อยแล้ว กรุณาเข้าสู่ระบบ');
        redirect('login.php');
    }
}
$pageTitle = 'ตั้งรหัสผ่านใหม่';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-md mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold text-maroon mb-6">ตั้งรหัสผ่านใหม่</h2>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?>
    <input type="hidden" name="t" value="<?= e($token) ?>">
    <div>
      <label class="font-semibold" for="password">รหัสผ่านใหม่</label>
      <input class="<?= INPUT_CLS ?>" type="password" id="password" name="password" required autocomplete="new-password">
      <p class="text-sm text-muted mt-1">อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข</p>
    </div>
    <div>
      <label class="font-semibold" for="password2">ยืนยันรหัสผ่านใหม่</label>
      <input class="<?= INPUT_CLS ?>" type="password" id="password2" name="password2" required autocomplete="new-password">
    </div>
    <?php if ($err): ?><p class="text-[#B3261E]"><?= e($err) ?></p><?php endif; ?>
    <button type="submit" class="<?= BTN_CLS ?> w-full">บันทึกรหัสผ่านใหม่</button>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

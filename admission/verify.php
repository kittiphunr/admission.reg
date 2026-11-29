<?php
require __DIR__ . '/app/bootstrap.php';

$token = (string)($_GET['t'] ?? '');
$state = 'invalid';
if (preg_match('/^[0-9a-f]{64}$/', $token)) {
    $u = row('SELECT * FROM users WHERE verify_token_hash=?', [hash('sha256', $token)]);
    if ($u) {
        if ($u['email_verified_at']) $state = 'already';
        elseif (strtotime($u['verify_expires']) < time()) $state = 'expired';
        else {
            q('UPDATE users SET email_verified_at=?, verify_token_hash=NULL, verify_expires=NULL WHERE id=?', [now(), $u['id']]);
            $state = 'ok';
        }
    }
}
if ($state === 'ok') {
    unset($_SESSION['pending_email']);
    flash('success', 'ยืนยันอีเมลเรียบร้อยแล้ว กรุณาเข้าสู่ระบบเพื่อเริ่มกรอกใบสมัคร', 'ยืนยันอีเมลสำเร็จ');
    redirect('login.php');
}
$pageTitle = 'ยืนยันอีเมล';
require __DIR__ . '/partials/header.php';
$msg = [
    'invalid' => ['ลิงก์ไม่ถูกต้อง', 'ลิงก์ยืนยันอีเมลไม่ถูกต้อง หรือถูกใช้ไปแล้ว'],
    'expired' => ['ลิงก์หมดอายุ', 'ลิงก์ยืนยันมีอายุ 24 ชั่วโมง กรุณาสมัครสมาชิกอีกครั้งด้วยอีเมลเดิมเพื่อรับลิงก์ใหม่'],
    'already' => ['ยืนยันอีเมลไปแล้ว', 'อีเมลนี้ได้รับการยืนยันแล้ว สามารถเข้าสู่ระบบได้ทันที'],
][$state];
?>
<div class="max-w-xl mx-auto px-4 py-12 text-center">
  <div class="<?= CARD_CLS ?>">
    <div class="text-6xl mb-2"><?= $state === 'already' ? icon('check-circle') : icon('alert-triangle') ?></div>
    <h2 class="text-2xl font-bold text-maroon"><?= e($msg[0]) ?></h2>
    <p class="mt-3 text-muted"><?= e($msg[1]) ?></p>
    <div class="mt-6">
      <a class="<?= BTN_CLS ?>" href="<?= e(href($state === 'already' ? 'login.php' : 'register.php')) ?>"><?= $state === 'already' ? 'เข้าสู่ระบบ' : 'ไปหน้าสมัครสมาชิก' ?></a>
    </div>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

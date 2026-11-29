<?php
require __DIR__ . '/app/bootstrap.php';
if (current_user()) redirect('dashboard.php');

$errors = [];
$v = ['full_name' => '', 'email' => ''];
if (is_post()) {
    csrf_check();
    $v['full_name'] = post('full_name');
    $v['email'] = mb_strtolower(post('email'));
    $pw = (string)($_POST['password'] ?? '');
    $pw2 = (string)($_POST['password2'] ?? '');

    if (mb_strlen($v['full_name']) < 3) $errors['full_name'] = 'กรุณากรอกชื่อ-นามสกุล';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190) $errors['email'] = 'รูปแบบอีเมลไม่ถูกต้อง';
    if ($m = password_ok($pw)) $errors['password'] = $m;
    elseif ($pw !== $pw2) $errors['password2'] = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';

    if (!$errors) {
        $ex = row('SELECT * FROM users WHERE email=?', [$v['email']]);
        if ($ex && $ex['email_verified_at']) {
            $errors['email'] = 'อีเมลนี้สมัครสมาชิกแล้ว กรุณาเข้าสู่ระบบ';
        } else {
            if ($ex) { // เคยสมัครแต่ยังไม่ยืนยัน: อัปเดตข้อมูลแล้วส่งลิงก์ใหม่
                q('UPDATE users SET full_name=?, password_hash=? WHERE id=?', [$v['full_name'], password_hash($pw, PASSWORD_DEFAULT), $ex['id']]);
                $uid = (int)$ex['id'];
            } else {
                q('INSERT INTO users (email, full_name, password_hash, created_at) VALUES (?,?,?,?)',
                    [$v['email'], $v['full_name'], password_hash($pw, PASSWORD_DEFAULT), now()]);
                $uid = (int)db()->lastInsertId();
            }
            $user = row('SELECT * FROM users WHERE id=?', [$uid]);
            send_verification($user, true);
            $_SESSION['pending_email'] = $v['email'];
            redirect('check-email.php');
        }
    }
}
$pageTitle = 'สมัครสมาชิก';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-xl mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold text-maroon">สร้างบัญชีผู้สมัคร</h2>
  <p class="text-muted mb-6">สร้างบัญชีเพียงครั้งเดียว เพื่อกรอกใบสมัคร และกลับมาตรวจสอบสถานะได้ทุกเมื่อ</p>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="font-semibold" for="full_name">ชื่อ-นามสกุล <span class="text-[#B3261E]">*</span></label>
      <input class="<?= INPUT_CLS ?>" id="full_name" name="full_name" value="<?= e($v['full_name']) ?>" autocomplete="name">
      <?= field_err($errors, 'full_name') ?>
    </div>
    <div>
      <label class="font-semibold" for="email">อีเมล <span class="text-[#B3261E]">*</span></label>
      <input class="<?= INPUT_CLS ?>" type="email" id="email" name="email" value="<?= e($v['email']) ?>" autocomplete="email">
      <p class="text-sm text-muted mt-1">ใช้อีเมลที่เปิดอ่านได้จริง ระบบจะส่งลิงก์ยืนยันและแจ้งผลการสมัครไปที่อีเมลนี้</p>
      <?= field_err($errors, 'email') ?>
    </div>
    <div class="grid sm:grid-cols-2 gap-4">
      <div>
        <label class="font-semibold" for="password">รหัสผ่าน <span class="text-[#B3261E]">*</span></label>
        <input class="<?= INPUT_CLS ?>" type="password" id="password" name="password" autocomplete="new-password">
        <p class="text-sm text-muted mt-1">อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข</p>
        <?= field_err($errors, 'password') ?>
      </div>
      <div>
        <label class="font-semibold" for="password2">ยืนยันรหัสผ่าน <span class="text-[#B3261E]">*</span></label>
        <input class="<?= INPUT_CLS ?>" type="password" id="password2" name="password2" autocomplete="new-password">
        <?= field_err($errors, 'password2') ?>
      </div>
    </div>
    <button type="submit" class="<?= BTN_CLS ?> w-full">สมัครสมาชิกและส่งอีเมลยืนยัน</button>
    <p class="text-center text-sm">มีบัญชีแล้ว? <a class="text-maroon font-semibold underline" href="<?= e(href('login.php')) ?>">เข้าสู่ระบบ</a></p>
  </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

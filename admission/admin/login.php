<?php
require dirname(__DIR__) . '/app/bootstrap.php';
if (current_admin()) redirect('admin/index.php');
$adminArea = true; lang_force('th');

if (is_post()) {
    csrf_check();
    [$ok, $code] = admin_login(post('username'), (string)($_POST['password'] ?? ''));
    if ($ok) {
        $next = (string)($_SESSION['admin_next'] ?? ''); unset($_SESSION['admin_next']);
        $dir = href('admin/');
        if ($next !== '' && str_starts_with($next, $dir) && !str_contains($next, '//') && !str_contains($next, '\\') && !preg_match('/[\r\n]/', $next) && !str_contains($next, 'logout') && !str_contains($next, 'login.php')) { header('Location: ' . $next); exit; }
        redirect('admin/index.php');
    }
    flash('error', $code === 'locked' ? 'ล็อกชั่วคราว 15 นาที เนื่องจากใส่รหัสผ่านผิดหลายครั้ง' : 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง', 'เข้าสู่ระบบไม่สำเร็จ');
}
$pageTitle = 'เข้าสู่ระบบเจ้าหน้าที่';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-md mx-auto px-4 py-10">
  <h2 class="text-2xl font-bold text-maroon mb-6">เข้าสู่ระบบเจ้าหน้าที่</h2>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?>
    <div><label class="font-semibold" for="username">ชื่อผู้ใช้</label>
      <input class="<?= INPUT_CLS ?>" id="username" name="username" required autocomplete="username"></div>
    <div><label class="font-semibold" for="password">รหัสผ่าน</label>
      <input class="<?= INPUT_CLS ?>" type="password" id="password" name="password" required autocomplete="current-password"></div>
    <button class="<?= BTN_CLS ?> w-full" type="submit">เข้าสู่ระบบ</button>
  </form>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

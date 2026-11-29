<?php
require __DIR__ . '/app/bootstrap.php';
$email = $_SESSION['pending_email'] ?? '';
if ($email === '') redirect('login.php');

if (is_post()) {   // ส่งลิงก์ยืนยันอีกครั้ง
    csrf_check();
    $u = row('SELECT * FROM users WHERE email=?', [$email]);
    if ($u && !$u['email_verified_at']) {
        if (send_verification($u)) flash('success', 'ส่งอีเมลยืนยันอีกครั้งแล้ว กรุณาตรวจสอบกล่องจดหมาย (รวมถึงอีเมลขยะ)');
        else flash('warning', 'เพิ่งส่งอีเมลไปเมื่อสักครู่ กรุณารอ 1 นาทีแล้วลองใหม่');
    }
    redirect('check-email.php');
}
$pageTitle = 'ตรวจสอบอีเมลของท่าน';
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-xl mx-auto px-4 py-12 text-center">
  <div class="<?= CARD_CLS ?>">
    <div class="text-6xl mb-2"><?= icon('mail') ?></div>
    <h2 class="text-2xl font-bold text-maroon">กรุณาตรวจสอบอีเมลของท่าน</h2>
    <p class="mt-3">เราได้ส่งลิงก์ยืนยันไปที่<br><b class="text-maroon"><?= e($email) ?></b></p>
    <p class="text-muted mt-3 text-sm">กดลิงก์ในอีเมลภายใน 24 ชั่วโมงเพื่อเปิดใช้งานบัญชี หากไม่พบอีเมล ให้ตรวจสอบโฟลเดอร์อีเมลขยะ (Spam)</p>
    <form method="post" class="mt-6" data-lock>
      <?= csrf_field() ?>
      <button class="<?= BTN2_CLS ?>" type="submit">ส่งอีเมลยืนยันอีกครั้ง</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

if (is_post()) {
    csrf_check();
    try {
        $done = schema_migrate();
        audit('schema_migrate', implode(',', $done));
        flash('success', $done ? 'อัปเดตฐานข้อมูลเรียบร้อย (' . count($done) . ' รายการ)' : 'ฐานข้อมูลเป็นปัจจุบันแล้ว');
    } catch (Throwable $e) {
        flash('error', 'อัปเดตไม่สำเร็จ: ' . mb_substr($e->getMessage(), 0, 200) . ' — ผู้ใช้ฐานข้อมูลต้องมีสิทธิ์ ALTER/CREATE');
    }
    redirect('admin/migrate.php');
}
$pending = schema_pending();
$pageTitle = 'อัปเดตฐานข้อมูล';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-2xl mx-auto px-4 py-10">
  <div class="<?= CARD_CLS ?>">
    <h2 class="text-xl font-bold text-maroon">อัปเดตโครงสร้างฐานข้อมูล</h2>
    <?php if ($pending): ?>
      <p class="mt-2">พบรายการที่ต้องเพิ่มสำหรับฟีเจอร์ใหม่ (ชำระเงิน/รายงานตัว ฯลฯ):</p>
      <ul class="list-disc pl-6 mt-2 text-sm"><?php foreach ($pending as $p): ?><li><code><?= e($p) ?></code></li><?php endforeach; ?></ul>
      <form method="post" class="mt-5"><?= csrf_field() ?><button class="<?= BTN_CLS ?>" data-confirm="อัปเดตฐานข้อมูล?" data-confirm-text="เพิ่มตาราง/คอลัมน์ใหม่เท่านั้น ไม่ลบหรือแก้ข้อมูลเดิม (แนะนำสำรองฐานข้อมูลก่อน)" data-confirm-yes="อัปเดต">อัปเดตตอนนี้</button></form>
    <?php else: ?>
      <p class="mt-3 text-[#1E7A46] font-semibold"><?= icon('check') ?> ฐานข้อมูลเป็นปัจจุบันแล้ว</p>
      <p class="mt-4"><a class="<?= BTN_CLS ?>" href="<?= e(href('admin/index.php')) ?>">กลับหลังบ้าน</a></p>
    <?php endif; ?>
  </div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

<?php
/** @var string $pageTitle */
$u = current_user();
$isAdminArea = !empty($adminArea);
$cur = basename($_SERVER['SCRIPT_NAME']);
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$inAdmin = strpos($script, '/admin/') !== false;
$navItem = function (string $path, string $label, array $also = []) use ($script, $inAdmin) {
    $files = array_merge([basename($path)], $also);
    $active = in_array(basename($script), $files, true) && $inAdmin === (strpos($path, 'admin/') === 0);
    return '<a href="' . e(href($path)) . '" class="px-4 py-3 font-semibold border-b-[3px] ' . ($active ? 'bg-maroon-dk border-saffron' : 'border-transparent hover:bg-maroon-dk hover:border-saffron') . '">' . e($label) . '</a>';
};
?><!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'ระบบรับสมัครนิสิต') ?> | รับสมัครนิสิต ๒๕๗๐ มจร.แพร่</title>
<link rel="icon" type="image/png" href="<?= e(href('assets/favicon.png')) ?>">
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>
tailwind.config = { theme: { extend: {
  fontFamily: { sans: ['Sarabun','Noto Sans Thai','system-ui','sans-serif'] },
  colors: { maroon: { DEFAULT:'#B0006A', dk:'#7E004B' }, saffron:'#C99D21', gold:'#C9922B', cream:'#FDF6F9', line:'#EBDCE3', ink:'#2A2024', muted:'#6B5F63' }
}}};
</script>
<script src="<?= e(href('assets/vendor/sweetalert2/sweetalert2.all.min.js')) ?>"></script>
<style>
<?= font_face_css() ?>
  html{font-size:var(--fs,16px)}
  input:focus,select:focus,textarea:focus{outline:3px solid #C99D21;outline-offset:0;border-color:#B0006A}
  .swal2-popup{font-family:Sarabun,system-ui,sans-serif}
</style>
</head>
<body class="bg-cream text-ink font-sans leading-relaxed min-h-screen flex flex-col">
<div class="bg-maroon-dk text-white text-sm">
  <div class="max-w-6xl mx-auto px-4 flex flex-wrap items-center justify-end gap-x-3 min-h-10">
    <span>ขนาดอักษร:</span>
    <button type="button" data-fs="16" class="px-2 rounded hover:bg-white/20" aria-label="ขนาดปกติ">A</button>
    <button type="button" data-fs="19" class="px-2 rounded hover:bg-white/20 text-lg" aria-label="ขนาดใหญ่">A</button>
    <button type="button" data-fs="22" class="px-2 rounded hover:bg-white/20 text-xl" aria-label="ขนาดใหญ่พิเศษ">A</button>
    <?php if (!$isAdminArea): ?><span class="opacity-40">|</span>
      <label class="flex items-center gap-1">มาสคอต
        <select id="mascotSelect" class="rounded border border-white/40 bg-maroon-dk px-1 py-0.5 text-white" aria-label="เลือกมาสคอตประจำเว็บไซต์">
          <option value="off">ปิด</option><option value="fox">จิ้งจอก</option><option value="cat">แมว</option><option value="otter">นากน้ำ</option><option value="panda">แพนด้า</option><option value="penguin">เพนกวิน</option><option value="bunny">กระต่าย</option>
        </select></label><?php endif; ?>
    <span class="opacity-40">|</span>
    <?php if ($isAdminArea && current_admin()): ?>
      <span>เจ้าหน้าที่: <?= e(current_admin()['name']) ?></span>
    <?php elseif ($u): ?>
      <span><?= icon('user') ?> <?= e($u['full_name']) ?></span>
    <?php endif; ?>
  </div>
</div>
<header class="bg-white border-b-4 border-saffron">
  <div class="max-w-6xl mx-auto px-4 py-3 flex items-center gap-4">
    <img src="<?= e(href('assets/logo-crest.png')) ?>" alt="ตราสัญลักษณ์ มจร." class="h-16 w-auto shrink-0">
    <div>
      <h1 class="text-xl font-bold text-maroon leading-tight"><?= $isAdminArea ? 'ระบบจัดการรับสมัครนิสิต (เจ้าหน้าที่)' : 'ระบบรับสมัครนิสิตใหม่ ปีการศึกษา ๒๕๗๐' ?></h1>
      <p class="text-sm text-muted">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่</p>
    </div>
  </div>
</header>
<nav class="bg-maroon text-white" aria-label="เมนูหลัก">
  <div class="max-w-6xl mx-auto px-4 flex flex-wrap items-stretch">
    <?php if ($isAdminArea): ?>
      <?php if (current_admin()): /* เมนูผู้ดูแลแสดงเฉพาะผู้ที่ล็อกอินแล้ว (หน้าล็อกอินไม่เปิดเผยรายการหน้า) */ ?>
      <?= $navItem('admin/stats.php', 'สถิติ') ?>
      <?= $navItem('admin/index.php', 'รายการใบสมัคร', ['view.php']) ?>
      <?= $navItem('admin/exams.php', 'กำหนดการสอบ', ['exam_assign.php']) ?>
      <?= $navItem('admin/results.php', 'ผลการคัดเลือก') ?>
      <?= $navItem('admin/payments.php', 'การชำระเงิน') ?>
      <?= $navItem('admin/reportins.php', 'รายงานตัว', ['reportin_view.php']) ?>
      <?= $navItem('admin/programs.php', 'สาขา') ?>
      <?= $navItem('admin/backups.php', 'สำรองข้อมูล') ?>
      <?php endif; ?>
      <?php if (current_admin()): ?>
        <form method="post" action="<?= e(href('admin/logout.php')) ?>" class="ml-auto flex">
          <?= csrf_field() ?>
          <button type="submit" data-confirm="ต้องการออกจากระบบหรือไม่?" class="px-4 py-3 font-semibold hover:bg-maroon-dk">ออกจากระบบ</button>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <?= $navItem('index.php', 'หน้าหลัก') ?>
      <?= $navItem('fees.php', 'ค่าใช้จ่าย') ?>
      <?= $navItem('schedule.php', 'กำหนดการสอบ') ?>
      <?= $navItem('results.php', 'ประกาศผล') ?>
      <?php if ($u): ?>
        <?= $navItem('dashboard.php', 'สถานะการสมัครของฉัน') ?>
        <?= $navItem('apply.php', 'ใบสมัคร') ?>
        <form method="post" action="<?= e(href('logout.php')) ?>" class="ml-auto flex">
          <?= csrf_field() ?>
          <button type="submit" data-confirm="ต้องการออกจากระบบหรือไม่?" class="px-4 py-3 font-semibold hover:bg-maroon-dk">ออกจากระบบ</button>
        </form>
      <?php else: ?>
        <?= $navItem('register.php', 'สมัครสมาชิก') ?>
        <?= $navItem('login.php', 'เข้าสู่ระบบ / ตรวจสอบสถานะ') ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</nav>
<?php if ($isAdminArea && current_admin() && basename($script) !== 'migrate.php' && ($pend = schema_pending())): ?>
<div class="bg-[#FFF5DB] border-b border-[#F0D9A0]"><div class="max-w-6xl mx-auto px-4 py-3"><?= icon('alert-triangle') ?> ฐานข้อมูลยังไม่ได้อัปเดตสำหรับฟีเจอร์ใหม่ (<?= count($pend) ?> รายการ) — <a class="underline font-bold text-maroon" href="<?= e(href('admin/migrate.php')) ?>">อัปเดตตอนนี้</a></div></div>
<?php endif; ?>
<?php if ($isAdminArea && current_admin() && bk_is_stale() && basename($script) !== 'backups.php'): $bkAge = bk_age_hours(); ?>
<div class="bg-[#FDECEA] border-b border-[#F3B8B3]"><div class="max-w-6xl mx-auto px-4 py-3"><?= icon('life-buoy') ?> <?= $bkAge === null ? 'ยังไม่เคยมีการสำรองข้อมูล' : 'ไม่มีการสำรองข้อมูลสำเร็จมาแล้ว ' . (int)$bkAge . ' ชั่วโมง' ?> — <a class="underline font-bold text-maroon" href="<?= e(href('admin/backups.php')) ?>">ตั้งค่า/สำรองข้อมูลตอนนี้</a></div></div>
<?php endif; ?>
<main class="flex-1">

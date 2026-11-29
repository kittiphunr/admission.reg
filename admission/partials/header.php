<?php
/** @var string $pageTitle */
$u = current_user();
$isAdminArea = !empty($adminArea);
$cur = basename($_SERVER['SCRIPT_NAME']);
$navItem = function (string $file, string $label) use ($cur) {
    $active = $cur === $file;
    return '<a href="' . e(href($file)) . '" class="px-4 py-3 font-semibold border-b-[3px] ' . ($active ? 'bg-maroon-dk border-saffron' : 'border-transparent hover:bg-maroon-dk hover:border-saffron') . '">' . e($label) . '</a>';
};
?><!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? 'ระบบรับสมัครนิสิต') ?> | รับสมัครนิสิต ๒๕๗๐ มจร.แพร่</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>
tailwind.config = { theme: { extend: {
  fontFamily: { sans: ['Sarabun','Noto Sans Thai','system-ui','sans-serif'] },
  colors: { maroon: { DEFAULT:'#7A1F2B', dk:'#5A1520' }, saffron:'#F2B632', gold:'#C9922B', cream:'#FBF6EC', line:'#E6DccB', ink:'#2A2024', muted:'#6B5F63' }
}}};
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<style>
  html{font-size:var(--fs,16px)}
  input:focus,select:focus,textarea:focus{outline:3px solid #F2B632;outline-offset:0;border-color:#7A1F2B}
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
    <span class="opacity-40">|</span>
    <?php if ($isAdminArea && current_admin()): ?>
      <span>เจ้าหน้าที่: <?= e(current_admin()['name']) ?></span>
    <?php elseif ($u): ?>
      <span>👤 <?= e($u['full_name']) ?></span>
    <?php endif; ?>
  </div>
</div>
<header class="bg-white border-b-4 border-saffron">
  <div class="max-w-6xl mx-auto px-4 py-3 flex items-center gap-4">
    <div class="shrink-0 w-16 h-16 rounded-full bg-maroon text-saffron border-[3px] border-saffron grid place-items-center font-extrabold text-xl">มจร</div>
    <div>
      <h1 class="text-xl font-bold text-maroon leading-tight"><?= $isAdminArea ? 'ระบบจัดการรับสมัครนิสิต (เจ้าหน้าที่)' : 'ระบบรับสมัครนิสิตใหม่ ปีการศึกษา ๒๕๗๐' ?></h1>
      <p class="text-sm text-muted">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่</p>
    </div>
  </div>
</header>
<nav class="bg-maroon text-white" aria-label="เมนูหลัก">
  <div class="max-w-6xl mx-auto px-4 flex flex-wrap items-stretch">
    <?php if ($isAdminArea): ?>
      <?= $navItem('index.php', 'รายการใบสมัคร') ?>
      <?php if (current_admin()): ?>
        <form method="post" action="<?= e(href('admin/logout.php')) ?>" class="ml-auto flex">
          <?= csrf_field() ?>
          <button type="submit" data-confirm="ต้องการออกจากระบบหรือไม่?" class="px-4 py-3 font-semibold hover:bg-maroon-dk">ออกจากระบบ</button>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <?= $navItem('index.php', 'หน้าหลัก') ?>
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
<main class="flex-1">

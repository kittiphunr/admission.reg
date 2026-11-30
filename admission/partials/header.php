<?php
/** @var string $pageTitle */
$u = current_user();
$isAdminArea = !empty($adminArea);
$cur = basename($_SERVER['SCRIPT_NAME']);
$script = $_SERVER['SCRIPT_NAME'] ?? '';
$inAdmin = strpos($script, '/admin/') !== false;
$L = fn(string $th, string $en): string => $isAdminArea ? $th : t($th, $en);   // หน้าเจ้าหน้าที่ใช้ภาษาไทยเสมอ
$navItem = function (string $path, string $label, array $also = []) use ($script, $inAdmin) {
    $files = array_merge([basename($path)], $also);
    $active = in_array(basename($script), $files, true) && $inAdmin === (strpos($path, 'admin/') === 0);
    return '<a href="' . e(href($path)) . '" class="' . ($inAdmin ? 'px-3' : 'px-4') . ' py-3 font-semibold border-b-[3px] ' . ($active ? 'bg-maroon-dk border-saffron' : 'border-transparent hover:bg-maroon-dk hover:border-saffron') . '">' . e($label) . '</a>';
};
?><!doctype html>
<html lang="<?= $isAdminArea ? 'th' : e(lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($pageTitle ?? $L('ระบบรับสมัครนิสิต', 'Student Admission System')) ?> | <?= e($L('รับสมัครนิสิต ๒๕๗๐ มจร.แพร่', 'Admissions 2027 · MCU Phrae Campus')) ?></title>
<link rel="icon" type="image/png" href="<?= e(href('assets/favicon.png')) ?>">
<link rel="stylesheet" href="<?= e(href('assets/css/a11y.css')) ?>">
<script src="<?= e(href('assets/js/a11y-early.js')) ?>"></script>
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
  [hidden]{display:none!important}   /* ให้ attribute hidden ชนะคลาส display ของ Tailwind (grid/flex) */
  input:focus,select:focus,textarea:focus{outline:3px solid #C99D21;outline-offset:0;border-color:#B0006A}
  .swal2-popup{font-family:Sarabun,system-ui,sans-serif}
</style>
</head>
<body class="bg-cream text-ink font-sans leading-relaxed min-h-screen flex flex-col">
<a href="#main" class="a11y-skip"><?= e($L('ข้ามไปยังเนื้อหาหลัก', 'Skip to main content')) ?></a>
<div class="bg-maroon-dk text-white text-sm">
  <div class="max-w-6xl mx-auto px-4 flex flex-wrap items-center justify-end gap-x-3 min-h-10">
    <button type="button" id="a11y-btn" aria-expanded="false" aria-controls="a11y-panel"><?= icon('eye') ?> <?= e($L('ช่วยการมองเห็น', 'Visual assistance')) ?></button>
    <?php if (!$isAdminArea): ?><span class="opacity-40">|</span>
      <label class="flex items-center gap-1"><?= e(t('มาสคอต', 'Mascot')) ?>
        <select id="mascotSelect" class="rounded border border-white/40 bg-maroon-dk px-1 py-0.5 text-white" aria-label="<?= e(t('เลือกมาสคอตประจำเว็บไซต์', 'Choose a website mascot')) ?>">
          <option value="off"><?= e(t('ปิด', 'Off')) ?></option><option value="fox"><?= e(t('จิ้งจอก', 'Fox')) ?></option><option value="cat"><?= e(t('แมว', 'Cat')) ?></option><option value="otter"><?= e(t('นากน้ำ', 'Otter')) ?></option><option value="panda"><?= e(t('แพนด้า', 'Panda')) ?></option><option value="penguin"><?= e(t('เพนกวิน', 'Penguin')) ?></option><option value="bunny"><?= e(t('กระต่าย', 'Bunny')) ?></option>
        </select></label>
      <span class="opacity-40">|</span>
      <span class="flex items-center gap-1" role="group" aria-label="<?= e(t('ภาษา', 'Language')) ?>">
        <a href="<?= e(lang_url('th')) ?>" lang="th" hreflang="th" class="inline-block px-1.5 py-1 rounded hover:bg-white/20 <?= lang() === 'th' ? 'font-bold underline' : '' ?>"<?= lang() === 'th' ? ' aria-current="true"' : '' ?>>ไทย</a>
        <span class="opacity-40" aria-hidden="true">|</span>
        <a href="<?= e(lang_url('en')) ?>" lang="en" hreflang="en" class="inline-block px-1.5 py-1 rounded hover:bg-white/20 <?= lang() === 'en' ? 'font-bold underline' : '' ?>"<?= lang() === 'en' ? ' aria-current="true"' : '' ?>>English</a>
      </span><?php endif; ?>
    <span class="opacity-40">|</span>
    <?php if ($isAdminArea && current_admin()): ?>
      <span>เจ้าหน้าที่: <a href="<?= e(href('admin/staff.php')) ?>" class="underline hover:text-saffron" title="จัดการเจ้าหน้าที่"><?= e(current_admin()['name']) ?></a></span>
      <form method="post" action="<?= e(href('admin/logout.php')) ?>" class="inline-flex"><?= csrf_field() ?>
        <button type="submit" data-confirm="ต้องการออกจากระบบหรือไม่?" class="ml-2 underline font-semibold hover:text-saffron inline-flex items-center min-h-[24px] px-1">ออกจากระบบ</button></form>
    <?php elseif ($u): ?>
      <span><?= icon('user') ?> <?= e($u['full_name']) ?></span>
    <?php endif; ?>
  </div>
</div>
<div id="a11y-panel" role="dialog" aria-labelledby="a11y-title" hidden>
  <button type="button" class="a11y-close" data-close aria-label="<?= e($L('ปิดแผงช่วยการมองเห็น', 'Close visual assistance panel')) ?>"><?= icon('x') ?></button>
  <h2 id="a11y-title"><?= e($L('ช่วยการมองเห็น', 'Visual assistance')) ?></h2>
  <fieldset><legend><?= e($L('ขนาดตัวอักษร', 'Text size')) ?></legend>
    <div class="a11y-row">
      <button type="button" data-size="down" data-say="<?= e($L('ลดขนาดตัวอักษรแล้ว', 'Text size decreased')) ?>" aria-label="<?= e($L('ลดขนาดตัวอักษร', 'Decrease text size')) ?>">A−</button>
      <span data-size-now aria-live="polite">100%</span>
      <button type="button" data-size="up" data-say="<?= e($L('เพิ่มขนาดตัวอักษรแล้ว', 'Text size increased')) ?>" aria-label="<?= e($L('เพิ่มขนาดตัวอักษร', 'Increase text size')) ?>">A+</button>
      <button type="button" data-size="reset" data-say="<?= e($L('ขนาดตัวอักษรกลับเป็นปกติ', 'Text size reset')) ?>"><?= e($L('ปกติ', 'Normal')) ?></button>
    </div></fieldset>
  <fieldset><legend><?= e($L('สีและความคมชัด', 'Colour and contrast')) ?></legend>
    <div class="a11y-row">
      <button type="button" data-contrast="" aria-pressed="true" data-say="<?= e($L('ใช้สีปกติ', 'Normal colours')) ?>"><?= e($L('สีปกติ', 'Normal')) ?></button>
      <button type="button" data-contrast="dark" aria-pressed="false" data-say="<?= e($L('ใช้โหมดพื้นดำ ตัวอักษรเหลืองขาว', 'High contrast dark mode on')) ?>"><?= e($L('พื้นดำ ตัวเหลือง/ขาว', 'Dark, high contrast')) ?></button>
      <button type="button" data-contrast="light" aria-pressed="false" data-say="<?= e($L('ใช้โหมดพื้นขาว ตัวอักษรดำ', 'High contrast light mode on')) ?>"><?= e($L('พื้นขาว ตัวดำ', 'Light, high contrast')) ?></button>
    </div></fieldset>
  <fieldset><legend><?= e($L('การอ่าน', 'Reading')) ?></legend>
    <div class="a11y-row" style="flex-direction:column;align-items:stretch">
      <label class="a11y-opt"><input type="checkbox" data-opt="space"> <?= e($L('เพิ่มระยะบรรทัดและตัวอักษร', 'Increase line and letter spacing')) ?></label>
      <label class="a11y-opt"><input type="checkbox" data-opt="links"> <?= e($L('ขีดเส้นใต้ลิงก์ทั้งหมด', 'Underline all links')) ?></label>
      <label class="a11y-opt"><input type="checkbox" data-opt="nomotion"> <?= e($L('ปิดแอนิเมชันและมาสคอต', 'Stop animations and mascot')) ?></label>
    </div></fieldset>
  <div class="a11y-row" style="margin-top:.75rem"><button type="button" data-reset data-say="<?= e($L('ล้างการตั้งค่าทั้งหมดแล้ว', 'All settings reset')) ?>"><?= e($L('ล้างการตั้งค่าทั้งหมด', 'Reset all')) ?></button></div>
  <p class="a11y-note"><?= e($L('การตั้งค่าจำไว้ในเบราว์เซอร์นี้เท่านั้น · ซูมหน้าจอด้วยเบราว์เซอร์ได้ถึง 200% · ใช้ Tab และ Esc ได้', 'Settings are kept in this browser only. You can also zoom to 200% in the browser. Use Tab and Esc.')) ?> <a href="<?= e(href('accessibility.php')) ?>" class="underline"><?= e($L('คำแถลงการเข้าถึงเว็บไซต์', 'Accessibility statement')) ?></a></p>
  <p class="sr-only" role="status" data-live></p>
</div>
<header class="bg-white border-b-4 border-saffron">
  <div class="max-w-6xl mx-auto px-4 py-3 flex items-center gap-4">
    <img src="<?= e(href('assets/logo-crest.png')) ?>" alt="<?= e($L('ตราสัญลักษณ์ มจร.', 'MCU crest')) ?>" class="h-16 w-auto shrink-0">
    <div>
      <h1 class="text-xl font-bold text-maroon leading-tight"><?= $isAdminArea ? 'ระบบจัดการรับสมัครนิสิต (เจ้าหน้าที่)' : e(t('ระบบรับสมัครนิสิตใหม่ ปีการศึกษา ๒๕๗๐', 'New Student Admission System · Academic Year 2027 (B.E. 2570)')) ?></h1>
      <p class="text-sm text-muted"><?= e($L('มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่', 'Mahachulalongkornrajavidyalaya University, Phrae Campus')) ?></p>
    </div>
  </div>
</header>
<nav class="bg-maroon text-white" aria-label="<?= e($L('เมนูหลัก', 'Main menu')) ?>">
  <div class="max-w-6xl mx-auto px-4 flex flex-wrap items-stretch">
    <?php if ($isAdminArea): ?>
      <?php if (current_admin()): /* เมนูผู้ดูแลแสดงเฉพาะผู้ที่ล็อกอินแล้ว (หน้าล็อกอินไม่เปิดเผยรายการหน้า) */ ?>
      <?= $navItem('admin/registrar.php', 'งานทะเบียน') ?>
      <?= $navItem('admin/stats.php', 'สถิติ') ?>
      <?= $navItem('admin/index.php', 'รายการใบสมัคร', ['view.php']) ?>
      <?= $navItem('admin/exams.php', 'กำหนดการสอบ', ['exam_assign.php']) ?>
      <?= $navItem('admin/results.php', 'ผลการคัดเลือก') ?>
      <?= $navItem('admin/payments.php', 'การชำระเงิน') ?>
      <?= $navItem('admin/reportins.php', 'รายงานตัว', ['reportin_view.php']) ?>
      <?= $navItem('admin/programs.php', 'สาขา') ?>
      <?= $navItem('admin/fees.php', 'ค่าธรรมเนียม') ?>
      <?= $navItem('admin/promo.php', 'ภาพโปรโมต') ?>
      <?= $navItem('admin/backups.php', 'สำรองข้อมูล') ?>
      <?php endif; ?>
    <?php else: ?>
      <?= $navItem('index.php', t('หน้าหลัก', 'Home')) ?>
      <?= $navItem('fees.php', t('ค่าใช้จ่าย', 'Fees')) ?>
      <?= $navItem('schedule.php', t('กำหนดการสอบ', 'Exam schedule')) ?>
      <?= $navItem('results.php', t('ประกาศผล', 'Results')) ?>
      <?php if ($u): ?>
        <?= $navItem('dashboard.php', t('สถานะการสมัครของฉัน', 'My application status')) ?>
        <?= $navItem('apply.php', t('ใบสมัคร', 'Application')) ?>
        <form method="post" action="<?= e(href('logout.php')) ?>" class="ml-auto flex">
          <?= csrf_field() ?>
          <button type="submit" data-confirm="<?= e(t('ต้องการออกจากระบบหรือไม่?', 'Do you want to sign out?')) ?>" class="px-4 py-3 font-semibold hover:bg-maroon-dk"><?= e(t('ออกจากระบบ', 'Sign out')) ?></button>
        </form>
      <?php else: ?>
        <?= $navItem('register.php', t('สมัครสมาชิก', 'Register')) ?>
        <?= $navItem('login.php', t('เข้าสู่ระบบ / ตรวจสอบสถานะ', 'Sign in / Check status')) ?>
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
<main id="main" tabindex="-1" class="flex-1 outline-none">

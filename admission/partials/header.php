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
<link rel="stylesheet" href="<?= e(href('assets/css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(href('assets/css/a11y.css')) ?>">
<script src="<?= e(href('assets/js/a11y-early.js')) ?>"></script>
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>
tailwind.config = { theme: { extend: {
  fontFamily: { sans: ['Sarabun','Noto Sans Thai','system-ui','sans-serif'] },
  colors: { maroon: { DEFAULT:'rgb(var(--brand-700) / <alpha-value>)', dk:'rgb(var(--brand-800) / <alpha-value>)' }, brand: { 50:'rgb(var(--brand-50) / <alpha-value>)', 100:'rgb(var(--brand-100) / <alpha-value>)', 200:'rgb(var(--brand-200) / <alpha-value>)', 300:'rgb(var(--brand-300) / <alpha-value>)', 400:'rgb(var(--brand-400) / <alpha-value>)', 500:'rgb(var(--brand-500) / <alpha-value>)', 600:'rgb(var(--brand-600) / <alpha-value>)', 700:'rgb(var(--brand-700) / <alpha-value>)', 800:'rgb(var(--brand-800) / <alpha-value>)', 900:'rgb(var(--brand-900) / <alpha-value>)' }, saffron:'#C99D21', gold:'#C9922B', cream:'rgb(var(--brand-50) / <alpha-value>)', line:'#EBDCE3', ink:'#2A2024', muted:'#6B5F63' }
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
<body class="app-body font-sans text-ink min-h-screen">
<a href="#main" class="a11y-skip"><?= e($L('ข้ามไปยังเนื้อหาหลัก', 'Skip to main content')) ?></a>
<?php
$ic = fn(string $n, string $sz = '1.25rem') => icon($n, $sz);
$ad = $isAdminArea ? current_admin() : null; $signed = $isAdminArea ? (bool)$ad : (bool)$u;
$hasRail = $isAdminArea ? $signed : true;   // หน้าเจ้าหน้าที่ใช้แถบเมนูซ้าย · หน้าผู้สมัคร/ผู้เยี่ยมชมใช้แถบบนทั้งหมด (ลิ้นชักเมนูเฉพาะมือถือ)
$file = basename($script);
// เมนู: กลุ่ม => [ป้ายกลุ่ม, [[ป้าย, พาธ, ไอคอน, หน้าที่นับว่าอยู่ในรายการนี้]]]
if ($isAdminArea) {
    $groups = $ad ? [
        [$L('ภาพรวม', ''), [['งานทะเบียน', 'admin/registrar.php', 'clipboard', []], ['สถิติ', 'admin/stats.php', 'bar-chart-2', []]]],
        [$L('ใบสมัคร', ''), [['รายการใบสมัคร', 'admin/index.php', 'list', ['view.php']], ['กำหนดการสอบ', 'admin/exams.php', 'calendar', ['exam_assign.php']], ['ผลการคัดเลือก', 'admin/results.php', 'award', []], ['การชำระเงิน', 'admin/payments.php', 'credit-card', []], ['รายงานตัว', 'admin/reportins.php', 'check-square', ['reportin_view.php']]]],
        [$L('ตั้งค่า', ''), [['สาขา', 'admin/programs.php', 'book-open', []], ['ค่าธรรมเนียม', 'admin/fees.php', 'dollar-sign', []], ['ภาพโปรโมต', 'admin/promo.php', 'image', []], ['สำรองข้อมูล', 'admin/backups.php', 'database', []], ['เจ้าหน้าที่', 'admin/staff.php', 'users', []]]],
    ] : [];
    $railGroups = $groups;
} else {
    $pub = [[t('หน้าหลัก', 'Home'), 'index.php', 'home', []], [t('ค่าใช้จ่าย', 'Fees'), 'fees.php', 'dollar-sign', []], [t('กำหนดการสอบ', 'Exam schedule'), 'schedule.php', 'calendar', []], [t('ประกาศผล', 'Results'), 'results.php', 'award', []]];
    $mine = [[t('สถานะของฉัน', 'My status'), 'dashboard.php', 'user', []], [t('ใบสมัคร', 'Application'), 'apply.php', 'file-text', []]];
    $guest = [[t('สมัครสมาชิก', 'Register'), 'register.php', 'user-plus', []], [t('เข้าสู่ระบบ / ตรวจสอบสถานะ', 'Sign in / Check status'), 'login.php', 'log-in', []]];
    $groups = array_map(fn($p) => [$p[0], [$p]], array_merge($pub, $u ? $mine : $guest));   // แถบบน: ทุกเมนูของผู้เยี่ยมชม/ผู้สมัครอยู่บนแถบบน
    $railGroups = $u ? [[t('เว็บไซต์', 'Website'), $pub], [t('ของฉัน', 'My application'), $mine]] : [[t('เมนู', 'Menu'), array_merge($pub, $guest)]];   // ลิ้นชักเมนูบนมือถือ
}
$isOn = fn(array $m) => in_array($file, array_merge([basename($m[1])], $m[3]), true) && $inAdmin === (strpos($m[1], 'admin/') === 0);
$grpOn = function (array $g) use ($isOn) { foreach ($g[1] as $m) if ($isOn($m)) return true; return false; };
$userName = $isAdminArea ? ($ad['name'] ?? '') : ($u['full_name'] ?? '');
?>
<div class="app-shell">
  <header class="topbar tb-long">
    <?php if ($hasRail): ?><button type="button" class="tb-burger" id="rail-burger" aria-label="<?= e($L('เมนู', 'Menu')) ?>" aria-controls="rail-wrap" aria-expanded="false"><?= $ic('menu', '1.5rem') ?></button><?php endif; ?>
    <a class="tb-brand" aria-label="<?= e($L('ระบบรับสมัครนิสิต ๒๕๗๐ มจร. วิทยาเขตแพร่', 'Student Admissions 2027, MCU Phrae Campus')) ?>" href="<?= e(href($isAdminArea && $ad ? 'admin/index.php' : 'index.php')) ?>">
      <span class="tb-logo"><img src="<?= e(href('assets/logo-crest.png')) ?>" alt="" width="32" height="32"></span>
      <span class="tb-brand-t"><b><?= e($L('ระบบรับสมัครนิสิต ๒๕๗๐', 'Student Admissions 2027')) ?></b><small><?= e($L('มจร. วิทยาเขตแพร่', 'MCU Phrae Campus')) ?></small></span>
    </a>
    <nav class="tb-nav" aria-label="<?= e($L('เมนูหลัก', 'Main menu')) ?>">
      <?php foreach ($groups as $gi => $g): $on = $grpOn($g); ?>
        <?php if ($isAdminArea): ?>
        <div class="tb-dd">
          <button type="button" class="tb-dd-btn<?= $on ? ' active' : '' ?>" aria-expanded="false" aria-controls="dd-<?= $gi ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= icon($g[1][0][2], '1.15rem') ?><span><?= e($g[0]) ?></span><?= icon('chevron-down', '1rem', 'tb-dd-chev') ?></button>
          <div class="tb-dd-menu" id="dd-<?= $gi ?>" hidden>
            <?php foreach ($g[1] as $m): $mon = $isOn($m); ?>
              <a href="<?= e(href($m[1])) ?>" class="tb-dd-i<?= $mon ? ' active' : '' ?>"<?= $mon ? ' aria-current="page"' : '' ?>><?= icon($m[2], '1.2rem') ?><span><?= e($m[0]) ?></span></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php else: ?>
        <a href="<?= e(href($g[1][0][1])) ?>" class="<?= $on ? 'active' : '' ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= icon($g[1][0][2], '1.15rem') ?><span><?= e($g[0]) ?></span></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="tb-tools">
      <button type="button" class="tb-pill tb-search" data-search-open aria-haspopup="dialog" aria-expanded="false" aria-label="<?= e($L('ค้นหา', 'Search')) ?>" title="<?= e($L('ค้นหา (Ctrl K หรือ /)', 'Search (Ctrl K or /)')) ?>"><?= icon('search', '1.25rem') ?><span class="tb-search-t"><?= e($L('ค้นหา', 'Search')) ?></span><kbd data-kbd aria-hidden="true">Ctrl K</kbd></button>
      <button type="button" id="theme-btn" class="tb-pill" aria-pressed="false" aria-label="<?= e($L('สลับโหมดกลางวัน/กลางคืน', 'Switch day / night mode')) ?>" title="<?= e($L('โหมดกลางวัน/กลางคืน', 'Day / night mode')) ?>"><span class="ti-moon"><?= icon('moon', '1.25rem') ?></span><span class="ti-sun"><?= icon('sun', '1.25rem') ?></span></button>
      <button type="button" id="a11y-btn" class="tb-pill" aria-label="<?= e($L('ช่วยการมองเห็น', 'Visual assistance')) ?>" aria-expanded="false" aria-controls="a11y-panel"><?= icon('eye', '1.25rem') ?><span class="tb-pill-t"><?= e($L('ช่วยการมองเห็น', 'Visual assistance')) ?></span></button>
      <?php if (!$isAdminArea): ?><span class="tb-lang" role="group" aria-label="<?= e(t('ภาษา', 'Language')) ?>">
        <a href="<?= e(lang_url('th')) ?>" lang="th" hreflang="th" class="<?= lang() === 'th' ? 'on' : '' ?>"<?= lang() === 'th' ? ' aria-current="true"' : '' ?>>ไทย</a><a href="<?= e(lang_url('en')) ?>" lang="en" hreflang="en" class="<?= lang() === 'en' ? 'on' : '' ?>"<?= lang() === 'en' ? ' aria-current="true"' : '' ?>>EN</a></span><?php endif; ?>
      <?php if ($signed): ?>
      <details class="tb-user"><summary aria-label="<?= e($userName . ' · ' . ($isAdminArea ? 'เจ้าหน้าที่' : t('ผู้สมัคร', 'Applicant'))) ?>"><span class="tb-av" aria-hidden="true"><?= icon('user', '1.1rem') ?></span><span class="tb-user-t"><b><?= e($userName) ?></b><small><?= e($isAdminArea ? 'เจ้าหน้าที่' : t('ผู้สมัคร', 'Applicant')) ?></small></span><?= icon('chevron-down', '1rem', 'tb-chev') ?></summary>
        <div class="tb-menu">
          <?php if ($isAdminArea): ?><a href="<?= e(href('admin/staff.php')) ?>">จัดการเจ้าหน้าที่</a><?php endif; ?>
          <form method="post" action="<?= e(href($isAdminArea ? 'admin/logout.php' : 'logout.php')) ?>"><?= csrf_field() ?>
            <button type="submit" data-confirm="<?= e($L('ต้องการออกจากระบบหรือไม่?', 'Do you want to sign out?')) ?>" class="danger"><?= e($L('ออกจากระบบ', 'Sign out')) ?></button></form>
        </div>
      </details>
      <?php endif; ?>
    </div>
  </header>
<div id="a11y-panel" role="dialog" aria-labelledby="a11y-title" hidden>
  <button type="button" class="a11y-close" data-close aria-label="<?= e($L('ปิดแผงช่วยการมองเห็น', 'Close visual assistance panel')) ?>"><?= icon('x', '1.1rem') ?></button>
  <h2 id="a11y-title"><?= e($L('ช่วยการมองเห็น', 'Visual assistance')) ?></h2>
  <fieldset><legend><?= e($L('ขนาดตัวอักษร', 'Text size')) ?></legend>
    <div class="a11y-size">
      <button type="button" class="dp-opt" data-size="down" data-say="<?= e($L('ลดขนาดตัวอักษรแล้ว', 'Text size decreased')) ?>" aria-label="<?= e($L('ลดขนาดตัวอักษร', 'Decrease text size')) ?>">A−</button>
      <span data-size-now aria-live="polite">100%</span>
      <button type="button" class="dp-opt" data-size="up" data-say="<?= e($L('เพิ่มขนาดตัวอักษรแล้ว', 'Text size increased')) ?>" aria-label="<?= e($L('เพิ่มขนาดตัวอักษร', 'Increase text size')) ?>">A+</button>
      <button type="button" class="dp-opt" data-size="reset" data-say="<?= e($L('ขนาดตัวอักษรกลับเป็นปกติ', 'Text size reset')) ?>"><?= e($L('ปกติ', 'Normal')) ?></button>
    </div></fieldset>
  <fieldset><legend><?= e($L('โหมดกลางวัน/กลางคืน', 'Day / night mode')) ?></legend>
    <div class="a11y-row">
      <button type="button" class="dp-opt" data-theme="light" aria-pressed="true" data-say="<?= e($L('ใช้โหมดกลางวัน', 'Day mode on')) ?>"><?= icon('sun', '1rem') ?> <?= e($L('กลางวัน', 'Day')) ?></button>
      <button type="button" class="dp-opt" data-theme="dark" aria-pressed="false" data-say="<?= e($L('ใช้โหมดกลางคืน', 'Night mode on')) ?>"><?= icon('moon', '1rem') ?> <?= e($L('กลางคืน', 'Night')) ?></button>
      <button type="button" class="dp-opt" data-theme="auto" aria-pressed="false" data-say="<?= e($L('โหมดสีตามอุปกรณ์', 'Following the device setting')) ?>"><?= e($L('ตามเครื่อง', 'Auto')) ?></button>
    </div></fieldset>
  <fieldset><legend><?= e($L('สีและความคมชัด', 'Colour and contrast')) ?></legend>
    <div class="a11y-row">
      <button type="button" class="dp-opt" data-contrast="" aria-pressed="true" data-say="<?= e($L('ใช้สีปกติ', 'Normal colours')) ?>"><?= e($L('สีปกติ', 'Normal')) ?></button>
      <button type="button" class="dp-opt" data-contrast="dark" aria-pressed="false" data-say="<?= e($L('ใช้โหมดพื้นดำ ตัวอักษรเหลืองขาว', 'High contrast dark mode on')) ?>"><?= e($L('พื้นดำ ตัวเหลือง/ขาว', 'Dark, high contrast')) ?></button>
      <button type="button" class="dp-opt" data-contrast="light" aria-pressed="false" data-say="<?= e($L('ใช้โหมดพื้นขาว ตัวอักษรดำ', 'High contrast light mode on')) ?>"><?= e($L('พื้นขาว ตัวดำ', 'Light, high contrast')) ?></button>
    </div></fieldset>
  <fieldset><legend><?= e($L('ชุดสีของเว็บไซต์', 'Site colour theme')) ?> <b class="dp-palname" data-palname></b></legend>
    <div class="dp-pals"><button type="button" class="dp-pair" data-pal="" aria-pressed="false" title="<?= e($L('ชมพูเบอร์รี (ค่าเริ่มต้น)', 'Berry pink (default)')) ?>" aria-label="<?= e($L('ชมพูเบอร์รี (ค่าเริ่มต้น)', 'Berry pink (default)')) ?>"><i style="background:rgb(176 0 106)"></i></button><button type="button" class="dp-pair" data-pal="green" aria-pressed="false" title="<?= e($L('เขียว', 'Green')) ?>" aria-label="<?= e($L('เขียว', 'Green')) ?>"><i style="background:rgb(4 120 87)"></i></button><button type="button" class="dp-pair" data-pal="teal" aria-pressed="false" title="<?= e($L('เขียวน้ำทะเล', 'Teal')) ?>" aria-label="<?= e($L('เขียวน้ำทะเล', 'Teal')) ?>"><i style="background:rgb(15 118 110)"></i></button><button type="button" class="dp-pair" data-pal="blue" aria-pressed="false" title="<?= e($L('น้ำเงิน', 'Blue')) ?>" aria-label="<?= e($L('น้ำเงิน', 'Blue')) ?>"><i style="background:rgb(29 78 216)"></i></button><button type="button" class="dp-pair" data-pal="violet" aria-pressed="false" title="<?= e($L('ม่วง', 'Violet')) ?>" aria-label="<?= e($L('ม่วง', 'Violet')) ?>"><i style="background:rgb(109 40 217)"></i></button><button type="button" class="dp-pair" data-pal="orange" aria-pressed="false" title="<?= e($L('ส้ม', 'Orange')) ?>" aria-label="<?= e($L('ส้ม', 'Orange')) ?>"><i style="background:rgb(194 65 12)"></i></button></div></fieldset>
  <fieldset><legend><?= e($L('การอ่าน', 'Reading')) ?></legend>
    <div class="a11y-row col">
      <label class="a11y-tg"><span><?= e($L('เพิ่มระยะบรรทัดและตัวอักษร', 'Increase line and letter spacing')) ?></span><input type="checkbox" data-opt="space"><span class="a11y-sw" aria-hidden="true"></span></label>
      <label class="a11y-tg"><span><?= e($L('ขีดเส้นใต้ลิงก์ทั้งหมด', 'Underline all links')) ?></span><input type="checkbox" data-opt="links"><span class="a11y-sw" aria-hidden="true"></span></label>
      <label class="a11y-tg"><span><?= e($L('ปิดแอนิเมชันและมาสคอต', 'Stop animations and mascot')) ?></span><input type="checkbox" data-opt="nomotion"><span class="a11y-sw" aria-hidden="true"></span></label>
    </div></fieldset>
  <?php if (!$isAdminArea): ?><fieldset><legend><?= e(t('มาสคอต', 'Mascot')) ?></legend>
    <label class="sr-only" for="mascotSelect"><?= e(t('เลือกมาสคอตประจำเว็บไซต์', 'Choose a website mascot')) ?></label>
    <select id="mascotSelect" class="a11y-sel"><option value="off"><?= e(t('ปิด', 'Off')) ?></option><option value="fox"><?= e(t('จิ้งจอก', 'Fox')) ?></option><option value="cat"><?= e(t('แมว', 'Cat')) ?></option><option value="otter"><?= e(t('นากน้ำ', 'Otter')) ?></option><option value="panda"><?= e(t('แพนด้า', 'Panda')) ?></option><option value="penguin"><?= e(t('เพนกวิน', 'Penguin')) ?></option><option value="bunny"><?= e(t('กระต่าย', 'Bunny')) ?></option></select></fieldset><?php endif; ?>
  <button type="button" class="a11y-reset" data-reset data-say="<?= e($L('ล้างการตั้งค่าทั้งหมดแล้ว', 'All settings reset')) ?>"><?= e($L('ล้างการตั้งค่าทั้งหมด', 'Reset all')) ?></button>
  <p class="a11y-note"><?= e($L('การตั้งค่าจำไว้ในเบราว์เซอร์นี้เท่านั้น · ซูมหน้าจอด้วยเบราว์เซอร์ได้ถึง 200% · ใช้ Tab และ Esc ได้', 'Settings are kept in this browser only. You can also zoom to 200% in the browser. Use Tab and Esc.')) ?> <a href="<?= e(href('accessibility.php')) ?>" class="underline"><?= e($L('คำแถลงการเข้าถึงเว็บไซต์', 'Accessibility statement')) ?></a></p>
  <p class="sr-only" role="status" data-live></p>
</div>
  <div class="app-cols">
  <?php if ($hasRail): ?>
    <div id="rail-wrap" class="rail-wrap rail-m">
      <aside class="rail" aria-label="<?= e($L('เมนู', 'Menu')) ?>">
        <nav class="rail-card rail-nav" aria-label="<?= e($L('เมนูหลัก', 'Main menu')) ?>">
          <?php foreach ($railGroups as $gi => $g): if ($gi) echo '<div class="rail-sep" aria-hidden="true"></div>'; ?>
            <div class="rail-grp t"><?= e($g[0]) ?></div>
            <?php foreach ($g[1] as $m): $on = $isOn($m); ?>
              <a href="<?= e(href($m[1])) ?>" class="rail-i<?= $on ? ' active' : '' ?>" title="<?= e($m[0]) ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= $ic($m[2]) ?><span class="t"><?= e($m[0]) ?></span></a>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </nav>
        <?php if (!$isAdminArea): ?><div class="rail-card rail-langs" role="group" aria-label="<?= e(t('ภาษา', 'Language')) ?>"><a href="<?= e(lang_url('th')) ?>" lang="th" hreflang="th" class="<?= lang() === 'th' ? 'on' : '' ?>"<?= lang() === 'th' ? ' aria-current="true"' : '' ?>>ไทย</a><a href="<?= e(lang_url('en')) ?>" lang="en" hreflang="en" class="<?= lang() === 'en' ? 'on' : '' ?>"<?= lang() === 'en' ? ' aria-current="true"' : '' ?>>English</a></div><?php endif; ?>

      </aside>
    </div>
    <div class="rail-backdrop" id="rail-backdrop"></div>
  <?php endif; ?>
    <div class="app-main-col">
<?php if ($isAdminArea && current_admin() && basename($script) !== 'migrate.php' && ($pend = schema_pending())): ?>
<div class="bg-[#FFF5DB] border-b border-[#F0D9A0]"><div class="max-w-6xl mx-auto px-4 py-3"><?= icon('alert-triangle') ?> ฐานข้อมูลยังไม่ได้อัปเดตสำหรับฟีเจอร์ใหม่ (<?= count($pend) ?> รายการ) — <a class="underline font-bold text-maroon" href="<?= e(href('admin/migrate.php')) ?>">อัปเดตตอนนี้</a></div></div>
<?php endif; ?>
<?php if ($isAdminArea && current_admin() && bk_is_stale() && basename($script) !== 'backups.php'): $bkAge = bk_age_hours(); ?>
<div class="bg-[#FDECEA] border-b border-[#F3B8B3]"><div class="max-w-6xl mx-auto px-4 py-3"><?= icon('life-buoy') ?> <?= $bkAge === null ? 'ยังไม่เคยมีการสำรองข้อมูล' : 'ไม่มีการสำรองข้อมูลสำเร็จมาแล้ว ' . (int)$bkAge . ' ชั่วโมง' ?> — <a class="underline font-bold text-maroon" href="<?= e(href('admin/backups.php')) ?>">ตั้งค่า/สำรองข้อมูลตอนนี้</a></div></div>
<?php endif; ?>
<main id="main" tabindex="-1" class="flex-1 outline-none">

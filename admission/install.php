<?php
/**
 * ตัวช่วยติดตั้งระบบรับสมัครนิสิต บนโฮสต์จริง (Installation Wizard)
 *  1) ยืนยันสิทธิ์ด้วยรหัสในไฟล์ storage/install_code.txt   2) ตรวจความพร้อมของโฮสต์
 *  3) ตั้งค่าฐานข้อมูล   4) ตั้งค่าเว็บ/ช่วงรับสมัคร/อีเมล (ทดสอบส่งเมลได้)   5) สร้างผู้ดูแลระบบ   6) ติดตั้ง
 * เมื่อติดตั้งเสร็จ ระบบจะสร้าง storage/install.lock และ config/config.php — ควรลบไฟล์ install.php ทิ้งทันที
 */
declare(strict_types=1);

define('APP_ROOT', __DIR__);
const MIN_PHP = '8.1.0';
$CONFIG_FILE = APP_ROOT . '/config/config.php';
$LOCK_FILE = APP_ROOT . '/storage/install.lock';
$CODE_FILE = APP_ROOT . '/storage/install_code.txt';

header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');

// ---------- ฟังก์ชันเสริม (ใช้ร่วมกับไลบรารีส่งอีเมลของระบบ) ----------
$GLOBALS['CFG'] = ['timezone' => 'Asia/Bangkok'];
date_default_timezone_set('Asia/Bangkok');
function cfg(string $path, $default = null)
{
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}
require APP_ROOT . '/app/db.php';
require APP_ROOT . '/app/helpers.php';
require APP_ROOT . '/app/mailer.php';
require APP_ROOT . '/app/mail_templates.php';

function ie($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function self_url(array $q = []): string { return basename(__FILE__) . ($q ? '?' . http_build_query($q) : ''); }

ini_set('display_errors', '0');
session_name('mcupr_inst');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
$S = &$_SESSION['inst'];
$S = $S ?? ['auth' => false, 'db' => [], 'site' => [], 'admin' => []];

function csrf(): string { return $_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16)); }
function csrf_ok(): bool { return isset($_POST['_csrf']) && hash_equals((string)($_SESSION['csrf'] ?? ''), (string)$_POST['_csrf']); }

// ---------- หน้าสรุปหลังติดตั้งเสร็จ (แสดงครั้งเดียว) ----------
if (isset($_GET['done']) && !empty($_SESSION['inst_done'])) {
    $D = $_SESSION['inst_done'];
    if (is_post() && csrf_ok() && ($_POST['act'] ?? '') === 'delete') {
        $ok = @unlink(__FILE__);
        unset($_SESSION['inst_done'], $_SESSION['inst_manual_config']);
        header('Location: ' . $D['url'] . '/' . ($ok ? '' : '?install_php_not_deleted=1')); exit;
    }
    $body = '<div class="text-center"><div class="text-6xl">' . icon('award') . '</div><h2 class="text-2xl font-bold text-maroon mt-2">ติดตั้งระบบเสร็จเรียบร้อย</h2></div><ul class="mt-5 space-y-1">';
    foreach ($D['log'] as $l) $body .= '<li>' . icon('check') . ' ' . ie($l) . '</li>';
    $body .= '</ul>';
    if (!$D['written']) {
        $body .= '<div class="mt-5 rounded-lg border-l-8 border-[#C99D21] bg-[#FFF5DB] p-4"><b>ต้องทำเอง:</b> สร้างไฟล์ <code>config/config.php</code> แล้ววางเนื้อหานี้ (แสดงครั้งเดียว — คัดลอกเก็บไว้ทันที)
          <textarea readonly rows="12" class="w-full mt-2 font-mono text-xs border rounded p-2" onclick="this.select()">' . ie($_SESSION['inst_manual_config'] ?? '') . '</textarea></div>';
    }
    $body .= '<div class="mt-5 rounded-lg border-l-8 border-[#C99D21] bg-[#FFF5DB] p-4"><b>ตั้งเวลาสำรองข้อมูลอัตโนมัติ</b> (cPanel › Cron Jobs › วันละครั้ง เช่น ตี 2) เลือกแบบใดแบบหนึ่ง:
      <pre class="mt-2 rounded bg-[#2A2024] text-[#F5DDB0] p-2 text-xs overflow-x-auto select-all">0 2 * * *  /usr/bin/php ' . ie($D['cron'] ?? '') . ' --quiet</pre>
      <pre class="mt-1 rounded bg-[#2A2024] text-[#F5DDB0] p-2 text-xs overflow-x-auto select-all">0 2 * * *  curl -fsS "' . ie($D['cron_url'] ?? '') . '"</pre>
      <span class="text-sm">ดูรายละเอียดและกดสำรองด้วยตนเองได้ที่หลังบ้าน › “สำรองข้อมูล”</span></div>
    <div class="mt-5 rounded-lg border-l-8 border-red-600 bg-red-50 p-4"><b>สำคัญ:</b> ลบไฟล์ <code>install.php</code> ออกจากเซิร์ฟเวอร์ทันที และสำรองค่า <code>app_key</code> ใน <code>config/config.php</code> ไว้ที่ปลอดภัย
        <form method="post" class="mt-3"><input type="hidden" name="_csrf" value="' . csrf() . '"><input type="hidden" name="act" value="delete">
        <button class="' . 'inline-block rounded-lg bg-red-700 px-5 py-2.5 font-bold text-white' . '" onclick="return confirm(\'ลบ install.php และไปที่หน้าเว็บ?\')">' . icon('trash-2') . ' ลบ install.php แล้วไปที่เว็บไซต์</button></form></div>
      <p class="mt-5 flex flex-wrap gap-3"><a class="inline-block rounded-lg bg-maroon px-6 py-3 font-bold text-white" href="' . ie($D['url']) . '/admin/login.php">เข้าหลังบ้านเจ้าหน้าที่ (' . ie($D['user']) . ')</a>
      <a class="inline-block rounded-lg bg-saffron px-6 py-3 font-bold text-[#3b0024]" href="' . ie($D['url']) . '/">เปิดหน้าเว็บผู้สมัคร</a></p>';
    page('ติดตั้งเสร็จ', $body, 0, false);
    exit;
}

// ---------- ล็อกหลังติดตั้ง ----------
if (is_file($CONFIG_FILE) || is_file($LOCK_FILE)) {
    http_response_code(403);
    page('ติดตั้งเสร็จแล้ว', '<div class="text-center"><div class="text-6xl">' . icon('lock') . '</div>
      <h2 class="text-2xl font-bold text-maroon mt-2">ระบบนี้ติดตั้งเรียบร้อยแล้ว</h2>
      <p class="mt-3">เพื่อความปลอดภัย กรุณา<b>ลบไฟล์ <code>install.php</code></b> ออกจากเซิร์ฟเวอร์</p>
      <p class="text-muted text-sm mt-3">หากต้องการติดตั้งใหม่ ให้ลบ <code>config/config.php</code> และ <code>storage/install.lock</code> ก่อน (ข้อมูลในฐานข้อมูลจะไม่ถูกลบ)</p></div>', 0, false);
    exit;
}


function go(int $step): never { header('Location: ' . self_url(['step' => $step])); exit; }
function notice(string $type, string $msg): void { $_SESSION['inst_flash'] = [$type, $msg]; }

// ---------- ตรวจความพร้อมของโฮสต์ ----------
function requirements(): array
{
    $R = [];
    $add = function (string $label, bool $ok, string $detail, bool $blocker = true) use (&$R) { $R[] = compact('label', 'ok', 'detail', 'blocker'); };
    $add('PHP เวอร์ชัน ≥ ' . MIN_PHP, version_compare(PHP_VERSION, MIN_PHP, '>='), 'ตรวจพบ ' . PHP_VERSION);
    foreach (['pdo_mysql' => 'PDO MySQL', 'openssl' => 'OpenSSL (เข้ารหัสเลขบัตร)', 'mbstring' => 'mbstring (ภาษาไทย)', 'fileinfo' => 'fileinfo (ตรวจชนิดไฟล์)', 'json' => 'JSON', 'ctype' => 'ctype'] as $ext => $name) {
        $add("ส่วนขยาย $name", extension_loaded($ext), extension_loaded($ext) ? 'พร้อมใช้งาน' : "ไม่พบ ext-$ext — ขอให้ผู้ดูแลโฮสต์เปิดใช้ (cPanel › Select PHP Version)");
    }
    $gdOk = extension_loaded('gd'); $webpOk = $gdOk && function_exists('imagewebp');
    $add('ส่วนขยาย GD + WebP (ย่อ/แปลงภาพโปรโมตหน้าแรก)', $webpOk, $webpOk ? 'พร้อมใช้งาน' : ($gdOk ? 'GD ไม่รองรับ WebP — ใช้ได้โดยบันทึกภาพเป็น JPEG แทน' : 'ไม่พบ ext-gd — อัปโหลดภาพโปรโมตไม่ได้ (ส่วนอื่นของระบบใช้ได้ปกติ)'), false);
    $add('ส่วนขยาย zlib (บีบอัดไฟล์สำรองข้อมูล)', extension_loaded('zlib'), extension_loaded('zlib') ? 'พร้อมใช้งาน' : 'ไม่พบ — ยังสำรองข้อมูลได้แต่ไฟล์ไม่ถูกบีบอัด (แนะนำให้เปิด zlib)', false);
    $add('ฟังก์ชัน random_bytes / password_hash', function_exists('random_bytes') && function_exists('password_hash'), 'ใช้สร้างรหัส/คีย์ที่ปลอดภัย');
    $add('AES-256-GCM', extension_loaded('openssl') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true), 'ใช้เข้ารหัสเลขบัตรประชาชน');
    foreach (['storage' => 'storage/ (เก็บไฟล์แนบ/บันทึก)', 'storage/uploads' => 'storage/uploads/ (ไฟล์เอกสารผู้สมัคร)'] as $d => $name) {
        $p = APP_ROOT . '/' . $d;
        if (!is_dir($p)) @mkdir($p, 0750, true);
        $add("เขียนไฟล์ได้: $name", is_dir($p) && is_writable($p), is_writable($p) ? 'เขียนได้' : "ตั้งสิทธิ์โฟลเดอร์ $d (750/775 — ถ้าโฮสต์ให้ตั้งได้แค่ 755 ก็ใช้ได้เมื่อ PHP รันเป็นเจ้าของโฟลเดอร์) แล้วโหลดหน้านี้ใหม่ · ตั้งไม่ได้ดูวิธีติดตั้งแบบ manual ใน README");
    }
    $add('เขียนไฟล์ได้: config/ (สร้าง config.php อัตโนมัติ)', is_writable(APP_ROOT . '/config'), is_writable(APP_ROOT . '/config') ? 'เขียนได้' : 'เขียนไม่ได้ — ตัวติดตั้งจะแสดงเนื้อหาให้คัดลอกไปวางเอง', false);
    $add('พบไฟล์ database/schema.sql', is_file(APP_ROOT . '/database/schema.sql'), 'ใช้สร้างตาราง');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $add('เปิดผ่าน HTTPS', $https, $https ? 'ใช้งาน HTTPS' : 'ควรเปิดใช้ HTTPS (ระบบมีข้อมูลส่วนบุคคล) — ติดตั้งต่อได้แต่ไม่แนะนำ', false);
    $mb = fn(string $v) => (int)$v * (stripos($v, 'g') !== false ? 1024 : (stripos($v, 'k') !== false ? 1 / 1024 : 1));
    $up = $mb((string)ini_get('upload_max_filesize')); $pm = $mb((string)ini_get('post_max_size'));
    $add('ขนาดอัปโหลด ≥ 6 MB', $up >= 6 && $pm >= 16, 'upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size') . ($up >= 6 && $pm >= 16 ? '' : ' — ควรเพิ่ม (ผู้สมัครแนบไฟล์ 3 ไฟล์ ไฟล์ละไม่เกิน 5 MB)'), false);
    $add('ฟังก์ชัน mail() (ถ้าจะไม่ใช้ SMTP)', function_exists('mail'), 'แนะนำใช้ SMTP ของมหาวิทยาลัยแทน', false);
    $add('โฮสต์เป็น Apache (.htaccess ป้องกันโฟลเดอร์ภายใน)', stripos((string)($_SERVER['SERVER_SOFTWARE'] ?? ''), 'apache') !== false || stripos((string)($_SERVER['SERVER_SOFTWARE'] ?? ''), 'litespeed') !== false,
        (string)($_SERVER['SERVER_SOFTWARE'] ?? 'ไม่ทราบ') . ' — ถ้าเป็น Nginx ต้องตั้ง deny โฟลเดอร์ app/ config/ storage/ database/ bin/ partials/ เอง', false);
    return $R;
}

// ---------- หน้า (layout) ----------
function page(string $title, string $body, int $step = 0, bool $stepper = true): void
{
    $labels = ['ยืนยันสิทธิ์', 'ตรวจความพร้อม', 'ฐานข้อมูล', 'เว็บและอีเมล', 'ผู้ดูแลระบบ', 'ติดตั้ง'];
    $flash = $_SESSION['inst_flash'] ?? null; unset($_SESSION['inst_flash']);
    echo '<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>' . ie($title) . ' | ติดตั้งระบบรับสมัครนิสิต</title>
<link rel="icon" type="image/png" href="assets/favicon.png">
<style>' . font_face_css('assets/fonts/') . '</style>
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:["Sarabun","system-ui","sans-serif"]},colors:{maroon:{DEFAULT:"#B0006A",dk:"#7E004B"},saffron:"#C99D21",cream:"#FDF6F9",line:"#EBDCE3",muted:"#6B5F63"}}}}</script>
<script src="assets/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<style>input:focus,select:focus,textarea:focus{outline:3px solid #C99D21;border-color:#B0006A}.swal2-popup{font-family:Sarabun,sans-serif}</style></head>
<body class="bg-cream text-[#2A2024] font-sans min-h-screen">
<header class="bg-white border-b-4 border-saffron"><div class="max-w-3xl mx-auto px-4 py-3 flex items-center gap-4">
<img src="assets/logo-crest.png" alt="" class="h-14"><div><h1 class="text-xl font-bold text-maroon leading-tight">ตัวช่วยติดตั้งระบบรับสมัครนิสิต</h1><p class="text-sm text-muted">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่ · ปีการศึกษา ๒๕๗๐</p></div></div></header>
<main class="max-w-3xl mx-auto px-4 py-8">';
    if ($stepper) {
        echo '<ol class="flex flex-wrap gap-2 mb-6 text-sm">';
        foreach ($labels as $i => $l) {
            $cls = $i < $step ? 'bg-[#DDF0E4] text-[#176338]' : ($i === $step ? 'bg-maroon text-white' : 'bg-[#F1E4EB] text-muted');
            echo '<li class="rounded-full px-3 py-1 font-semibold ' . $cls . '">' . ($i < $step ? icon('check') : $i) . ' ' . ie($l) . '</li>';
        }
        echo '</ol>';
    }
    echo '<div class="bg-white border border-line rounded-2xl p-6 shadow-sm">' . $body . '</div></main>';
    if ($flash) {
        echo '<script>Swal.fire({icon:' . json_encode($flash[0]) . ',title:' . json_encode($flash[0] === 'error' ? 'ไม่สำเร็จ' : ($flash[0] === 'success' ? 'สำเร็จ' : 'โปรดทราบ')) . ',text:' . json_encode($flash[1], JSON_UNESCAPED_UNICODE) . ',confirmButtonColor:"#B0006A"})</script>';
    }
    echo '</body></html>';
}
function field(string $label, string $name, string $val = '', string $type = 'text', string $hint = '', bool $req = true): string
{
    return '<div><label class="font-semibold" for="' . $name . '">' . ie($label) . ($req ? ' <span class="text-red-600">*</span>' : '') . '</label>
      <input class="w-full rounded-lg border-[1.5px] border-[#D3BCC9] px-3 py-2.5 min-h-[44px]" id="' . $name . '" name="' . $name . '" type="' . $type . '" value="' . ie($val) . '"' . ($req ? ' required' : '') . ' autocomplete="off">'
        . ($hint ? '<p class="text-sm text-muted mt-1">' . ie($hint) . '</p>' : '') . '</div>';
}
const BTN = 'inline-block rounded-lg bg-maroon px-6 py-3 font-bold text-white hover:bg-maroon-dk cursor-pointer';
const BTN2 = 'inline-block rounded-lg bg-saffron px-6 py-3 font-bold text-[#3b0024] hover:brightness-95 cursor-pointer';

// ================= ขั้นตอนที่ 0: ยืนยันสิทธิ์ =================
$step = (int)($_GET['step'] ?? 0);
if (!$S['auth'] && $step !== 0) go(0);

if ($step === 0) {
    $canWrite = is_dir(APP_ROOT . '/storage') && is_writable(APP_ROOT . '/storage');
    if ($canWrite && !is_file($CODE_FILE)) file_put_contents($CODE_FILE, strtoupper(bin2hex(random_bytes(4))) . "\n", LOCK_EX);
}

if ($step === 0) {
    if (is_post()) {
        if (!csrf_ok()) { notice('error', 'หน้าหมดอายุ ลองใหม่'); go(0); }
        $code = is_file($CODE_FILE) ? trim((string)file_get_contents($CODE_FILE)) : '';
        usleep(400000);
        if ($code !== '' && hash_equals($code, strtoupper(trim((string)($_POST['code'] ?? ''))))) { $S['auth'] = true; session_regenerate_id(true); go(1); }
        notice('error', 'รหัสไม่ถูกต้อง');
        go(0);
    }
    $body = '<h2 class="text-xl font-bold text-maroon">ยืนยันว่าท่านเป็นผู้ดูแลเซิร์ฟเวอร์</h2>';
    if (!$canWrite) {
        $body .= '<div class="mt-4 rounded-lg border-l-8 border-red-600 bg-red-50 p-4">โฟลเดอร์ <code>storage/</code> เขียนไม่ได้ จึงสร้างรหัสยืนยันไม่ได้<br>กรุณาตั้งสิทธิ์โฟลเดอร์ <code>storage</code> ให้ PHP เขียนได้ (chmod 750/775) แล้ว <a class="underline text-maroon" href="install.php">โหลดหน้านี้ใหม่</a></div>';
    } else {
        $body .= '<p class="mt-3">เพื่อป้องกันบุคคลอื่นเข้ามาติดตั้งระบบแทนท่าน กรุณาเปิดไฟล์ <code class="bg-cream px-2 py-0.5 rounded">storage/install_code.txt</code> ผ่าน File Manager / FTP แล้วนำรหัส 8 ตัวอักษรมากรอกด้านล่าง</p>
        <form method="post" class="mt-5 space-y-4"><input type="hidden" name="_csrf" value="' . csrf() . '">' . field('รหัสยืนยัน', 'code', '', 'text', 'ตัวอย่าง: 9F3A1C7B') . '<button class="' . BTN . '">ตรวจสอบรหัส</button></form>';
    }
    page('ยืนยันสิทธิ์', $body, 0);
    exit;
}

// ================= ขั้นตอนที่ 1: ตรวจความพร้อม =================
if ($step === 1) {
    $R = requirements();
    $blockers = array_filter($R, fn($r) => !$r['ok'] && $r['blocker']);
    $warn = array_filter($R, fn($r) => !$r['ok'] && !$r['blocker']);
    $body = '<h2 class="text-xl font-bold text-maroon mb-3">ตรวจความพร้อมของโฮสต์</h2><div class="overflow-x-auto"><table class="w-full text-left">';
    foreach ($R as $r) {
        $icon = $r['ok'] ? '<span class="text-[#17633A]">' . icon('check') . '</span>' : ($r['blocker'] ? '<span class="text-red-600">' . icon('x') . '</span>' : '<span class="text-[#9A6200]">' . icon('alert-triangle') . '</span>');
        $body .= '<tr class="border-t border-line align-top"><td class="py-2 pr-2 w-8">' . $icon . '</td><td class="py-2 font-semibold">' . ie($r['label']) . '<div class="font-normal text-sm text-muted">' . ie($r['detail']) . '</div></td></tr>';
    }
    $body .= '</table></div>';
    if ($blockers) $body .= '<div class="mt-5 rounded-lg border-l-8 border-red-600 bg-red-50 p-4">พบ ' . count($blockers) . ' รายการที่ต้องแก้ไขก่อน แล้ว <a class="underline text-maroon font-bold" href="install.php?step=1">ตรวจอีกครั้ง</a></div>';
    else $body .= '<div class="mt-5 rounded-lg border-l-8 border-[#17633A] bg-[#DDF0E4] p-4">โฮสต์พร้อมติดตั้ง' . ($warn ? ' (มีคำเตือน ' . count($warn) . ' รายการ ติดตั้งต่อได้)' : '') . '</div>
      <p class="mt-5"><a class="' . BTN . '" href="install.php?step=2">ถัดไป: ตั้งค่าฐานข้อมูล ' . icon('arrow-right') . '</a></p>';
    page('ตรวจความพร้อม', $body, 1);
    exit;
}

// ================= ขั้นตอนที่ 2: ฐานข้อมูล =================
function db_connect(array $d): PDO
{
    mysqli_report(MYSQLI_REPORT_OFF);
    return new PDO("mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset=utf8mb4", $d['user'], $d['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
}
function friendly_db_error(Throwable $e): string
{
    $m = $e->getMessage();
    if (str_contains($m, '1045')) return 'ชื่อผู้ใช้หรือรหัสผ่านฐานข้อมูลไม่ถูกต้อง';
    if (str_contains($m, '1049')) return 'ไม่พบฐานข้อมูลชื่อนี้ — สร้างฐานข้อมูลใน cPanel (MySQL Databases) ก่อน แล้วกรอกชื่อให้ตรง';
    if (str_contains($m, '2002') || str_contains($m, '2006')) return 'เชื่อมต่อเซิร์ฟเวอร์ฐานข้อมูลไม่ได้ ตรวจสอบ Host/Port (ส่วนใหญ่ใช้ localhost)';
    if (str_contains($m, '1044')) return 'ผู้ใช้นี้ไม่มีสิทธิ์ในฐานข้อมูลดังกล่าว — เพิ่มผู้ใช้เข้าฐานข้อมูล (Add User To Database) แบบ ALL PRIVILEGES';
    return 'เชื่อมต่อไม่สำเร็จ: ' . mb_substr($m, 0, 160);
}
if ($step === 2) {
    $d = $S['db'] + ['host' => 'localhost', 'port' => '3306', 'name' => '', 'user' => '', 'pass' => '', 'prefix' => 'ams_'];
    if (is_post()) {
        if (!csrf_ok()) { notice('error', 'หน้าหมดอายุ ลองใหม่'); go(2); }
        $in = ['host' => trim($_POST['host'] ?? ''), 'port' => trim($_POST['port'] ?? '3306'), 'name' => trim($_POST['name'] ?? ''), 'user' => trim($_POST['user'] ?? ''),
               'pass' => ($_POST['pass'] ?? '') !== '' ? (string)$_POST['pass'] : $d['pass'], 'prefix' => trim($_POST['prefix'] ?? '')];
        if (!preg_match('/^[A-Za-z0-9_]{0,20}$/', $in['prefix'])) { notice('error', 'ข้อความนำหน้าตารางใช้ได้เฉพาะ A-Z a-z 0-9 _ ไม่เกิน 20 ตัว (เช่น ams_)'); $S['db'] = $in; go(2); }
        if (!preg_match('/^[A-Za-z0-9_.\-]+$/', $in['host']) || !ctype_digit($in['port']) || !preg_match('/^[A-Za-z0-9_$\-]+$/', $in['name']) || $in['user'] === '') {
            notice('error', 'กรุณากรอกข้อมูลให้ถูกต้อง'); $S['db'] = $in; go(2);
        }
        try {
            $pdo = db_connect($in);
            $S['db'] = $in;
            $has = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote(str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $in['prefix'] . 'applications')))->fetch();
            $S['db_has_tables'] = (bool)$has;
            notice('success', 'เชื่อมต่อฐานข้อมูลสำเร็จ' . ($has ? ' (พบตารางเดิมอยู่แล้ว — ระบบจะไม่ลบข้อมูลเดิม)' : ''));
            go(3);
        } catch (Throwable $e) {
            $S['db'] = $in;
            notice('error', friendly_db_error($e));
            go(2);
        }
    }
    $body = '<h2 class="text-xl font-bold text-maroon">ตั้งค่าฐานข้อมูล MySQL / MariaDB</h2>
      <p class="text-muted mt-1">สร้างฐานข้อมูล (ชุดอักขระ utf8mb4) และผู้ใช้ใน cPanel › MySQL Databases ก่อน แล้วนำข้อมูลมากรอก</p>
      <form method="post" class="mt-5 grid sm:grid-cols-2 gap-4"><input type="hidden" name="_csrf" value="' . csrf() . '">'
        . field('โฮสต์ฐานข้อมูล', 'host', $d['host']) . field('พอร์ต', 'port', $d['port'])
        . field('ชื่อฐานข้อมูล', 'name', $d['name']) . field('ชื่อผู้ใช้', 'user', $d['user'])
        . '<div class="sm:col-span-2">' . field('ข้อความนำหน้าชื่อตาราง (Table prefix)', 'prefix', $d['prefix'], 'text', 'เหมือน $table_prefix ของ WordPress เช่น ams_ — ใช้เมื่อแชร์ฐานข้อมูลกับระบบอื่น หรือติดตั้งหลายชุดในฐานข้อมูลเดียว (A-Z a-z 0-9 _ ไม่เกิน 20 ตัว · เว้นว่างได้) · ตั้งแล้วเปลี่ยนภายหลังไม่ได้ง่าย', false) . '</div>'
        . '<div class="sm:col-span-2">' . field('รหัสผ่านฐานข้อมูล', 'pass', '', 'password', $d['pass'] !== '' ? 'เว้นว่างเพื่อใช้รหัสผ่านที่กรอกไว้ก่อนหน้า' : '', $d['pass'] === '') . '</div>
        <div class="sm:col-span-2 flex gap-3"><a class="' . BTN2 . '" href="install.php?step=1">' . icon('arrow-left') . ' ย้อนกลับ</a><button class="' . BTN . '">ทดสอบการเชื่อมต่อและถัดไป ' . icon('arrow-right') . '</button></div></form>';
    page('ฐานข้อมูล', $body, 2);
    exit;
}

// ================= ขั้นตอนที่ 3: เว็บ อีเมล ช่วงรับสมัคร =================
if (!$S['db']) go(2);
function detect_base(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
}
if ($step === 3) {
    $s = $S['site'] + [
        'base_url' => detect_base(), 'office' => 'กลุ่มงานทะเบียนและวัดผล มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่', 'address' => '111 หมู่ที่ 5 บ้านหนองห้า ถนนยันตรกิจโกศล ตำบลแม่คำมี อำเภอเมืองแพร่ จังหวัดแพร่ 54000', 'person' => '', 'person_en' => '', 'person_phone' => '', 'person_email' => '', 'office_en' => 'Registrar and Assessment Group, Mahachulalongkornrajavidyalaya University, Phrae Campus', 'address_en' => '111 Moo 5, Ban Nong Ha, Yantrakitkosol Road, Mae Kham Mi, Mueang Phrae, Phrae 54000, Thailand', 'phone' => '054-646585', 'email' => 'sarabanphrae@mcu.ac.th',
        'open' => '2026-09-01', 'close' => '2027-05-23',
        'driver' => 'smtp', 'host' => '', 'port' => '587', 'enc' => 'tls', 'user' => '', 'pass' => '', 'from_email' => '', 'from_name' => 'งานรับสมัครนิสิต มจร.วิทยาเขตแพร่',
        'bk_pass' => '', 'bk_email' => '', 'bk_dir' => '', 'app_fee' => '0', 'enroll_fee' => '0', 'bank_name' => '', 'account_name' => 'มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่', 'account_no' => '', 'promptpay' => '', 'pay_note' => '',
    ];
    $collect = function () use ($s): array {
        $g = fn($k, $d = '') => trim((string)($_POST[$k] ?? $d));
        $in = ['base_url' => rtrim($g('base_url'), '/'), 'office' => $g('office'), 'address' => $g('address'), 'office_en' => $g('office_en'), 'address_en' => $g('address_en'), 'person' => $g('person'), 'person_en' => $g('person_en'), 'person_phone' => $g('person_phone'), 'person_email' => $g('person_email'), 'phone' => $g('phone'), 'email' => $g('email'), 'open' => $g('open'), 'close' => $g('close'),
               'driver' => $g('driver', 'smtp'), 'host' => $g('host'), 'port' => $g('port', '587'), 'enc' => $g('enc', 'tls'), 'user' => $g('user'),
               'pass' => $g('pass') !== '' ? (string)$_POST['pass'] : $s['pass'], 'from_email' => $g('from_email'), 'from_name' => $g('from_name'),
               'bk_pass' => $g('bk_pass') !== '' ? (string)$_POST['bk_pass'] : $s['bk_pass'], 'bk_email' => $g('bk_email'), 'bk_dir' => $g('bk_dir'), 'app_fee' => $g('app_fee', '0'), 'enroll_fee' => $g('enroll_fee', '0'), 'bank_name' => $g('bank_name'), 'account_name' => $g('account_name'), 'account_no' => $g('account_no'), 'promptpay' => $g('promptpay'), 'pay_note' => $g('pay_note')];
        return $in;
    };
    if (is_post()) {
        if (!csrf_ok()) { notice('error', 'หน้าหมดอายุ ลองใหม่'); go(3); }
        $in = $collect();
        $S['site'] = $in;
        $act = $_POST['act'] ?? 'next';
        if ($act === 'testmail') {
            $to = trim((string)($_POST['test_to'] ?? ''));
            if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { notice('error', 'กรอกอีเมลปลายทางสำหรับทดสอบให้ถูกต้อง'); go(3); }
            $GLOBALS['CFG'] = ['timezone' => 'Asia/Bangkok', 'base_url' => $in['base_url'], 'db' => $S['db'] + ['charset' => 'utf8mb4'],
                'contact' => ['office' => $in['office'], 'office_en' => $in['office_en'], 'address_en' => $in['address_en'], 'person' => $in['person'], 'person_en' => $in['person_en'], 'person_phone' => $in['person_phone'], 'person_email' => $in['person_email'], 'address' => $in['address'], 'phone' => $in['phone'], 'email' => $in['email']],
                'mail' => ['driver' => $in['driver'], 'host' => $in['host'], 'port' => (int)$in['port'], 'encryption' => $in['enc'], 'username' => $in['user'], 'password' => $in['pass'],
                           'from_email' => $in['from_email'], 'from_name' => $in['from_name'], 'reply_to' => $in['from_email']]];
            $html = mail_layout('อีเมลทดสอบจากตัวช่วยติดตั้ง', 'ทดสอบการส่งอีเมล', mail_p('เรียน ผู้ดูแลระบบ') . mail_p('หากท่านได้รับอีเมลฉบับนี้ แสดงว่าการตั้งค่าอีเมลของระบบรับสมัครนิสิตถูกต้อง และอีเมลแจ้งผู้สมัครจะมีหน้าตาเช่นนี้'),
                ['url' => $in['base_url'] . '/', 'label' => 'เปิดเว็บไซต์ระบบรับสมัคร']);
            $ok = send_mail($to, 'ผู้ดูแลระบบ', 'ทดสอบอีเมลระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่', $html, "ทดสอบการส่งอีเมลจากตัวช่วยติดตั้ง\nหากได้รับอีเมลนี้ แสดงว่าตั้งค่าถูกต้อง");
            if ($ok) notice('success', "ส่งอีเมลทดสอบไปที่ $to แล้ว กรุณาตรวจกล่องจดหมาย (และอีเมลขยะ)");
            else notice('error', 'ส่งไม่สำเร็จ: ' . ($GLOBALS['MAIL_LAST_ERROR'] ?? 'ไม่ทราบสาเหตุ'));
            go(3);
        }
        $err = [];
        if (!preg_match('#^https?://[^\s/]+(/[^\s]*)?$#', $in['base_url'])) $err[] = 'ที่อยู่เว็บ (URL) ไม่ถูกต้อง';
        if (!strtotime($in['open']) || !strtotime($in['close']) || strtotime($in['close']) < strtotime($in['open'])) $err[] = 'ช่วงวันรับสมัครไม่ถูกต้อง';
        if (!in_array($in['driver'], ['smtp', 'mail', 'log'], true)) $err[] = 'เลือกวิธีส่งอีเมลไม่ถูกต้อง';
        if ($in['driver'] !== 'log' && !filter_var($in['from_email'], FILTER_VALIDATE_EMAIL)) $err[] = 'อีเมลผู้ส่งไม่ถูกต้อง';
        if ($in['driver'] === 'smtp' && ($in['host'] === '' || !ctype_digit($in['port']))) $err[] = 'กรอกโฮสต์และพอร์ต SMTP';
        foreach (['app_fee' => 'ค่าสมัคร', 'enroll_fee' => 'ค่าแรกเข้า'] as $k => $l) if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $in[$k])) $err[] = "$l ต้องเป็นตัวเลข (ใส่ 0 หากไม่เก็บ)";
        if (((float)$in['app_fee'] > 0 || (float)$in['enroll_fee'] > 0) && ($in['bank_name'] === '' || $in['account_no'] === '')) $err[] = 'เมื่อเก็บค่าใช้จ่าย ต้องกรอกธนาคารและเลขที่บัญชี';
        if ($in['promptpay'] !== '' && !in_array(strlen(preg_replace('/\D/', '', $in['promptpay'])), [10, 13, 15], true)) $err[] = 'รหัสพร้อมเพย์ต้องเป็นเบอร์โทร 10 หลัก หรือเลข 13/15 หลัก';
        if ($in['bk_email'] !== '') foreach (array_filter(array_map('trim', explode(',', $in['bk_email']))) as $e1) if (!filter_var($e1, FILTER_VALIDATE_EMAIL)) $err[] = "อีเมลแจ้งเตือนสำรองข้อมูลไม่ถูกต้อง: $e1";
        if ($in['bk_pass'] !== '' && mb_strlen($in['bk_pass']) < 10) $err[] = 'รหัสผ่านเข้ารหัสไฟล์สำรองต้องยาวอย่างน้อย 10 ตัวอักษร';
        if ($in['bk_dir'] !== '' && !str_starts_with($in['bk_dir'], '/') && !preg_match('#^[A-Za-z]:[\\/]#', $in['bk_dir'])) $err[] = 'โฟลเดอร์สำรองข้อมูลต้องเป็นพาธเต็ม (เช่น /home/USER/admission_backups) หรือเว้นว่าง';
        if ($err) { if ($in['bk_pass'] !== '' && mb_strlen($in['bk_pass']) < 10) $S['site']['bk_pass'] = ''; /* ไม่เก็บรหัสที่ไม่ผ่านเกณฑ์ไว้ใน session */ notice('error', implode(' · ', $err)); go(3); }
        go(4);
    }
    $sel = fn($k, $v) => $s[$k] === $v ? 'selected' : '';
    $inp = 'w-full rounded-lg border-[1.5px] border-[#D3BCC9] px-3 py-2.5 min-h-[44px]';
    $body = '<h2 class="text-xl font-bold text-maroon">ตั้งค่าเว็บไซต์ ช่วงรับสมัคร และอีเมล</h2>
    <form method="post" class="mt-4 space-y-6"><input type="hidden" name="_csrf" value="' . csrf() . '">
      <section class="grid sm:grid-cols-2 gap-4"><h3 class="sm:col-span-2 font-bold">เว็บไซต์และการติดต่อ</h3>'
        . '<div class="sm:col-span-2">' . field('ที่อยู่เว็บของระบบ (URL)', 'base_url', $s['base_url'], 'url', 'ใช้ในลิงก์ที่ส่งทางอีเมล — ตรวจให้ตรง เช่น https://phrae.mcu.ac.th/admission') . '</div>'
        . '<div class="sm:col-span-2">' . field('ชื่อหน่วยงาน (ท้ายอีเมล/ใบสมัคร)', 'office', $s['office']) . '</div><div class="sm:col-span-2">' . field('ที่อยู่หน่วยงาน (ท้ายอีเมล/ส่วนท้ายเว็บ)', 'address', $s['address'] ?? '', 'text', '', false) . '</div>'
        . '<div class="sm:col-span-2">' . field('Office name (English) — shown on the English site and e-mails', 'office_en', $s['office_en'] ?? '', 'text', '', false) . '</div><div class="sm:col-span-2">' . field('Address (English)', 'address_en', $s['address_en'] ?? '', 'text', '', false) . '</div>'
        . '<div class="sm:col-span-2">' . field('ผู้รับผิดชอบการรับสมัคร (ชื่อ-ตำแหน่ง) — แสดงท้ายเว็บและท้ายอีเมล (เว้นว่างได้)', 'person', $s['person'] ?? '', 'text', '', false) . '</div><div class="sm:col-span-2">' . field('Officer in charge (English)', 'person_en', $s['person_en'] ?? '', 'text', '', false) . '</div>'
        . field('โทรศัพท์ผู้รับผิดชอบ (ว่าง = ใช้เบอร์หน่วยงาน)', 'person_phone', $s['person_phone'] ?? '', 'text', '', false) . field('อีเมลผู้รับผิดชอบ (ว่าง = ใช้อีเมลหน่วยงาน)', 'person_email', $s['person_email'] ?? '', 'email', '', false)
        . field('โทรศัพท์ติดต่อ', 'phone', $s['phone'], 'text', '', false) . field('อีเมลติดต่อ', 'email', $s['email'], 'email', '', false)
        . field('เปิดรับสมัคร', 'open', $s['open'], 'date') . field('ปิดรับสมัคร', 'close', $s['close'], 'date') . '</section>
      <section class="grid sm:grid-cols-2 gap-4"><h3 class="sm:col-span-2 font-bold">การชำระเงิน <span class="font-normal text-sm text-muted">(ใส่ 0 = ไม่เก็บ — แก้ภายหลังได้ใน config/config.php)</span></h3>'
        . field('ค่าสมัครสอบ (บาท)', 'app_fee', $s['app_fee'], 'text', 'ถ้าเก็บ ผู้สมัครต้องชำระก่อนจึงจะถูกจัดรอบสอบ') . field('ค่าธรรมเนียมแรกเข้า (บาท)', 'enroll_fee', $s['enroll_fee'], 'text', 'ชำระตอนรายงานตัว')
        . field('ธนาคาร', 'bank_name', $s['bank_name'], 'text', 'เช่น ธนาคารกรุงไทย', false) . field('เลขที่บัญชี', 'account_no', $s['account_no'], 'text', '', false)
        . '<div class="sm:col-span-2">' . field('ชื่อบัญชี', 'account_name', $s['account_name'], 'text', '', false) . '</div>'
        . field('พร้อมเพย์ (แสดง QR)', 'promptpay', $s['promptpay'], 'text', 'เบอร์โทร 10 หลัก หรือเลขนิติบุคคล 13 หลัก — เว้นว่างเพื่อไม่แสดง QR', false) . field('ข้อความเพิ่มเติมหน้าชำระเงิน', 'pay_note', $s['pay_note'], 'text', '', false) . '</section>
      <section class="grid sm:grid-cols-2 gap-4"><h3 class="sm:col-span-2 font-bold">สำรองข้อมูลอัตโนมัติ <span class="font-normal text-sm text-muted">(ตั้งเวลา cron ภายหลังตามคำแนะนำหลังติดตั้ง)</span></h3>'
        . '<div class="sm:col-span-2">' . field('โฟลเดอร์เก็บชุดสำรอง (พาธเต็ม — แนะนำให้อยู่นอก public_html)', 'bk_dir', $s['bk_dir'], 'text', 'เว้นว่าง = storage/backups ในโฟลเดอร์ระบบ (มีไฟล์กันเข้าถึงทางเว็บ) เช่น /home/USER/admission_backups', false) . '</div>'
        . field('รหัสผ่านเข้ารหัสไฟล์สำรอง (ถ้ามี)', 'bk_pass', '', 'password', $s['bk_pass'] !== '' ? 'เว้นว่างเพื่อใช้ค่าเดิม' : 'อย่างน้อย 10 ตัว — เว้นว่าง = ไม่เข้ารหัส · สำรองรหัสนี้ไว้ ถ้าหายกู้ข้อมูลไม่ได้', false)
        . field('อีเมลแจ้งเตือนเมื่อสำรองล้มเหลว', 'bk_email', $s['bk_email'], 'text', 'คั่นหลายอีเมลด้วย ,', false) . '</section>
      <section class="grid sm:grid-cols-2 gap-4"><h3 class="sm:col-span-2 font-bold">การส่งอีเมล</h3>
        <div class="sm:col-span-2"><label class="font-semibold" for="driver">วิธีส่ง</label><select class="' . $inp . '" id="driver" name="driver">
          <option value="smtp" ' . $sel('driver', 'smtp') . '>SMTP (แนะนำ)</option><option value="mail" ' . $sel('driver', 'mail') . '>ฟังก์ชัน mail() ของเซิร์ฟเวอร์</option><option value="log" ' . $sel('driver', 'log') . '>ไม่ส่งจริง (บันทึกลงไฟล์ — ใช้ทดสอบเท่านั้น)</option></select></div>'
        . field('SMTP โฮสต์', 'host', $s['host'], 'text', 'เช่น smtp.gmail.com / mail.mcu.ac.th', false) . field('พอร์ต', 'port', $s['port'], 'text', '587 (TLS) · 465 (SSL)', false)
        . '<div><label class="font-semibold" for="enc">การเข้ารหัส</label><select class="' . $inp . '" id="enc" name="enc"><option value="tls" ' . $sel('enc', 'tls') . '>TLS / STARTTLS (587)</option><option value="ssl" ' . $sel('enc', 'ssl') . '>SSL (465)</option><option value="none" ' . $sel('enc', 'none') . '>ไม่เข้ารหัส</option></select></div>'
        . field('ผู้ใช้ SMTP', 'user', $s['user'], 'text', '', false) . field('รหัสผ่าน SMTP', 'pass', '', 'password', $s['pass'] !== '' ? 'เว้นว่างเพื่อใช้ค่าเดิม' : 'Gmail ใช้ “รหัสผ่านแอป (App Password)”', false)
        . field('อีเมลผู้ส่ง (From)', 'from_email', $s['from_email'], 'email', 'ควรเป็นอีเมลโดเมนเดียวกับ SMTP', false) . field('ชื่อผู้ส่ง', 'from_name', $s['from_name'], 'text', '', false) . '</section>
      <section class="rounded-xl bg-cream border border-line p-4"><h3 class="font-bold mb-2">ทดสอบส่งอีเมล</h3>
        <div class="flex flex-wrap gap-2 items-end"><div class="flex-1 min-w-[220px]">' . field('ส่งอีเมลทดสอบไปที่', 'test_to', '', 'email', '', false) . '</div>
        <button name="act" value="testmail" formnovalidate class="' . BTN2 . '">' . icon('mail') . ' ส่งอีเมลทดสอบ</button></div>
        <p class="text-sm text-muted mt-2">ระบบจะบันทึกค่าที่กรอกไว้ แล้วส่งอีเมลทดสอบด้วยเทมเพลตจริง (ยังไม่ติดตั้งจนกว่าจะถึงขั้นตอนสุดท้าย)</p></section>
      <div class="flex gap-3"><a class="' . BTN2 . '" href="install.php?step=2">' . icon('arrow-left') . ' ย้อนกลับ</a><button name="act" value="next" class="' . BTN . '">ถัดไป: ผู้ดูแลระบบ ' . icon('arrow-right') . '</button></div></form>';
    page('เว็บและอีเมล', $body, 3);
    exit;
}

// ================= ขั้นตอนที่ 4: ผู้ดูแลระบบ =================
if (!$S['site']) go(3);
if ($step === 4) {
    $a = $S['admin'] + ['username' => 'admin', 'name' => ''];
    if (is_post()) {
        if (!csrf_ok()) { notice('error', 'หน้าหมดอายุ ลองใหม่'); go(4); }
        $u = trim((string)($_POST['username'] ?? '')); $n = trim((string)($_POST['name'] ?? '')); $p = (string)($_POST['password'] ?? '');
        $S['admin'] = ['username' => $u, 'name' => $n];
        $err = null;
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,40}$/', $u)) $err = 'ชื่อผู้ใช้ใช้ได้เฉพาะ a-z 0-9 _ . - (3–40 ตัว)';
        elseif (mb_strlen($n) < 2) $err = 'กรอกชื่อที่แสดง';
        elseif (mb_strlen($p) < 10 || !preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) $err = 'รหัสผ่านผู้ดูแลต้องยาวอย่างน้อย 10 ตัว และมีทั้งตัวอักษรและตัวเลข';
        elseif ($p !== (string)($_POST['password2'] ?? '')) $err = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
        if ($err) { notice('error', $err); go(4); }
        $S['admin']['hash'] = password_hash($p, PASSWORD_DEFAULT);
        go(5);
    }
    $body = '<h2 class="text-xl font-bold text-maroon">สร้างบัญชีผู้ดูแลระบบ</h2><p class="text-muted mt-1">ใช้เข้าหลังบ้านที่ <code>/admin/</code> เพื่อตรวจใบสมัครและเปลี่ยนสถานะ</p>
      <form method="post" class="mt-5 grid sm:grid-cols-2 gap-4"><input type="hidden" name="_csrf" value="' . csrf() . '">'
        . field('ชื่อผู้ใช้', 'username', $a['username']) . field('ชื่อที่แสดง', 'name', $a['name'])
        . field('รหัสผ่าน', 'password', '', 'password', 'อย่างน้อย 10 ตัว มีตัวอักษรและตัวเลข') . field('ยืนยันรหัสผ่าน', 'password2', '', 'password')
        . '<div class="sm:col-span-2 flex gap-3"><a class="' . BTN2 . '" href="install.php?step=3">' . icon('arrow-left') . ' ย้อนกลับ</a><button class="' . BTN . '">ถัดไป: ตรวจสอบและติดตั้ง ' . icon('arrow-right') . '</button></div></form>';
    page('ผู้ดูแลระบบ', $body, 4);
    exit;
}

// ================= ขั้นตอนที่ 5: ติดตั้ง =================
if (empty($S['admin']['hash'])) go(4);
$d = $S['db']; $s = $S['site']; $a = $S['admin'];

if ($step === 5 && is_post()) {
    if (!csrf_ok()) { notice('error', 'หน้าหมดอายุ ลองใหม่'); go(5); }
    $log = [];
    try {
        $pdo = db_connect($d);
        // 1) สร้างตาราง
        $sql = (string)file_get_contents(APP_ROOT . '/database/schema.sql');
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $n = 0;
        foreach (preg_split('/;\s*[\r\n]+/', $sql) as $stmt) {
            if (trim($stmt) === '') continue;
            $pdo->exec(sql_prefix($stmt, $d['prefix'] ?? '')); $n++;
        }
        $log[] = "สร้าง/ตรวจสอบตารางฐานข้อมูลแล้ว ($n คำสั่ง)";
        // 2) ผู้ดูแล
        $px = $d['prefix'] ?? ''; $ex = $pdo->prepare(sql_prefix('SELECT id FROM admin_users WHERE username=?', $px)); $ex->execute([$a['username']]);
        if ($ex->fetch()) {
            $pdo->prepare(sql_prefix('UPDATE admin_users SET name=?, password_hash=?, failed_logins=0, locked_until=NULL WHERE username=?', $px))->execute([$a['name'], $a['hash'], $a['username']]);
            $log[] = 'อัปเดตรหัสผ่านผู้ดูแล ' . $a['username'];
        } else {
            $pdo->prepare(sql_prefix('INSERT INTO admin_users (username,name,password_hash,created_at) VALUES (?,?,?,NOW())', $px))->execute([$a['username'], $a['name'], $a['hash']]);
            $log[] = 'สร้างบัญชีผู้ดูแล ' . $a['username'];
        }
        // 3) คีย์เข้ารหัส + config
        $cfgArr = [
            'app_name' => 'ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่', 'base_url' => $s['base_url'], 'timezone' => 'Asia/Bangkok', 'debug' => false,
            'db' => ['host' => $d['host'], 'port' => (int)$d['port'], 'name' => $d['name'], 'user' => $d['user'], 'pass' => $d['pass'], 'charset' => 'utf8mb4', 'prefix' => (string)($d['prefix'] ?? '')],
            'app_key' => bin2hex(random_bytes(32)),
            'cycle' => ['year_be' => (int)date('Y', strtotime($s['close'])) + 543, 'code' => substr((string)((int)date('Y', strtotime($s['close'])) + 543), -2),
                        'open' => date('Y-m-d 00:00:00', strtotime($s['open'])), 'close' => date('Y-m-d 23:59:59', strtotime($s['close']))],
            'upload' => ['max_mb' => 5],
            'backup' => ['enabled' => true, 'dir' => $s['bk_dir'] !== '' ? $s['bk_dir'] : 'storage/backups', 'include_files' => true, 'keep_last' => 7, 'keep_weekly' => 4, 'keep_monthly' => 6,
                         'passphrase' => $s['bk_pass'], 'cron_token' => bin2hex(random_bytes(24)), 'notify_email' => $s['bk_email'] !== '' ? $s['bk_email'] : $s['email'], 'warn_hours' => 48,
                         'auto_on_admin_visit' => false, 'copy_dir' => '', 'copy_keep' => 14,
                         'ftp' => ['enabled' => false, 'host' => '', 'port' => 21, 'user' => '', 'pass' => '', 'path' => '/admission_backups', 'ssl' => true, 'passive' => true, 'keep' => 14]],
            'payment' => ['application_fee' => (float)$s['app_fee'], 'enrollment_fee' => (float)$s['enroll_fee'], 'bank_name' => $s['bank_name'], 'account_name' => $s['account_name'],
                          'account_no' => $s['account_no'], 'promptpay_id' => $s['promptpay'], 'note' => $s['pay_note']],
            'mail' => ['driver' => $s['driver'], 'host' => $s['host'], 'port' => (int)$s['port'], 'encryption' => $s['enc'], 'username' => $s['user'], 'password' => $s['pass'],
                       'from_email' => $s['from_email'], 'from_name' => $s['from_name'], 'reply_to' => $s['from_email']],
            'contact' => ['phone' => $s['phone'], 'email' => $s['email'], 'office' => $s['office'], 'office_en' => $s['office_en'] ?? '', 'address_en' => $s['address_en'] ?? '', 'person' => $s['person'] ?? '', 'person_en' => $s['person_en'] ?? '', 'person_phone' => $s['person_phone'] ?? '', 'person_email' => $s['person_email'] ?? '', 'address' => $s['address'] ?? ''],
        ];
        $php = "<?php\n// สร้างโดยตัวช่วยติดตั้งเมื่อ " . date('Y-m-d H:i') . "\n// *** สำรองค่า app_key ไว้ที่ปลอดภัย: หากทำหายจะถอดรหัสเลขบัตรประชาชนเดิมไม่ได้ ***\nreturn " . var_export($cfgArr, true) . ";\n";
        $written = @file_put_contents($CONFIG_FILE, $php, LOCK_EX) !== false;
        if ($written) { @chmod($CONFIG_FILE, 0640); $log[] = 'เขียนไฟล์ config/config.php แล้ว'; }
        else { $_SESSION['inst_manual_config'] = $php; $log[] = 'เขียน config/config.php ไม่ได้ — ดูวิธีทำด้วยตนเองด้านล่าง'; }
        // 4) โฟลเดอร์ และล็อก
        @mkdir(APP_ROOT . '/storage/uploads', 0750, true);
        file_put_contents($LOCK_FILE, date('c') . "\n", LOCK_EX);
        @unlink($CODE_FILE);
        $log[] = 'สร้าง storage/install.lock แล้ว (ป้องกันการติดตั้งซ้ำ)';
        $_SESSION['inst_done'] = ['log' => $log, 'written' => $written, 'url' => $s['base_url'], 'user' => $a['username'], 'cron' => APP_ROOT . '/bin/backup.php', 'cron_url' => $s['base_url'] . '/backup_cron.php?token=' . $cfgArr['backup']['cron_token']];
        $S = ['auth' => false, 'db' => [], 'site' => [], 'admin' => []];
        header('Location: install.php?done=1'); exit;
    } catch (Throwable $e) {
        notice('error', 'ติดตั้งไม่สำเร็จ: ' . mb_substr($e->getMessage(), 0, 200));
        go(5);
    }
}

if ($step === 5) {
    $body = '<h2 class="text-xl font-bold text-maroon">ตรวจสอบก่อนติดตั้ง</h2>
    <dl class="mt-4 grid grid-cols-[auto,1fr] gap-x-5 gap-y-2">
      <dt class="text-muted">ฐานข้อมูล</dt><dd class="font-semibold">' . ie($d['name']) . ' @ ' . ie($d['host']) . ':' . ie($d['port']) . ' (ผู้ใช้ ' . ie($d['user']) . (($d['prefix'] ?? '') !== '' ? ' · คำนำหน้าตาราง ' . ie($d['prefix']) : '') . ')' . (!empty($S['db_has_tables']) ? ' <span class="text-[#9A6200]">— มีตารางเดิม จะไม่ลบข้อมูล</span>' : '') . '</dd>
      <dt class="text-muted">ที่อยู่เว็บ</dt><dd class="font-semibold">' . ie($s['base_url']) . '</dd>
      <dt class="text-muted">ช่วงรับสมัคร</dt><dd class="font-semibold">' . ie($s['open']) . ' ถึง ' . ie($s['close']) . '</dd>
      <dt class="text-muted">การชำระเงิน</dt><dd class="font-semibold">' . ((float)$s['app_fee'] > 0 || (float)$s['enroll_fee'] > 0 ? 'ค่าสมัคร ' . ie($s['app_fee']) . ' บาท · ค่าแรกเข้า ' . ie($s['enroll_fee']) . ' บาท' : 'ไม่เก็บค่าใช้จ่าย') . '</dd>
      <dt class="text-muted">การส่งอีเมล</dt><dd class="font-semibold">' . ie(['smtp' => 'SMTP ' . $s['host'] . ':' . $s['port'], 'mail' => 'mail()', 'log' => 'ไม่ส่งจริง (ทดสอบ)'][$s['driver']]) . '</dd>
      <dt class="text-muted">ผู้ดูแลระบบ</dt><dd class="font-semibold">' . ie($a['username']) . ' (' . ie($a['name']) . ')</dd></dl>
    <form method="post" class="mt-6 flex gap-3"><input type="hidden" name="_csrf" value="' . csrf() . '">
      <a class="' . BTN2 . '" href="install.php?step=4">' . icon('arrow-left') . ' ย้อนกลับ</a><button class="' . BTN . '" onclick="this.disabled=true;this.form.submit();this.textContent=\'กำลังติดตั้ง…\'">' . icon('zap') . ' เริ่มติดตั้ง</button></form>';
    page('ติดตั้ง', $body, 5);
    exit;
}
go(0);

<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$cfgFile = APP_ROOT . '/config/config.php';
// ชุดทดสอบอัตโนมัติ: ใช้ config อื่นได้เฉพาะไฟล์ที่อยู่ใต้โฟลเดอร์ tests/ เท่านั้น (กันถูกใช้ผิดวัตถุประสงค์)
if (($ov = getenv('ADMISSION_CONFIG')) && ($rp = realpath($ov)) && ($tdir = realpath(APP_ROOT . '/tests')) && str_starts_with($rp, $tdir . DIRECTORY_SEPARATOR)) $cfgFile = $rp;
if (!is_file($cfgFile)) {
    http_response_code(500);
    exit('ยังไม่ได้ตั้งค่าระบบ: คัดลอก config/config.sample.php เป็น config/config.php แล้วแก้ค่า');
}
$GLOBALS['CFG'] = require $cfgFile;
date_default_timezone_set(cfg('timezone', 'Asia/Bangkok'));

error_reporting(E_ALL);
ini_set('display_errors', cfg('debug', false) ? '1' : '0');
ini_set('log_errors', '1');

/** ค่าการชำระเงินที่ผู้ดูแลแก้ในหลังบ้าน (ตาราง settings, คีย์ payment) — ทับค่าใน config.php; ไม่มี/ตารางยังไม่สร้าง = ใช้ค่าใน config */
function cfg_payment_override(): array
{
    static $o = null;
    if ($o === null) {
        $o = [];
        try { $r = row('SELECT v FROM settings WHERE k=?', ['payment']); $d = $r ? json_decode((string)$r['v'], true) : null; if (is_array($d)) $o = $d; } catch (Throwable $e) { }
    }
    return $o;
}
function cfg(string $path, $default = null)
{
    if (str_starts_with($path, 'payment.') && function_exists('row')) { $o = cfg_payment_override(); $k = substr($path, 8); if (array_key_exists($k, $o)) return $o[$k]; }
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

// ---------- session ----------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string)cfg('base_url'), 'https://');
session_name('mcupr_adm');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require __DIR__ . '/db.php';
require __DIR__ . '/i18n.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/form_widgets.php';
require __DIR__ . '/fees.php';
require __DIR__ . '/options.php';
require __DIR__ . '/promo.php';
require __DIR__ . '/version.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/mail_templates.php';
require __DIR__ . '/migrate.php';
require __DIR__ . '/notify.php';
require __DIR__ . '/backup.php';
lang_init();   // ?lang=th|en

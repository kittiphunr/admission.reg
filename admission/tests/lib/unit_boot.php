<?php
// โหลดไลบรารีของระบบเข้ากระบวนการทดสอบ (ใช้กับ unit test ที่ไม่ต้องผ่าน HTTP)
if (!defined('UNIT_BOOTED')) {
    define('UNIT_BOOTED', true);
    $GLOBALS['CFG'] = (require getenv('ADMISSION_CONFIG'));
    date_default_timezone_set($GLOBALS['CFG']['timezone'] ?? 'Asia/Bangkok');
    function cfg(string $path, $default = null)
    {
        $v = $GLOBALS['CFG'];
        foreach (explode('.', $path) as $k) { if (!is_array($v) || !array_key_exists($k, $v)) return $default; $v = $v[$k]; }
        return $v;
    }
    foreach (['db', 'i18n', 'helpers', 'form_widgets', 'fees', 'options', 'promo', 'version', 'auth', 'mailer', 'mail_templates', 'migrate', 'notify', 'backup'] as $f) require_once APP_ROOT . "/app/$f.php";
}

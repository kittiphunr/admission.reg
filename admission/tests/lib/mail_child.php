<?php
// กระบวนการลูกสำหรับทดสอบการส่งอีเมล: php mail_child.php '<json>' → พิมพ์ผลเป็น JSON
// json = {"mail": {...ทับ cfg('mail')}, "base_url": "...", "storage": "/tmp/..", "mode": "send"|"probe"}
define('APP_ROOT', dirname(__DIR__, 2));
require __DIR__ . '/unit_boot.php';
$o = json_decode((string)($argv[1] ?? '{}'), true) ?: [];
$GLOBALS['CFG']['mail'] = ($o['mail'] ?? []) + ['from_name' => 'ระบบทดสอบ'];
if (isset($o['base_url'])) $GLOBALS['CFG']['base_url'] = $o['base_url'];
if (isset($o['storage'])) $GLOBALS['CFG']['storage'] = ['dir' => $o['storage']];
$out = [];
if (($o['mode'] ?? 'send') === 'probe') {
    try { smtp_send($GLOBALS['CFG']['mail'], 'probe@invalid.example', '', true); $out = ['ok' => true, 'err' => '']; }
    catch (Throwable $e) { $out = ['ok' => false, 'err' => $e->getMessage()]; }
} else {
    $ok = send_mail($o['to'] ?? 'someone@gmail.com', 'ผู้รับ', 'ทดสอบ', '<b>สวัสดี</b>', 'สวัสดี');
    $out = ['ok' => $ok, 'err' => (string)($GLOBALS['MAIL_LAST_ERROR'] ?? '')];
}
$out['trace'] = mail_trace();
echo json_encode($out, JSON_UNESCAPED_UNICODE);

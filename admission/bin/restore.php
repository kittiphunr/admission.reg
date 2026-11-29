<?php
/**
 * กู้คืนจากชุดสำรอง (ใช้เมื่อฉุกเฉินเท่านั้น — จะ "เขียนทับ" ข้อมูลปัจจุบัน)
 *   php bin/restore.php <รหัสชุด> --yes                 กู้ทั้งฐานข้อมูลและไฟล์แนบ
 *   php bin/restore.php <รหัสชุด> --db --yes            กู้เฉพาะฐานข้อมูล
 *   php bin/restore.php <รหัสชุด> --files --yes         กู้เฉพาะไฟล์แนบ
 *   เพิ่ม --into-db=ชื่อฐาน   กู้ลงฐานข้อมูลอื่น (ทดสอบ/ตรวจสอบก่อนใช้จริง)
 *   เพิ่ม --files-to=โฟลเดอร์ กู้ไฟล์แนบไปโฟลเดอร์อื่นแทน storage/
 *   เพิ่ม --passphrase=รหัส   ถ้าชุดสำรองเข้ารหัสและไม่ได้ตั้ง backup.passphrase ไว้ใน config
 *   <รหัสชุด> เป็นรหัสในโฟลเดอร์ (เช่น 20271201_020000) หรือพาธเต็มของโฟลเดอร์ชุดสำรองที่คัดลอกมา
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

$opts = []; $pos = [];
foreach (array_slice($argv, 1) as $a) { if (str_starts_with($a, '--')) { $kv = explode('=', substr($a, 2), 2); $opts[$kv[0]] = $kv[1] ?? true; } else $pos[] = $a; }
$ref = $pos[0] ?? null;
if (!$ref) { fwrite(STDERR, "ระบุรหัสชุดสำรอง — ดูวิธีใช้ที่หัวไฟล์\n"); exit(2); }
$dir = bk_valid_id($ref) ? bk_dir() . '/' . $ref : rtrim($ref, '/\\');
if (!is_file("$dir/manifest.json")) { fwrite(STDERR, "ไม่พบ manifest.json ใน $dir\n"); exit(1); }
$mf = json_decode(file_get_contents("$dir/manifest.json"), true);
$pass = (string)($opts['passphrase'] ?? bk_passphrase());
$doDb = isset($opts['db']) || !isset($opts['files']); $doFiles = isset($opts['files']) || !isset($opts['db']);
$into = isset($opts['into-db']) && $opts['into-db'] !== true ? (string)$opts['into-db'] : null;

echo "ชุดสำรอง: {$mf['id']} (สร้าง {$mf['created_at']}) — " . array_sum($mf['tables']) . " แถว, {$mf['files']['count']} ไฟล์" . ($mf['encrypted'] ? ' [เข้ารหัส]' : '') . "\n";
echo 'จะกู้: ' . ($doDb ? 'ฐานข้อมูล→' . ($into ?? cfg('db.name')) . ' ' : '') . ($doFiles && $mf['files']['included'] ? 'ไฟล์แนบ→' . ($opts['files-to'] ?? (APP_ROOT . '/storage')) : '') . "\n";
if (empty($opts['yes'])) { fwrite(STDERR, "\n⚠ การกู้คืนจะเขียนทับข้อมูลปัจจุบัน — ใส่ --yes เพื่อยืนยัน (แนะนำให้สำรองข้อมูลปัจจุบันก่อน: php bin/backup.php)\n"); exit(2); }

// ตรวจชุดสำรองก่อนเสมอ
if (bk_valid_id($ref)) { [$ok, $msgs] = bk_verify($ref, $pass !== '' ? $pass : null); }
else {   // ชุดอยู่นอกโฟลเดอร์สำรอง: ตรวจ sha256 เอง
    $ok = true; $msgs = [];
    foreach ($mf['artifacts'] as $n => $a) { $good = is_file("$dir/$n") && hash_file('sha256', "$dir/$n") === $a['sha256']; $ok = $ok && $good; $msgs[] = ($good ? 'sha256 ตรง ' : 'sha256 ไม่ตรง ') . $n; }
}
foreach ($msgs as $m) echo "  $m\n";
if (!$ok) { fwrite(STDERR, "ชุดสำรองไม่ผ่านการตรวจสอบ — ยกเลิกการกู้คืน\n"); exit(1); }

$tmp = [];
$plain = function (string $name) use ($dir, $mf, $pass, &$tmp): string {
    if (!$mf['encrypted']) return "$dir/$name";
    if ($pass === '') throw new RuntimeException('ชุดสำรองเข้ารหัส — ต้องระบุ --passphrase หรือตั้ง backup.passphrase');
    $t = sys_get_temp_dir() . '/bkrestore_' . bin2hex(random_bytes(6)) . '_' . $name; $tmp[] = $t;
    bk_decrypt_file("$dir/$name.enc", $t, $pass);
    return $t;
};
try {
    if ($doDb) {
        $n = bk_restore_sql($plain('db.sql' . (function_exists('gzopen') && isset($mf['artifacts']['db.sql.gz']) || isset($mf['artifacts']['db.sql.gz.enc']) ? '.gz' : '')), $into);
        echo "กู้ฐานข้อมูลแล้ว ($n คำสั่ง SQL)\n";
    }
    if ($doFiles && $mf['files']['included']) {
        $name = 'files.tar' . (isset($mf['artifacts']['files.tar.gz']) || isset($mf['artifacts']['files.tar.gz.enc']) ? '.gz' : '');
        $n = bk_restore_files($plain($name), (string)($opts['files-to'] ?? APP_ROOT . '/storage'));
        echo "กู้ไฟล์แนบแล้ว ($n ไฟล์)\n";
    }
    echo "เสร็จสิ้น\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'กู้คืนไม่สำเร็จ: ' . $e->getMessage() . "\n"); foreach ($tmp as $t) @unlink($t); exit(1);
}
foreach ($tmp as $t) @unlink($t);

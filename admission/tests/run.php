<?php
/**
 * ชุดทดสอบอัตโนมัติของระบบรับสมัครนิสิต — รันทั้งระบบจริง (เซิร์ฟเวอร์ PHP ชั่วคราว + ฐานข้อมูลทดสอบ)
 *
 *   TEST_DB_USER=... TEST_DB_PASS=... TEST_DB_NAME=admission_test  php tests/run.php [ตัวเลือก]
 *
 * ตัวเลือก:  --filter=ข้อความ   รันเฉพาะรายการที่ชื่อมีข้อความนี้     --list      แสดงรายการทดสอบ
 *            --verbose          แสดงรายละเอียดเพิ่ม                     --keep      เก็บไฟล์ชั่วคราวไว้ดู (tests/.tmp)
 *            --junit=ไฟล์.xml    ส่งผลเป็น JUnit XML (สำหรับ CI)          --browser   รันชุดทดสอบเบราว์เซอร์ (ต้องมี node + playwright)
 *
 * ตัวแปรสภาพแวดล้อม: TEST_DB_HOST (127.0.0.1) TEST_DB_PORT (3306) TEST_DB_NAME (ต้องมีคำว่า test) TEST_DB_USER TEST_DB_PASS
 *                    TEST_DB_ROOT_USER / TEST_DB_ROOT_PASS (ไม่บังคับ: ใช้สร้างฐานข้อมูลชั่วคราวสำหรับทดสอบกู้คืน/ตัวติดตั้ง)
 * ⚠ ชุดทดสอบจะ "ลบข้อมูลทุกตาราง" ในฐานข้อมูลทดสอบ — ปฏิเสธการรันถ้าชื่อฐานข้อมูลไม่มีคำว่า test
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
error_reporting(E_ALL);
ini_set('display_errors', '1');

$ROOT = dirname(__DIR__);
define('APP_ROOT', $ROOT);
require_once $ROOT . '/app/db.php';   // sql_prefix()
require __DIR__ . '/lib/PrefixedPDO.php';
require __DIR__ . '/lib/Http.php';
require __DIR__ . '/lib/Suite.php';
require __DIR__ . '/lib/FakeSmtp.php';

// ---------- อ่านตัวเลือก ----------
$opt = [];
foreach (array_slice($argv, 1) as $a) { if (str_starts_with($a, '--')) { $kv = explode('=', substr($a, 2), 2); $opt[$kv[0]] = $kv[1] ?? true; } }
if (isset($opt['help'])) { echo substr(file_get_contents(__FILE__), 0, strpos(file_get_contents(__FILE__), 'declare(strict_types')); exit(0); }

$db = ['host' => getenv('TEST_DB_HOST') ?: '127.0.0.1', 'port' => getenv('TEST_DB_PORT') ?: '3306', 'name' => getenv('TEST_DB_NAME') ?: 'admission_test', 'user' => getenv('TEST_DB_USER') ?: '', 'pass' => getenv('TEST_DB_PASS') ?: ''] + ['prefix' => (string)(getenv('TEST_DB_PREFIX') ?: '')];
if ($db['user'] === '') { fwrite(STDERR, "ต้องกำหนด TEST_DB_USER / TEST_DB_PASS (และ TEST_DB_NAME) — ดู php tests/run.php --help\n"); exit(2); }
if (!preg_match('/test/i', $db['name'])) { fwrite(STDERR, "ปฏิเสธ: ชื่อฐานข้อมูล “{$db['name']}” ไม่มีคำว่า test — ชุดทดสอบจะลบข้อมูลทุกตาราง จึงรันกับฐานข้อมูลจริงไม่ได้\n"); exit(2); }

// ---------- เตรียมฐานข้อมูลทดสอบ ----------
try {
    $pdo = new PrefixedPDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); $pdo->pfx = $db['prefix'];
} catch (Throwable $e) { fwrite(STDERR, 'เชื่อมต่อฐานข้อมูลทดสอบไม่ได้: ' . $e->getMessage() . "\n"); exit(2); }
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) $pdo->exec('DROP TABLE IF EXISTS `' . $t . '`');
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
$sql = preg_replace('/^\s*--.*$/m', '', (string)file_get_contents($ROOT . '/database/schema.sql'));
foreach (preg_split('/;\s*[\r\n]+/', $sql) as $stmt) if (trim($stmt) !== '') $pdo->exec($stmt);
$pdo->prepare('INSERT INTO admin_users (username,name,password_hash,created_at) VALUES (?,?,?,NOW())')->execute(['staff', 'เจ้าหน้าที่ทดสอบ', password_hash('Test1234pw', PASSWORD_DEFAULT)]);

// ---------- โฟลเดอร์ชั่วคราว + config ----------
$tmp = $ROOT . '/tests/.tmp/run-' . bin2hex(random_bytes(4));
foreach (['storage/uploads', 'backups'] as $d) mkdir("$tmp/$d", 0777, true);
$sock = stream_socket_server('tcp://127.0.0.1:0', $en, $es); $port = (int)explode(':', stream_socket_get_name($sock, false))[1]; fclose($sock);
$base = "http://127.0.0.1:$port";
$config = [
    'app_name' => 'ทดสอบ', 'base_url' => $base, 'timezone' => 'Asia/Bangkok', 'debug' => true,
    'db' => ['host' => $db['host'], 'port' => (int)$db['port'], 'name' => $db['name'], 'user' => $db['user'], 'pass' => $db['pass'], 'charset' => 'utf8mb4', 'prefix' => $db['prefix']],
    'app_key' => str_repeat('ab', 32),
    'storage' => ['dir' => "$tmp/storage"],
    'cycle' => ['year_be' => 2570, 'code' => '70', 'open' => '2020-01-01 00:00:00', 'close' => '2099-12-31 23:59:59'],
    'upload' => ['max_mb' => 5],
    'payment' => ['application_fee' => 200, 'enrollment_fee' => 150, 'bank_name' => 'ธนาคารทดสอบ', 'account_name' => 'มหาวิทยาลัยทดสอบ', 'account_no' => '123-4-56789-0', 'promptpay_id' => '0812345678', 'note' => 'ระบุเลขที่ใบสมัคร'],
    'backup' => ['enabled' => true, 'dir' => "$tmp/backups", 'include_files' => true, 'keep_last' => 3, 'keep_weekly' => 2, 'keep_monthly' => 2, 'passphrase' => '', 'cron_token' => 'testtoken-0123456789abcdef',
                 'notify_email' => 'ops@example.com', 'warn_hours' => 48, 'auto_on_admin_visit' => false, 'copy_dir' => '', 'copy_keep' => 14, 'ftp' => ['enabled' => false]],
    'mail' => ['driver' => 'log', 'host' => '', 'port' => 587, 'encryption' => 'tls', 'username' => '', 'password' => '', 'from_email' => 'admission@example.com', 'from_name' => 'งานรับสมัครนิสิต', 'reply_to' => 'admission@example.com'],
    'contact' => ['phone' => '054-000000', 'email' => 'admission@example.com', 'office' => 'งานรับสมัครนิสิต มหาวิทยาลัยทดสอบ'],
];
$env = new Env($ROOT, $tmp, $base, "$tmp/config.php", $db, $config);
$env->writeConfig();

// ---------- เริ่มเซิร์ฟเวอร์ ----------
$srv = proc_open([PHP_BINARY, '-d', 'opcache.enable=0', '-d', 'display_errors=1', '-S', "127.0.0.1:$port", '-t', $ROOT], [0 => ['file', '/dev/null', 'r'], 1 => ['file', "$tmp/server.log", 'w'], 2 => ['file', "$tmp/server.log", 'a']], $pipes, $ROOT,
    array_merge(getenv(), ['ADMISSION_CONFIG' => "$tmp/config.php"]));
$cleanup = function () use (&$srv, $tmp, $opt) {
    if (is_resource($srv)) { proc_terminate($srv); proc_close($srv); $srv = null; }
    if (empty($opt['keep']) && is_dir($tmp)) { $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST); foreach ($it as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); @rmdir($tmp); @rmdir(dirname($tmp)); }
    elseif (!empty($opt['keep'])) echo "\nเก็บไฟล์ชั่วคราวไว้ที่ $tmp\n";
};
register_shutdown_function($cleanup);
if (function_exists('pcntl_async_signals')) { pcntl_async_signals(true); foreach ([SIGINT, SIGTERM] as $sg) pcntl_signal($sg, function () use ($cleanup) { $cleanup(); exit(130); }); }
$ready = false;
for ($i = 0; $i < 60 && !$ready; $i++) { $r = @file_get_contents("$base/index.php"); $ready = $r !== false; if (!$ready) usleep(100000); }
if (!$ready) { fwrite(STDERR, "เริ่มเซิร์ฟเวอร์ทดสอบไม่สำเร็จ\n" . @file_get_contents("$tmp/server.log")); exit(2); }

if (isset($opt['browser'])) putenv('TEST_BROWSER=1');
// ---------- โหลดรายการทดสอบ ----------
$suite = new Suite($env);
foreach (glob(__DIR__ . '/cases/*.php') as $file) {
    $reg = require $file;
    $first = (string)fgets(fopen($file, 'r'), 4096); $src = file_get_contents($file);
    $suite->group = preg_match('/@group ([^\n]+?)\s*(\*\/)?\s*$/m', $src, $m) ? trim($m[1]) : basename($file, '.php');
    $reg($suite);
}
if (isset($opt['list'])) { foreach ($suite->tests as $t) echo $t['group'] . ' › ' . $t['name'] . "\n"; exit(0); }

echo "\033[1mชุดทดสอบระบบรับสมัครนิสิต\033[0m  (PHP " . PHP_VERSION . " · $base · DB {$db['name']})\n";
$suite->run(is_string($opt['filter'] ?? null) ? $opt['filter'] : null, isset($opt['verbose']));
if (!empty($opt['junit']) && is_string($opt['junit'])) $suite->junit($opt['junit']);
$code = $suite->summary();
exit($code);

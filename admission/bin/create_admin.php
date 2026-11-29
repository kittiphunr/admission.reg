<?php
// สร้าง/รีเซ็ตรหัสผ่านเจ้าหน้าที่ (รันจากบรรทัดคำสั่งเท่านั้น)
//   php bin/create_admin.php USERNAME "ชื่อที่แสดง"          (จะถามรหัสผ่าน)
//   php bin/create_admin.php USERNAME "ชื่อที่แสดง" รหัสผ่าน
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

[$self, $username, $name] = $argv + [null, null, null];
if (!$username || !$name) { fwrite(STDERR, "การใช้งาน: php bin/create_admin.php USERNAME \"ชื่อที่แสดง\" [รหัสผ่าน]\n"); exit(1); }
$pass = $argv[3] ?? null;
if ($pass === null) { echo 'รหัสผ่าน: '; $pass = trim((string)fgets(STDIN)); }
if ($m = password_ok($pass)) { fwrite(STDERR, $m . "\n"); exit(1); }

$hash = password_hash($pass, PASSWORD_DEFAULT);
if (row('SELECT id FROM admin_users WHERE username=?', [$username])) {
    q('UPDATE admin_users SET name=?, password_hash=?, failed_logins=0, locked_until=NULL WHERE username=?', [$name, $hash, $username]);
    echo "อัปเดตเจ้าหน้าที่ $username แล้ว\n";
} else {
    q('INSERT INTO admin_users (username, name, password_hash, created_at) VALUES (?,?,?,?)', [$username, $name, $hash, now()]);
    echo "สร้างเจ้าหน้าที่ $username แล้ว\n";
}

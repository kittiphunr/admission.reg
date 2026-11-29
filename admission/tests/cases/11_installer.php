<?php
/** @group 11. ตัวช่วยติดตั้ง (Installer): ติดตั้งระบบใหม่บนโฮสต์เปล่าตั้งแต่ต้นจนจบ */
return function (Suite $s) {
    $copy = function (string $src, string $dst, array $skip) use (&$copy): void {
        @mkdir($dst, 0777, true);
        foreach (scandir($src) as $f) {
            if ($f === '.' || $f === '..' || in_array($f, $skip, true)) continue;
            is_dir("$src/$f") ? $copy("$src/$f", "$dst/$f", []) : copy("$src/$f", "$dst/$f");
        }
    };

    $s->test('ติดตั้งใหม่ครบทุกขั้นตอน → ระบบใช้งานได้ + ล็อกไม่ให้ติดตั้งซ้ำ + ลบ install.php', function (T $t) use ($copy) {
        $aux = $t->auxPdo(); if (!$aux) $t->skip('ไม่มีฐานข้อมูลเสริม ' . $t->auxName() . ' สำหรับทดสอบติดตั้ง');
        $pfx = ($t->env->dbConf['prefix'] ?? '') ?: 'ams_'; $aux->pfx = $pfx;   // ตัวติดตั้งทดสอบด้วยคำนำหน้าตารางเสมอ
        $dir = $t->env->tmp . '/installer_site'; $t->rmtree($dir);
        $copy($t->env->root, $dir, ['tests', '.git']); @unlink("$dir/config/config.php"); $t->rmtree("$dir/storage"); mkdir("$dir/storage/uploads", 0777, true);
        $aux->exec('SET FOREIGN_KEY_CHECKS=0'); foreach ($aux->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tb) $aux->exec("DROP TABLE `$tb`"); $aux->exec('SET FOREIGN_KEY_CHECKS=1');
        $sock = stream_socket_server('tcp://127.0.0.1:0', $en, $es); $port = (int)explode(':', stream_socket_get_name($sock, false))[1]; fclose($sock); $base = "http://127.0.0.1:$port";
        $env = array_filter(getenv(), fn($k) => $k !== 'ADMISSION_CONFIG', ARRAY_FILTER_USE_KEY);
        $srv = proc_open([PHP_BINARY, '-d', 'opcache.enable=0', '-d', 'display_errors=1', '-S', "127.0.0.1:$port", '-t', $dir], [0 => ['file', '/dev/null', 'r'], 1 => ['file', "$dir/server.log", 'w'], 2 => ['file', "$dir/server.log", 'a']], $pipes, $dir, $env);
        try {
            for ($i = 0; $i < 50 && @file_get_contents("$base/index.php") === false; $i++) usleep(100000);
            $c = new Http($base); $c2 = $t->env->dbConf; $name = $t->auxName();
            $go = fn(string $path) => $c->get($path); $post = fn(string $path, array $d) => $c->post($path, ['_csrf' => $c->get($path)->csrf()] + $d);
            $t->redirect('ข้ามขั้นตอนโดยไม่ยืนยันสิทธิ์ไม่ได้', $go('/install.php?step=3'), 'step=0'); $t->redirect('ข้ามไปขั้นสุดท้ายไม่ได้', $go('/install.php?step=5'), 'step=0');
            $go('/install.php');   // เปิดขั้นที่ 0 → ระบบสร้างรหัสยืนยันลง storage
            $code = trim((string)file_get_contents("$dir/storage/install_code.txt")); $t->matches('มีรหัสยืนยัน 8 ตัวใน storage', '/^[0-9A-F]{8}$/', $code);
            $r = $post('/install.php', ['code' => 'WRONG000']); $t->redirect('รหัสผิด → กลับขั้น 0', $r, 'step=0'); $t->has('แจ้งรหัสไม่ถูกต้อง', $go('/install.php')->text(), 'รหัสไม่ถูกต้อง');
            $t->redirect('รหัสถูก (พิมพ์เล็กก็ได้) → ขั้น 1', $post('/install.php', ['code' => strtolower($code)]), 'step=1');
            $r = $go('/install.php?step=1'); $t->has('ตรวจความพร้อมโฮสต์', $r->text(), 'ตรวจความพร้อมของโฮสต์'); $t->has('โฮสต์พร้อมติดตั้ง', $r->text(), 'โฮสต์พร้อมติดตั้ง'); $t->has('ตรวจ zlib', $r->text(), 'zlib');
            $db = ['host' => $c2['host'], 'port' => (string)$c2['port'], 'name' => $name, 'user' => $c2['user'], 'pass' => $c2['pass'], 'prefix' => $pfx];
            $post('/install.php?step=2', ['pass' => 'wrong-password'] + $db); $t->has('รหัสผ่านฐานข้อมูลผิด → ข้อความไทย', $go('/install.php?step=2')->text(), 'ชื่อผู้ใช้หรือรหัสผ่านฐานข้อมูลไม่ถูกต้อง');
            $post('/install.php?step=2', ['name' => 'no_such_db_zz'] + $db); $t->has('ไม่พบฐานข้อมูล → ข้อความไทย', $go('/install.php?step=2')->text(), 'ไม่พบฐานข้อมูล');
            $post('/install.php?step=2', ['prefix' => 'bad-prefix;x'] + $db); $t->has('คำนำหน้าตารางผิดรูปแบบ → แจ้งเหตุผล', $go('/install.php?step=2')->text(), 'ข้อความนำหน้าตาราง');
            $post('/install.php?step=2', ['name' => 'bad name;drop'] + $db); $t->has('ชื่อฐานข้อมูลแปลก → ตรวจรูปแบบ', $go('/install.php?step=2')->text(), 'กรุณากรอกข้อมูลให้ถูกต้อง');
            $t->redirect('เชื่อมต่อสำเร็จ → ขั้น 3', $post('/install.php?step=2', $db), 'step=3');
            $site = ['base_url' => $base, 'office' => 'งานรับสมัครนิสิตทดสอบ', 'person' => 'นายผู้รับผิดชอบ ทดสอบ', 'person_en' => 'Mr. Responsible Test', 'person_phone' => '054-222222', 'person_email' => 'person@example.com', 'phone' => '054-111111', 'email' => 'office@example.com', 'open' => '2026-12-01', 'close' => '2027-03-31', 'driver' => 'log', 'host' => '', 'port' => '587', 'enc' => 'tls', 'user' => '', 'pass' => '', 'from_email' => 'admission@example.com', 'from_name' => 'ทดสอบ',
                     'app_fee' => '200', 'enroll_fee' => '150', 'bank_name' => 'ธนาคารทดสอบ', 'account_name' => 'มหาวิทยาลัย', 'account_no' => '123-4-56789-0', 'promptpay' => '0812345678', 'pay_note' => '', 'bk_dir' => '', 'bk_pass' => '', 'bk_email' => '', 'test_to' => '', 'act' => 'next'];
            $bad = ['base_url' => 'ไม่ใช่url', 'close' => '2020-01-01', 'app_fee' => 'abc', 'bank_name' => '', 'promptpay' => '12345', 'bk_dir' => 'relative/path', 'bk_pass' => 'short', 'bk_email' => 'bad'] + $site;
            $post('/install.php?step=3', $bad); $txt = $go('/install.php?step=3')->text();
            foreach (['ที่อยู่เว็บ (URL) ไม่ถูกต้อง', 'ช่วงวันรับสมัครไม่ถูกต้อง', 'ค่าสมัคร ต้องเป็นตัวเลข', 'รหัสพร้อมเพย์', 'ต้องเป็นพาธเต็ม', 'ต้องยาวอย่างน้อย 10', 'อีเมลแจ้งเตือนสำรองข้อมูลไม่ถูกต้อง'] as $m) $t->has("ตรวจ: $m", $txt, $m);
            $post('/install.php?step=3', ['act' => 'testmail', 'test_to' => 'not-an-email'] + $site); $t->has('อีเมลทดสอบต้องถูกรูปแบบ', $go('/install.php?step=3')->text(), 'กรอกอีเมลปลายทางสำหรับทดสอบ');
            $post('/install.php?step=3', ['act' => 'testmail', 'test_to' => 'me@example.com'] + $site); $t->has('ส่งอีเมลทดสอบสำเร็จ', $go('/install.php?step=3')->text(), 'ส่งอีเมลทดสอบไปที่ me@example.com'); $t->ok('อีเมลทดสอบถูกเขียนลงบันทึก', is_file("$dir/storage/mail.log") && str_contains((string)file_get_contents("$dir/storage/mail.log"), 'me@example.com'));
            $t->redirect('ตั้งค่าผ่าน → ขั้น 4 (รหัสสั้นที่เคยกรอกผิดไม่ค้างใน session)', $post('/install.php?step=3', $site), 'step=4');
            $adm = ['username' => 'admin', 'name' => 'ผู้ดูแลระบบ', 'password' => 'StrongPass2026', 'password2' => 'StrongPass2026'];
            $post('/install.php?step=4', ['password' => 'short', 'password2' => 'short'] + $adm); $t->has('รหัสผู้ดูแลต้องแข็งแรง', $go('/install.php?step=4')->text(), 'อย่างน้อย 10 ตัว');
            $post('/install.php?step=4', ['password2' => 'Different2026'] + $adm); $t->has('รหัสผ่านสองช่องไม่ตรง', $go('/install.php?step=4')->text(), 'ไม่ตรงกัน');
            $post('/install.php?step=4', ['username' => 'a b'] + $adm); $t->has('ชื่อผู้ใช้ต้องถูกรูปแบบ', $go('/install.php?step=4')->text(), 'ชื่อผู้ใช้ใช้ได้เฉพาะ');
            $t->redirect('ผู้ดูแลผ่าน → ขั้น 5', $post('/install.php?step=4', $adm), 'step=5');
            $r = $go('/install.php?step=5'); $t->has('สรุปก่อนติดตั้ง', $r->text(), 'ตรวจสอบก่อนติดตั้ง'); $t->has('สรุปการชำระเงิน', $r->text(), 'ค่าสมัคร 200');
            $t->ok('ยังไม่มี config/ตาราง ก่อนกดติดตั้ง', !is_file("$dir/config/config.php") && count($aux->query('SHOW TABLES')->fetchAll()) === 0);
            $t->redirect('ติดตั้ง → หน้าสรุป', $post('/install.php?step=5', []), 'done=1');
            $done = $go('/install.php?done=1'); $t->has('ติดตั้งเสร็จ', $done->text(), 'ติดตั้งระบบเสร็จเรียบร้อย'); $t->has('แสดงคำสั่ง cron ตั้งเวลาสำรอง', $done->text(), 'bin/backup.php --quiet'); $t->has('แสดง URL cron + โทเคน', $done->body, 'backup_cron.php?token='); $t->has('เตือนให้ลบ install.php', $done->text(), 'ลบไฟล์');
            // ผลลัพธ์บนดิสก์/ฐานข้อมูล
            $cfg = require "$dir/config/config.php"; $t->matches('app_key 64 หลัก hex', '/^[0-9a-f]{64}$/', $cfg['app_key']); $t->matches('cron_token 48 หลัก hex', '/^[0-9a-f]{48}$/', $cfg['backup']['cron_token']);
            $t->eq('ค่าธรรมเนียม', [200.0, 150.0], [$cfg['payment']['application_fee'], $cfg['payment']['enrollment_fee']]); $t->eq('ปี/รหัสรอบ', ['70', '2027-03-31 23:59:59'], [$cfg['cycle']['code'], $cfg['cycle']['close']]);
            $t->eq('ผู้รับผิดชอบการรับสมัครถูกบันทึกใน config', ['นายผู้รับผิดชอบ ทดสอบ', 'Mr. Responsible Test', '054-222222', 'person@example.com'], [$cfg['contact']['person'], $cfg['contact']['person_en'], $cfg['contact']['person_phone'], $cfg['contact']['person_email']]);
            $t->eq('อีเมลแจ้งเตือนสำรอง = อีเมลติดต่อ', 'office@example.com', $cfg['backup']['notify_email']); $t->lacks('config ไม่มีรหัสผ่านผู้ดูแล', (string)file_get_contents("$dir/config/config.php"), 'StrongPass2026');
            $t->ok('สร้างไฟล์ล็อกและลบรหัสยืนยัน', is_file("$dir/storage/install.lock") && !is_file("$dir/storage/install_code.txt")); $t->ok('config ไม่เปิดอ่านได้โดยทุกคน (สิทธิ์ไฟล์)', (fileperms("$dir/config/config.php") & 0007) === 0);
            $tables = $aux->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN); foreach (DB_TABLES as $tb) { $t->ok("สร้างตาราง $pfx$tb", in_array($pfx . $tb, $tables, true)); $t->ok("ไม่มีตารางที่ไม่ใส่คำนำหน้า: $tb", !in_array($tb, $tables, true)); }
            $t->eq('config เก็บคำนำหน้าตาราง', $pfx, $cfg['db']['prefix'] ?? null); $t->eq('ตารางทั้งหมดมีคำนำหน้า (ไม่มีตารางแปลกปลอม)', count(DB_TABLES), count($tables));
            $t->eq('มีสาขาเริ่มต้น 9 หลักสูตร', 9, (int)$aux->query('SELECT COUNT(*) c FROM programs')->fetch()['c']); $pb = $aux->query("SELECT * FROM programs WHERE name='ป.บัณฑิต (วิชาชีพครู)'")->fetch(); $t->eq('ป.บัณฑิต วิชาชีพครู: ระดับ/คณะ/ชื่ออังกฤษ', ['ประกาศนียบัตรบัณฑิต', 'คณะครุศาสตร์', 'Graduate Diploma in Teaching Profession', 'Faculty of Education', 1], [$pb['level'] ?? null, $pb['faculty'] ?? null, $pb['name_en'] ?? null, $pb['faculty_en'] ?? null, (int)($pb['active'] ?? 0)]); $ah = $aux->query('SELECT * FROM admin_users')->fetch(); $t->ok('สร้างผู้ดูแล + hash รหัสผ่าน', $ah['username'] === 'admin' && password_verify('StrongPass2026', $ah['password_hash']));
            // ติดตั้งแล้ว: ล็อกซ้ำ ระบบใช้งานได้ ผู้ดูแลล็อกอินได้ สำรองข้อมูลได้
            $fresh = new Http($base); $t->status('ติดตั้งซ้ำไม่ได้ (403)', $fresh->get('/install.php'), 403); $t->status('ข้ามขั้นตอนหลังติดตั้งไม่ได้', $fresh->get('/install.php?step=2'), 403); $t->has('บอกให้ลบ install.php', $fresh->get('/install.php')->text(), 'ติดตั้งเสร็จแล้ว');
            $t->status('หน้าแรกใช้งานได้', $fresh->get('/index.php'), 200); $t->has('หน้าแรกแสดงสาขา', $fresh->get('/index.php')->text(), 'สาขาวิชาพระพุทธศาสนา');
            $ac = new Http($base); $rr = $ac->submit('/admin/login.php', ['username' => 'admin', 'password' => 'StrongPass2026']); $t->redirect('ผู้ดูแลที่สร้างตอนติดตั้งล็อกอินได้', $rr, 'admin/index.php'); $t->status('เข้าหลังบ้านได้', $ac->get('/admin/index.php'), 200);
            $rb = $ac->submit('/admin/backups.php', ['act' => 'run'], [], '/admin/backups.php'); $t->has('สำรองข้อมูลทำงานได้บนระบบที่เพิ่งติดตั้ง', $t->followFlash($ac, $rb), 'สำรองข้อมูลสำเร็จ');
            $out = []; exec('cd ' . escapeshellarg($dir) . ' && ' . escapeshellarg(PHP_BINARY) . ' bin/backup.php --quiet 2>&1', $out, $rc); $t->eq('CLI สำรองข้อมูลทำงานได้ (cron)', 0, $rc);
            // ปุ่มลบ install.php
            $page = $c->get('/install.php?done=1'); $t->ok('ปุ่มลบ install.php ยังอยู่ในหน้าสรุป', $page->status === 200 && str_contains($page->body, 'name="act" value="delete"'));
            $rd = $c->post('/install.php?done=1', ['_csrf' => $page->csrf(), 'act' => 'delete']); $t->ok('กดลบ → ไปหน้าเว็บ', $rd->status === 302 && str_starts_with((string)$rd->location(), $base)); $t->ok('ไฟล์ install.php ถูกลบ', !is_file("$dir/install.php")); $t->status('install.php ไม่อยู่แล้ว (404)', (new Http($base))->get('/install.php'), 404);
        } finally {
            if (is_resource($srv)) { proc_terminate($srv); proc_close($srv); }
            $aux->exec('SET FOREIGN_KEY_CHECKS=0'); foreach ($aux->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tb) $aux->exec("DROP TABLE `$tb`"); $aux->exec('SET FOREIGN_KEY_CHECKS=1');
            $t->rmtree($dir);
        }
    });

    $s->test('ตัวติดตั้ง: ไม่ทำงานเมื่อมี config.php อยู่แล้ว (กันถูกเข้ามาติดตั้งทับระบบจริง)', function (T $t) {
        $dir = $t->env->tmp . '/installer_locked'; $t->rmtree($dir); $copy = function ($src, $dst) use (&$copy) { @mkdir($dst, 0777, true); foreach (scandir($src) as $f) { if (in_array($f, ['.', '..', 'tests', '.git', 'storage'], true)) continue; is_dir("$src/$f") ? $copy("$src/$f", "$dst/$f") : copy("$src/$f", "$dst/$f"); } };
        $copy($t->env->root, $dir); mkdir("$dir/storage/uploads", 0777, true); copy($t->env->configPath, "$dir/config/config.php");
        $sock = stream_socket_server('tcp://127.0.0.1:0', $en, $es); $port = (int)explode(':', stream_socket_get_name($sock, false))[1]; fclose($sock); $base = "http://127.0.0.1:$port";
        $srv = proc_open([PHP_BINARY, '-d', 'opcache.enable=0', '-S', "127.0.0.1:$port", '-t', $dir], [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $p, $dir, array_filter(getenv(), fn($k) => $k !== 'ADMISSION_CONFIG', ARRAY_FILTER_USE_KEY));
        try {
            for ($i = 0; $i < 50 && @file_get_contents("$base/index.php") === false; $i++) usleep(100000);
            $c = new Http($base); foreach (['/install.php', '/install.php?step=1', '/install.php?step=5', '/install.php?done=1'] as $p) $t->status("ถูกล็อก: $p", $c->get($p), 403);
            $r = $c->post('/install.php?step=5', ['_csrf' => 'x']); $t->status('POST ติดตั้งตรง ๆ ถูกล็อก', $r, 403); $t->ok('ไม่มีไฟล์รหัสยืนยันถูกสร้าง', !is_file("$dir/storage/install_code.txt"));
        } finally { if (is_resource($srv)) { proc_terminate($srv); proc_close($srv); } $t->rmtree($dir); }
    });
};

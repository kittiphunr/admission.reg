<?php
/** @group 22. ข้อความนำหน้าชื่อตาราง (db.prefix เหมือน $table_prefix ของ WordPress) */
return function (Suite $s) {
    $s->test('sql_prefix: ใส่คำนำหน้าเฉพาะชื่อตารางของระบบ ไม่แตะข้อความ/คอมเมนต์/คอลัมน์/ชื่ออื่น', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php';
        $p = 'AMS_';
        $t->eq('SELECT/JOIN/alias', 'SELECT * FROM AMS_users u JOIN AMS_programs p ON p.id=u.pid', sql_prefix('SELECT * FROM users u JOIN programs p ON p.id=u.pid', $p));
        $t->eq('INSERT/UPDATE/DELETE/TRUNCATE', ['INSERT INTO AMS_payments (a) VALUES (?)', 'UPDATE AMS_applications SET a=1', 'DELETE FROM AMS_email_log', 'TRUNCATE AMS_audit_log'], array_map(fn($q) => sql_prefix($q, $p), ['INSERT INTO payments (a) VALUES (?)', 'UPDATE applications SET a=1', 'DELETE FROM email_log', 'TRUNCATE audit_log']));
        $t->eq('ข้อความในเครื่องหมายคำพูดไม่เปลี่ยน', "SELECT 'users', \"programs\", 'it\\'s payments' FROM AMS_settings", sql_prefix("SELECT 'users', \"programs\", 'it\\'s payments' FROM settings", $p));
        $t->eq('คอมเมนต์และ backtick ไม่เปลี่ยน', "SELECT 1 -- users\nFROM AMS_users /* programs */ WHERE `users`=1", sql_prefix("SELECT 1 -- users\nFROM users /* programs */ WHERE `users`=1", $p));
        $t->eq('ชื่อที่ตามหลังจุด/มีส่วนต่อท้ายไม่เปลี่ยน', 'SELECT db.users, users_x, fk_payments_y, user_id, program_id FROM AMS_users', sql_prefix('SELECT db.users, users_x, fk_payments_y, user_id, program_id FROM users', $p));
        $t->eq('ตารางอ้างด้วยชื่อเต็ม', 'SELECT AMS_payments.status FROM AMS_payments', sql_prefix('SELECT payments.status FROM payments', $p));
        $t->eq('CREATE TABLE + FOREIGN KEY + ชื่อ constraint', 'CREATE TABLE IF NOT EXISTS AMS_settings (x INT, CONSTRAINT AMS_fk_a FOREIGN KEY (x) REFERENCES AMS_users(id))', sql_prefix('CREATE TABLE IF NOT EXISTS settings (x INT, CONSTRAINT fk_a FOREIGN KEY (x) REFERENCES users(id))', $p));
        $t->eq('ไม่ตั้งคำนำหน้า = ไม่เปลี่ยนอะไร', 'SELECT * FROM users', sql_prefix('SELECT * FROM users', ''));
        $t->eq('information_schema ไม่เปลี่ยน', "SELECT 1 FROM information_schema.TABLES WHERE TABLE_NAME='payments'", sql_prefix("SELECT 1 FROM information_schema.TABLES WHERE TABLE_NAME='payments'", $p));
        foreach (DB_TABLES as $tb) $t->eq("ครอบคลุมตาราง $tb", "FROM {$p}$tb", sql_prefix("FROM $tb", $p));
        $sql = (string)file_get_contents(APP_ROOT . '/database/schema.sql'); $out = sql_prefix($sql, $p);
        foreach (DB_TABLES as $tb) { $t->ok("schema.sql สร้างตาราง $p$tb", str_contains($out, "CREATE TABLE IF NOT EXISTS $p$tb (")); }
        $t->ok('schema.sql ไม่เหลือตารางที่ไม่มีคำนำหน้า', !preg_match('/CREATE TABLE IF NOT EXISTS (?!AMS_)/', $out)); $t->ok('foreign key อ้างตารางที่มีคำนำหน้า และชื่อ constraint มีคำนำหน้า', substr_count($out, 'REFERENCES AMS_') >= 3 && !preg_match('/CONSTRAINT (?!AMS_)/', $out));
        preg_match_all('/CREATE TABLE IF NOT EXISTS (\w+)/', $sql, $m); $t->eq('DB_TABLES ครบทุกตารางใน schema.sql', [], array_values(array_diff($m[1], DB_TABLES))); $t->eq('และไม่มีตารางที่ไม่ได้อยู่ใน schema.sql', [], array_values(array_diff(DB_TABLES, $m[1])));
        // migrate.php สร้างตารางที่หายไป: ต้องไม่อ้างตารางนอกรายการ
        preg_match_all('/CREATE TABLE IF NOT EXISTS (\w+)/', (string)file_get_contents(APP_ROOT . '/app/migrate.php'), $mm); $t->eq('migrate.php สร้างเฉพาะตารางในรายการ', [], array_values(array_diff($mm[1], DB_TABLES)));
    });

    $s->test('db_prefix/db_table: อ่านจาก config · ค่าไม่ถูกต้อง = หยุด (ไม่เงียบแล้วใช้ตารางผิด)', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $old = $GLOBALS['CFG'];
        $GLOBALS['CFG']['db']['prefix'] = 'AMS_'; $t->eq('prefix', 'AMS_', db_prefix()); $t->eq('db_table', 'AMS_users', db_table('users')); $t->eq('sql_prefix ใช้ค่าจาก config', 'FROM AMS_users', sql_prefix('FROM users'));
        $GLOBALS['CFG']['db']['prefix'] = ''; $t->eq('ว่าง', '', db_prefix()); unset($GLOBALS['CFG']['db']['prefix']); $t->eq('ไม่ตั้ง = ว่าง', '', db_prefix());
        foreach (['bad-prefix', 'a b', "x';DROP", str_repeat('a', 21), 'ไทย'] as $bad) { $GLOBALS['CFG']['db']['prefix'] = $bad; try { db_prefix(); $t->ok('ต้องปฏิเสธ ' . json_encode($bad), false); } catch (RuntimeException $e) { $t->ok('ปฏิเสธ ' . json_encode($bad, JSON_UNESCAPED_UNICODE), true); } }
        $GLOBALS['CFG'] = $old;
    });

    $s->test('ฐานข้อมูลที่ใช้ร่วมกับระบบอื่น: ตารางทั้งหมดของระบบมีคำนำหน้า · สำรองข้อมูลเฉพาะตารางของระบบนี้', function (T $t) {
        $pfx = (string)($t->env->dbConf['prefix'] ?? ''); if ($pfx === '') { $t->ok('(ข้าม) ไม่ได้รันด้วย TEST_DB_PREFIX — กรณีติดตั้งจริงด้วยคำนำหน้าทดสอบในกลุ่ม 11', true); return; }
        $t->reset(); $a = $t->admin(); [$u, $id] = $t->makeApplicant(1);
        $names = $t->env->pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $t->ok('ทุกตารางของระบบมีคำนำหน้า', !array_diff(array_map(fn($x) => $pfx . $x, DB_TABLES), $names)); $t->ok('ไม่มีตารางไม่ใส่คำนำหน้า', !array_intersect(DB_TABLES, $names));
        $t->env->pdo->exec('DROP TABLE IF EXISTS `wp_posts_test`'); $t->env->pdo->exec('CREATE TABLE `wp_posts_test` (id INT PRIMARY KEY, title VARCHAR(50)) ENGINE=InnoDB'); $t->env->pdo->exec("INSERT INTO `wp_posts_test` VALUES (1, 'ของระบบอื่น')");
        try {
            $r = $a->submit('/admin/backups.php', ['act' => 'run'], [], '/admin/backups.php'); $t->has('สำรองสำเร็จ', $t->followFlash($a, $r), 'สำรองข้อมูลสำเร็จ');
            $dirs = glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR); $mf = json_decode((string)file_get_contents($dirs[0] . '/manifest.json'), true);
            $t->ok('สำรองเฉพาะตารางของระบบนี้ (ไม่มีตารางของระบบอื่น)', !isset($mf['tables']['wp_posts_test']) && count($mf['tables']) === count(DB_TABLES), json_encode(array_keys($mf['tables'])));
            $t->eq('ตาราง users มี 1 แถว (ชื่อมีคำนำหน้า)', 1, $mf['tables'][$pfx . 'users'] ?? null);
            $sql = (string)@gzdecode((string)file_get_contents($dirs[0] . '/db.sql.gz')); $t->lacks('ไฟล์สำรองไม่แตะตารางของระบบอื่น', $sql, 'wp_posts_test'); $t->has('ไฟล์สำรองมีตารางที่มีคำนำหน้า', $sql, 'CREATE TABLE `' . $pfx . 'users`');
            $t->eq('ตารางของระบบอื่นยังอยู่ครบ', 1, (int)$t->env->pdo->query('SELECT COUNT(*) FROM `wp_posts_test`')->fetchColumn());
        } finally { $t->env->pdo->exec('DROP TABLE IF EXISTS `wp_posts_test`'); }
    });
};

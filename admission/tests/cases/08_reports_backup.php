<?php
/** @group 8. รายงานสถิติผู้บริหาร การสำรอง/กู้คืนข้อมูล และการอัปเดตฐานข้อมูล */
return function (Suite $s) {
    $age = fn(string $birth) => (int)(new DateTime($birth))->diff(new DateTime('today'))->y;
    $json = function (Resp $r): array { preg_match('/var D=(\{.*?\});\n/s', $r->body, $m); return json_decode($m[1] ?? '{}', true); };

    $s->test('สถิติผู้บริหาร: ตัวเลขทุกค่าตรงกับข้อมูลที่ใส่ (ตรวจกับค่าที่คำนวณอิสระ)', function (T $t) use ($age, $json) {
        $t->reset(); $a = $t->admin(); mt_srand(11); $spec = []; $schools = ['โรงเรียน ก', 'โรงเรียน ข', 'โรงเรียน ค'];
        $t->exec('UPDATE programs SET seats=30, results_published_at=DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id IN (1,2)'); $t->exec('UPDATE programs SET seats=40 WHERE id=3');
        $t->exec("INSERT INTO exam_sessions (id,title,kind,exam_date,start_time,venue,created_at) VALUES (1,'รอบ','both','2027-01-17','09:00:00','x',NOW())");
        for ($i = 1; $i <= 60; $i++) {
            $st = ['pending', 'approved', 'approved', 'approved', 'revision', 'rejected'][mt_rand(0, 5)]; $prog = [1, 1, 2, 3, 4][mt_rand(0, 4)]; $paid = $st === 'approved' && mt_rand(0, 9) < 7; $exam = $paid && mt_rand(0, 9) < 8 ? 1 : null;
            $res = $exam && in_array($prog, [1, 2], true) ? ['passed', 'reserve', 'failed'][mt_rand(0, 2)] : null; $pre = ['นาย', 'นางสาว', 'นาง', 'พระ', 'สามเณร'][mt_rand(0, 4)]; $birth = date('Y-m-d', strtotime('-' . mt_rand(6200, 17000) . ' days')); $gpa = round(mt_rand(180, 400) / 100, 2);
            $sub = date('Y-m-d H:i:s', strtotime('-' . mt_rand(1, 40) . ' days -' . mt_rand(0, 20) . ' hours'));
            $id = $t->seedApp(['status' => $st, 'program' => $prog, 'prefix' => $pre, 'birth' => $birth, 'gpa' => $gpa, 'school' => $schools[$i % 3], 'submitted' => $sub, 'result' => $res, 'exam' => $exam, 'seat' => $exam ? $i : null, 'nid' => 9000 + $i]);
            if ($paid) $t->exec("INSERT INTO payments (application_id, kind, amount, paid_at, bank, slip_file, status, receipt_no, verified_at, created_at) VALUES (?, 'application', 200, ?, 'x', 's.png', 'verified', ?, NOW(), ?)", [$id, $sub, "RC70-" . str_pad((string)$id, 5, '0', STR_PAD_LEFT), $sub]);
            $rep = null; if ($res === 'passed') { $r = mt_rand(0, 9); if ($r < 5) $rep = 'confirm'; elseif ($r < 7) $rep = 'waive'; if ($rep) $t->exec("INSERT INTO reportins (application_id, decision, status, submitted_at, created_at, updated_at) VALUES (?,?,?,NOW(),NOW(),NOW())", [$id, $rep, $rep === 'confirm' ? 'verified' : 'submitted']); }
            $spec[] = compact('st', 'prog', 'paid', 'exam', 'res', 'pre', 'birth', 'gpa', 'rep', 'sub');
        }
        for ($i = 0; $i < 6; $i++) $t->exec('INSERT INTO users (email, full_name, password_hash, created_at) VALUES (?,?,?,NOW())', ["unv$i@example.com", 'ยังไม่ยืนยัน', 'x']);   // บัญชีที่ยังไม่ยืนยันอีเมล
        $t->seedApp(['status' => 'draft']);   // ฉบับร่างไม่นับ
        $r = $a->get('/admin/stats.php'); $t->status('เปิดรายงานได้', $r, 200); $d = $json($r); $fun = array_column(array_map(fn($l, $v) => ['l' => $l, 'v' => $v], $d['funnel']['labels'], $d['funnel']['data']), 'v', 'l');
        $cnt = fn(callable $f) => count(array_filter($spec, $f)); $pub = fn($x) => in_array($x['prog'], [1, 2], true);
        $t->eq('บัญชีทั้งหมด', 60 + 1 + 6, $fun['ลงทะเบียนบัญชี']); $t->eq('ยืนยันอีเมลแล้ว', 61, $fun['ยืนยันอีเมล']);
        $t->eq('ส่งใบสมัคร', 60, $fun['ส่งใบสมัคร']); $t->eq('ผ่านเอกสาร', $cnt(fn($x) => $x['st'] === 'approved'), $fun['ผ่านการตรวจเอกสาร']);
        $t->eq('ชำระแล้ว', $cnt(fn($x) => $x['paid']), $fun['ชำระค่าสมัครแล้ว']); $t->eq('ได้รอบสอบ', $cnt(fn($x) => $x['exam']), $fun['ได้รับรอบสอบ']);
        $t->eq('ผ่านคัดเลือก', $cnt(fn($x) => $x['res'] === 'passed'), $fun['ผ่านการคัดเลือก (ประกาศแล้ว)']); $t->eq('รายงานตัวเรียบร้อย', $cnt(fn($x) => $x['rep'] === 'confirm'), $fun['รายงานตัวเรียบร้อย']);
        $pl = $d['program']; $names = array_column($t->q('SELECT id,name FROM programs'), 'name', 'id');
        foreach ([1, 2, 3, 4] as $pg) { $i = array_search($names[$pg], $pl['labels']); $f = fn($k) => $cnt(fn($x) => $x['prog'] === $pg && $k($x));
            $t->eq("สาขา $pg: ส่ง/ผ่านเอกสาร/ผ่านคัดเลือก/รายงานตัว", [$f(fn($x) => true), $f(fn($x) => $x['st'] === 'approved'), $f(fn($x) => $x['res'] === 'passed'), $f(fn($x) => $x['rep'] === 'confirm')], [$pl['submitted'][$i], $pl['approved'][$i], $pl['passed'][$i], $pl['reported'][$i]]); }
        $t->eq('จำนวนรับ', [30, 40], [$pl['seats'][array_search($names[1], $pl['labels'])], $pl['seats'][array_search($names[3], $pl['labels'])]]);
        $g = array_combine($d['gender']['labels'], $d['gender']['data']); $t->eq('ชาย', $cnt(fn($x) => $x['pre'] === 'นาย'), $g['ชาย']); $t->eq('หญิง', $cnt(fn($x) => in_array($x['pre'], ['นางสาว', 'นาง'])), $g['หญิง']); $t->eq('บรรพชิต', $cnt(fn($x) => in_array($x['pre'], ['พระ', 'สามเณร'])), $g['บรรพชิต (พระ/สามเณร)']);
        $ages = array_map(fn($x) => $age($x['birth']), $spec); $t->eq('ช่วงอายุ', [count(array_filter($ages, fn($v) => $v < 18)), count(array_filter($ages, fn($v) => $v >= 18 && $v <= 20)), count(array_filter($ages, fn($v) => $v >= 21 && $v <= 25)), count(array_filter($ages, fn($v) => $v >= 26 && $v <= 35)), count(array_filter($ages, fn($v) => $v >= 36 && $v <= 50)), count(array_filter($ages, fn($v) => $v > 50))], $d['age']['data']);
        $gp = array_column($spec, 'gpa'); $t->eq('ช่วงเกรด', [count(array_filter($gp, fn($v) => $v < 2)), count(array_filter($gp, fn($v) => $v >= 2 && $v < 2.5)), count(array_filter($gp, fn($v) => $v >= 2.5 && $v < 3)), count(array_filter($gp, fn($v) => $v >= 3 && $v < 3.5)), count(array_filter($gp, fn($v) => $v >= 3.5))], $d['gpa']['data']);
        $t->eq('สถานะปัจจุบัน', [$cnt(fn($x) => $x['st'] === 'pending'), $cnt(fn($x) => $x['st'] === 'revision'), $cnt(fn($x) => $x['st'] === 'rejected'), $cnt(fn($x) => $x['st'] === 'approved')], $d['status']['data']);
        $t->eq('รวมรายวัน = ใบสมัครที่ส่ง', [60, 60], [array_sum($d['series']['daily']), end($d['series']['cum'])]);
        $rev = $cnt(fn($x) => $x['paid']) * 200; $t->has('รายรับ', $r->text(), number_format($rev, 2)); $t->has('งานค้างใบสมัครรอตรวจ', $r->text(), 'งานค้าง: ใบสมัครรอตรวจเอกสาร'); $t->has('ข้อสรุปผู้บริหาร', $r->text(), 'ข้อสรุปสำหรับผู้บริหาร');
        $t->lacks('ไม่เผยเลขที่ใบสมัคร', $r->text(), 'MCUPR70-0'); $t->lacks('ไม่เผยอีเมลผู้สมัคร', $r->text(), 'seed1@example.com'); $t->lacks('ไม่เผยชื่อผู้สมัคร', $r->text(), 'สมศรี');
        $r1 = $a->get('/admin/stats.php?program=1'); $d1 = $json($r1); $f1 = array_combine($d1['funnel']['labels'], $d1['funnel']['data']); $t->eq('กรองสาขา 1', $cnt(fn($x) => $x['prog'] === 1), $f1['ส่งใบสมัคร']); $t->eq('แสดงสาขาเดียว', 1, count($d1['program']['labels']));
        $from = date('Y-m-d', strtotime('-10 days')); $to = date('Y-m-d'); $exp = $cnt(fn($x) => substr($x['sub'], 0, 10) >= $from);
        $d2 = $json($a->get("/admin/stats.php?from=$from&to=$to")); $t->eq("กรองช่วงวันที่ ($exp)", $exp, array_combine($d2['funnel']['labels'], $d2['funnel']['data'])['ส่งใบสมัคร']);
        $t->has('ช่วงว่างยังแสดงผลได้', $a->get('/admin/stats.php?from=2000-01-01&to=2000-01-02')->text(), 'ยังไม่มีข้อมูล');
        foreach (['?program=999&from=bad', '?program=' . rawurlencode("1' OR 1=1--"), '?from=2027-13-45&to=x'] as $q) $t->status("พารามิเตอร์แปลก $q", $a->get('/admin/stats.php' . $q), 200);
        $csv = $a->get('/admin/stats.php?export=csv'); $t->has('CSV มีตารางรายสาขา', $csv->body, 'จำนวนรับ'); $t->has('CSV มี Funnel', $csv->body, 'ขั้นตอน'); $t->eq('BOM', "\xEF\xBB\xBF", substr($csv->body, 0, 3));
        $t->redirect('ผู้ไม่ล็อกอินเข้าไม่ได้', $t->client()->get('/admin/stats.php'), 'admin/login.php');
        $t->setConfig(['payment.application_fee' => 0]); $t->lacks('ไม่เก็บค่าสมัคร → ไม่มีขั้นตอนชำระ', $a->get('/admin/stats.php')->body, 'ชำระค่าสมัครแล้ว');
    });

    $s->test('สำรองข้อมูล: สำรองผ่านหน้าเว็บ ตรวจสอบ ดาวน์โหลด (sha256 ตรง) และกันเส้นทางอันตราย', function (T $t) {
        $t->reset(); $a = $t->admin(); [$u, $id] = $t->makeApplicant(1);
        $r = $a->get('/admin/backups.php'); $t->status('หน้าสำรองข้อมูล', $r, 200); $t->has('ยังไม่เคยสำรอง', $r->text(), 'ยังไม่เคยสำรอง');
        $t->has('แถบเตือนในหน้าอื่นเมื่อยังไม่เคยสำรอง', $a->get('/admin/stats.php')->text(), 'ยังไม่เคยมีการสำรองข้อมูล');
        $r = $a->submit('/admin/backups.php', ['act' => 'run'], [], '/admin/backups.php'); $t->has('สำรองสำเร็จ', $t->followFlash($a, $r), 'สำรองข้อมูลสำเร็จ');
        $dirs = glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR); $t->eq('มีชุดสำรอง 1 ชุด', 1, count($dirs)); $id1 = basename($dirs[0]);
        $mf = json_decode(file_get_contents("{$dirs[0]}/manifest.json"), true);
        $t->ok('manifest ครบ', isset($mf['artifacts']['db.sql.gz'], $mf['artifacts']['files.tar.gz']) && $mf['tables'][$t->env->dbConf['prefix'] . 'users'] === 1 && $mf['files']['count'] === 5);
        $t->ok('ไม่มีไฟล์ .incomplete ค้าง', !is_file("{$dirs[0]}/.incomplete")); $t->ok('มี .htaccess/index.php กันเว็บ', is_file($t->env->tmp . '/backups/.htaccess') && is_file($t->env->tmp . '/backups/index.php'));
        $page = $a->get('/admin/backups.php'); $t->has('แสดงชุดสำรอง', $page->text(), $id1); $t->lacks('ไม่เคยสำรอง → หายไป', $page->text(), 'ยังไม่เคยสำรอง'); $t->lacks('แถบเตือนหายไป', $a->get('/admin/stats.php')->text(), 'ยังไม่เคยมีการสำรองข้อมูล');
        $t->has('โทเคนถูกปิดบังตามค่าเริ่มต้น', $page->body, 'token=••••'); $t->has('มีคำสั่ง cron', $page->text(), 'bin/backup.php --quiet'); $t->has('เตือนต้องสำรอง config/app_key แยก', $page->text(), 'app_key');
        $r = $a->submit('/admin/backups.php', ['act' => 'verify', 'id' => $id1], [], '/admin/backups.php'); $t->has('ตรวจสอบผ่าน', $t->followFlash($a, $r), 'ตรวจสอบผ่าน');
        foreach (array_keys($mf['artifacts']) as $n) { $d = $a->get("/admin/backup_download.php?b=$id1&f=" . rawurlencode($n)); $t->ok("ดาวน์โหลด $n (sha256 ตรง)", $d->status === 200 && hash('sha256', $d->body) === $mf['artifacts'][$n]['sha256']); }
        foreach (['../../config.php', '..%2f..%2fconfig.php', '.incomplete', 'status.json', 'backup.log', 'db.sql.gz/../../status.json', 'nonexistent'] as $bad) $t->status("กันดาวน์โหลด $bad", $a->get("/admin/backup_download.php?b=$id1&f=$bad"), 404);
        foreach (['../x', '20261129_1224', '..', '', "$id1/../.."] as $bad) $t->status('กันรหัสชุดผิด “' . $bad . '”', $a->get('/admin/backup_download.php?b=' . rawurlencode($bad) . '&f=manifest.json'), 404);
        $t->redirect('ต้องเป็นผู้ดูแล', $t->client()->get("/admin/backup_download.php?b=$id1&f=manifest.json"), 'admin/login.php'); $t->redirect('ผู้สมัครดาวน์โหลดไม่ได้', $u->get("/admin/backup_download.php?b=$id1&f=manifest.json"), 'admin/login.php');
        $t->status('ลบด้วย CSRF ผิด → 419', $a->post('/admin/backups.php', ['_csrf' => 'bad', 'act' => 'delete', 'id' => $id1]), 419); $t->ok('ชุดยังอยู่', is_dir($dirs[0]));
        $a->submit('/admin/backups.php', ['act' => 'delete', 'id' => '../../etc'], [], '/admin/backups.php'); $t->ok('ลบด้วย path traversal ไม่ได้ผล', is_dir('/etc') && is_dir($dirs[0]));
        $a->submit('/admin/backups.php', ['act' => 'delete', 'id' => $id1], [], '/admin/backups.php'); $t->ok('ลบชุดสำเร็จ', !is_dir($dirs[0]));
    });

    $s->test('สำรอง/กู้คืน: ข้อมูลทุกตารางและไฟล์แนบเหมือนต้นฉบับ (รวมข้อความอักขระพิเศษ)', function (T $t) {
        $aux = $t->auxPdo(); if (!$aux) $t->skip('ไม่มีฐานข้อมูลเสริม ' . $t->auxName() . ' (สร้างและให้สิทธิ์ผู้ใช้ทดสอบเพื่อเปิดใช้)');
        $t->reset(); $a = $t->admin(); foreach ([1, 2, 3] as $i) { [$u, $id] = $t->makeApplicant($i); $t->approve($a, $id); }
        $weird = "O'Brien \\ \"quote\" \nบรรทัดสอง; \r\nINSERT INTO users VALUES (1);\n-- ไม่ใช่คอมเมนต์ 😀 ไทย\\"; $t->exec('UPDATE applications SET address=? WHERE id=1', [$weird]); $t->exec("UPDATE status_history SET note='ลงท้ายด้วยเซมิโคลอน;' WHERE id=1");
        $t->exec('UPDATE applications SET result_note=NULL, exam_seat=NULL WHERE id=2');
        [$rc, $out] = $t->cli('backup.php'); $t->eq('สำรองผ่าน CLI สำเร็จ (รหัสออก 0)', 0, $rc); $dirs = glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR); $id1 = basename(end($dirs));
        [$rc, $out] = $t->cli('backup.php verify all'); $t->eq('ตรวจสอบผ่านทุกชุด', 0, $rc); $t->has('รายงานอ่านครบ', $out, 'อ่านครบ');
        $aux->exec('SET FOREIGN_KEY_CHECKS=0'); foreach ($aux->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tb) $aux->exec("DROP TABLE `$tb`"); $aux->exec('SET FOREIGN_KEY_CHECKS=1');
        $dest = $t->env->tmp . '/restore_files'; $t->rmtree($dest);
        [$rc, $out] = $t->cli("restore.php $id1 --into-db=" . $t->auxName() . " --files-to=$dest"); $t->eq('ไม่มี --yes → ไม่กู้ (รหัสออก 2)', 2, $rc); $t->eq('ยังไม่มีตารางในฐานปลายทาง', 0, count($aux->query('SHOW TABLES')->fetchAll()));
        [$rc, $out] = $t->cli("restore.php $id1 --into-db=" . $t->auxName() . " --files-to=$dest --yes"); $t->eq('กู้คืนสำเร็จ', 0, $rc); $t->has('รายงานการกู้', $out, 'กู้ฐานข้อมูลแล้ว');
        foreach (['users', 'applications', 'status_history', 'payments', 'reportins', 'programs', 'exam_sessions', 'email_log', 'admin_users', 'audit_log'] as $tb) {
            $x = $t->env->pdo->query("CHECKSUM TABLE `$tb`")->fetch()['Checksum']; $y = $aux->query("CHECKSUM TABLE `$tb`")->fetch()['Checksum']; $t->eq("ตาราง $tb เหมือนต้นฉบับ (checksum)", $x, $y); }
        $t->eq('ข้อความอักขระพิเศษกู้กลับตรงทุกไบต์', $weird, $aux->query('SELECT address FROM applications WHERE id=1')->fetch()['address']);
        exec('diff -r ' . escapeshellarg($t->env->storage('uploads')) . ' ' . escapeshellarg("$dest/uploads") . ' 2>&1', $o, $drc); $t->eq('ไฟล์แนบเหมือนต้นฉบับทุกไฟล์', 0, $drc);
        $aux->exec('SET FOREIGN_KEY_CHECKS=0'); foreach ($aux->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tb) $aux->exec("DROP TABLE `$tb`"); $aux->exec('SET FOREIGN_KEY_CHECKS=1');
    });

    $s->test('สำรองข้อมูล: ตรวจพบไฟล์เสียหาย/ถูกแก้ไข', function (T $t) {
        $t->reset(); $t->makeApplicant(1); [$rc] = $t->cli('backup.php --quiet'); $t->eq('สำรองสำเร็จ', 0, $rc); $dir = glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR)[0]; $id = basename($dir); $a = $t->admin();
        $f = "$dir/files.tar.gz"; $orig = file_get_contents($f); $b = $orig; $b[intdiv(strlen($b), 2)] = chr(ord($b[intdiv(strlen($b), 2)]) ^ 0xFF); file_put_contents($f, $b);
        [$rc, $out] = $t->cli("backup.php verify $id"); $t->eq('CLI ตรวจพบ (รหัสออก 1)', 1, $rc); $t->has('ระบุว่าไม่ตรง manifest', $out, 'ไม่ตรง manifest');
        $r = $a->submit('/admin/backups.php', ['act' => 'verify', 'id' => $id], [], '/admin/backups.php'); $t->has('หน้าเว็บแจ้งชุดเสียหาย', $t->followFlash($a, $r), 'พบชุดสำรองที่เสียหาย');
        [$rc, $out] = $t->cli("restore.php $id --into-db=" . $t->auxName() . ' --yes'); $t->eq('restore ปฏิเสธชุดที่เสียหาย', 1, $rc); $t->has('ยกเลิกการกู้', $out, 'ไม่ผ่านการตรวจสอบ');
        file_put_contents($f, $orig); [$rc] = $t->cli("backup.php verify $id"); $t->eq('คืนไฟล์เดิม → ผ่าน', 0, $rc);
        $db = "$dir/db.sql.gz"; $o2 = file_get_contents($db); $trunc = substr($o2, 0, intdiv(strlen($o2), 2)); file_put_contents($db, $trunc); [$rc] = $t->cli("backup.php verify $id"); $t->eq('ไฟล์ db ถูกตัดทอน → ตรวจพบ', 1, $rc);
    });

    $s->test('สำรองข้อมูลแบบเข้ารหัส + รหัสผ่านผิดถูกปฏิเสธ + กู้คืนด้วยรหัสที่ถูก', function (T $t) {
        $aux = $t->auxPdo(); $t->reset(); $a = $t->admin(); [$u, $id] = $t->makeApplicant(1);
        $t->setConfig(['backup.passphrase' => 'correct horse battery staple']); [$rc] = $t->cli('backup.php --quiet'); $t->eq('สำรองแบบเข้ารหัสสำเร็จ', 0, $rc);
        $dir = glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR)[0]; $id1 = basename($dir); $names = array_map('basename', glob("$dir/*.enc")); sort($names); $t->eq('ไฟล์เป็น .enc ทั้งหมด', ['db.sql.gz.enc', 'files.tar.gz.enc'], $names);
        $t->ok('ไม่มีไฟล์ธรรมดาตกค้าง', !is_file("$dir/db.sql.gz") && !is_file("$dir/files.tar.gz")); $t->ok('ไม่มีข้อมูลจริงรั่วในไฟล์', !str_contains((string)file_get_contents("$dir/db.sql.gz.enc"), 'MCUPR70'));
        $t->eq('manifest ระบุเข้ารหัส', true, json_decode(file_get_contents("$dir/manifest.json"), true)['encrypted']); [$rc, $out] = $t->cli("backup.php verify $id1"); $t->eq('ตรวจสอบ (HMAC) ผ่าน', 0, $rc); $t->has('ระบุ HMAC ผ่าน', $out, 'HMAC ผ่าน');
        $t->has('หน้าเว็บแสดงว่าเข้ารหัส', $a->get('/admin/backups.php')->text(), 'เข้ารหัส');
        if (!$aux) $t->skip('ไม่มีฐานข้อมูลเสริมสำหรับทดสอบกู้คืนแบบเข้ารหัส');
        $dest = $t->env->tmp . '/restore_enc'; $t->rmtree($dest); $into = '--into-db=' . $t->auxName() . " --files-to=$dest --yes";
        [$rc, $out] = $t->cli("restore.php $id1 $into --passphrase=wrong"); $t->eq('รหัสผ่านผิด → ปฏิเสธ', 1, $rc);
        [$rc, $out] = $t->cli("restore.php $id1 $into"); $t->eq('ใช้รหัสจาก config → กู้สำเร็จ', 0, $rc);
        $x = $t->env->pdo->query('CHECKSUM TABLE applications')->fetch()['Checksum']; $y = $aux->query('CHECKSUM TABLE applications')->fetch()['Checksum']; $t->eq('ข้อมูลตรงต้นฉบับ', $x, $y);
        exec('diff -r ' . escapeshellarg($t->env->storage('uploads')) . ' ' . escapeshellarg("$dest/uploads") . ' 2>&1', $o, $drc); $t->eq('ไฟล์แนบตรงต้นฉบับ', 0, $drc);
        $aux->exec('SET FOREIGN_KEY_CHECKS=0'); foreach ($aux->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tb) $aux->exec("DROP TABLE `$tb`"); $aux->exec('SET FOREIGN_KEY_CHECKS=1');
    });

    $s->test('นโยบายเก็บรักษา: เก็บล่าสุด 3 ชุด / คัดลอกไปอีกโฟลเดอร์ / ล็อกกันสำรองซ้อน', function (T $t) {
        $t->reset(); $t->makeApplicant(1); $copy = $t->env->tmp . '/copy_target'; $t->rmtree($copy); $t->setConfig(['backup.copy_dir' => $copy, 'backup.copy_keep' => 2]);
        for ($i = 0; $i < 5; $i++) { [$rc] = $t->cli('backup.php --quiet'); $t->eq("สำรองครั้งที่ $i", 0, $rc); usleep(1100000); }
        $t->eq('เก็บไว้ 3 ชุดตาม keep_last', 3, count(glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR))); $t->eq('ปลายทางสำเนาเก็บ 2 ชุดตาม copy_keep', 2, count(glob("$copy/2*", GLOB_ONLYDIR)));
        $newest = basename(glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR)[2]); exec('diff -r ' . escapeshellarg($t->env->tmp . "/backups/$newest") . ' ' . escapeshellarg("$copy/$newest") . ' 2>&1', $o, $rc); $t->eq('สำเนาเหมือนต้นฉบับ', 0, $rc);
        $lock = fopen($t->env->tmp . '/backups/.lock', 'c'); flock($lock, LOCK_EX); [$rc, $out] = $t->cli('backup.php'); flock($lock, LOCK_UN); fclose($lock);
        $t->eq('ขณะมีงานสำรองอยู่ → ปฏิเสธ', 1, $rc); $t->has('ข้อความอธิบาย', $out, 'กำลังทำงานอยู่'); [$rc] = $t->cli('backup.php --quiet'); $t->eq('ปล่อยล็อกแล้วสำรองได้', 0, $rc);
        $t->setConfig(['backup.copy_dir' => '']);
    });

    $s->test('สำรองข้อมูลผ่าน URL (cron) ต้องมีโทเคน + แถบเตือนเมื่อสำรองเก่าเกินกำหนด', function (T $t) {
        $t->reset(); $c = $t->client(); $a = $t->admin(); $tok = 'testtoken-0123456789abcdef';
        $t->status('ไม่มีโทเคน → 403', $c->get('/backup_cron.php'), 403); $t->status('โทเคนผิด → 403', $c->get('/backup_cron.php?token=wrong'), 403); $t->status('โทเคนว่าง → 403', $c->get('/backup_cron.php?token='), 403);
        $r = $c->get("/backup_cron.php?token=$tok"); $t->status('โทเคนถูก → สำเร็จ', $r, 200); $t->has('รายงานผล', $r->body, 'OK '); $t->eq('มีชุดสำรอง', 1, count(glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR)));
        $r = $c->get("/backup_cron.php?token=$tok"); $t->has('เรียกถี่เกินไป → ข้าม', $r->body, 'skip'); $t->eq('ยังมี 1 ชุด', 1, count(glob($t->env->tmp . '/backups/2*', GLOB_ONLYDIR)));
        $st = json_decode(file_get_contents($t->env->tmp . '/backups/status.json'), true); $st['last_success']['at'] = date('c', strtotime('-5 days')); file_put_contents($t->env->tmp . '/backups/status.json', json_encode($st));
        $t->has('สำรองเก่า → แถบเตือนในหน้าอื่น', $a->get('/admin/stats.php')->text(), 'ไม่มีการสำรองข้อมูลสำเร็จมาแล้ว'); $t->has('การ์ดสถานะเป็นสีเตือน', $a->get('/admin/backups.php')->text(), 'เกินเกณฑ์เตือน');
        $r = $c->get("/backup_cron.php?token=$tok&force=1"); $t->has('force=1 สำรองได้ทันที', $r->body, 'OK '); $t->lacks('แถบเตือนหายไป', $a->get('/admin/stats.php')->text(), 'ไม่มีการสำรองข้อมูลสำเร็จมาแล้ว');
        $t->setConfig(['backup.enabled' => false]); $t->has('ปิดการสำรอง → ไม่ทำงาน', $c->get("/backup_cron.php?token=$tok&force=1")->body, 'FAIL'); $t->setConfig(['backup.enabled' => true]);
        $t->setConfig(['backup.cron_token' => 'short']); $t->status('โทเคนสั้นเกินไปถือว่าไม่ได้ตั้ง', $c->get('/backup_cron.php?token=short'), 403);
    });

    $s->test('อัปเดตฐานข้อมูล: ตรวจพบคอลัมน์ที่ขาด → แถบเตือน → อัปเดตแล้วหาย (ไม่ลบข้อมูลเดิม)', function (T $t) {
        $t->reset(); $a = $t->admin(); [$u, $id] = $t->makeApplicant(1);
        $t->has('ปกติ: ไม่มีแถบเตือน', 'x' . $a->get('/admin/index.php')->text(), 'x'); $t->lacks('ไม่มีคำเตือนอัปเดต', $a->get('/admin/index.php')->text(), 'ฐานข้อมูลยังไม่ได้อัปเดต');
        $t->exec('ALTER TABLE applications DROP COLUMN doc_monk'); $t->exec('ALTER TABLE programs DROP COLUMN report_note');
        $t->has('ขาดคอลัมน์ → แถบเตือน', $a->get('/admin/stats.php')->text(), 'ฐานข้อมูลยังไม่ได้อัปเดต'); $t->eq('รายงานคอลัมน์ที่ขาด', true, in_array('applications.doc_monk', schema_pending(), true) && in_array('programs.report_note', schema_pending(), true));
        $page = $a->get('/admin/migrate.php'); $t->has('หน้าอัปเดตแสดงรายการ', $page->text(), 'applications.doc_monk');
        $r = $a->submit('/admin/migrate.php', [], [], '/admin/migrate.php'); $t->has('อัปเดตเรียบร้อย', $t->followFlash($a, $r), 'อัปเดตฐานข้อมูลเรียบร้อย');
        $t->eq('ไม่มีรายการค้าง', [], schema_pending()); $t->eq('ข้อมูลเดิมยังอยู่', 1, (int)$t->val('SELECT COUNT(*) FROM applications')); $t->lacks('แถบเตือนหาย', $a->get('/admin/stats.php')->text(), 'ฐานข้อมูลยังไม่ได้อัปเดต');
        $t->has('อัปเดตซ้ำ → ไม่ทำอะไร', $t->followFlash($a, $a->submit('/admin/migrate.php', [], [], '/admin/migrate.php')), 'เป็นปัจจุบันแล้ว');
        $t->status('ผู้สมัครเข้าหน้า migrate ไม่ได้', $u->get('/admin/migrate.php'), 302);
    });
};

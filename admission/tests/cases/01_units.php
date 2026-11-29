<?php
/** @group 1. หน่วยย่อย (Unit): ฟังก์ชันหลักของระบบ */
return function (Suite $s) {
    putenv('ADMISSION_CONFIG=' . $s->env->configPath);
    require_once __DIR__ . '/../lib/unit_boot.php';

    $s->test('วันที่ไทย / รูปแบบข้อความ', function (T $t) {
        $t->eq('thai_date', '29 พ.ย. 2569', thai_date('2026-11-29'));
        $t->eq('thai_date เวลา', '1 ม.ค. 2570 เวลา 09:05 น.', thai_date('2027-01-01 09:05:00', true));
        $t->eq('thai_date ว่าง', '-', thai_date(null));
        $t->eq('thai_date_long', 'วันอาทิตย์ที่ 29 พฤศจิกายน 2569', thai_date_long('2026-11-29'));
        $t->eq('hm', '09:30', hm('09:30:00'));
        $t->eq('exam_time_range', '09:00–12:00 น.', exam_time_range(['start_time' => '09:00:00', 'end_time' => '12:00:00']));
        $t->eq('exam_time_range ไม่มีเวลาจบ', '09:00 น.', exam_time_range(['start_time' => '09:00:00', 'end_time' => null]));
        $t->eq('money', '1,500.00', money(1500));
        $t->eq('mask_name', 'นายสมชาย ใ***', mask_name('นาย', 'สมชาย', 'ใจดี'));
        $t->eq('mask_name ไม่มีนามสกุล', 'นายสมชาย', mask_name('นาย', 'สมชาย', ''));
        $t->eq('mask_nid', '1-xxxx-xxxxx-23-4', mask_nid('1234567890234'));
        $t->eq('mask_nid ผิดรูปแบบ', '-', mask_nid('123'));
        $t->eq('e() escape', '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', e('<script>alert("x")</script>'));
    });

    $s->test('จำนวนเงินเป็นตัวอักษรไทย', function (T $t) {
        foreach ([[200, 'สองร้อยบาทถ้วน'], [1500, 'หนึ่งพันห้าร้อยบาทถ้วน'], [121, 'หนึ่งร้อยยี่สิบเอ็ดบาทถ้วน'], [10, 'สิบบาทถ้วน'], [11, 'สิบเอ็ดบาทถ้วน'], [21, 'ยี่สิบเอ็ดบาทถ้วน'],
                 [100000, 'หนึ่งแสนบาทถ้วน'], [2021.5, 'สองพันยี่สิบเอ็ดบาทห้าสิบสตางค์'], [0, 'ศูนย์บาทถ้วน'], [0.25, 'ศูนย์บาทยี่สิบห้าสตางค์'], [1000000, 'หนึ่งล้านบาทถ้วน']] as [$n, $txt])
            $t->eq("thai_baht_text($n)", $txt, thai_baht_text($n));
    });

    $s->test('เลขบัตรประชาชน (checksum)', function (T $t) {
        $t->ok('เลขที่ถูกต้อง', valid_thai_nid($t->nid(1)) && valid_thai_nid($t->nid(99999)));
        $bad = $t->nid(1); $bad[12] = (string)(((int)$bad[12] + 1) % 10);
        $t->ok('checksum ผิด', !valid_thai_nid($bad));
        $t->ok('12 หลัก', !valid_thai_nid(substr($t->nid(1), 0, 12)));
        $t->ok('มีตัวอักษร', !valid_thai_nid('12345678901A3'));
        $t->ok('ว่าง', !valid_thai_nid(''));
    });

    $s->test('รหัสผ่าน: เกณฑ์ขั้นต่ำ', function (T $t) {
        $t->ok('สั้นเกินไป', password_ok('Ab1') !== null);
        $t->ok('ไม่มีตัวเลข', password_ok('abcdefghij') !== null);
        $t->ok('ไม่มีตัวอักษร', password_ok('1234567890') !== null);
        $t->eq('ผ่าน', null, password_ok('Passw0rdX'));
    });

    $s->test('การเข้ารหัสเลขบัตร AES-256-GCM', function (T $t) {
        $n = $t->nid(7); $c1 = enc_value($n); $c2 = enc_value($n);
        $t->ok('ถอดรหัสกลับได้', dec_value($c1) === $n);
        $t->ok('IV สุ่ม: ciphertext ต่างกันทุกครั้ง', $c1 !== $c2);
        $t->ok('ไม่มีเลขจริงใน ciphertext', !str_contains(base64_decode($c1), $n));
        $raw = base64_decode($c1); $raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 1);
        $t->eq('ถูกแก้ไข → ถอดไม่ได้ (คืนค่าว่าง)', '', dec_value(base64_encode($raw)));
        $t->eq('ข้อมูลว่าง', '', dec_value(null)); $t->eq('ข้อมูลสั้นผิดปกติ', '', dec_value('abc'));
        $t->ok('hash คงที่และแยกคนละเลข', hash_value($n) === hash_value($n) && hash_value($n) !== hash_value($t->nid(8)) && strlen(hash_value($n)) === 64);
    });

    $s->test('PromptPay QR: CRC และโครงสร้าง', function (T $t) {
        $t->eq('CRC16-CCITT มาตรฐาน', '29B1', crc16_ccitt('123456789'));
        $p = promptpay_payload('081-234-5678', 200);
        $t->matches('ขึ้นต้นด้วยหัวมาตรฐาน', '/^00020101021229370016A00000067701011101130066812345678/', $p);
        $t->has('มียอดเงิน 200.00', $p, '5406200.00'); $t->has('สกุลเงินบาท (764)', $p, '5303764'); $t->has('ประเทศ TH', $p, '5802TH');
        $t->eq('CRC ที่ท้ายถูกต้อง', crc16_ccitt(substr($p, 0, -4)), substr($p, -4));
        $t->has('ไม่ระบุยอด = static (11)', (string)promptpay_payload('0812345678'), '010211');
        $t->has('ระบุยอด = dynamic (12)', $p, '010212');
        $t->has('เลข 13 หลัก = ประเภท 02', (string)promptpay_payload('0105500000001', 1), '02130105500000001');
        $t->eq('ความยาวผิด → null', null, promptpay_payload('12345'));
    });

    $s->test('ตารางสถานะ/ป้ายกำกับครบถ้วน', function (T $t) {
        foreach (array_keys(STATUS_LABELS) as $k) $t->ok("สถานะ $k มีคำอธิบายและสี", isset(STATUS_HELP[$k], STATUS_COLORS[$k]));
        foreach (array_keys(RESULT_LABELS) as $k) $t->ok("ผล $k มีสี", isset(RESULT_COLORS[$k]));
        foreach (array_keys(PAY_LABELS) as $k) $t->ok("การชำระ $k มีสี", isset(PAY_COLORS[$k]));
        $t->ok('badge เป็น HTML ปลอดภัย', !str_contains(status_badge('pending'), '<script'));
    });

    $s->test('เอกสารประกอบการสมัคร 8 รายการ + เงื่อนไข', function (T $t) {
        $docs = application_docs();
        $t->eq('มี 8 รายการ', 8, count($docs));
        $t->eq('เลขลำดับ 1–8', range(1, 8), array_column($docs, 'n'));
        $t->eq('รายการที่ 1 ระบบสร้างให้', 'auto', $docs[0]['req']);
        $by = array_column($docs, null, 'key');
        $t->ok('ทั่วไป: บรรพชิต/เปลี่ยนชื่อไม่บังคับ', !doc_required($by['monk'], 'นางสาว', false) && !doc_required($by['namechange'], 'นาย', false));
        $t->ok('พระ/สามเณร: เอกสารบรรพชิตบังคับ', doc_required($by['monk'], 'พระ', false) && doc_required($by['monk'], 'สามเณร', false));
        $t->ok('เปลี่ยนชื่อ: บังคับ', doc_required($by['namechange'], 'นาย', true));
        $t->ok('รูปถ่ายรับเฉพาะรูปภาพ', array_keys($by['photo']['mimes']) === ['image/jpeg', 'image/png']);
        $t->ok('เอกสารอื่นรับ PDF/JPG/PNG', isset($by['idcard']['mimes']['application/pdf'], $by['idcard']['mimes']['image/png']));
        $t->eq('app_doc_links เฉพาะที่แนบ', [['สำเนาทะเบียนบ้าน', 'housereg']], app_doc_links(['doc_housereg' => 'x.pdf']));
        $t->ok('ชุดสี 4 สีวน', doc_tone(0) === doc_tone(4) && doc_tone(0) !== doc_tone(1));
    });

    $s->test('ค่าธรรมเนียมและช่วงรับสมัคร', function (T $t) {
        $t->ok('เก็บค่าสมัคร (config=200)', fee_enabled('application') && fee_amount('application') === 200.0);
        $GLOBALS['CFG']['payment']['enrollment_fee'] = 0;
        $t->ok('ใส่ 0 = ไม่เก็บ', !fee_enabled('enrollment'));
        $GLOBALS['CFG']['payment']['enrollment_fee'] = 150;
        $t->eq('sql_paid เมื่อเก็บค่าสมัคร', true, str_contains(sql_paid('a'), "pm.status='verified'"));
        $GLOBALS['CFG']['payment']['application_fee'] = 0;
        $t->eq('sql_paid เมื่อไม่เก็บ', '1=1', sql_paid('a')); $GLOBALS['CFG']['payment']['application_fee'] = 200;
        $t->ok('cycle_open ช่วงปัจจุบัน', cycle_open());
        $GLOBALS['CFG']['cycle']['open'] = '2099-01-01 00:00:00'; $t->ok('ยังไม่เปิด', !cycle_open()); $GLOBALS['CFG']['cycle']['open'] = '2020-01-01 00:00:00';
        $t->ok('ช่วงรายงานตัว: ไม่ตั้ง = เปิดเสมอ', in_report_window(['report_open' => null, 'report_close' => null]));
        $t->ok('ช่วงรายงานตัว: ปิดแล้ว', !in_report_window(['report_open' => null, 'report_close' => '2020-01-01']));
        $t->ok('ช่วงรายงานตัว: ยังไม่เปิด', !in_report_window(['report_open' => '2099-01-01', 'report_close' => null]));
        $t->ok('results_published', results_published(['results_published_at' => '2020-01-01 00:00:00']) && !results_published(['results_published_at' => null]) && !results_published(['results_published_at' => '2099-01-01 00:00:00']) && !results_published(null));
    });

    $s->test('อีเมลทางการ: เทมเพลตครบและปลอดภัย (XSS)', function (T $t) {
        $evil = '<img src=x onerror=alert(1)>';
        $app = ['prefix' => 'นาย', 'first_name' => $evil, 'last_name' => 'ทดสอบ', 'app_no' => 'MCUPR70-00001', 'submitted_at' => '2027-01-01 10:00:00', 'result' => 'passed', 'result_rank' => null, 'result_note' => $evil, 'program_id' => 1];
        $sess = ['title' => $evil, 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00:00', 'end_time' => null, 'venue' => $evil, 'room' => '1', 'note' => $evil];
        $pay = ['kind' => 'application', 'amount' => '200', 'receipt_no' => 'RC70-00001', 'paid_at' => '2027-01-01 10:00:00', 'reject_reason' => $evil];
        $mails = ['verify' => mail_verify($evil, 'http://x/verify.php?t=abc'), 'submitted' => mail_submitted([], $app, $evil), 'status' => mail_status($app, 'revision', $evil), 'reset' => mail_reset($evil, 'http://x/r'),
                  'exam' => mail_exam($app, $sess, 5), 'result' => mail_result($app, $evil), 'payok' => mail_payment_verified($app, $pay), 'payno' => mail_payment_rejected($app, $pay),
                  'rep_ok' => mail_reportin_ok($app, $evil, '7000001', $evil), 'rep_rev' => mail_reportin_revision($app, $evil), 'rep_rem' => mail_reportin_reminder($app, ['report_open' => null, 'report_close' => '2027-03-01', 'report_note' => $evil])];
        foreach ($mails as $k => [$subj, $html, $text]) {
            $t->ok("$k: มีหัวเรื่อง/HTML/ข้อความธรรมดา", $subj !== '' && str_contains($html, '</html>') && trim($text) !== '');
            $t->lacks("$k: ไม่มี tag อันตรายที่ยังไม่ escape", $html, '<img src=x');
            $t->ok("$k: เป็นแบบทางการ (เรียน…/ขอแสดงความนับถือ)", str_contains($html, 'เรียน') && str_contains($html, 'ขอแสดงความนับถือ'));
            $t->has("$k: มีโลโก้มหาวิทยาลัย", $html, 'assets/logo-crest.png');
        }
        $t->has('ยืนยันอีเมล: มีปุ่มและลิงก์ใช้ได้ 24 ชั่วโมง', $mails['verify'][1], '24 ชั่วโมง');
        $t->has('ผลสอบ: สถานะผ่าน', $mails['result'][1], 'ผ่านการคัดเลือก');
        $t->has('รหัสนิสิตอยู่ในอีเมลรายงานตัว', $mails['rep_ok'][2], '7000001');
    });

    $s->test('อีเมล: โครงสร้าง MIME และการป้องกัน header injection', function (T $t) {
        $m = build_mime("a@example.com", "ชื่อ\r\nBcc: evil@example.com", "หัวเรื่องภาษาไทยที่ยาวมากมากมากมากมากมากมากมากมากมากมากมากมาก\r\nBcc: x@y.z", '<p>ทดสอบ</p>', 'ทดสอบ');
        $t->lacks('ไม่มี header Bcc แทรก', $m['data'], "\nBcc:");
        $t->ok('multipart/alternative', str_contains($m['data'], 'multipart/alternative'));
        foreach (explode("\n", str_replace("\r", '', $m['data'])) as $line) { if (preg_match('/=\?UTF-8\?B\?(.+?)\?=/', $line, $mm)) $t->ok('encoded-word ไม่เกิน 75 ตัวอักษร', strlen($mm[0]) <= 75, strlen($mm[0]) . ''); }
        $t->ok('เนื้อหา base64 ถอดกลับได้', str_contains($m['data'], base64_encode('ทดสอบ')));
    });

    $s->test('migrate: โครงสร้างฐานข้อมูลครบ (ไม่มีรายการค้าง)', function (T $t) {
        $t->eq('schema_pending ว่าง', [], schema_pending());
        $t->eq('schema_migrate ไม่ทำอะไร', [], schema_migrate());
    });

    $s->test('สำรองข้อมูล: นโยบายเก็บรักษา', function (T $t) {
        $ids = []; $d = new DateTime('2027-03-31 02:00:00');
        for ($i = 0; $i < 120; $i++) { $ids[] = $d->format('Ymd_His'); $d->modify('-1 day'); }
        $p = bk_retention_plan($ids, 7, 4, 6);
        $t->ok('เก็บล่าสุด 7 ชุด', count(array_intersect(array_slice($ids, 0, 7), $p['keep'])) === 7);
        $t->ok('จำนวนที่เก็บไม่เกิน 7+4+6 และมากกว่า 7', count($p['keep']) <= 17 && count($p['keep']) > 7);
        $t->ok('เก็บ + ลบ = ทั้งหมด ไม่ซ้ำกัน', count($p['keep']) + count($p['delete']) === 120 && !array_intersect($p['keep'], $p['delete']));
        $t->eq('ชุดเดียว ไม่ลบ', [[], ['20270101_020000']], [bk_retention_plan(['20270101_020000'], 7, 4, 6)['delete'], bk_retention_plan(['20270101_020000'], 7, 4, 6)['keep']]);
        $t->ok('keep_last=0 ยังเก็บชุดล่าสุด', in_array('20270102_020000', bk_retention_plan(['20270101_020000', '20270102_020000'], 0, 0, 0)['keep'], true));
        $t->ok('ตรวจรหัสชุด', bk_valid_id('20270101_020000') && !bk_valid_id('../etc') && !bk_valid_id('20270101_02000') && !bk_valid_id('20270101_020000/..'));
    });

    $s->test('สำรองข้อมูล: tar.gz (ชื่อยาว/ไทย/ไฟล์ใหญ่/กันเส้นทางอันตราย/ไฟล์ตัดทอน)', function (T $t) {
        $src = $t->env->tmp . '/tar_src'; $t->rmtree($src);
        $deep = $src . '/' . str_repeat('d', 60) . '/' . str_repeat('e', 60); mkdir($deep, 0777, true);
        file_put_contents($deep . '/' . str_repeat('f', 90) . '.txt', 'long path'); file_put_contents($src . '/ไฟล์ ภาษาไทย.txt', 'สวัสดี');
        file_put_contents($src . '/empty.bin', ''); file_put_contents($src . '/exact512.bin', random_bytes(512));
        $fh = fopen($src . '/big.bin', 'wb'); for ($i = 0; $i < 20; $i++) fwrite($fh, random_bytes(1048576)); fclose($fh);
        $out = $t->env->tmp . '/tar_out.tar.gz'; $m0 = memory_get_peak_usage(true);
        $r = bk_tar_dir($src, 'uploads', $out);
        $t->eq('นับไฟล์/ขนาด', [5, 20 * 1048576 + 512 + 9 + strlen('สวัสดี')], [$r['files'], $r['bytes']]);
        $t->ok('ใช้หน่วยความจำน้อย (<20 MB)', memory_get_peak_usage(true) - $m0 < 20 * 1048576);
        $ext = $t->env->tmp . '/tar_ext'; $t->rmtree($ext); mkdir($ext);
        exec('tar xzf ' . escapeshellarg($out) . ' -C ' . escapeshellarg($ext) . ' 2>&1', $o, $rc);
        $t->eq('คำสั่ง tar ของระบบแตกไฟล์ได้', 0, $rc);
        exec('diff -r ' . escapeshellarg($src) . ' ' . escapeshellarg($ext . '/uploads') . ' 2>&1', $o2, $rc2); $t->eq('เนื้อหาตรงกับต้นฉบับ', 0, $rc2);
        $mine = $t->env->tmp . '/tar_mine'; $t->rmtree($mine); $n = bk_restore_files($out, $mine);
        exec('diff -r ' . escapeshellarg($src) . ' ' . escapeshellarg($mine . '/uploads') . ' 2>&1', $o3, $rc3); $t->ok('ตัวแตกไฟล์ของระบบถูกต้อง', $rc3 === 0 && $n === 5);
        $evil = $t->env->tmp . '/evil.tar'; $f = fopen($evil, 'wb'); fwrite($f, bk_tar_header('uploads/../../evil.txt', 4, time(), false) . 'evil' . str_repeat("\0", 508) . str_repeat("\0", 1024)); fclose($f);
        try { bk_restore_files($evil, $t->env->tmp . '/evil_dest'); $t->ok('ปฏิเสธ path traversal', false); } catch (Throwable $e) { $t->ok('ปฏิเสธ path traversal', !file_exists($t->env->tmp . '/evil.txt') && !file_exists($t->env->tmp . '/evil_dest/evil.txt')); }
        $gz = file_get_contents($out); file_put_contents($t->env->tmp . '/trunc.tar.gz', substr($gz, 0, intdiv(strlen($gz), 2)));
        try { bk_tar_walk($t->env->tmp . '/trunc.tar.gz', function () {}); $t->ok('ตรวจพบ tar ถูกตัดทอน', false); } catch (Throwable $e) { $t->ok('ตรวจพบ tar ถูกตัดทอน', true); }
        $t->rmtree($src); $t->rmtree($ext); $t->rmtree($mine);
    });

    $s->test('สำรองข้อมูล: เข้ารหัส AES-256 + HMAC (ทุกขนาดขอบเขต/แก้ไข/รหัสผิด)', function (T $t) {
        $d = $t->env->tmp; $f = "$d/e.bin"; $e = "$d/e.enc"; $o = "$d/e.dec";
        foreach ([0, 1, 15, 16, 17, 1048575, 1048576, 1048577, 3145728] as $sz) {
            file_put_contents($f, $sz ? random_bytes($sz) : ''); clearstatcache();
            bk_encrypt_file($f, $e, 'pw'); bk_decrypt_file($e, $o, 'pw');
            $t->ok("ขนาด $sz ไบต์: เข้ารหัส-ถอดกลับเหมือนเดิม", hash_file('sha256', $f) === hash_file('sha256', $o));
        }
        file_put_contents($f, 'ข้อมูลลับ MCUPR70-00001'); bk_encrypt_file($f, $e, 'right');
        $t->ok('ไม่มีข้อความจริงในไฟล์เข้ารหัส', !str_contains(file_get_contents($e), 'MCUPR70'));
        $t->ok('รหัสถูก: HMAC ผ่าน', bk_enc_verify($e, 'right')); $t->ok('รหัสผิด: HMAC ไม่ผ่าน', !bk_enc_verify($e, 'wrong'));
        $b = file_get_contents($e); $b[50] = chr(ord($b[50]) ^ 1); file_put_contents("$d/tampered.enc", $b);
        try { bk_decrypt_file("$d/tampered.enc", $o, 'right'); $t->ok('ไฟล์ถูกแก้ไขต้องถูกปฏิเสธ', false); } catch (Throwable $x) { $t->ok('ไฟล์ถูกแก้ไขต้องถูกปฏิเสธ', true); }
        foreach (['e.bin', 'e.enc', 'e.dec', 'tampered.enc'] as $x) @unlink("$d/$x");
    });

    $s->test('สำรองข้อมูล: parser ของ INSERT (เครื่องหมายคำพูด/วงเล็บใน string)', function (T $t) {
        $t->eq('นับ tuple', 3, bk_count_tuples("INSERT INTO `t` (`a`,`b`) VALUES (1,'a),(b'),(2,'it''s (x)'),(3,'back\\\\');\n"));
        $t->eq('แถวเดียว', 1, bk_count_tuples("INSERT INTO `t` (`a`) VALUES ('x');\n"));
        foreach (['db.sql', 'db.sql.gz'] as $n) { $f = $t->env->tmp . '/' . $n; $w = new BkStream($f, 'w'); $w->write("line1\nline2\n"); $w->close(); $r = new BkStream($f, 'r'); $t->eq("BkStream $n อ่านบรรทัด", ["line1\n", "line2\n", null], [$r->gets(), $r->gets(), $r->gets()]); $r->close(); @unlink($f); }
    });
    $s->test('ไม่มีอิโมจิในโค้ดหน้าเว็บ — ใช้ Feather Icons (icon()) แทน', function (T $t) {
        $re = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{2300}-\x{23FF}\x{2190}-\x{21FF}\x{FE0F}]/u'; $bad = [];
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APP_ROOT, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) { $p = $f->getPathname(); if (!preg_match('/\.(php|js)$/', $p) || str_contains($p, '/tests/') || str_contains($p, '/storage/') || str_contains($p, '/assets/vendor/')) continue;
            foreach (file($p) as $i => $line) { $code = preg_replace('~^\s*(//|\*|/\*|#).*$~', '', $line); $code = preg_replace('~\s//\s.*$~u', '', $code); if (preg_match($re, $code, $m) && !preg_match('/audit\(|fwrite|echo .*STDERR/', $code)) $bad[] = substr($p, strlen(APP_ROOT) + 1) . ':' . ($i + 1) . ' ' . $m[0]; } }
        $t->eq('ไม่พบอิโมจิ/ลูกศรสัญลักษณ์ในซอร์ส', [], $bad);
        $t->ok('icon() ใช้งานได้ + ชื่อที่ไม่มีคืนค่าว่าง', str_contains(icon('check'), '<svg') && icon('no-such-icon') === '');
    });
};

<?php
/** @group 21. ระบบส่งอีเมล: SMTP จริงกับเซิร์ฟเวอร์จำลอง, ผู้ส่งที่ใช้จริง, TLS, mail(), หน้าตรวจระบบอีเมล */
return function (Suite $s) {
    $tmp = sys_get_temp_dir() . '/mailt_' . bin2hex(random_bytes(4)); @mkdir($tmp, 0777, true);
    /** รันตัวส่งอีเมลในกระบวนการลูก (กับเซิร์ฟเวอร์จำลองที่รับในกระบวนการนี้) @return array{0:array,1:?FakeSmtp} */
    $run = function (T $t, array $mail, ?FakeSmtp $srv = null, array $extra = [], array $ini = [], array $env = []) use ($tmp): array {
        $cmd = [PHP_BINARY, ...$ini, __DIR__ . '/../lib/mail_child.php', json_encode(['mail' => $mail, 'storage' => $tmp] + $extra, JSON_UNESCAPED_UNICODE)];
        $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, array_merge(getenv(), ['ADMISSION_CONFIG' => $t->env->configPath], $env));
        if ($srv) $srv->serve(8);
        $out = stream_get_contents($pipes[1]); fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
        return [json_decode($out, true) ?: ['ok' => null, 'err' => 'ผลลัพธ์ไม่ใช่ JSON: ' . $out, 'trace' => []], $srv];
    };
    $base = fn(int $port, array $o = []) => $o + ['driver' => 'smtp', 'host' => '127.0.0.1', 'port' => $port, 'encryption' => 'none', 'username' => 'admission@example.org', 'password' => 'S3cret!pw', 'from_email' => 'admission@example.org', 'from_name' => 'ทดสอบ', 'reply_to' => 'admission@example.org'];

    $s->test('ผู้ส่งที่ใช้จริง/โดเมนเว็บ/ตรวจที่อยู่ (ตรรกะล้วน)', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php';
        $old = $GLOBALS['CFG'];
        $set = function (array $mail, string $base = '') { $GLOBALS['CFG']['mail'] = $mail; $GLOBALS['CFG']['base_url'] = $base; };
        foreach (['a@b.co', 'x.y+z@mcu.ac.th'] as $ok) $t->ok("ที่อยู่ถูก: $ok", mail_valid_address($ok));
        foreach (['', 'a', "a@b.com\r\nBcc: x@y.com", 'a b@c.com', '<a@b.com>', 'a@b'] as $bad) $t->ok('ที่อยู่ผิด: ' . json_encode($bad), !mail_valid_address($bad));
        foreach (['https://admission.mcu.ac.th/x' => 'mcu.ac.th', 'https://phrae.mcu.ac.th' => 'mcu.ac.th', 'https://hr.example.co.th/' => 'example.co.th', 'https://a.b.example.com' => 'example.com', 'http://localhost:8080' => '', 'http://127.0.0.1' => '', '' => ''] as $u => $d) { $set([], (string)$u); $t->eq("โดเมนเว็บ: $u", $d, mail_site_domain()); }
        $set(['driver' => 'smtp', 'from_email' => 'admission@mcu.ac.th', 'username' => 'box@gmail.com']); $t->eq('from_email ใช้ได้ → ใช้ตามที่ตั้ง', 'admission@mcu.ac.th', mail_effective_from());
        $set(['driver' => 'smtp', 'from_email' => 'x@localhost', 'username' => 'box@mcu.ac.th']); $t->eq('from_email เป็น localhost → ใช้อีเมลกล่อง SMTP', 'box@mcu.ac.th', mail_effective_from());
        $set(['driver' => 'smtp', 'from_email' => 'x@example.com', 'username' => 'box']); $t->eq('ตัวอย่าง example.com + username ไม่ใช่อีเมล → คงค่าเดิม', 'x@example.com', mail_effective_from());
        $set(['driver' => 'smtp', 'from_email' => 'x@localhost', 'username' => '', 'from_auto' => true], 'https://admission.mcu.ac.th/'); $t->eq('เปิด from_auto → no-reply@โดเมนเว็บ', 'no-reply@mcu.ac.th', mail_effective_from());
        $set(['driver' => 'smtp', 'from_email' => 'x@localhost', 'username' => ''], 'https://admission.mcu.ac.th/'); $t->eq('ไม่เปิด from_auto → ไม่เดา', 'x@localhost', mail_effective_from());
        $set(['driver' => 'mail', 'from_email' => 'x@localhost', 'username' => 'box@mcu.ac.th']); $t->eq('โหมด mail() ไม่หยิบ username ของ SMTP', 'x@localhost', mail_effective_from());
        $set(['driver' => 'smtp', 'from_email' => 'admission@mcu.ac.th']); $t->eq('โดเมน EHLO/Message-ID = โดเมนผู้ส่ง', 'mcu.ac.th', mail_from_domain());
        $t->eq('ปิดรหัสผ่านในบทสนทนา AUTH PLAIN', 'AUTH PLAIN ***', mail_trace_redact('AUTH PLAIN AGFAYi5jb20AcGFzcw=='));
        $t->eq('ปิดรหัสผ่านบรรทัด AUTH LOGIN', '*** (credentials)', mail_trace_redact('UzNjcmV0IXB3cGFzc3dvcmQ='));
        $t->has('คำแนะนำ: 535', mail_advice('SMTP: 535 5.7.8 Authentication failed'), 'ชื่อผู้ใช้หรือรหัสผ่าน'); $t->has('คำแนะนำ: ต่อไม่ได้', mail_advice('เชื่อมต่อ SMTP ไม่ได้ (x:587): refused'), 'พอร์ต'); $t->has('คำแนะนำ: TLS', mail_advice('เริ่มการเข้ารหัส TLS ไม่สำเร็จ'), 'verify_peer'); $t->eq('ไม่มีคำแนะนำเฉพาะ', '', mail_advice('อะไรก็ไม่รู้'));
        $GLOBALS['CFG'] = $old;
    });

    $s->test('SMTP: ส่งสำเร็จ (AUTH PLAIN, EHLO ด้วยโดเมนผู้ส่ง, ส่วนหัวมาตรฐาน, ไม่รั่วรหัสผ่าน)', function (T $t) use ($run, $base) {
        $srv = new FakeSmtp(); [$r] = $run($t, $base($srv->port), $srv);
        $t->ok('ส่งสำเร็จ', $r['ok'] === true, json_encode($r, JSON_UNESCAPED_UNICODE)); $t->eq('AUTH PLAIN ผู้ใช้/รหัสผ่านถูกต้อง', "\0admission@example.org\0S3cret!pw", $srv->auth);
        $t->eq('EHLO ใช้โดเมนผู้ส่ง ไม่ใช่ชื่อเครื่อง', 'example.org', $srv->ehlo); $t->eq('MAIL FROM ตรงผู้ส่งที่ใช้จริง', 'MAIL FROM:<admission@example.org>', $srv->mailFrom);
        $m = $srv->data; foreach (['From: ', '<admission@example.org>', 'Date: ', 'Message-ID: <', '@example.org>', 'MIME-Version: 1.0', 'To: ', '<someone@gmail.com>', 'Subject: ', 'Reply-To: <admission@example.org>', 'Auto-Submitted: auto-generated', 'X-Auto-Response-Suppress: All', 'multipart/alternative', 'text/plain', 'text/html'] as $h) $t->has("ข้อความมี $h", $m, $h);
        $t->has('ชื่อหัวเรื่อง/ผู้ส่งเข้ารหัส UTF-8 (ไม่มีตัวอักษรไทยดิบ)', $m, '=?UTF-8?'); $t->ok('ไม่มีตัวอักษรไทยดิบในส่วนหัว', !preg_match('/[\x{0E00}-\x{0E7F}]/u', explode("\r\n\r\n", $m)[0]));
        $t->ok('บทสนทนาไม่มีรหัสผ่าน', !str_contains(json_encode($r['trace'], JSON_UNESCAPED_UNICODE), 'S3cret') && !str_contains(json_encode($r['trace']), base64_encode("\0admission@example.org\0S3cret!pw")));
        $t->ok('บทสนทนามี AUTH PLAIN ***', in_array('C: AUTH PLAIN ***', $r['trace'], true));
        $srv2 = new FakeSmtp(plainOnly: true); [$r2] = $run($t, $base($srv2->port), $srv2); $t->ok('เซิร์ฟเวอร์รองรับแค่ AUTH LOGIN → ใช้ LOGIN สำเร็จ', $r2['ok'] === true && $srv2->auth === "\0admission@example.org\0S3cret!pw", json_encode($r2, JSON_UNESCAPED_UNICODE));
    });

    $s->test('SMTP: ผู้ส่งไม่ถูกต้อง → ใช้อีเมลกล่องที่ล็อกอิน / from_auto / ไม่มีผู้ส่งที่ใช้ได้', function (T $t) use ($run, $base) {
        $srv = new FakeSmtp(); [$r] = $run($t, $base($srv->port, ['from_email' => 'no-reply@localhost', 'username' => 'box@mcu.ac.th']), $srv);
        $t->ok('ส่งสำเร็จ', $r['ok'] === true, json_encode($r, JSON_UNESCAPED_UNICODE)); $t->eq('MAIL FROM ใช้อีเมลของกล่อง SMTP', 'MAIL FROM:<box@mcu.ac.th>', $srv->mailFrom); $t->has('From: ในข้อความตรงกัน', $srv->data, '<box@mcu.ac.th>'); $t->eq('EHLO โดเมนตามผู้ส่ง', 'mcu.ac.th', $srv->ehlo);
        $srv = new FakeSmtp(); [$r] = $run($t, $base($srv->port, ['from_email' => 'no-reply@localhost', 'username' => '', 'from_auto' => true]), $srv, ['base_url' => 'https://admission.mcu.ac.th/']);
        $t->ok('from_auto สำเร็จ', $r['ok'] === true, json_encode($r, JSON_UNESCAPED_UNICODE)); $t->eq('MAIL FROM = no-reply@โดเมนเว็บ', 'MAIL FROM:<no-reply@mcu.ac.th>', $srv->mailFrom);
        [$r] = $run($t, $base(1, ['from_email' => 'no-reply@localhost', 'username' => '']));
        $t->ok('ไม่มีผู้ส่งที่ใช้ได้ → ไม่ส่ง บอกเหตุผล', $r['ok'] === false && str_contains($r['err'], 'อีเมลผู้ส่ง'), json_encode($r, JSON_UNESCAPED_UNICODE));
    });

    $s->test('SMTP: ความผิดพลาดทุกแบบแจ้งเหตุผลชัด ไม่ค้าง ไม่เปิดเผยรหัสผ่าน', function (T $t) use ($run, $base) {
        $srv = new FakeSmtp(rejectRcpt: true); [$r] = $run($t, $base($srv->port), $srv);
        $t->ok('ปลายทางปฏิเสธ (550) → ไม่สำเร็จ + เหตุผลจากเซิร์ฟเวอร์', $r['ok'] === false && str_contains($r['err'], '550'), json_encode($r, JSON_UNESCAPED_UNICODE)); $t->ok('ไม่ส่งเนื้อหา (ไม่ถึง DATA)', !in_array('DATA', $srv->log, true));
        $srv = new FakeSmtp(badAuth: true); [$r] = $run($t, $base($srv->port), $srv);
        $t->ok('รหัสผ่านผิด (535) → ไม่สำเร็จ', $r['ok'] === false && str_contains($r['err'], '535') && !str_contains($r['err'], 'S3cret'), json_encode($r, JSON_UNESCAPED_UNICODE)); $t->ok('ไม่ไปต่อถึง MAIL', !preg_grep('/^MAIL/', $srv->log));
        $t0 = microtime(true); [$r] = $run($t, $base(1)); $t->ok('เชื่อมต่อไม่ได้ → ไม่สำเร็จ + เหตุผล + เร็ว', $r['ok'] === false && str_contains($r['err'], 'เชื่อมต่อ SMTP ไม่ได้') && microtime(true) - $t0 < 10, json_encode($r, JSON_UNESCAPED_UNICODE));
        [$r] = $run($t, $base(587, ['host' => ''])); $t->ok('ยังไม่ตั้ง host → แจ้งเหตุผล', $r['ok'] === false && str_contains($r['err'], 'host'), json_encode($r, JSON_UNESCAPED_UNICODE));
        [$r] = $run($t, $base(1), null, ['to' => "evil@x.com\r\nBcc: y@z.com"]); $t->ok('ปลายทางมีอักขระควบคุม → ปฏิเสธก่อนต่อ SMTP', $r['ok'] === false && str_contains($r['err'], 'ปลายทางไม่ถูกต้อง'), json_encode($r, JSON_UNESCAPED_UNICODE));
        $srv = new FakeSmtp(); [$r] = $run($t, $base($srv->port), $srv, ['mode' => 'probe']);
        $t->ok('probe: ล็อกอินสำเร็จ แต่ไม่ส่งอีเมล', $r['ok'] === true && !preg_grep('/^(MAIL|RCPT)/', $srv->log) && !in_array('DATA', $srv->log, true) && in_array('QUIT', $srv->log, true), json_encode([$r, $srv->log], JSON_UNESCAPED_UNICODE));
    });

    $s->test('SMTP + TLS: STARTTLS (587) / SSL โดยตรง (465) / ตรวจใบรับรองเป็นค่าเริ่มต้น', function (T $t) use ($run, $base) {
        $pem = FakeSmtp::selfSignedPem(); if (!$pem) { $t->ok('(ข้าม) สร้างใบรับรองทดสอบไม่ได้', true); return; }
        $srv = new FakeSmtp($pem, starttls: true); [$r] = $run($t, $base($srv->port, ['encryption' => 'tls', 'verify_peer' => false]), $srv);
        $t->ok('STARTTLS (ปิดตรวจใบรับรองเฉพาะทดสอบ) ส่งสำเร็จ', $r['ok'] === true, json_encode([$r, $srv->log], JSON_UNESCAPED_UNICODE)); $t->ok('รหัสผ่านถูกส่งหลังเข้ารหัสแล้ว (ลำดับ: STARTTLS ก่อน AUTH)', array_search('STARTTLS', $srv->log) < array_search('AUTH', $srv->log) && $srv->auth !== '');
        $srv = new FakeSmtp($pem, implicit: true); [$r] = $run($t, $base($srv->port, ['encryption' => 'ssl', 'verify_peer' => false]), $srv); $t->ok('SSL โดยตรง (465) ส่งสำเร็จ', $r['ok'] === true && str_ends_with($srv->auth, 'S3cret!pw'), json_encode([$r, $srv->log], JSON_UNESCAPED_UNICODE));
        $srv = new FakeSmtp($pem, starttls: true); [$r] = $run($t, $base($srv->port, ['encryption' => 'tls']), $srv);
        $t->ok('ค่าเริ่มต้น: ใบรับรองเซ็นเองถูกปฏิเสธ ไม่ส่งรหัสผ่าน', $r['ok'] === false && str_contains($r['err'], 'TLS') && $srv->auth === '', json_encode([$r, $srv->log], JSON_UNESCAPED_UNICODE)); $t->has('มีคำแนะนำเรื่อง TLS', mail_advice($r['err']), 'verify_peer');
        @unlink($pem);
    });

    $s->test('mail(): ค่าเริ่มต้นไม่ใส่ -f · เปิด envelope_sender ใส่ -f · โฮสต์ปฏิเสธ -f → ลองใหม่แบบไม่ใส่', function (T $t) use ($run, $base, $tmp) {
        $sm = "$tmp/fake-sendmail.sh"; $out = "$tmp/sm.out";
        file_put_contents($sm, "#!/bin/bash\necho \"ARGS: \$*\" >> $out\nif [ -n \"\$FAILF\" ] && [[ \"\$*\" == *\"-f\"* ]]; then cat >/dev/null; exit 1; fi\ncat >> $out\n"); chmod($sm, 0755);
        $mail = ['driver' => 'mail', 'from_email' => 'admission@example.org', 'from_name' => 'ทดสอบ'];
        $go = function (array $m, bool $failF = false) use ($run, $t, $sm, $out) { @unlink($out); [$r] = $run($t, $m, null, [], ['-d', "sendmail_path=$sm -t -i"], ['FAILF' => $failF ? '1' : '']); return [$r, (string)@file_get_contents($out)]; };
        [$r, $o] = $go($mail); $t->ok('ค่าเริ่มต้น: ส่งสำเร็จ', $r['ok'] === true, json_encode($r, JSON_UNESCAPED_UNICODE) . $o); $t->ok('ไม่ใส่ -f (เหมือนพฤติกรรมที่ได้ผลกับระบบเงินเดือน)', !str_contains(explode("\n", $o)[0], '-f'), $o); $t->has('ส่วนหัวมี From / MIME-Version / Content-Type', $o, 'From: '); $t->has('มี MIME-Version', $o, 'MIME-Version: 1.0'); $t->has('มี multipart/alternative', $o, 'multipart/alternative'); foreach (['Message-ID:', 'Auto-Submitted:', 'X-Auto-Response-Suppress:'] as $no) $t->ok("โหมด mail(): ไม่ใส่ $no (ให้ MTA เติมเอง ตามระบบเงินเดือน)", !str_contains($o, $no), $o); $t->ok('โหมด mail(): ไม่ใส่ Date เอง (ไม่ซ้ำกับของ MTA)', substr_count($o, "\nDate: ") <= 1);
        [$r, $o] = $go($mail + ['envelope_sender' => true]); $t->ok('เปิด envelope_sender → ส่งสำเร็จและใส่ -f ผู้ส่ง', $r['ok'] === true && str_contains(str_replace("'", '', $o), '-fadmission@example.org'), json_encode($r) . $o);
        [$r, $o] = $go($mail + ['envelope_sender' => true], true); $t->ok('โฮสต์ปฏิเสธ -f → ลองใหม่แบบไม่ใส่ และสำเร็จ', $r['ok'] === true && substr_count($o, 'ARGS:') === 2, json_encode($r) . $o);
    });

    $s->test('หน้าตรวจระบบอีเมล: สิทธิ์ · ส่งทดสอบ (โหมด log) · ทดสอบ SMTP เมื่อไม่ใช่ smtp · ประวัติ · ไม่แสดงรหัสผ่าน', function (T $t) use ($tmp) {
        register_shutdown_function(function () use ($tmp) { foreach (glob($tmp . '/*') ?: [] as $f) @unlink($f); @rmdir($tmp); });
        $t->reset(); $u = $t->registerUser('mc0@example.com');
        $t->redirect('ผู้สมัครเข้าไม่ได้', $u->get('/admin/mail_check.php'), 'admin/login.php'); $t->redirect('คนทั่วไปส่งไม่ได้', $t->client()->post('/admin/mail_check.php', ['act' => 'send', 'to' => 'x@y.com']), 'admin/login.php');
        $a = $t->admin(); $r = $a->get('/admin/mail_check.php'); $t->status('ผู้ดูแลเข้าได้', $r, 200); $x = $r->text();
        foreach (['ตรวจระบบอีเมล', 'การตั้งค่าที่ระบบใช้อยู่', 'ผู้ส่งที่ใช้จริง', 'ทดสอบเชื่อมต่อ SMTP', 'ทดสอบพอร์ตขาออก', 'ตรวจ DNS', 'ส่งอีเมลทดสอบไปที่', 'ประวัติความพยายามส่งล่าสุด', 'อีเมลที่ส่งไม่สำเร็จล่าสุด'] as $n) $t->has("มี $n", $x, $n);
        $t->has('โหมด log แจ้งว่าไม่ส่งออกจริง', $x, 'ไม่ส่งออกจริง'); $t->ok('ปุ่มทดสอบ SMTP ปิดเมื่อไม่ใช่ smtp', (bool)preg_match('~<button name="act" value="probe"[^>]*disabled~', $r->body));
        $t->clearMail();
        $res = $a->submit('/admin/mail_check.php', ['act' => 'send', 'to' => 'tester@example.com'], [], '/admin/mail_check.php'); $t->status('ส่งทดสอบตอบหน้าผลลัพธ์', $res, 200); $t->has('แจ้งสำเร็จ (โหมด log)', $res->text(), 'storage/mail.log'); $t->ok('อีเมลทดสอบถูกบันทึกจริง', count($t->mailsWith('ทดสอบการส่งอีเมล', 'tester@example.com')) >= 1);
        $t->has('ที่อยู่ไม่ถูกต้อง → แจ้ง', $a->submit('/admin/mail_check.php', ['act' => 'send', 'to' => 'ไม่ใช่อีเมล'], [], '/admin/mail_check.php')->text(), 'กรอกอีเมลปลายทางให้ถูกต้อง');
        $res = $a->submit('/admin/mail_check.php', ['act' => 'probe'], [], '/admin/mail_check.php'); $t->has('probe เมื่อไม่ใช่ smtp → บอกว่าไม่มีการเชื่อมต่อ', $res->text(), 'ไม่ใช่ smtp');
        $p = $a->get('/admin/mail_check.php'); $t->has('ประวัติแสดงโดเมนปลายทางเท่านั้น', $p->text(), '*@example.com'); $t->lacks('ประวัติไม่แสดงอีเมลเต็ม', $p->body, 'tester@example.com');
        $t->ok('audit mail_check', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='mail_check'") >= 2); $t->lacks('ไม่แสดงรหัสผ่านใน config', $p->body, 'SMTP_PASSWORD');
        $t->exec("INSERT INTO email_log (to_email, subject, ok, error, created_at) VALUES ('somchai@gmail.com','ทดสอบล้มเหลว',0,'SMTP: 550 mailbox unavailable',NOW())");
        $f = $a->get('/admin/mail_check.php'); $t->has('แสดงรายการที่ส่งไม่สำเร็จ (ปิดบังอีเมล)', $f->text(), 's***@gmail.com'); $t->has('แสดงเหตุผล', $f->text(), '550 mailbox unavailable'); $t->lacks('ไม่แสดงอีเมลเต็มในรายการล้มเหลว', $f->body, 'somchai@gmail.com');
    });
};

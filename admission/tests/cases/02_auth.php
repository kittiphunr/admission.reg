<?php
/** @group 2. สมาชิก การยืนยันอีเมล และการเข้าสู่ระบบ */
return function (Suite $s) {

    $s->test('สมัครสมาชิก: ตรวจข้อมูลและกันซ้ำ', function (T $t) {
        $c = $t->client();
        $r = $c->submit('/register.php', ['full_name' => 'ก', 'email' => 'bad', 'password' => 'abc', 'password2' => 'x']);
        $t->status('ข้อมูลผิด → แสดงฟอร์มเดิม', $r, 200);
        foreach (['กรุณากรอกชื่อ-นามสกุล', 'รูปแบบอีเมลไม่ถูกต้อง', 'รหัสผ่านต้องยาวอย่างน้อย 8'] as $m) $t->has("แจ้ง: $m", $r->text(), $m);
        $r = $c->submit('/register.php', ['full_name' => 'สมชาย ใจดี', 'email' => 'a@example.com', 'password' => 'Passw0rdX', 'password2' => 'Different1']);
        $t->has('รหัสผ่านสองช่องไม่ตรง', $r->text(), 'รหัสผ่านทั้งสองช่องไม่ตรงกัน');
        $r = $c->submit('/register.php', ['full_name' => 'สมชาย ใจดี', 'email' => 'A@Example.com', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']);
        $t->redirect('สมัครสำเร็จ → หน้ายืนยันอีเมล', $r, 'check-email.php');
        $t->eq('อีเมลถูกแปลงเป็นตัวพิมพ์เล็ก', 'a@example.com', $t->val('SELECT email FROM users'));
        $t->ok('รหัสผ่านเก็บเป็น hash ไม่ใช่ข้อความจริง', password_verify('Passw0rdX', $t->val('SELECT password_hash FROM users')) && !str_contains($t->val('SELECT password_hash FROM users'), 'Passw0rdX'));
        $t->ok('ยังไม่ยืนยันอีเมล', $t->val('SELECT email_verified_at FROM users') === null);
        $t->eq('ส่งอีเมลยืนยัน 1 ฉบับ', 1, count($t->mailsWith('ยืนยันที่อยู่อีเมล', 'a@example.com')));
    });

    $s->test('ยืนยันอีเมล: ลิงก์ใช้ได้ครั้งเดียว/หมดอายุ/ไม่ถูกต้อง + ล็อกอินก่อนยืนยันไม่ได้', function (T $t) {
        $c = $t->client();
        $r = $c->submit('/login.php', ['email' => 'a@example.com', 'password' => 'Passw0rdX']);
        $t->redirect('ยังไม่ยืนยัน → ไปหน้า check-email', $r, 'check-email.php');
        $t->flash('แจ้งว่ายังไม่ยืนยันอีเมล', $c->get('/check-email.php', ['follow' => true]), 'ยืนยัน');
        $mail = $t->mailsWith('ยืนยันที่อยู่อีเมล', 'a@example.com')[0]; $link = $t->mailLink($mail, 'verify.php?t=');
        $t->ok('ลิงก์ในอีเมลมี token 64 ตัว', $link && preg_match('/t=[0-9a-f]{64}$/', $link) === 1);
        $t->eq('token ใน DB เป็น hash (ไม่ใช่ token จริง)', 64, strlen((string)$t->val('SELECT verify_token_hash FROM users')));
        $t->lacks('token จริงไม่อยู่ใน DB', (string)$t->val('SELECT verify_token_hash FROM users'), substr($link, -64));
        $t->has('token มั่ว → ลิงก์ไม่ถูกต้อง', $c->get('/verify.php?t=' . str_repeat('0', 64))->text(), 'ลิงก์ไม่ถูกต้อง');
        $t->has('token รูปแบบผิด → ลิงก์ไม่ถูกต้อง', $c->get('/verify.php?t=abc')->text(), 'ลิงก์ไม่ถูกต้อง');
        // หมดอายุ
        $t->exec("UPDATE users SET verify_expires = DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        $t->has('หมดอายุ', $c->get($link)->text(), 'ลิงก์หมดอายุ');
        $t->exec("UPDATE users SET verify_expires = DATE_ADD(NOW(), INTERVAL 1 DAY)");
        $r = $c->get($link); $t->redirect('ยืนยันสำเร็จ → หน้าเข้าสู่ระบบ', $r, 'login.php');
        $t->ok('บันทึกเวลายืนยัน', $t->val('SELECT email_verified_at FROM users') !== null);
        $t->has('ใช้ซ้ำไม่ได้', $c->get($link)->text(), 'ลิงก์ไม่ถูกต้อง');
        $r = $c->submit('/login.php', ['email' => 'a@example.com', 'password' => 'Passw0rdX']); $t->redirect('ล็อกอินได้หลังยืนยัน', $r, 'dashboard.php');
        $t->status('เข้าหน้าสถานะได้', $c->get('/dashboard.php'), 200);
    });

    $s->test('ส่งลิงก์ยืนยันซ้ำ: จำกัด 1 ครั้ง/นาที และสมัครซ้ำด้วยอีเมลเดิมที่ยังไม่ยืนยัน', function (T $t) {
        $t->reset();
        $c = $t->client(); $c->submit('/register.php', ['full_name' => 'ผู้ใช้ B', 'email' => 'b@example.com', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']);
        $r = $c->submit('/check-email.php', [], [], '/check-email.php', ['follow' => true]); $t->has('ส่งซ้ำทันทีถูกจำกัด', $r->flashText() . $r->text(), 'รอ 1 นาที');
        $t->eq('ยังมีอีเมลเดียว', 1, count($t->mailsTo('b@example.com')));
        $t->exec("UPDATE users SET verify_sent_at = DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
        $r = $c->submit('/check-email.php', [], [], '/check-email.php', ['follow' => true]); $t->has('ส่งซ้ำหลังพ้น 1 นาที', $r->flashText() . $r->text(), 'ส่งอีเมลยืนยันอีกครั้งแล้ว');
        $t->eq('อีเมลที่สอง', 2, count($t->mailsTo('b@example.com')));
        $c2 = $t->client(); $r = $c2->submit('/register.php', ['full_name' => 'ผู้ใช้ B ใหม่', 'email' => 'b@example.com', 'password' => 'NewPassw0rd1', 'password2' => 'NewPassw0rd1']);
        $t->redirect('สมัครซ้ำอีเมลที่ยังไม่ยืนยัน → ได้ลิงก์ใหม่', $r, 'check-email.php');
        $t->eq('ยังมีผู้ใช้เดียว', 1, (int)$t->val('SELECT COUNT(*) FROM users'));
        $t->eq('ชื่อถูกอัปเดต', 'ผู้ใช้ B ใหม่', $t->val('SELECT full_name FROM users'));
        $mails = $t->mailsWith('ยืนยันที่อยู่อีเมล', 'b@example.com'); $link = $t->mailLink(end($mails), 'verify.php?t='); $c2->get($link);
        $t->redirect('รหัสผ่านใหม่ใช้ได้', $c2->submit('/login.php', ['email' => 'b@example.com', 'password' => 'NewPassw0rd1']), 'dashboard.php');
        $t->eq('สมัครซ้ำอีเมลที่ยืนยันแล้วไม่ได้', true, str_contains($t->client()->submit('/register.php', ['full_name' => 'คนอื่น', 'email' => 'b@example.com', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX'])->text(), 'สมัครสมาชิกแล้ว'));
    });

    $s->test('เข้าสู่ระบบ: รหัสผิด/ล็อกบัญชี 5 ครั้ง/เปลี่ยน session', function (T $t) {
        $t->reset(); $u = $t->registerUser('c@example.com');
        $c = $t->client();
        $r = $c->submit('/login.php', ['email' => 'c@example.com', 'password' => 'wrong'], [], '/login.php', ['follow' => false]);
        $t->has('รหัสผิด → แจ้งข้อความกลาง (ไม่บอกว่าอีเมลมีหรือไม่)', $r->flashText() . $r->text(), 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
        $r2 = $c->submit('/login.php', ['email' => 'nobody@example.com', 'password' => 'wrong']);
        $t->has('อีเมลที่ไม่มีอยู่ → ข้อความเดียวกัน', $r2->flashText() . $r2->text(), 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
        $before = $c->sessionCookie();
        $c3 = $t->client(); $page = $c3->get('/login.php'); $sid1 = $c3->sessionCookie();
        $r = $c3->post('/login.php', ['_csrf' => $page->csrf(), 'email' => 'c@example.com', 'password' => 'Passw0rdX']);
        $t->ok('session id เปลี่ยนหลังล็อกอิน (กัน session fixation)', $sid1 !== null && $c3->sessionCookie() !== null && $c3->sessionCookie() !== $sid1);
        for ($i = 0; $i < 5; $i++) $c->submit('/login.php', ['email' => 'c@example.com', 'password' => 'bad' . $i]);
        $t->ok('ล็อกบัญชีหลังผิด 5 ครั้ง', $t->val('SELECT locked_until FROM users') !== null);
        $r = $c->submit('/login.php', ['email' => 'c@example.com', 'password' => 'Passw0rdX']);
        $t->has('รหัสถูกก็เข้าไม่ได้ขณะล็อก', $r->flashText() . $r->text(), 'ล็อกชั่วคราว');
        $t->exec('UPDATE users SET locked_until = DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $t->redirect('พ้นเวลาล็อก → เข้าได้', $c->submit('/login.php', ['email' => 'c@example.com', 'password' => 'Passw0rdX']), 'dashboard.php');
        $t->eq('ตัวนับผิดถูกรีเซ็ต', 0, (int)$t->val('SELECT failed_logins FROM users'));
    });

    $s->test('ออกจากระบบ: ต้อง POST + CSRF', function (T $t) {
        $t->reset(); $u = $t->registerUser('d@example.com');
        $r = $u->post('/logout.php', ['_csrf' => 'bad']); $t->status('CSRF ผิด → 419', $r, 419);
        $t->status('ยังล็อกอินอยู่', $u->get('/dashboard.php'), 200);
        $u->get('/logout.php'); $t->status('GET /logout ไม่ทำให้ออก', $u->get('/dashboard.php'), 200);
        $u->submit('/dashboard.php', [], [], '/logout.php');
        $t->redirect('ออกแล้วเข้า dashboard ไม่ได้', $u->get('/dashboard.php'), 'login.php');
    });

    $s->test('ลืมรหัสผ่าน/ตั้งรหัสใหม่', function (T $t) {
        $t->reset(); $u = $t->registerUser('e@example.com'); $c = $t->client(); $t->clearMail();
        $r = $c->submit('/forgot.php', ['email' => 'nobody@example.com']); $t->redirect('อีเมลที่ไม่มี → ตอบเหมือนกัน (กันเดาอีเมล)', $r, 'login.php'); $t->eq('ไม่มีอีเมลถูกส่ง', 0, count($t->mails()));
        $r = $c->submit('/forgot.php', ['email' => 'e@example.com']); $t->redirect('อีเมลที่มี → ตอบเหมือนกัน', $r, 'login.php');
        $m = $t->mailsWith('ตั้งรหัสผ่านใหม่', 'e@example.com'); $t->eq('ส่งลิงก์ 1 ฉบับ', 1, count($m)); $link = $t->mailLink($m[0], 'reset.php?t=');
        $t->status('ลิงก์ใช้ได้', $c->get($link), 200);
        $t->redirect('token มั่ว → กลับไปขอใหม่', $c->get('/reset.php?t=' . str_repeat('1', 64)), 'forgot.php');
        $page = $c->get($link);
        $r = $c->post('/reset.php', ['_csrf' => $page->csrf(), 't' => substr($link, -64), 'password' => 'short', 'password2' => 'short']); $t->has('รหัสสั้นถูกปฏิเสธ', $r->text(), 'อย่างน้อย 8');
        $r = $c->post('/reset.php', ['_csrf' => $page->csrf(), 't' => substr($link, -64), 'password' => 'Brand8NewPass', 'password2' => 'Brand8NewPass']); $t->redirect('ตั้งรหัสใหม่สำเร็จ', $r, 'login.php');
        $t->redirect('ลิงก์ใช้ซ้ำไม่ได้', $c->get($link), 'forgot.php');
        $t->flash('รหัสเดิมใช้ไม่ได้', $t->client()->submit('/login.php', ['email' => 'e@example.com', 'password' => 'Passw0rdX']), 'ไม่ถูกต้อง');
        $t->redirect('รหัสใหม่ใช้ได้', $t->client()->submit('/login.php', ['email' => 'e@example.com', 'password' => 'Brand8NewPass']), 'dashboard.php');
        $t->exec('UPDATE users SET reset_expires = DATE_SUB(NOW(), INTERVAL 1 MINUTE)'); $c->submit('/forgot.php', ['email' => 'e@example.com']);
        $m = $t->mailsWith('ตั้งรหัสผ่านใหม่', 'e@example.com'); $t->exec('UPDATE users SET reset_expires = DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $t->redirect('ลิงก์หมดอายุ → ขอใหม่', $c->get($t->mailLink(end($m), 'reset.php?t=')), 'forgot.php');
    });

    $s->test('ผู้ดูแล: ล็อกอิน/ล็อกบัญชี/สิทธิ์', function (T $t) {
        $t->reset(); $c = $t->client();
        $t->redirect('ยังไม่ล็อกอิน → หน้าล็อกอินผู้ดูแล', $c->get('/admin/index.php'), 'admin/login.php');
        $r = $c->submit('/admin/login.php', ['username' => 'staff', 'password' => 'wrong']); $t->has('รหัสผิด', $r->flashText() . $r->text(), 'ไม่ถูกต้อง');
        for ($i = 0; $i < 5; $i++) $c->submit('/admin/login.php', ['username' => 'staff', 'password' => 'bad' . $i]);
        $r = $c->submit('/admin/login.php', ['username' => 'staff', 'password' => 'Test1234pw']); $t->has('ล็อกชั่วคราวแม้รหัสถูก', $r->flashText() . $r->text(), 'ล็อกชั่วคราว');
        $t->exec('UPDATE admin_users SET locked_until=NULL, failed_logins=0');
        $a = $t->admin(); $t->status('เข้าหลังบ้านได้', $a->get('/admin/index.php'), 200);
        $t->ok('บันทึก audit log การเข้าสู่ระบบ', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='admin_login'") >= 1);
        $u = $t->registerUser('f@example.com');
        foreach (['/admin/index.php', '/admin/stats.php', '/admin/payments.php', '/admin/backups.php', '/admin/programs.php', '/admin/exams.php', '/admin/results.php', '/admin/reportins.php'] as $p)
            $t->redirect("ผู้สมัครเข้า $p ไม่ได้", $u->get($p), 'admin/login.php');
        $a2 = $t->admin(); $a2->submit('/admin/index.php', [], [], '/admin/logout.php'); $t->redirect('ออกจากระบบผู้ดูแล', $a2->get('/admin/index.php'), 'admin/login.php');
    });
};

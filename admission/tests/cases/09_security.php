<?php
/** @group 9. ความปลอดภัย: CSRF, SQL injection, XSS, สิทธิ์การเข้าถึง, เซสชัน, การอัปโหลด */
return function (Suite $s) {
    /** ผู้สมัครที่อยู่ในสถานะที่เข้าถึงฟอร์ม pay(enrollment)/reportin ได้: ผ่านคัดเลือก+ประกาศผลแล้ว */
    $passed = function (T $t, Http $a, int $i): array {
        [$u, $id] = $t->makeApplicant($i); $t->approve($a, $id); $t->payAndVerify($u, $a, $id);
        $t->exec("UPDATE applications SET result='passed' WHERE id=?", [$id]); return [$u, $id];
    };

    $s->test('CSRF: ทุกฟอร์มที่เปลี่ยนข้อมูลต้องปฏิเสธโทเคนผิด/ไม่มี (419) และไม่เปลี่ยนข้อมูล', function (T $t) use ($passed) {
        $t->reset(); $a = $t->admin(); [$u1, $id1] = $passed($t, $a, 1); [$u2, $id2] = $passed($t, $a, 2);
        $t->exec('UPDATE programs SET results_published_at=NOW() WHERE id=1');
        $u1->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'truth' => '1'], [], '/reportin.php');
        $anon = $t->client(); $usr = $u2; $draft = $t->registerUser('draftcsrf@example.com'); $draft->get('/apply.php'); /* สร้างแถวร่างของผู้ใช้ก่อนจับสถานะเริ่มต้น */ $exam = $t->exec("INSERT INTO exam_sessions (title,kind,exam_date,start_time,venue,created_at) VALUES ('x','both','2027-01-01','09:00:00','v',NOW())");
        $before = ['apps' => $t->q('SELECT id,status,result FROM applications'), 'users' => (int)$t->val('SELECT COUNT(*) FROM users')];
        $cases = [
            [$anon, '/register.php', ['full_name' => 'x', 'email' => 'x@y.zz', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']], [$anon, '/login.php', ['email' => 't1@example.com', 'password' => 'Passw0rdX']],
            [$anon, '/forgot.php', ['email' => 't1@example.com']], [$anon, '/admin/login.php', ['username' => 'staff', 'password' => 'Test1234pw']],
            [$usr, '/logout.php', []], [$draft, '/apply.php', ['action' => 'save']],
            [$usr, '/pay.php', ['kind' => 'enrollment', 'amount' => '150', 'paid_date' => date('Y-m-d'), 'paid_time' => '10:00', 'bank' => 'ธนาคาร']],
            [$usr, '/reportin.php', ['decision' => 'waive']],
            [$a, '/admin/view.php', ['id' => $id1, 'status' => 'rejected', 'note' => 'x']], [$a, '/admin/payments.php', ['id' => 1, 'act' => 'verify']], [$a, '/admin/exams.php', ['act' => 'delete', 'id' => 1]],
            [$a, '/admin/exam_assign.php', ['id' => 1, 'act' => 'auto']], [$a, '/admin/results.php', ['program' => 1, 'act' => 'publish']], [$a, '/admin/reportin_view.php', ['id' => $id1, 'act' => 'reset']],
            [$a, '/admin/reportins.php', ['program' => 1, 'act' => 'remind']], [$a, '/admin/programs.php', ['id' => 1, 'name' => 'HACKED']], [$a, '/admin/backups.php', ['act' => 'run']],
            [$a, '/admin/migrate.php', []], [$a, '/admin/logout.php', []],
        ];
        foreach ($cases as [$c, $path, $data]) {
            $r1 = $c->post($path, ['_csrf' => 'bad-token'] + $data); $t->eq("โทเคนผิด → 419: $path", 419, $r1->status);
            $r2 = $c->post($path, $data); $t->eq("ไม่มีโทเคน → 419: $path", 419, $r2->status);
        }
        $t->eq('ข้อมูลใบสมัครไม่เปลี่ยน', $before['apps'], $t->q('SELECT id,status,result FROM applications')); $t->eq('ไม่มีผู้ใช้ใหม่', $before['users'], (int)$t->val('SELECT COUNT(*) FROM users'));
        $t->eq('สาขาไม่ถูกแก้', 'สาขาวิชาพระพุทธศาสนา', $t->val('SELECT name FROM programs WHERE id=1')); $t->eq('ยังไม่มีชุดสำรอง', 0, count(glob($t->env->tmp . '/backups/2*') ?: []));
        $t->status('ผู้ดูแลยังล็อกอินอยู่ (logout ปลอมไม่ได้ผล)', $a->get('/admin/index.php'), 200); $t->status('ผู้สมัครยังล็อกอินอยู่', $u2->get('/dashboard.php'), 200);
        $a->get('/admin/logout.php'); $u2->get('/logout.php'); $t->status('GET logout (ผู้ดูแล) ไม่ออกจากระบบ', $a->get('/admin/index.php'), 200); $t->status('GET logout (ผู้สมัคร) ไม่ออกจากระบบ', $u2->get('/dashboard.php'), 200);
    });

    $s->test('SQL injection: ช่องกรอก/พารามิเตอร์ทุกจุดไม่ทำให้ฐานข้อมูลเสียหรือผลลัพธ์ผิดปกติ', function (T $t) {
        $t->reset(); $a = $t->admin(); [$u, $id] = $t->makeApplicant(1); $sentinel = (int)$t->val('SELECT COUNT(*) FROM users');
        $evil = ["' OR '1'='1", "'; DROP TABLE users; --", "\" OR \"\"=\"", "1' UNION SELECT password_hash,2,3 FROM admin_users --", "%' OR 1=1 #", "\\"];
        foreach ($evil as $x) {
            $c = $t->client(); $r = $c->submit('/login.php', ['email' => $x, 'password' => $x]); $t->ok("login ($x) ไม่เข้าระบบ/ไม่พัง", $r->status === 200 && !str_contains($r->text(), 'SQLSTATE') && $c->get('/dashboard.php')->status === 302);
            $r = $t->client()->submit('/forgot.php', ['email' => $x]); $t->ok("forgot ($x)", $r->status < 500 && !str_contains($r->body, 'SQLSTATE'));
            $r = $t->client()->submit('/register.php', ['full_name' => $x, 'email' => 'q' . md5($x) . '@example.com', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']); $t->ok("register ชื่อ ($x)", $r->status < 500 && !str_contains($r->body, 'SQLSTATE'));
            foreach (['/admin/index.php?q=', '/admin/payments.php?status=all&q=', '/admin/index.php?status=', '/admin/index.php?program=', '/admin/stats.php?program=', '/admin/stats.php?from=', '/admin/results.php?program='] as $p) { $r = $a->get($p . rawurlencode($x)); $t->ok("GET $p injection ไม่พัง", $r->status < 500 && !str_contains($r->body, 'SQLSTATE') && !str_contains($r->body, 'Fatal error')); }
            $r = $u->get('/file.php?a=' . rawurlencode($x) . '&t=photo'); $t->ok('file.php a= injection (แปลงเป็นจำนวนเต็ม ไม่เกิด SQL error)', in_array($r->status, [200, 404], true) && !str_contains($r->body, 'SQLSTATE'));
            $r = $u->get('/file.php?a=' . $id . '&t=slip&p=' . rawurlencode($x)); $t->ok('file.php p= injection', $r->status === 404);
        }
        $t->ok('ตารางและข้อมูลยังอยู่ครบ', (int)$t->val('SELECT COUNT(*) FROM users') >= $sentinel && (int)$t->val('SELECT COUNT(*) FROM admin_users') === 1 && (int)$t->val('SELECT COUNT(*) FROM applications') === 1);
        $r = $a->get('/admin/index.php?q=' . rawurlencode("' OR 1=1 --")); $t->eq('ค้นหา injection ไม่ได้ผลลัพธ์ทั้งหมด', 0, substr_count($r->body, 'admin/view.php?id='));
        $t->ok('เก็บค่าที่เป็นสคริปต์/quote ในชื่อได้ตามตัวอักษร (ใช้ prepared statement)', $t->val('SELECT COUNT(*) FROM users WHERE full_name=?', ["'; DROP TABLE users; --"]) == 1);
    });

    $s->test('XSS: ข้อมูลผู้ใช้ถูก escape ในหน้าเว็บและอีเมล', function (T $t) {
        $t->reset(); $a = $t->admin(); $evil = '<script>alert("x")</script><img src=x onerror=alert(2)>';
        $c = $t->client(); $c->submit('/register.php', ['full_name' => $evil, 'email' => 'xss@example.com', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']);
        $m = $t->mailsWith('ยืนยันที่อยู่อีเมล', 'xss@example.com')[0]; $t->lacks('อีเมล HTML ไม่มี script ดิบ', $m['html'], '<script>alert'); $t->lacks('ไม่มี img onerror ดิบ', $m['html'], '<img src=x'); $t->has('แสดงเป็นข้อความที่ escape', $m['html'], '&lt;script&gt;');
        $u = $t->registerUser('xss2@example.com', $evil); $d = $u->get('/dashboard.php'); $t->lacks('dashboard ไม่มี script ดิบ', $d->body, '<script>alert("x")'); $t->has('dashboard escape ชื่อ', $d->body, '&lt;script&gt;alert(&quot;x&quot;)');
        $u->submit('/apply.php', $t->appForm(1, ['action' => 'save', 'first_name' => $evil, 'address' => $evil, 'school' => $evil]), [], '/apply.php');
        $p = $u->get('/apply.php'); $t->lacks('ฟอร์มสมัครไม่มี script ดิบ', $p->body, '<script>alert("x")'); $t->lacks('attribute ไม่แตก', $p->body, 'value=""><img');
        foreach (['/admin/index.php?q=' . rawurlencode($evil), '/admin/stats.php', '/admin/payments.php?q=' . rawurlencode($evil), '/admin/index.php'] as $path) { $r = $a->get($path); $t->lacks("admin $path ไม่มีสคริปต์ดิบ", $r->body, '<script>alert("x")'); $t->lacks("admin $path ไม่มี img onerror", $r->body, '<img src=x onerror'); }
        $r = $a->get('/admin/index.php?q=' . rawurlencode('"><script>alert(9)</script>')); $t->lacks('ค่าค้นหาที่สะท้อนกลับถูก escape', $r->body, '"><script>alert(9)</script>');
        $t->lacks('ค่า flash ใน JSON ปลอดภัย (</script> ไม่หลุด)', $t->client()->submit('/login.php', ['email' => '</script><script>alert(1)</script>', 'password' => 'x'])->body, '</script><script>alert(1)');
    });

    $s->test('เซิร์ฟเวอร์: ส่วนหัวความปลอดภัย + คุกกี้เซสชัน + โทเคนไม่รั่ว', function (T $t) {
        $t->reset(); $c = $t->client(); $r = $c->get('/login.php');
        $t->has('X-Frame-Options', (string)$r->header('x-frame-options'), 'SAMEORIGIN'); $t->has('nosniff', (string)$r->header('x-content-type-options'), 'nosniff'); $t->has('Referrer-Policy', (string)$r->header('referrer-policy'), 'same-origin');
        $cookie = implode(';', $r->headers['set-cookie'] ?? []); $t->has('คุกกี้ HttpOnly', $cookie, 'HttpOnly'); $t->has('คุกกี้ SameSite=Lax', $cookie, 'SameSite=Lax'); $t->has('ชื่อคุกกี้เฉพาะระบบ', $cookie, 'mcupr_adm=');
        $a = $t->admin(); foreach (['/admin/index.php', '/admin/stats.php', '/file.php?a=1&t=photo'] as $p) $t->has("หน้า $p ส่ง nosniff", (string)$a->get($p)->header('x-content-type-options'), 'nosniff');
        $u = $t->registerUser('hdr@example.com'); $page = $u->get('/dashboard.php'); $t->lacks('ไม่เปิดเผยรหัสผ่านใน HTML', $page->body, 'Passw0rdX'); $t->lacks('ไม่เปิดเผย hash', $page->body, '$2y$');
        $t->ok('CSRF token ยาวและไม่ซ้ำกันต่อ session', strlen((string)$page->csrf()) === 64 && $page->csrf() !== $t->client()->get('/login.php')->csrf());
    });

    $s->test('เซสชัน: ออกจากระบบแล้วคุกกี้เดิมใช้ไม่ได้ + ผู้ดูแล/ผู้สมัครแยกสิทธิ์ + ไม่มี open redirect', function (T $t) {
        $t->reset(); $u = $t->registerUser('sess@example.com'); $a = $t->admin();
        $old = $t->client(); copy($u->jar, $old->jar); $t->status('คุกกี้ที่คัดลอกใช้งานได้ก่อนออก', $old->get('/dashboard.php'), 200);
        $u->submit('/dashboard.php', [], [], '/logout.php'); $t->redirect('หลังออก: คุกกี้เดิมใช้ไม่ได้', $old->get('/dashboard.php'), 'login.php');
        $olda = $t->client(); copy($a->jar, $olda->jar); $a->submit('/admin/index.php', [], [], '/admin/logout.php'); $t->redirect('ผู้ดูแล: คุกกี้เดิมใช้ไม่ได้', $olda->get('/admin/index.php'), 'admin/login.php');
        $a2 = $t->admin(); $t->redirect('เซสชันผู้ดูแลเข้าหน้าผู้สมัครไม่ได้ (แยกสิทธิ์)', $a2->get('/dashboard.php'), 'login.php'); $t->redirect('เข้า apply ไม่ได้', $a2->get('/apply.php'), 'login.php');
        $r = $t->client()->submit('/login.php?next=' . urlencode('http://evil.example/x'), ['email' => 'sess@example.com', 'password' => 'Passw0rdX'], [], '/login.php?next=' . urlencode('http://evil.example/x'));
        $t->ok('เข้าสู่ระบบสำเร็จแต่ไม่พาไปเว็บภายนอก', $r->status === 302 && !str_contains((string)$r->location(), 'evil') && str_contains((string)$r->location(), 'dashboard.php'));
        $r = $t->client()->get('/dashboard.php?next=http://evil.example'); $t->ok('redirect ไม่รับ next จากภายนอก', !str_contains((string)$r->location(), 'evil'));
    });

    $s->test('IDOR: เข้าถึงข้อมูลของคนอื่นด้วยการเดา id ไม่ได้ (เอกสาร/สลิป/ใบเสร็จ/รายงานตัว)', function (T $t) use ($passed) {
        $t->reset(); $a = $t->admin(); [$ua, $ida] = $passed($t, $a, 1); [$ub, $idb] = $passed($t, $a, 2);
        $t->exec('UPDATE programs SET results_published_at=NOW() WHERE id=1'); $ua->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'truth' => '1'], ['house_reg' => ['h.pdf', $t->pdf(), 'application/pdf']], '/reportin.php');
        $pid = (int)$t->val('SELECT id FROM payments WHERE application_id=?', [$ida]);
        foreach (['photo', 'idcard', 'housereg', 'qualification', 'transcript', 'house_reg'] as $k) $t->status("B เปิดไฟล์ $k ของ A ไม่ได้", $ub->get("/file.php?a=$ida&t=$k"), 404);
        $t->status('B เปิดสลิปของ A ไม่ได้', $ub->get("/file.php?a=$ida&t=slip&p=$pid"), 404); $t->status('B เปิดสลิปของ A โดยใช้ id ของตัวเอง', $ub->get("/file.php?a=$idb&t=slip&p=$pid"), 404);
        $t->status('A เปิดไฟล์ของตัวเองได้', $ua->get("/file.php?a=$ida&t=house_reg"), 200); $t->status('B เปิดใบเสร็จของ A ไม่ได้', $ub->get("/print_receipt.php?id=$pid"), 404);
        $t->redirect('B ไม่มีแบบรายงานตัว (พิมพ์ของ A ไม่ได้)', $ub->get('/print_reportin.php'), 'dashboard.php'); $t->status('print.php ใช้เฉพาะของตัวเอง (ไม่มีพารามิเตอร์ id)', $ub->get("/print.php?id=$ida"), 200);
        $t->has('print.php?id= ยังแสดงของ B เอง', $ub->get("/print.php?id=$ida")->text(), 'MCUPR70-' . str_pad((string)$idb, 5, '0', STR_PAD_LEFT)); $t->lacks('ไม่แสดงของ A', $ub->get("/print.php?id=$ida")->text(), 'MCUPR70-' . str_pad((string)$ida, 5, '0', STR_PAD_LEFT));
        foreach (['../..', "application\0", "application' OR '1", ''] as $k) $t->ok('pay.php?kind=… ใช้ค่าเริ่มต้นอย่างปลอดภัย', $ub->get('/pay.php?kind=' . rawurlencode($k), ['follow' => true])->status === 200);
        $t->redirect('ผู้สมัครเข้า admin/print ไม่ได้', $ub->get("/admin/print.php?id=$ida"), 'admin/login.php'); $t->redirect('ผู้สมัครเข้า admin/view ไม่ได้', $ub->get("/admin/view.php?id=$ida"), 'admin/login.php');
    });

    $s->test('การยกระดับสิทธิ์ (mass assignment): ฟิลด์แปลกปลอมในฟอร์มถูกเมิน', function (T $t) {
        $t->reset(); $u = $t->registerUser('mass@example.com'); $a = $t->admin();
        $r = $t->submitApp($u, 1, ['action' => 'save', 'status' => 'approved', 'result' => 'passed', 'app_no' => 'HACK-1', 'exam_seat' => '1', 'exam_session_id' => '1', 'user_id' => '999', 'submitted_at' => '2020-01-01 00:00:00', 'program_id' => '1']);
        $row = $t->one('SELECT * FROM applications'); $t->eq('สถานะยังเป็น draft', 'draft', $row['status']); $t->ok('ไม่มีเลขที่ใบสมัครปลอม/ผลสอบ/ที่นั่ง', $row['app_no'] === null && $row['result'] === null && $row['exam_seat'] === null && $row['exam_session_id'] === null);
        $t->eq('user_id ไม่ถูกเปลี่ยน', 1, (int)$row['user_id']);
        $t->submitApp($u, 1, ['status' => 'approved', 'result' => 'passed', 'app_no' => 'HACK-2']); $row = $t->one('SELECT * FROM applications'); $t->eq('ส่งแล้วเป็น pending เท่านั้น', 'pending', $row['status']); $t->eq('เลขที่ใบสมัครออกโดยระบบ', 'MCUPR70-00001', $row['app_no']); $t->ok('ไม่ได้ผลสอบ', $row['result'] === null);
        $t->approve($a, (int)$row['id']); $t->exec('UPDATE applications SET result="passed" WHERE id=1'); $t->exec('UPDATE programs SET results_published_at=NOW() WHERE id=1');
        $u->submit('/pay.php', ['kind' => 'application', 'amount' => '200', 'paid_date' => date('Y-m-d'), 'paid_time' => '09:00', 'bank' => 'ธนาคาร', 'status' => 'verified', 'receipt_no' => 'RC-HACK', 'verified_by' => '1'], ['slip' => ['s.png', $t->png(), 'image/png']], '/pay.php');
        $p = $t->one('SELECT * FROM payments'); $t->eq('การชำระที่ส่งเองเป็น pending เสมอ', 'pending', $p['status']); $t->ok('ไม่มีเลขหลักฐานปลอม', $p['receipt_no'] === null && $p['verified_by'] === null);
        $u->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'truth' => '1', 'status' => 'verified', 'student_no' => '9999999'], [], '/reportin.php');
        $ri = $t->one('SELECT * FROM reportins'); $t->eq('รายงานตัวเป็น submitted เสมอ', 'submitted', $ri['status']); $t->ok('ไม่มีรหัสนิสิตปลอม', $ri['student_no'] === null);
    });

    $s->test('การอัปโหลด: ไม่เกิดไฟล์ .php/สคริปต์ในที่เก็บ และเสิร์ฟด้วย Content-Type ปลอดภัย', function (T $t) {
        $t->reset(); $evil = $t->png() . "\n<?php system(\$_GET['c']); ?>\n<script>alert(1)</script>";
        $u = $t->registerUser('up@example.com');
        $r = $t->submitApp($u, 1, ['action' => 'save'], $t->docs(['idcard' => ['shell.php.png', $evil, 'image/png'], 'photo' => ['p.php', $t->png(), 'image/png'], 'housereg' => ['x.html', '<html><script>alert(1)</script></html>', 'text/html'], 'qualification' => ['q.svg', '<svg onload=alert(1)></svg>', 'image/svg+xml']]));
        $files = glob($t->env->storage('uploads') . '/*/*') ?: []; foreach ($files as $f) $t->ok('นามสกุลที่เก็บเป็น png/pdf/jpg เท่านั้น: ' . basename($f), preg_match('/\.(png|pdf|jpg)$/', $f) === 1);
        $t->eq('ไม่มีไฟล์ php/html/svg', 0, count(array_filter($files, fn($f) => preg_match('/\.(php|phtml|html|svg|htm|js)$/i', $f))));
        $t->has('html/svg ถูกปฏิเสธ', $r->text(), 'ชนิดไฟล์ไม่ถูกต้อง');
        $u2 = $t->registerUser('up2@example.com'); $t->submitApp($u2, 2, ['action' => 'save'], ['idcard' => ['evil.png', $evil, 'image/png']]);
        $id = (int)$t->val('SELECT a.id FROM applications a JOIN users u ON u.id=a.user_id WHERE u.email=?', ['up2@example.com']); $col = $t->val('SELECT doc_idcard FROM applications WHERE id=?', [$id]);
        if ($col) { $d = $u2->get("/file.php?a=$id&t=idcard"); $t->eq('เสิร์ฟเป็น image/png (ไม่ใช่ php/html)', 'image/png', $d->header('content-type')); $t->has('nosniff', (string)$d->header('x-content-type-options'), 'nosniff'); $t->has('ชื่อไฟล์ดาวน์โหลดคงที่', (string)$d->header('content-disposition'), 'idcard.png'); }
        else $t->ok('(ไฟล์ polyglot ถูกปฏิเสธทั้งหมดก็ปลอดภัย)', true);
    });

    $s->test('ข้อมูลอ่อนไหว: เลขบัตร/รหัสผ่าน/โทเคนไม่รั่วในอีเมล บันทึก audit และ CSV', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(1); $a = $t->admin(); $t->approve($a, $id); $t->setStatus($a, $id, 'revision', 'แก้ไข', true); $a->get("/admin/view.php?id=$id"); $a->get('/admin/index.php?export=csv'); $t->clearMail();
        $nid = $t->nid(1); $t->setStatus($a, $id, 'approved', '', true); $t->payAndVerify($u, $a, $id);
        foreach ($t->mails() as $m) { $t->lacks('อีเมลไม่มีเลขบัตร: ' . $m['subject'], $m['html'] . $m['text'], $nid); $t->lacks('อีเมลไม่มีรหัสผ่าน', $m['html'] . $m['text'], 'Passw0rdX'); }
        foreach ($t->q('SELECT detail, action FROM audit_log') as $r) $t->ok('audit ไม่มีเลข 13 หลัก: ' . $r['action'], !preg_match('/\d{13}/', (string)$r['detail']));
        $t->eq('email_log ไม่เก็บเนื้อหา/เลขบัตร', 0, (int)$t->val('SELECT COUNT(*) FROM email_log WHERE subject LIKE ? OR to_email LIKE ?', ["%$nid%", "%$nid%"]));
        $hash = (string)$t->val('SELECT password_hash FROM users'); $t->matches('รหัสผ่านใช้ bcrypt/argon2', '/^\$(2y|argon2id?)\$/', $hash); $t->matches('hash ผู้ดูแลเป็น bcrypt/argon2', '/^\$(2y|argon2id?)\$/', (string)$t->val('SELECT password_hash FROM admin_users'));
        $t->lacks('token ยืนยันอีเมลเก็บเป็น hash', (string)$t->val('SELECT COALESCE(verify_token_hash, "")  FROM users'), 'verify.php');
        $t->lacks('เลขบัตรไม่อยู่ในคอลัมน์ข้อความธรรมดา', json_encode($t->q('SELECT * FROM applications'), JSON_UNESCAPED_UNICODE), $nid);
    });

    $s->test('อีเมล: กัน header injection จากชื่อผู้ใช้ (CRLF)', function (T $t) {
        $t->reset(); $c = $t->client(); $c->submit('/register.php', ['full_name' => "สมชาย\r\nBcc: evil@example.com\r\nX-Evil: 1", 'email' => 'inj@example.com', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']);
        $log = file_get_contents($t->env->storage('mail.log')); $t->lacks('ไม่มี header Bcc แทรก', str_replace("\r\n", "\n", $log), "\nBcc:"); $t->lacks('ไม่มี header ปลอม', str_replace("\r\n", "\n", $log), "\nX-Evil:");
        $t->eq('ส่งถึงผู้รับคนเดียว', 1, count($t->mailsTo('inj@example.com'))); $t->eq('ไม่มีผู้รับอื่น', 1, count($t->mails()));
    });

    $s->test('การป้องกันไฟล์ระบบบนเซิร์ฟเวอร์จริง (.htaccess) และ git', function (T $t) {
        foreach (['app', 'config', 'database', 'bin', 'storage', 'partials', 'tests'] as $d) { $f = $t->env->root . "/$d/.htaccess"; $t->ok("$d/.htaccess ปิดการเข้าถึง", is_file($f) && str_contains((string)file_get_contents($f), 'Require all denied')); }
        $root = (string)file_get_contents($t->env->root . '/.htaccess'); $t->has('.htaccess หลักปิดโฟลเดอร์ภายใน', $root, 'app|config|database|bin|storage|partials'); $t->has('ปิด directory listing', $root, 'Options -Indexes'); $t->has('ปิดไฟล์ .sql/.log/.md', $root, 'sql|log|md');
        $gi = (string)@file_get_contents($t->env->root . '/../.gitignore'); $t->has('config.php อยู่ใน .gitignore', $gi, 'admission/config/config.php'); $t->has('ไฟล์ล็อก/โค้ดติดตั้งอยู่ใน .gitignore', $gi, 'install_code.txt'); $t->has('ไฟล์สำรองอยู่ใน .gitignore', $gi, 'storage/backups');
        $t->ok('มี config.sample.php เป็นแม่แบบ', is_file($t->env->root . '/config/config.sample.php')); $t->lacks('config.sample ไม่มีรหัสผ่านจริง', (string)file_get_contents($t->env->root . '/config/config.sample.php'), 'Passw0rd');
        $t->status('bin/backup.php เรียกผ่านเว็บไม่ได้ (เฉพาะ CLI)', $t->client()->get('/bin/backup.php'), 404); $t->status('bin/restore.php เรียกผ่านเว็บไม่ได้', $t->client()->get('/bin/restore.php'), 404); $t->status('bin/create_admin.php เรียกผ่านเว็บไม่ได้', $t->client()->get('/bin/create_admin.php'), 404);
        $t->status('backup_cron ไม่มีโทเคน → 403', $t->client()->get('/backup_cron.php'), 403);
    });
};

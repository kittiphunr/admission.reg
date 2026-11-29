<?php
/** @group 3. ใบสมัคร เอกสารแนบ และการเข้าถึงไฟล์ */
return function (Suite $s) {

    $s->test('หน้าสมัคร: ต้องล็อกอิน + แสดงการ์ดเอกสาร 8 ใบ/รายการตรวจสอบ 4 ข้อ/สาขาที่เปิดรับ', function (T $t) {
        $t->redirect('ยังไม่ล็อกอิน → หน้าล็อกอิน', $t->client()->get('/apply.php'), 'login.php');
        $u = $t->registerUser('a1@example.com'); $r = $u->get('/apply.php');
        $t->eq('การ์ดเอกสาร 8 ใบ (ไทย) + 9 ใบ (ต่างชาติ)', 17, substr_count($r->body, 'data-doc="'));
        $t->eq('รายการตรวจสอบ 4 ข้อ', 4, substr_count($r->body, 'name="chk'));
        $t->has('หัวข้อเอกสารพื้นฐานที่ควรเตรียม', $r->text(), 'เอกสารพื้นฐานที่ควรเตรียม'); $t->has('หัวข้อตรวจสอบก่อนยื่นสมัคร', $r->text(), 'ตรวจสอบก่อนยื่นสมัคร');
        $t->lacks('รายการที่ 1 ไม่มีช่องแนบ (ระบบสร้างให้)', $r->body, 'name="form"'); $t->has('ระบุว่าระบบสร้างแบบสมัครให้', $r->text(), 'ระบบสร้างให้อัตโนมัติ');
        $t->has('มีสาขาจากฐานข้อมูล', $r->text(), 'สาขาวิชาพระพุทธศาสนา');
        $t->exec("UPDATE programs SET name='สาขาวิชาทดสอบปิดรับ' WHERE id=1"); $t->has('สาขาที่เปิดแสดง', $u->get('/apply.php')->text(), 'สาขาวิชาทดสอบปิดรับ');
        $t->exec('UPDATE programs SET active=0 WHERE id=1'); $r = $u->get('/apply.php');
        $t->lacks('สาขาที่ปิดรับไม่แสดง', $r->text(), 'สาขาวิชาทดสอบปิดรับ');
        $r = $t->submitApp($u, 1, ['program_id' => '1']); $t->has('ส่งสาขาที่ปิดรับมาตรง ๆ ถูกปฏิเสธ', $r->text(), 'กรุณาเลือกสาขา');
        $t->exec('UPDATE programs SET active=1 WHERE id=1');
    });

    $s->test('ตรวจข้อมูลรายช่อง (ทั้งบันทึกร่างและส่ง)', function (T $t) {
        $t->reset(); $u = $t->registerUser('a2@example.com'); $bad = $t->nid(2); $bad[12] = (string)(((int)$bad[12] + 3) % 10);
        $r = $t->submitApp($u, 2, ['action' => 'save', 'national_id' => $bad, 'birth_date' => '2999-01-01', 'gpa' => '4.5', 'phone' => '123', 'program_id' => '999', 'prefix' => 'ผู้ไม่รู้จัก']);
        foreach (['เลขบัตรประชาชนไม่ถูกต้อง', 'วันเกิดไม่ถูกต้อง', 'เกรดเฉลี่ยต้องอยู่ระหว่าง 0.00', 'เบอร์โทรศัพท์ไม่ถูกต้อง', 'กรุณาเลือกสาขา', 'ตัวเลือกไม่ถูกต้อง'] as $m) $t->has("แจ้ง: $m", $r->text(), $m);
        $t->status('ข้อมูลผิด → แสดงฟอร์มเดิม ไม่บันทึก', $r, 200);
        $t->eq('วันเกิดเก่าเกิน 1930', true, str_contains($t->submitApp($u, 2, ['action' => 'save', 'birth_date' => '1900-01-01'])->text(), 'วันเกิดไม่ถูกต้อง'));
        $t->eq('GPA ติดลบ', true, str_contains($t->submitApp($u, 2, ['action' => 'save', 'gpa' => '-1'])->text(), 'เกรดเฉลี่ยต้องอยู่ระหว่าง'));
    });

    $s->test('บันทึกร่าง: ไม่ต้องครบ/เลขบัตรถูกเข้ารหัส/กลับมากรอกต่อได้', function (T $t) {
        $t->reset(); $u = $t->registerUser('a3@example.com');
        $r = $u->submit('/apply.php', ['action' => 'save', 'prefix' => 'นาย', 'first_name' => 'ร่าง', 'last_name' => 'ทดสอบ', 'national_id' => $t->nid(3)]);
        $t->redirect('บันทึกร่างสำเร็จ', $r, 'apply.php');
        $row = $t->one('SELECT * FROM applications'); $t->eq('สถานะ draft', 'draft', $row['status']); $t->ok('ยังไม่มีเลขที่ใบสมัคร', $row['app_no'] === null);
        $t->lacks('เลขบัตรไม่เก็บเป็นข้อความจริง', (string)$row['national_id_enc'], $t->nid(3)); $t->eq('hash 64 ตัว', 64, strlen((string)$row['national_id_hash']));
        $page = $u->get('/apply.php'); $t->has('กลับมาแล้วข้อมูลเดิมยังอยู่ (ชื่อ)', $page->body, 'value="ร่าง"'); $t->has('เลขบัตรถูกถอดรหัสแสดงให้เจ้าของ', $page->body, nid_format($t->nid(3)));
        $d = $u->get('/dashboard.php'); $t->has('dashboard: ยังไม่ได้เริ่ม/กรอกต่อ', $d->text(), 'กรอกใบสมัครต่อ');
        $t->redirect('draft ยังพิมพ์ใบสมัครไม่ได้', $u->get('/print.php'), 'dashboard.php');
    });

    $s->test('ส่งใบสมัคร: เอกสารจำเป็น/เงื่อนไขบรรพชิต/เปลี่ยนชื่อ/รายการตรวจสอบ/PDPA', function (T $t) {
        $t->reset(); $u = $t->registerUser('a4@example.com');
        $r = $t->submitApp($u, 4, [], []);
        foreach (['สำเนาบัตรประจำตัวประชาชน', 'สำเนาทะเบียนบ้าน', 'หลักฐานคุณวุฒิการศึกษา', 'ระเบียนแสดงผลการเรียน', 'รูปถ่ายสำหรับการสมัคร'] as $d) $t->has("ต้องแนบ$d", $r->text(), "กรุณาแนบ$d");
        $t->lacks('ผู้สมัครทั่วไปไม่ต้องแนบเอกสารบรรพชิต', $r->text(), 'กรุณาแนบเอกสารสำหรับบรรพชิต'); $t->lacks('ไม่ต้องแนบเอกสารเปลี่ยนชื่อ', $r->text(), 'กรุณาแนบเอกสารกรณีเปลี่ยนชื่อ');
        $t->eq('ไม่ถูกบันทึกเป็นใบสมัครที่ส่ง', 'draft', $t->val('SELECT status FROM applications'));
        $r = $t->submitApp($u, 4, ['chk1' => null, 'chk3' => null]); $t->has('ต้องติ๊กรายการตรวจสอบครบ', $r->text(), 'กรุณาตรวจสอบและติ๊กรายการ');
        $r = $t->submitApp($u, 4, ['consent' => null]); $t->has('ต้องยอมรับ PDPA', $r->text(), 'กรุณายอมรับนโยบายข้อมูลส่วนบุคคล');
        $r = $t->submitApp($u, 4, ['prefix' => 'พระ']); $t->has('พระ: ต้องแนบเอกสารบรรพชิต', $r->text(), 'กรุณาแนบเอกสารสำหรับบรรพชิต');
        $r = $t->submitApp($u, 4, ['prefix' => 'สามเณร']); $t->has('สามเณร: ต้องแนบเอกสารบรรพชิต', $r->text(), 'กรุณาแนบเอกสารสำหรับบรรพชิต');
        $r = $t->submitApp($u, 4, ['name_changed' => '1']); $t->has('เปลี่ยนชื่อ: ต้องแนบเอกสาร', $r->text(), 'กรุณาแนบเอกสารกรณีเปลี่ยนชื่อ');
        $r = $t->submitApp($u, 4, ['first_name' => '', 'cur_same' => '', 'cur_line' => '', 'school' => '', 'gpa' => '']); foreach (['กรุณากรอกชื่อ', 'กรุณากรอกบ้านเลขที่ หมู่ ถนน', 'กรุณากรอกสถานศึกษาเดิม', 'กรุณากรอกเกรดเฉลี่ย'] as $m) $t->has($m, $r->text(), $m);
    });

    $s->test('ไฟล์อัปโหลด: ตรวจชนิดจากเนื้อไฟล์/ขนาด/ไฟล์ว่าง/สคริปต์ปลอมนามสกุล', function (T $t) {
        $t->reset(); $u = $t->registerUser('a5@example.com');
        $r = $t->submitApp($u, 5, [], $t->docs(['photo' => ['p.pdf', $t->pdf(), 'application/pdf']])); $t->has('รูปถ่ายเป็น PDF ไม่ได้', $r->text(), 'ชนิดไฟล์ไม่ถูกต้อง');
        $r = $t->submitApp($u, 5, [], $t->docs(['housereg' => ['evil.png', '<?php system($_GET["c"]); ?>', 'image/png']])); $t->has('สคริปต์ที่ตั้งชื่อ .png ถูกปฏิเสธ', $r->text(), 'ชนิดไฟล์ไม่ถูกต้อง');
        $r = $t->submitApp($u, 5, [], $t->docs(['qualification' => ['x.exe', "MZ\x90\x00" . str_repeat("\0", 100), 'application/pdf']])); $t->has('ไฟล์ exe ที่ปลอม mime ถูกปฏิเสธ', $r->text(), 'ชนิดไฟล์ไม่ถูกต้อง');
        $r = $t->submitApp($u, 5, [], $t->docs(['idcard' => ['empty.png', '', 'image/png']])); $t->ok('ไฟล์ว่างไม่ผ่าน', $r->status === 200 && (str_contains($r->text(), 'ชนิดไฟล์ไม่ถูกต้อง') || str_contains($r->text(), 'อัปโหลดไม่สำเร็จ') || str_contains($r->text(), 'กรุณาแนบ')));
        $t->setConfig(['upload.max_mb' => 1]);
        $big = $t->png() . str_repeat("\0", 1200000); $r = $t->submitApp($u, 5, [], $t->docs(['idcard' => ['big.png', $big, 'image/png']])); $t->has('ไฟล์เกิน 1 MB ถูกปฏิเสธ', $r->text(), 'ไม่เกิน 1 MB');
        $t->setConfig(['upload.max_mb' => 5]);
        $t->eq('ไม่มีไฟล์ค้างในโฟลเดอร์ (ฟอร์มไม่ผ่านไม่บันทึกไฟล์)', 0, count(glob($t->env->storage('uploads') . '/*/*') ?: []));
        $t->eq('ยังเป็นร่าง', 'draft', $t->val('SELECT status FROM applications'));
    });

    $s->test('ส่งใบสมัครสำเร็จ: เลขที่ใบสมัคร/ประวัติ/อีเมล/ไฟล์ปลอดภัย', function (T $t) {
        $t->reset(); $u = $t->registerUser('a6@example.com'); $t->clearMail();
        $files = $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf'], 'namechange' => ['n.png', $t->png(), 'image/png']]);
        $r = $t->submitApp($u, 6, ['prefix' => 'พระ', 'name_changed' => '1'], $files); $t->redirect('ส่งสำเร็จ → dashboard', $r, 'dashboard.php');
        $a = $t->one('SELECT * FROM applications'); $t->eq('สถานะ pending', 'pending', $a['status']); $t->eq('เลขที่ใบสมัคร', 'MCUPR70-00001', $a['app_no']);
        $t->ok('บันทึกเวลาส่งและ PDPA', $a['submitted_at'] && $a['consent_at']); $t->eq('ธง เปลี่ยนชื่อ', 1, (int)$a['name_changed']);
        $t->eq('ประวัติสถานะ', ['pending', 'ผู้สมัครส่งใบสมัคร'], [$t->val('SELECT status FROM status_history'), $t->val('SELECT note FROM status_history')]);
        foreach (['photo' => 'png', 'idcard' => 'png', 'housereg' => 'pdf', 'qualification' => 'pdf', 'transcript' => 'pdf', 'monk' => 'pdf', 'namechange' => 'png'] as $k => $ext) {
            $col = ['photo' => 'doc_photo', 'idcard' => 'doc_idcard', 'housereg' => 'doc_housereg', 'qualification' => 'doc_qualification', 'transcript' => 'doc_transcript', 'monk' => 'doc_monk', 'namechange' => 'doc_namechange'][$k];
            $t->matches("ชื่อไฟล์ $k สุ่ม (ไม่ใช้ชื่อจากผู้ใช้)", "/^{$k}_[0-9a-f]{16}\\.$ext$/", (string)$a[$col]);
            $t->ok("ไฟล์ $k อยู่ใน storage", is_file($t->env->storage('uploads/' . $a['id'] . '/' . $a[$col])));
        }
        $m = $t->mailsWith('ได้รับใบสมัครของท่านแล้ว', 'a6@example.com'); $t->eq('อีเมลยืนยันการรับใบสมัคร', 1, count($m)); $t->has('มีเลขที่ใบสมัครในอีเมล', $m[0]['html'], 'MCUPR70-00001');
        $t->lacks('อีเมลไม่มีเลขบัตรประชาชน', $m[0]['html'] . $m[0]['text'], $t->nid(6));
        $t->redirect('ส่งแล้วแก้ไขเองไม่ได้', $u->get('/apply.php'), 'dashboard.php');
        $d = $u->get('/dashboard.php'); $t->has('dashboard แสดงเลขที่ใบสมัคร', $d->text(), 'MCUPR70-00001'); $t->has('แสดงสถานะรอตรวจสอบ', $d->text(), 'รอตรวจสอบ');
        $t->lacks('dashboard ไม่แสดงเลขบัตรเต็ม', $d->body, $t->nid(6)); $t->has('แสดงเลขบัตรแบบปกปิด', $d->body, '1-xxxx-xxxxx-');
        foreach (['สำเนาทะเบียนบ้าน', 'หลักฐานคุณวุฒิการศึกษา', 'เอกสารสำหรับบรรพชิต', 'เอกสารกรณีเปลี่ยนชื่อ'] as $l) $t->has("dashboard ลิงก์เอกสาร: $l", $d->text(), $l);
    });

    $s->test('เลขบัตรซ้ำ: คนที่สองส่งใบสมัครด้วยเลขเดียวกันไม่ได้ (ร่างไม่นับ)', function (T $t) {
        $t->reset(); [$a] = $t->makeApplicant(7);
        $b = $t->registerUser('a7b@example.com'); $r = $t->submitApp($b, 7);
        $t->has('ถูกปฏิเสธ', $r->text(), 'ถูกใช้สมัครแล้ว'); $t->eq('ยังเป็น draft', 'draft', $t->val("SELECT a.status FROM applications a JOIN users u ON u.id=a.user_id WHERE u.email='a7b@example.com'"));
        $r = $t->submitApp($b, 7, ['action' => 'save']); $t->redirect('บันทึกร่างด้วยเลขเดิมได้ (ยังไม่ตัดสิทธิ์)', $r, 'apply.php');
        $r = $t->submitApp($b, 8); $t->redirect('เลขอื่นส่งได้', $r, 'dashboard.php');
    });

    $s->test('การเข้าถึงไฟล์เอกสาร: เจ้าของ/ผู้ดูแลได้ คนอื่นและผู้ไม่ล็อกอินไม่ได้', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(9); $o = $t->registerUser('a9other@example.com'); $a = $t->admin(); $anon = $t->client();
        foreach (['photo', 'idcard', 'housereg', 'qualification', 'transcript'] as $k) {
            $t->status("เจ้าของเปิด $k", $u->get("/file.php?a=$id&t=$k"), 200); $t->status("ผู้ดูแลเปิด $k", $a->get("/file.php?a=$id&t=$k"), 200);
            $t->status("ผู้สมัครคนอื่นเปิด $k ไม่ได้", $o->get("/file.php?a=$id&t=$k"), 404); $t->status("ผู้ไม่ล็อกอินเปิด $k ไม่ได้", $anon->get("/file.php?a=$id&t=$k"), 404);
        }
        $r = $u->get("/file.php?a=$id&t=idcard"); $t->eq('Content-Type เป็นรูปภาพ', 'image/png', $r->header('content-type')); $t->has('Cache-Control private', (string)$r->header('cache-control'), 'private');
        $t->has('nosniff', (string)$r->header('x-content-type-options'), 'nosniff'); $t->ok('inline filename ปลอดภัย', preg_match('/filename="idcard\.png"/', (string)$r->header('content-disposition')) === 1);
        foreach (['monk', 'namechange', '../x', 'house_reg', 'slip', '', 'photo/../../x'] as $k) $t->status("type ไม่มี/ผิด ({$k}) → 404", $u->get("/file.php?a=$id&t=" . rawurlencode($k)), 404);
        $t->status('id ไม่มี', $u->get('/file.php?a=99999&t=photo'), 404);
        $t->ok('ผู้ดูแลเปิดดูเอกสาร → audit log', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='view_doc'") >= 5);
    });

    $s->test('ช่วงเวลารับสมัคร: นอกช่วงบันทึกร่างได้แต่ส่งไม่ได้', function (T $t) {
        $t->reset(); $u = $t->registerUser('a10@example.com');
        $t->setConfig(['cycle.close' => '2020-06-01 00:00:00']);
        $r = $t->submitApp($u, 10); $t->has('ปิดรับสมัครแล้ว', $r->flashText() . $r->text(), 'ไม่อยู่ในช่วงรับสมัคร'); $t->eq('ไม่ถูกส่ง', 'draft', $t->val('SELECT status FROM applications'));
        $t->has('หน้าสมัครแจ้งนอกช่วง', $u->get('/apply.php')->text(), 'อยู่นอกช่วงรับสมัคร');
        $t->redirect('บันทึกร่างได้', $t->submitApp($u, 10, ['action' => 'save']), 'apply.php');
        $t->setConfig(['cycle.close' => '2099-12-31 23:59:59', 'cycle.open' => '2098-01-01 00:00:00']);
        $r = $t->submitApp($u, 10); $t->has('ยังไม่เปิดรับ', $r->flashText() . $r->text(), 'ไม่อยู่ในช่วงรับสมัคร');
        $t->setConfig(['cycle.open' => '2020-01-01 00:00:00']); $t->redirect('กลับมาอยู่ในช่วง → ส่งได้', $t->submitApp($u, 10), 'dashboard.php');
    });

    $s->test('พิมพ์ใบสมัคร: เฉพาะหลังส่ง ใช้ข้อมูลและรูปของผู้สมัคร', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(11); $o = $t->registerUser('a11o@example.com');
        $r = $u->get('/print.php'); $t->status('พิมพ์ได้', $r, 200);
        $t->has('มีเลขที่ใบสมัคร', $r->text(), 'MCUPR70-00001'); $t->has('เลขบัตรจัดรูปแบบของเจ้าของ', $r->text(), implode('-', [$t->nid(11)[0], substr($t->nid(11), 1, 4), substr($t->nid(11), 5, 5), substr($t->nid(11), 10, 2), $t->nid(11)[12]]));
        $t->has('แทรกรูปถ่ายอัตโนมัติ', $r->body, "file.php?a=$id&amp;t=photo"); $t->has('รายการเอกสารแนบ', $r->text(), 'สำเนาทะเบียนบ้าน');
        $t->has('มีปุ่มพิมพ์/PDF/PNG', $r->body, 'id="bPdf"'); $t->has('ตรา มจร.', $r->body, 'logo-seal.png');
        $t->redirect('คนอื่นไม่มีใบสมัคร → กลับ dashboard', $o->get('/print.php'), 'dashboard.php');
        $a = $t->admin(); $t->status('ผู้ดูแลพิมพ์ใบสมัคร', $a->get("/admin/print.php?id=$id"), 200);
        $t->redirect('ผู้สมัครเรียก admin/print ไม่ได้', $u->get("/admin/print.php?id=$id"), 'admin/login.php');
    });
};

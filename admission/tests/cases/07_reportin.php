<?php
/** @group 7. รายงานตัวนิสิตใหม่ และการตั้งค่าสาขา */
return function (Suite $s) {
    /** สร้างผู้ผ่านการคัดเลือกที่ประกาศผลแล้ว (ชำระค่าสมัครแล้ว) */
    $passed = function (T $t, Http $a, int $i, int $program = 1): array {
        [$u, $id] = $t->makeApplicant($i, $program); $t->approve($a, $id); $t->payAndVerify($u, $a, $id);
        $t->exec("UPDATE applications SET result='passed' WHERE id=?", [$id]);   // (ฟอร์มผลคัดเลือกส่งทุกแถวพร้อมกัน จึงตั้งผลด้วย SQL เพื่อไม่ให้ทับผลของคนอื่น)
        return [$u, $id];
    };
    $publish = fn(Http $a, int $pg = 1) => $a->submit("/admin/results.php?program=$pg", ['program' => $pg, 'act' => 'publish'], [], '/admin/results.php');
    $ri = fn(array $o = []) => $o + ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'health_note' => 'แพ้ยาเพนนิซิลลิน', 'truth' => '1'];

    $s->test('เงื่อนไขเข้าหน้ารายงานตัว: ต้องผ่านคัดเลือก + ประกาศผลแล้ว', function (T $t) use ($passed, $publish) {
        $t->reset(); $a = $t->admin(); [$u, $id] = $passed($t, $a, 1); [$o] = $t->makeApplicant(2);
        $t->redirect('ผลยังไม่ประกาศ → เข้าไม่ได้', $u->get('/reportin.php'), 'dashboard.php');
        $publish($a); $t->status('ประกาศแล้ว → เข้าได้', $u->get('/reportin.php'), 200);
        $t->redirect('ผู้ที่ไม่ผ่าน/ยังไม่มีผล เข้าไม่ได้', $o->get('/reportin.php'), 'dashboard.php'); $t->redirect('ผู้ไม่ล็อกอิน', $t->client()->get('/reportin.php'), 'login.php');
        $d = $u->get('/dashboard.php'); $t->has('dashboard แสดงการ์ดรายงานตัว', $d->text(), 'รายงานตัวนิสิตใหม่'); $t->has('แสดงค่าแรกเข้า 150', $d->text(), 'ค่าธรรมเนียมแรกเข้า 150.00');
    });

    $s->test('ช่วงรายงานตัว: ก่อนเปิด/หลังปิดส่งไม่ได้ (บังคับที่ฝั่งเซิร์ฟเวอร์)', function (T $t) use ($passed, $publish, $ri) {
        $t->reset(); $a = $t->admin(); [$u] = $passed($t, $a, 1); $publish($a);
        $t->exec("UPDATE programs SET report_open=DATE_ADD(CURDATE(), INTERVAL 5 DAY), report_close=DATE_ADD(CURDATE(), INTERVAL 20 DAY) WHERE id=1");
        $p = $u->get('/reportin.php'); $t->has('แจ้งนอกช่วง', $p->text(), 'นอกช่วงรายงานตัว'); $t->lacks('ไม่มีฟอร์ม', $p->body, 'name="decision"');
        $u->post('/reportin.php', ['_csrf' => $p->csrf() ?? 'x'] + $ri(['decision' => 'waive']));
        $r = $u->submit('/dashboard.php', $ri(['decision' => 'waive']), [], '/reportin.php'); $t->eq('ส่งตรง ๆ ก่อนเปิดไม่ถูกบันทึก', 0, (int)$t->val('SELECT COUNT(*) FROM reportins'));
        $t->exec("UPDATE programs SET report_open=DATE_SUB(CURDATE(), INTERVAL 20 DAY), report_close=DATE_SUB(CURDATE(), INTERVAL 1 DAY) WHERE id=1");
        $u->submit('/dashboard.php', $ri(['decision' => 'waive']), [], '/reportin.php'); $t->eq('หลังปิดไม่ถูกบันทึก', 0, (int)$t->val('SELECT COUNT(*) FROM reportins'));
        $d = $u->get('/dashboard.php'); $t->has('dashboard แจ้งอยู่นอกช่วง', $d->text(), 'อยู่นอกช่วงรายงานตัว');
        $t->exec("UPDATE programs SET report_close=DATE_ADD(CURDATE(), INTERVAL 7 DAY) WHERE id=1"); $t->has('ในช่วง → ฟอร์มกลับมา', $u->get('/reportin.php')->body, 'name="decision"');
    });

    $s->test('ยืนยันสิทธิ์: ตรวจข้อมูล ใช้เอกสารที่แนบตอนสมัคร ไม่ต้องแนบซ้ำ', function (T $t) use ($passed, $publish, $ri) {
        $t->reset(); $a = $t->admin(); [$u, $id] = $passed($t, $a, 1); $publish($a);
        $t->exec("UPDATE programs SET report_note='นำเอกสารตัวจริงมาแสดงในวันปฐมนิเทศ' WHERE id=1");
        $p = $u->get('/reportin.php'); $t->has('แสดงประกาศของสาขา', $p->text(), 'นำเอกสารตัวจริงมาแสดงในวันปฐมนิเทศ'); $t->has('แจ้งว่าใช้เอกสารที่แนบตอนสมัคร', $p->text(), 'ใช้เอกสารที่แนบตอนสมัคร');
        $r = $u->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => '', 'emergency_phone' => '1', 'emergency_relation' => ''], [], '/reportin.php');
        foreach (['กรุณากรอกชื่อผู้ติดต่อฉุกเฉิน', 'เบอร์โทรศัพท์ไม่ถูกต้อง', 'กรุณาระบุความสัมพันธ์', 'กรุณายืนยันความถูกต้อง'] as $m) $t->has("แจ้ง: $m", $r->text(), $m);
        $t->lacks('ไม่บังคับแนบทะเบียนบ้านซ้ำ', $r->text(), 'กรุณาแนบสำเนาทะเบียนบ้าน');
        $r = $u->submit('/reportin.php', $ri(), ['house_reg' => ['evil.png', '<?php echo 1;?>', 'image/png']], '/reportin.php'); $t->has('ไฟล์ปลอมถูกปฏิเสธ', $r->text(), 'ชนิดไฟล์ไม่ถูกต้อง'); $t->eq('ยังไม่บันทึก', 0, (int)$t->val('SELECT COUNT(*) FROM reportins'));
        $r = $u->submit('/reportin.php', $ri(), [], '/reportin.php'); $t->redirect('ส่งสำเร็จโดยไม่แนบเอกสารซ้ำ', $r, 'reportin.php');
        $row = $t->one('SELECT * FROM reportins'); $t->eq('สถานะ submitted + confirm', ['submitted', 'confirm'], [$row['status'], $row['decision']]);
        $v = $u->get('/reportin.php'); $t->has('แสดงรอตรวจเอกสาร', $v->text(), 'รอตรวจเอกสารรายงานตัว'); $t->lacks('แก้ไขเองไม่ได้', $v->body, 'name="decision"');
        $u->submit('/dashboard.php', $ri(['emergency_name' => 'แก้ไขแล้ว']), [], '/reportin.php'); $t->eq('ส่งซ้ำหลังส่งแล้วไม่เปลี่ยนข้อมูล', 'นางสมบัติ ทดสอบ', $t->val('SELECT emergency_name FROM reportins'));
    });

    $s->test('สละสิทธิ์: บันทึกและแสดงผล', function (T $t) use ($passed, $publish, $ri) {
        $t->reset(); $a = $t->admin(); [$u] = $passed($t, $a, 1); $publish($a);
        $u->submit('/reportin.php', ['decision' => 'waive'], [], '/reportin.php'); $t->eq('บันทึกสละสิทธิ์', 'waive', $t->val('SELECT decision FROM reportins'));
        $t->has('หน้าแสดงสละสิทธิ์', $u->get('/reportin.php')->text(), 'ท่านสละสิทธิ์เข้าศึกษาแล้ว'); $t->has('dashboard แสดงสละสิทธิ์', $u->get('/dashboard.php')->text(), 'สละสิทธิ์แล้ว');
        $t->redirect('ไม่มีแบบรายงานตัวให้พิมพ์', $u->get('/print_reportin.php'), 'dashboard.php');
        $r = $a->get('/admin/reportins.php?program=1'); $t->has('หลังบ้านเห็นสละสิทธิ์', $r->text(), 'สละสิทธิ์');
    });

    $s->test('หลังบ้าน: ค่าแรกเข้าต้องยืนยันก่อน→ส่งกลับแก้ไข→รับรอง+รหัสนิสิต+อีเมล→ห้ามรหัสซ้ำ→รีเซ็ต', function (T $t) use ($passed, $publish, $ri) {
        $t->reset(); $a = $t->admin(); [$u1, $id1] = $passed($t, $a, 1); [$u2, $id2] = $passed($t, $a, 2); $publish($a);
        $u1->submit('/reportin.php', $ri(), [], '/reportin.php'); $u2->submit('/reportin.php', $ri(), [], '/reportin.php');
        $view = fn(int $id) => "/admin/reportin_view.php?id=$id"; $t->has('หน้าตรวจแสดงผู้ติดต่อฉุกเฉิน/สุขภาพ', $a->get($view($id1))->text(), 'แพ้ยาเพนนิซิลลิน');
        $r = $a->submit($view($id1), ['id' => $id1, 'act' => 'verify', 'student_no' => '7000001', 'notify' => '1'], [], '/admin/reportin_view.php'); $t->has('ยังไม่ชำระค่าแรกเข้า → รับรองไม่ได้', $t->followFlash($a, $r), 'ยังไม่ได้ยืนยันการชำระค่าธรรมเนียมแรกเข้า');
        $t->eq('ยัง submitted', 'submitted', $t->val('SELECT status FROM reportins WHERE application_id=?', [$id1]));
        $t->payAndVerify($u1, $a, $id1, 'enrollment'); $t->payAndVerify($u2, $a, $id2, 'enrollment');
        $r = $a->submit($view($id1), ['id' => $id1, 'act' => 'revision', 'note' => ''], [], '/admin/reportin_view.php'); $t->has('ส่งกลับต้องมีข้อความ', $t->followFlash($a, $r), 'กรุณาระบุสิ่งที่ต้องแก้ไข');
        $t->clearMail(); $a->submit($view($id1), ['id' => $id1, 'act' => 'revision', 'note' => 'ทะเบียนบ้านไม่ชัดเจน'], [], '/admin/reportin_view.php');
        $t->eq('สถานะ revision', 'revision', $t->val('SELECT status FROM reportins WHERE application_id=?', [$id1])); $m = $t->mailsWith('แจ้งแก้ไขเอกสารรายงานตัว', 't1@example.com'); $t->eq('อีเมลแจ้งแก้ไข', 1, count($m)); $t->has('มีข้อความ', $m[0]['html'], 'ทะเบียนบ้านไม่ชัดเจน');
        $p = $u1->get('/reportin.php'); $t->has('ผู้สมัครเห็นข้อความและแก้ได้', $p->text(), 'ทะเบียนบ้านไม่ชัดเจน'); $t->has('ฟอร์มกลับมา', $p->body, 'name="decision"');
        $u1->submit('/reportin.php', $ri(), ['house_reg' => ['h2.pdf', $t->pdf(), 'application/pdf']], '/reportin.php'); $t->eq('ส่งใหม่ → submitted', 'submitted', $t->val('SELECT status FROM reportins WHERE application_id=?', [$id1]));
        $t->ok('แนบทะเบียนบ้านฉบับใหม่แล้ว', $t->val('SELECT doc_house_reg FROM reportins WHERE application_id=?', [$id1]) !== null);
        $t->clearMail(); $r = $a->submit($view($id1), ['id' => $id1, 'act' => 'verify', 'student_no' => '7000001', 'note' => 'ขอต้อนรับ', 'notify' => '1'], [], '/admin/reportin_view.php');
        $t->eq('รับรอง + รหัสนิสิต', ['verified', '7000001'], [$t->val('SELECT status FROM reportins WHERE application_id=?', [$id1]), $t->val('SELECT student_no FROM reportins WHERE application_id=?', [$id1])]);
        $m = $t->mailsWith('ยืนยันการรายงานตัว', 't1@example.com'); $t->eq('อีเมลยืนยัน', 1, count($m)); $t->has('มีรหัสนิสิต', $m[0]['text'], '7000001'); $t->has('มีข้อความเจ้าหน้าที่', $m[0]['html'], 'ขอต้อนรับ');
        $r = $a->submit($view($id2), ['id' => $id2, 'act' => 'verify', 'student_no' => '7000001', 'notify' => ''], [], '/admin/reportin_view.php'); $t->has('รหัสนิสิตซ้ำถูกปฏิเสธ', $t->followFlash($a, $r), 'รหัสนิสิตนี้ถูกใช้แล้ว');
        $t->clearMail(); $a->submit($view($id2), ['id' => $id2, 'act' => 'verify', 'student_no' => '7000002', 'notify' => ''], [], '/admin/reportin_view.php'); $t->eq('ไม่ติ๊กส่งอีเมล → ไม่ส่ง', 0, count($t->mails()));
        $d = $u1->get('/dashboard.php'); $t->has('dashboard: รายงานตัวเรียบร้อย + รหัสนิสิต', $d->text(), 'รหัสนิสิต 7000001'); $t->has('ปุ่มพิมพ์แบบรายงานตัว', $d->body, 'print_reportin.php');
        $f = $u1->get('/print_reportin.php'); $t->status('แบบรายงานตัวพิมพ์ได้', $f, 200); $t->has('มีรหัสนิสิต', $f->text(), '7000001'); $t->has('มีข้อมูลสุขภาพ', $f->text(), 'แพ้ยาเพนนิซิลลิน'); $t->has('ปุ่ม PDF', $f->body, 'id="bPdf"');
        $a->submit($view($id2), ['id' => $id2, 'act' => 'reset'], [], '/admin/reportin_view.php'); $t->eq('รีเซ็ต: ลบข้อมูลรายงานตัว', 0, (int)$t->val('SELECT COUNT(*) FROM reportins WHERE application_id=?', [$id2]));
        $t->has('หลังรีเซ็ตรายงานตัวใหม่ได้', $u2->get('/reportin.php')->body, 'name="decision"');
    });

    $s->test('รายการรายงานตัว: สรุปเทียบจำนวนรับ/เตือนผู้ยังไม่รายงานตัว/CSV', function (T $t) use ($passed, $publish, $ri) {
        $t->reset(); $a = $t->admin(); [$u1, $id1] = $passed($t, $a, 1); [$u2, $id2] = $passed($t, $a, 2); [$u3, $id3] = $passed($t, $a, 3); $publish($a);
        $t->exec('UPDATE programs SET seats=30 WHERE id=1'); $u1->submit('/reportin.php', ['decision' => 'waive'], [], '/reportin.php'); $u2->submit('/reportin.php', $ri(), [], '/reportin.php');
        $r = $a->get('/admin/reportins.php?program=1'); $t->has('แสดงจำนวนรับ', $r->text(), 'รับ 30'); $t->has('ผู้ผ่านคัดเลือก 3', $r->text(), 'ผ่านการคัดเลือก 3'); $t->has('ยังไม่รายงานตัว 1', $r->text(), 'เตือนผู้ยังไม่รายงานตัว (1)');
        $t->clearMail(); $a->submit('/admin/reportins.php?program=1', ['program' => 1, 'act' => 'remind'], [], '/admin/reportins.php');
        $m = $t->mailsWith('เตือนการรายงานตัว'); $t->eq('เตือนเฉพาะผู้ที่ยังไม่รายงานตัว (1 ฉบับ)', 1, count($m)); $t->eq('ถึงคนที่ 3', 't3@example.com', $m[0]['to'] ?? '');
        $csv = $a->get('/admin/reportins.php?program=1&export=csv'); $t->has('CSV มีสถานะสละสิทธิ์', $csv->body, 'สละสิทธิ์'); $t->has('CSV มียังไม่รายงานตัว', $csv->body, 'ยังไม่รายงานตัว'); $t->eq('BOM', "\xEF\xBB\xBF", substr($csv->body, 0, 3));
        $t->lacks('CSV ไม่มีเลขบัตร', $csv->body, $t->nid(1));
    });

    $s->test('ตั้งค่าสาขา: ตรวจข้อมูล/เพิ่ม/ปิดรับ', function (T $t) {
        $t->reset(); $a = $t->admin(); $f = fn(array $o = []) => $o + ['id' => '1', 'name' => 'สาขาวิชาพระพุทธศาสนา', 'level' => 'ปริญญาตรี', 'faculty' => 'คณะพุทธศาสตร์', 'seats' => '30', 'report_open' => '2027-03-01', 'report_close' => '2027-03-15', 'report_note' => 'ประกาศ', 'active' => '1'];
        $r = $a->submit('/admin/programs.php', $f(['seats' => 'x']), [], '/admin/programs.php'); $t->has('จำนวนรับต้องเป็นตัวเลข', $t->followFlash($a, $r), 'จำนวนรับต้องเป็นตัวเลข');
        $r = $a->submit('/admin/programs.php', $f(['report_open' => '2027-03-20', 'report_close' => '2027-03-01']), [], '/admin/programs.php'); $t->has('วันปิดก่อนวันเปิด', $t->followFlash($a, $r), 'วันปิดรายงานตัวต้องไม่ก่อนวันเปิด');
        $r = $a->submit('/admin/programs.php', $f(['name' => '']), [], '/admin/programs.php'); $t->has('ต้องมีชื่อสาขา', $t->followFlash($a, $r), 'กรุณากรอกชื่อสาขา');
        $a->submit('/admin/programs.php', $f(), [], '/admin/programs.php'); $t->eq('บันทึก', ['30', '2027-03-01', '2027-03-15'], array_map('strval', array_values($t->one('SELECT seats, report_open, report_close FROM programs WHERE id=1'))));
        $a->submit('/admin/programs.php', $f(['id' => '0', 'name' => 'สาขาใหม่ทดสอบ', 'faculty' => 'คณะทดสอบ', 'seats' => '', 'report_open' => '', 'report_close' => '']), [], '/admin/programs.php'); $t->eq('เพิ่มสาขาใหม่', 9, (int)$t->val('SELECT COUNT(*) FROM programs'));
        $a->submit('/admin/programs.php', $f(['name' => 'สาขาวิชาทดสอบปิดรับ']), [], '/admin/programs.php'); $t->has('หน้าแรกแสดงสาขาที่เปิด', $t->client()->get('/index.php')->text(), 'สาขาวิชาทดสอบปิดรับ');
        $a->submit('/admin/programs.php', $f(['id' => '1', 'name' => 'สาขาวิชาทดสอบปิดรับ', 'active' => null]), [], '/admin/programs.php'); $t->eq('ปิดรับสาขา', 0, (int)$t->val('SELECT active FROM programs WHERE id=1'));
        $t->lacks('หน้าแรกไม่แสดงสาขาที่ปิด', $t->client()->get('/index.php')->text(), 'สาขาวิชาทดสอบปิดรับ'); $t->has('แสดงสาขาใหม่', $t->client()->get('/index.php')->text(), 'สาขาใหม่ทดสอบ');
    });
};

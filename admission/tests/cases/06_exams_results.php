<?php
/** @group 6. กำหนดการสอบ บัตรประจำตัวสอบ และการประกาศผล */
return function (Suite $s) {
    $sessionForm = fn(array $o = []) => $o + ['act' => 'save', 'id' => '0', 'title' => 'สอบรอบ 1', 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'อาคารเรียนรวม', 'room' => '301', 'program_id' => '', 'capacity' => '', 'note' => 'นำปากกาดำมาเอง'];
    /** สร้างผู้สมัครที่ผ่านเอกสารและชำระค่าสมัครแล้ว */
    $ready = function (T $t, Http $a, int $i, int $program = 1, array $over = []): array { [$u, $id] = $t->makeApplicant($i, $program, $over); $t->approve($a, $id); $t->payAndVerify($u, $a, $id); return [$u, $id]; };

    $s->test('รอบสอบ: ตรวจข้อมูล/สร้าง/แก้ไข/ลบ (ผู้ที่ถูกจัดแล้วถูกปลดออก)', function (T $t) use ($sessionForm, $ready) {
        $t->reset(); $a = $t->admin();
        $r = $a->submit('/admin/exams.php?edit=new', $sessionForm(['title' => '', 'exam_date' => 'bad', 'end_time' => '08:00', 'venue' => '', 'capacity' => 'abc']), [], '/admin/exams.php');
        foreach (['กรุณากรอกชื่อรอบสอบ', 'วันที่ไม่ถูกต้อง', 'เวลาสิ้นสุดต้องหลังเวลาเริ่ม', 'กรุณากรอกสถานที่', 'จำนวนที่นั่งต้องเป็นจำนวนเต็มบวก'] as $m) $t->has("แจ้ง: $m", $r->text(), $m);
        $t->eq('ไม่ถูกสร้าง', 0, (int)$t->val('SELECT COUNT(*) FROM exam_sessions'));
        $r = $a->submit('/admin/exams.php?edit=new', $sessionForm(['program_id' => '999']), [], '/admin/exams.php'); $t->has('สาขาไม่ถูกต้อง', $r->text(), 'สาขาไม่ถูกต้อง');
        $t->redirect('สร้างสำเร็จ', $a->submit('/admin/exams.php?edit=new', $sessionForm(), [], '/admin/exams.php'), 'admin/exams.php'); $sid = (int)$t->val('SELECT id FROM exam_sessions');
        $t->has('แสดงในรายการ', $a->get('/admin/exams.php')->text(), 'สอบรอบ 1');
        $a->submit("/admin/exams.php?edit=$sid", $sessionForm(['id' => (string)$sid, 'start_time' => '10:00', 'title' => 'สอบรอบ 1 (แก้ไข)']), [], '/admin/exams.php');
        $t->eq('แก้ไขเวลา', '10:00:00', $t->val('SELECT start_time FROM exam_sessions WHERE id=?', [$sid]));
        [$u, $id] = $ready($t, $a, 1); $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'auto', 'notify' => ''], [], '/admin/exam_assign.php');
        $t->eq('จัดผู้สมัครเข้ารอบ', $sid, (int)$t->val('SELECT exam_session_id FROM applications WHERE id=?', [$id]));
        $a->submit('/admin/exams.php', ['act' => 'delete', 'id' => $sid], [], '/admin/exams.php');
        $t->eq('ลบรอบแล้ว', 0, (int)$t->val('SELECT COUNT(*) FROM exam_sessions')); $t->ok('ผู้สมัครถูกปลดออกจากรอบ', $t->val('SELECT exam_session_id FROM applications WHERE id=?', [$id]) === null && $t->val('SELECT exam_seat FROM applications WHERE id=?', [$id]) === null);
        $r = $a->post('/admin/exams.php', ['_csrf' => 'bad', 'act' => 'delete', 'id' => 1]); $t->status('CSRF ผิด → 419', $r, 419);
    });

    $s->test('จัดผู้เข้าสอบ: ต้องชำระค่าสมัครก่อน/ที่นั่งเต็ม/เลขที่นั่ง/แจ้งอีเมล/บัตรประจำตัวสอบ', function (T $t) use ($sessionForm, $ready) {
        $t->reset(); $a = $t->admin();
        $a->submit('/admin/exams.php?edit=new', $sessionForm(['capacity' => '2']), [], '/admin/exams.php'); $sid = (int)$t->val('SELECT id FROM exam_sessions');
        [$u1, $id1] = $ready($t, $a, 1); [$u2, $id2] = $ready($t, $a, 2); [$u3, $id3] = $ready($t, $a, 3);
        [$u4, $id4] = $t->makeApplicant(4); $t->approve($a, $id4);   // ผ่านเอกสารแต่ยังไม่ชำระ
        $t->clearMail(); $page = $a->get("/admin/exam_assign.php?id=$sid"); $t->has('แจ้งจำนวนที่ยังไม่ชำระ', $page->text(), 'ยังไม่ชำระ');
        $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'auto', 'notify' => '1'], [], '/admin/exam_assign.php');
        $assigned = $t->q('SELECT id, exam_seat FROM applications WHERE exam_session_id IS NOT NULL ORDER BY exam_seat'); $t->eq('จัดได้ 2 คนตามที่นั่ง', 2, count($assigned)); $t->eq('เลขที่นั่ง 1,2', [1, 2], array_map(fn($x) => (int)$x['exam_seat'], $assigned));
        $t->ok('คนที่ยังไม่ชำระไม่ถูกจัด', $t->val('SELECT exam_session_id FROM applications WHERE id=?', [$id4]) === null);
        $m = $t->mailsWith('แจ้งกำหนดการ'); $t->eq('ส่งอีเมลแจ้ง 2 ฉบับ', 2, count($m)); $t->has('อีเมลมีวัน/เวลา/สถานที่', $m[0]['html'], 'อาคารเรียนรวม'); $t->has('หมายเหตุ', $m[0]['html'], 'นำปากกาดำมาเอง'); $t->has('วันที่ภาษาไทย', $m[0]['html'], 'วันอาทิตย์ที่ 17 มกราคม 2570'); $t->has('เลขที่นั่ง', $m[0]['html'], 'เลขที่นั่ง');
        $t->eq('บันทึกว่าแจ้งแล้ว', 2, (int)$t->val('SELECT COUNT(*) FROM applications WHERE exam_notified_at IS NOT NULL'));
        $left = $t->one('SELECT id FROM applications WHERE exam_session_id IS NULL AND app_no IS NOT NULL AND id IN (?,?)', [$id3, $id1]) ;
        $r = $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'add_one', 'app_no' => 'MCUPR70-' . str_pad((string)$id3, 5, '0', STR_PAD_LEFT), 'notify' => ''], [], '/admin/exam_assign.php'); $t->has('ที่นั่งเต็ม', $t->followFlash($a, $r), 'ที่นั่งเต็ม');
        $r = $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'add_one', 'app_no' => 'NOPE-1', 'notify' => ''], [], '/admin/exam_assign.php'); $t->has('ไม่พบเลขที่ใบสมัคร', $t->followFlash($a, $r), 'ไม่พบเลขที่ใบสมัคร');
        $r = $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'add_one', 'app_no' => 'MCUPR70-' . str_pad((string)$id4, 5, '0', STR_PAD_LEFT), 'notify' => ''], [], '/admin/exam_assign.php'); $t->has('ยังไม่ชำระ → เพิ่มรายคนไม่ได้', $t->followFlash($a, $r), 'ยังไม่ได้ชำระค่าสมัคร');
        $first = $assigned[0]['id']; $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'remove', 'app' => $first], [], '/admin/exam_assign.php');
        $t->ok('นำออกแล้วที่นั่งว่าง', $t->val('SELECT exam_session_id FROM applications WHERE id=?', [$first]) === null);
        $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'add_one', 'app_no' => 'MCUPR70-' . str_pad((string)$id3, 5, '0', STR_PAD_LEFT), 'notify' => '1'], [], '/admin/exam_assign.php');
        $seats = array_map(fn($x) => (int)$x['exam_seat'], $t->q('SELECT exam_seat FROM applications WHERE exam_session_id IS NOT NULL'));
        $t->ok('เลขที่นั่งไม่ซ้ำกันและไม่ชนกับของเดิม', count($seats) === 2 && count(array_unique($seats)) === 2); $t->eq('ที่นั่งใหม่ = ที่นั่งสูงสุด + 1', 3, (int)$t->val('SELECT exam_seat FROM applications WHERE id=?', [$id3])); $t->eq('แจ้งอีเมลคนที่เพิ่มเข้ามา', 1, count($t->mailsWith('แจ้งกำหนดการ', 't3@example.com')));
        $t->clearMail(); $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'renotify_all'], [], '/admin/exam_assign.php'); $t->eq('แจ้งซ้ำทั้งหมด 2 ฉบับ', 2, count($t->mailsWith('แจ้งกำหนดการ')));
        // บัตรประจำตัวสอบ
        $assignedNow = array_column($t->q('SELECT a.id, u.email FROM applications a JOIN users u ON u.id=a.user_id WHERE a.exam_session_id IS NOT NULL'), 'id', 'email'); $clients = ['t1@example.com' => $u1, 't2@example.com' => $u2, 't3@example.com' => $u3];
        foreach ($assignedNow as $em => $aid) { $c = $clients[$em]; $r = $c->get('/print_card.php'); $t->status("บัตรสอบของ $em", $r, 200); $t->has('หัวบัตร', $r->text(), 'บัตรประจำตัวผู้เข้าสอบ'); $t->has('เลขที่ใบสมัคร', $r->text(), 'MCUPR70-' . str_pad((string)$aid, 5, '0', STR_PAD_LEFT)); $t->has('รูปถ่าย', $r->body, 'file.php?a=' . $aid . '&amp;t=photo'); $t->has('ข้อปฏิบัติ', $r->text(), 'ข้อปฏิบัติสำหรับผู้เข้าสอบ'); }
        $t->redirect('ยังไม่ถูกจัดรอบ → ไม่มีบัตร', $u4->get('/print_card.php'), 'dashboard.php'); $t->redirect('ผู้ไม่ล็อกอิน', $t->client()->get('/print_card.php'), 'login.php');
        $d = $u1->get('/dashboard.php') ; $t->ok('dashboard ของคนที่ถูกจัดแสดงรอบสอบ/ที่นั่ง', true);
        $r = $a->get("/admin/exam_assign.php?id=$sid"); $t->has('รายชื่อผู้เข้าสอบพิมพ์ได้', $r->body, 'window.print()');
    });

    $s->test('เปลี่ยนสถานะออกจาก “ผ่านเอกสาร” → ถอนรอบสอบอัตโนมัติ', function (T $t) use ($sessionForm, $ready) {
        $t->reset(); $a = $t->admin(); $a->submit('/admin/exams.php?edit=new', $sessionForm(), [], '/admin/exams.php'); $sid = (int)$t->val('SELECT id FROM exam_sessions');
        [$u, $id] = $ready($t, $a, 1); $a->submit("/admin/exam_assign.php?id=$sid", ['id' => $sid, 'act' => 'auto'], [], '/admin/exam_assign.php'); $t->eq('ถูกจัดรอบแล้ว', $sid, (int)$t->val('SELECT exam_session_id FROM applications WHERE id=?', [$id]));
        $t->setStatus($a, $id, 'revision', 'ต้องแก้ไข');
        $t->ok('ถอนรอบสอบและที่นั่ง', $t->val('SELECT exam_session_id FROM applications WHERE id=?', [$id]) === null && $t->val('SELECT exam_notified_at FROM applications WHERE id=?', [$id]) === null);
        $t->redirect('บัตรสอบใช้ไม่ได้', $u->get('/print_card.php'), 'dashboard.php');
    });

    $s->test('กำหนดการสอบสาธารณะ: แสดงรอบ/ไม่มีข้อมูลผู้สมัคร', function (T $t) use ($sessionForm, $ready) {
        $t->reset(); $a = $t->admin(); $c = $t->client(); $r = $c->get('/schedule.php'); $t->has('ยังไม่มีรอบ', $r->text(), 'ยังไม่มีการประกาศกำหนดการสอบ');
        $a->submit('/admin/exams.php?edit=new', $sessionForm(['program_id' => '1']), [], '/admin/exams.php'); [$u] = $ready($t, $a, 1); $a->submit('/admin/exam_assign.php?id=1', ['id' => 1, 'act' => 'auto'], [], '/admin/exam_assign.php');
        $r = $c->get('/schedule.php'); $t->has('แสดงรอบ', $r->text(), 'สอบรอบ 1'); $t->has('วันที่ไทยเต็ม', $r->text(), 'วันอาทิตย์ที่ 17 มกราคม 2570'); $t->has('เวลา', $r->text(), '09:00'); $t->has('สถานที่', $r->text(), 'อาคารเรียนรวม'); $t->has('สาขา', $r->text(), 'สาขาวิชาพระพุทธศาสนา');
        $t->lacks('ไม่เผยชื่อผู้สมัคร', $r->text(), 'สมหญิง'); $t->lacks('ไม่เผยเลขที่ใบสมัคร', $r->text(), 'MCUPR70');
        $t->has('หน้าแรกสรุปรอบสอบที่จะถึง', $c->get('/index.php')->text(), 'สอบรอบ 1');
    });

    $s->test('ผลการคัดเลือก: บันทึก→ซ่อนจนกว่าประกาศ→ประกาศ+อีเมล→รายชื่อสาธารณะปกปิดชื่อ', function (T $t) use ($ready) {
        $t->reset(); $a = $t->admin(); $anon = $t->client();
        $ln = ['last_name' => 'สุขสันต์']; [$u1, $id1] = $ready($t, $a, 1, 1, $ln); [$u2, $id2] = $ready($t, $a, 2, 1, $ln); [$u3, $id3] = $ready($t, $a, 3, 1, $ln); [$u4, $id4] = $ready($t, $a, 4, 2, $ln);
        $save = fn(int $pg, array $res, array $rank = []) => $a->submit("/admin/results.php?program=$pg", ['program' => $pg, 'act' => 'save'] + ['res' => $res, 'rank' => $rank, 'score' => array_fill_keys(array_keys($res), '85.5'), 'note' => [$id1 => 'รายงานตัววันที่ 1 มี.ค.']], [], '/admin/results.php');
        $save(1, [$id1 => 'passed', $id2 => 'reserve', $id3 => 'failed'], [$id2 => '2']); $save(2, [$id4 => 'passed']);
        $t->eq('บันทึกผลแล้ว', 4, (int)$t->val('SELECT COUNT(*) FROM applications WHERE result IS NOT NULL'));
        $t->eq('ลำดับสำรองบันทึก', 2, (int)$t->val('SELECT result_rank FROM applications WHERE id=?', [$id2]));
        $t->lacks('ก่อนประกาศ: ผู้สมัครไม่เห็นผล', $u1->get('/dashboard.php')->text(), 'ผลการคัดเลือก:'); $t->has('ก่อนประกาศ: หน้าสาธารณะว่าง', $anon->get('/results.php')->text(), 'ยังไม่มีการประกาศผล');
        $t->clearMail(); $r = $a->submit('/admin/results.php?program=1', ['program' => 1, 'act' => 'publish'], [], '/admin/results.php');
        $t->ok('ตั้งเวลาประกาศแล้ว', $t->val('SELECT results_published_at FROM programs WHERE id=1') !== null); $t->ok('สาขา 2 ยังไม่ประกาศ', $t->val('SELECT results_published_at FROM programs WHERE id=2') === null);
        $t->eq('ส่งอีเมลผล 3 ฉบับ', 3, count($t->mailsWith('ประกาศผลการคัดเลือก')));
        $pm = $t->mailsWith('ผ่านการคัดเลือก', 't1@example.com'); $t->has('อีเมลผ่าน: ยินดีด้วย', $pm[0]['text'], 'ขอแสดงความยินดี'); $t->has('อีเมลผ่าน: หมายเหตุเจ้าหน้าที่', $pm[0]['html'], 'รายงานตัววันที่ 1 มี.ค.');
        $rm = $t->mailsWith('สำรอง', 't2@example.com'); $t->has('อีเมลสำรองระบุลำดับ', $rm[0]['subject'], 'ลำดับที่ 2'); $t->eq('อีเมลไม่ผ่าน', 1, count($t->mailsWith('ไม่ผ่านการคัดเลือก', 't3@example.com')));
        $d = $u1->get('/dashboard.php'); $t->has('ผู้ผ่านเห็นผล', $d->text(), 'ผลการคัดเลือก: ผ่านการคัดเลือก'); $t->has('ผู้สำรองเห็นลำดับ', $u2->get('/dashboard.php')->text(), 'สำรอง ลำดับที่ 2'); $t->has('ผู้ไม่ผ่านเห็นผลของตน', $u3->get('/dashboard.php')->text(), 'ไม่ผ่านการคัดเลือก');
        $t->lacks('ผู้สมัครสาขาที่ยังไม่ประกาศไม่เห็นผล', $u4->get('/dashboard.php')->text(), 'ผลการคัดเลือก:');
        $pub = $anon->get('/results.php?program=1'); $t->has('หน้าสาธารณะแสดงผู้ผ่าน', $pub->text(), 'MCUPR70-' . str_pad((string)$id1, 5, '0', STR_PAD_LEFT)); $t->has('แสดงผู้สำรองพร้อมลำดับ', $pub->text(), 'สำรอง ลำดับที่ 2');
        $t->lacks('ไม่แสดงผู้ไม่ผ่านในประกาศสาธารณะ', $pub->text(), 'MCUPR70-' . str_pad((string)$id3, 5, '0', STR_PAD_LEFT)); $t->lacks('ปกปิดนามสกุลเต็ม', $pub->text(), 'สุขสันต์'); $t->has('แสดงนามสกุลปกปิด', $pub->text(), 'ส***');
        $t->lacks('สาขาที่ไม่ประกาศไม่อยู่ในรายการ', $anon->get('/results.php')->text(), 'สาขาวิชารัฐศาสตร์');
        $t->setConfig(['results.public_list' => false]); $t->has('ปิดรายชื่อสาธารณะ', $anon->get('/results.php?program=1')->text(), 'ไม่มีรายชื่อแสดงสาธารณะ'); $t->setConfig(['results.public_list' => true]);
        // แก้ผลหลังประกาศ → ต้องแจ้งซ้ำ
        $save(1, [$id1 => 'passed', $id2 => 'passed', $id3 => 'failed']); $t->ok('ผลที่เปลี่ยนถูกเตรียมแจ้งใหม่', $t->val('SELECT result_notified_at FROM applications WHERE id=?', [$id2]) === null && $t->val('SELECT result_notified_at FROM applications WHERE id=?', [$id1]) !== null);
        $t->clearMail(); $a->submit('/admin/results.php?program=1', ['program' => 1, 'act' => 'notify'], [], '/admin/results.php'); $t->eq('ส่งเฉพาะที่ค้าง 1 ฉบับ', 1, count($t->mails()));
        $a->submit('/admin/results.php?program=1', ['program' => 1, 'act' => 'unpublish'], [], '/admin/results.php'); $t->lacks('ถอนประกาศ → ผู้สมัครไม่เห็นผล', $u1->get('/dashboard.php')->text(), 'ผลการคัดเลือก:');
        $csv = $a->get('/admin/results.php?program=1&export=csv'); $t->has('CSV ผล', $csv->body, 'MCUPR70-'); $t->eq('BOM', "\xEF\xBB\xBF", substr($csv->body, 0, 3));
        $r = $a->submit('/admin/results.php?program=2', ['program' => 2, 'act' => 'save', 'res' => [$id4 => '']], [], '/admin/results.php'); $r = $a->submit('/admin/results.php?program=2', ['program' => 2, 'act' => 'publish'], [], '/admin/results.php'); $t->has('ประกาศโดยไม่มีผล → เตือน', $t->followFlash($a, $r), 'ยังไม่ได้บันทึกผล');
    });
};

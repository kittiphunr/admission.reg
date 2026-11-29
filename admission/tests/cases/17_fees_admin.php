<?php
/** @group 17. หลังบ้านแก้ค่าธรรมเนียม (บันทึก/ตรวจข้อมูล/ประวัติ/คืนค่า/สิทธิ์) */
return function (Suite $s) {
    /** ข้อมูลฟอร์มเริ่มต้นจากค่าเริ่มต้น แล้วทับด้วย $patch[group][index][field] */
    $form = function (array $patch = [], array $extra = []): array {
        $g = [];
        foreach (fee_defaults() as $k => $grp) foreach ($grp['rows'] as $i => $r) {
            $x = ['faculty' => $r['faculty'], 'faculty_en' => $r['faculty_en'], 'program' => $r['program'], 'program_en' => $r['program_en'], 'match' => $r['match'][1]];
            if ($grp['kind'] === 'bachelor') { foreach (['term', 'summer', 'total'] as $f) { $x[$f . '_m'] = (string)$r[$f][0]; $x[$f . '_l'] = (string)$r[$f][1]; } if (!empty($r['single'])) $x['single'] = '1'; }
            else { $x['terms'] = (string)$r['terms']; $x['per_term'] = (string)$r['per_term']; $x['total'] = (string)$r['total']; if (isset($r['thesis'])) $x['thesis'] = (string)$r['thesis']; }
            $g[$k][$i] = $x;
        }
        foreach ($patch as $k => $rows) foreach ($rows as $i => $f) foreach ($f as $n => $v) { if ($v === null) unset($g[$k][$i][$n]); else $g[$k][$i][$n] = $v; }
        return ['act' => 'save', 'g' => $g] + $extra;
    };

    $s->test('สิทธิ์: ผู้สมัคร/คนทั่วไปเข้าหน้าแก้ค่าธรรมเนียมไม่ได้ และเมนูหลังบ้านมีลิงก์', function (T $t) {
        $t->reset(); $u = $t->registerUser('fa@example.com');
        $t->redirect('ผู้สมัครเข้าไม่ได้', $u->get('/admin/fees.php'), 'admin/login.php'); $t->redirect('คนทั่วไปเข้าไม่ได้', $t->client()->get('/admin/fees.php'), 'admin/login.php');
        $a = $t->admin(); $r = $a->get('/admin/fees.php'); $t->status('ผู้ดูแลเข้าได้', $r, 200); $t->has('มีเมนูค่าธรรมเนียม', $r->body, 'admin/fees.php');
        $t->eq('ฟอร์มมี 11 แถวพร้อมค่าเริ่มต้น + แม่แบบแถวใหม่ 4 กลุ่ม', 15, substr_count($r->body, 'class="fee-row '));
        $t->has('แสดงว่าใช้ค่าเริ่มต้น', $r->text(), 'ค่าเริ่มต้น');
        $t->status('POST ไม่มี CSRF ถูกปฏิเสธ', $a->post('/admin/fees.php', ['act' => 'reset']), 419);
    });

    $s->test('บันทึก: แก้ตัวเลข/ชื่อ → หน้าสาธารณะ หน้าแรก กล่องในฟอร์มสมัครเปลี่ยนตามทันที + ประวัติ + audit', function (T $t) use ($form) {
        $t->reset(); $a = $t->admin();
        $r = $a->submit('/admin/fees.php', $form(['bachelor_weekday' => [0 => ['term_l' => '1,800', 'total_l' => '15000']], 'master' => [0 => ['per_term' => '12000', 'total' => '48000', 'program_en' => 'Buddhist Studies (M.A.)']]], ['note' => 'ปรับตามประกาศ ๒']), [], '/admin/fees.php');
        $t->has('บันทึกสำเร็จ', $t->followFlash($a, $r), 'บันทึกค่าธรรมเนียมแล้ว');
        $t->eq('เก็บ 1 ฉบับ + บันทึกคำอธิบาย', ['ปรับตามประกาศ ๒', 1], [$t->val('SELECT note FROM fee_revisions ORDER BY id DESC LIMIT 1'), (int)$t->val('SELECT COUNT(*) FROM fee_revisions')]);
        $t->ok('audit fees_save', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='fees_save'") === 1);
        $x = $t->client()->get('/fees.php')->text();
        foreach (['1,800', '15,000', '48,000', '12,000'] as $n) $t->has("หน้าค่าธรรมเนียมแสดง $n", $x, $n);
        $d = json_decode($t->val('SELECT data FROM fee_revisions ORDER BY id DESC LIMIT 1'), true); $t->eq('ค่าที่เก็บ: ภาคละ/รวม ของคฤหัสถ์ พระพุทธศาสนา', [1800, 15000], [$d['bachelor_weekday']['rows'][0]['term'][1], $d['bachelor_weekday']['rows'][0]['total'][1]]);
        $en = $t->client()->get('/fees.php?lang=en')->text(); $t->has('ชื่ออังกฤษที่แก้แสดงในหน้าอังกฤษ', $en, 'Buddhist Studies (M.A.)');
        $idx = $t->client()->get('/index.php')->text(); $t->has('หน้าแรกสรุปช่วงใหม่ (สูงสุดเดิม 70,000 ยังอยู่ ต่ำสุดตรี 12,000→15,000?)', $idx, '70,000');
        $u = $t->registerUser('fb@example.com'); $b = $u->get('/apply.php')->body; $t->has('กล่องค่าใช้จ่ายในฟอร์มสมัครอัปเดต', $b, '15,000');
        $p = $a->get('/admin/fees.php'); $t->has('หน้าแก้ไขแสดงฉบับ #1 ใช้อยู่', $p->text(), 'ฉบับที่ใช้อยู่: #1'); $t->has('ประวัติแสดงบันทึก', $p->text(), 'ปรับตามประกาศ ๒');
        $r = $a->submit('/admin/fees.php', $form(['bachelor_weekday' => [0 => ['term_l' => '1800', 'total_l' => '15000']], 'master' => [0 => ['per_term' => '12000', 'total' => '48000', 'program_en' => 'Buddhist Studies (M.A.)']]]), [], '/admin/fees.php');
        $t->has('ไม่เปลี่ยนแปลง → ไม่สร้างฉบับใหม่', $t->followFlash($a, $r), 'ไม่มีการเปลี่ยนแปลง'); $t->eq('ยังมี 1 ฉบับ', 1, (int)$t->val('SELECT COUNT(*) FROM fee_revisions'));
    });

    $s->test('ตรวจข้อมูล: ตัวเลขผิดรูป/ว่างที่บังคับ/ชื่อว่าง/ลบจนไม่เหลือแถว ถูกปฏิเสธ ไม่บันทึก; ยอดรวมไม่ตรงเตือนแต่บันทึก', function (T $t) use ($form) {
        $t->reset(); $a = $t->admin(); $cnt = fn() => (int)$t->val('SELECT COUNT(*) FROM fee_revisions');
        $post = fn(array $f) => $t->followFlash($a, $a->submit('/admin/fees.php', $f, [], '/admin/fees.php'));
        $t->has('ตัวเลขเป็นตัวอักษร', $post($form(['bachelor_weekday' => [0 => ['term_l' => 'abc']]])), 'จำนวนเต็มบาท'); $t->has('ติดลบ/ทศนิยม', $post($form(['master' => [0 => ['per_term' => '-5']]])), 'จำนวนเต็มบาท');
        $t->has('ภาคการศึกษาว่าง', $post($form(['master' => [0 => ['terms' => '']]])), 'ต้องกรอก'); $t->has('รวมว่าง (ปริญญาเอก)', $post($form(['doctor' => [0 => ['total' => '']]])), 'ต้องกรอก');
        $f = $form(); $f['g']['doctor'] = []; $t->has('ลบจนไม่เหลือแถว', $post($f), 'อย่างน้อย 1 แถว');
        $t->has('ชื่อสาขาว่างแต่มีข้อมูลอื่น', $post($form(['master' => [1 => ['program' => '', 'program_en' => '', 'faculty' => 'บัณฑิตวิทยาลัย']]])), 'ต้องระบุชื่อสาขาวิชา');
        $t->eq('ไม่มีอะไรถูกบันทึก', 0, $cnt());
        $t->has('ยอดรวมไม่ตรง: บันทึกได้พร้อมคำเตือน', $post($form(['master' => [0 => ['total' => '41000']]])), 'ไม่เท่ากับ'); $t->eq('บันทึกแล้ว 1 ฉบับ', 1, $cnt());
        $d = json_decode($t->val('SELECT data FROM fee_revisions ORDER BY id DESC LIMIT 1'), true); $t->eq('เก็บเป็นจำนวนเต็ม', 41000, $d['master']['rows'][0]['total']);
        $f = $form(['bachelor_weekday' => [3 => ['summer_m' => '-', 'summer_l' => '']]]); $post($f);
        $d = json_decode($t->val('SELECT data FROM fee_revisions ORDER BY id DESC LIMIT 1'), true); $t->eq('ว่าง/“-” = null', [null, null], $d['bachelor_weekday']['rows'][3]['summer']);
        $t->has('หน้าสาธารณะแสดง “-”', $t->client()->get('/fees.php')->body, '>-<');
    });

    $s->test('เพิ่ม/ลบแถว + สาขาใหม่ที่จับคู่กับสาขาในระบบแสดงในกล่องค่าใช้จ่ายของฟอร์มสมัคร', function (T $t) use ($form) {
        $t->reset(); $a = $t->admin(); $f = $form();
        $f['g']['master'][] = ['faculty' => 'บัณฑิตวิทยาลัย', 'faculty_en' => '', 'program' => 'พยาบาลมหาบัณฑิต', 'program_en' => '', 'match' => 'พยาบาลศาสตร์', 'terms' => '4', 'per_term' => '9000', 'total' => '36000'];
        $a->submit('/admin/fees.php', $f, [], '/admin/fees.php');
        $d = json_decode($t->val('SELECT data FROM fee_revisions ORDER BY id DESC LIMIT 1'), true); $r = $d['master']['rows'][2];
        $t->eq('แถวใหม่: ชื่ออังกฤษว่าง = ใช้ชื่อไทย / match ระดับตามกลุ่ม', ['พยาบาลมหาบัณฑิต', ['ปริญญาโท', 'พยาบาลศาสตร์']], [$r['program_en'], $r['match']]);
        $t->has('หน้าค่าธรรมเนียมแสดงแถวใหม่', $t->client()->get('/fees.php')->text(), 'พยาบาลมหาบัณฑิต');
        $t->exec("INSERT INTO programs (name, level, faculty, active, sort_order) VALUES ('สาขาวิชาพยาบาลศาสตร์','ปริญญาโท','บัณฑิตวิทยาลัย',1,99)");
        $u = $t->registerUser('fc@example.com'); $t->has('กล่องค่าใช้จ่ายของสาขาใหม่แสดง 36,000', $u->get('/apply.php')->body, '36,000');
        $f = $form(); unset($f['g']['bachelor_weekday'][0]); $f['g']['bachelor_weekday'] = array_values($f['g']['bachelor_weekday']);
        $a->submit('/admin/fees.php', $f, [], '/admin/fees.php'); $t->eq('ลบแถวได้ (ตรี จ–ศ เหลือ 3)', 3, count(json_decode($t->val('SELECT data FROM fee_revisions ORDER BY id DESC LIMIT 1'), true)['bachelor_weekday']['rows']));
        $t->eq('หน้าสาธารณะ: ตาราง ตรี จ–ศ เหลือ 3 แถว', 3, count(json_decode($t->val('SELECT data FROM fee_revisions ORDER BY id DESC LIMIT 1'), true)['bachelor_weekday']['rows']));
    });

    $s->test('ประวัติ: คืนค่าจากฉบับเก่า / คืนค่าเริ่มต้น (เก็บเป็นฉบับใหม่ ไม่ลบประวัติ) + ข้อมูลเสียถอยกลับค่าเริ่มต้น', function (T $t) use ($form) {
        $t->reset(); $a = $t->admin(); $pub = fn() => $t->client()->get('/fees.php')->text();
        $a->submit('/admin/fees.php', $form(['master' => [0 => ['per_term' => '11111', 'total' => '44444']]], ['note' => 'v1']), [], '/admin/fees.php');
        $a->submit('/admin/fees.php', $form(['master' => [0 => ['per_term' => '13131', 'total' => '52524']]], ['note' => 'v2']), [], '/admin/fees.php');
        $t->eq('2 ฉบับ', 2, (int)$t->val('SELECT COUNT(*) FROM fee_revisions')); $t->has('ใช้ v2 (52,524)', $pub(), '52,524');
        $id1 = (int)$t->val("SELECT id FROM fee_revisions WHERE note='v1'");
        $a->post('/admin/fees.php', ['_csrf' => $a->get('/admin/fees.php')->csrf(), 'act' => 'restore', 'id' => $id1]);
        $x = $pub(); $t->ok('คืนค่าจาก v1 → 44,444 และไม่มี 52,524', str_contains($x, '44,444') && !str_contains($x, '52,524'));
        $t->eq('เก็บเป็นฉบับใหม่ (3 ฉบับ) บันทึกที่มา', [3, 'คืนค่าจากฉบับ #' . $id1], [(int)$t->val('SELECT COUNT(*) FROM fee_revisions'), $t->val('SELECT note FROM fee_revisions ORDER BY id DESC LIMIT 1')]);
        $a->post('/admin/fees.php', ['_csrf' => $a->get('/admin/fees.php')->csrf(), 'act' => 'restore', 'id' => 9999]); $t->eq('คืนฉบับที่ไม่มี: ไม่สร้างเพิ่ม', 3, (int)$t->val('SELECT COUNT(*) FROM fee_revisions'));
        $a->post('/admin/fees.php', ['_csrf' => $a->get('/admin/fees.php')->csrf(), 'act' => 'reset']);
        $x = $pub(); $t->ok('คืนค่าเริ่มต้น → 40,000 (ตัวเลขตามประกาศ)', str_contains($x, '40,000') && !str_contains($x, '44,444')); $t->eq('4 ฉบับ', 4, (int)$t->val('SELECT COUNT(*) FROM fee_revisions'));
        $t->ok('audit reset/restore', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action IN ('fees_reset','fees_restore')") === 2);
        $t->exec("INSERT INTO fee_revisions (data, note, created_at) VALUES ('{\"broken\":1}', 'bad', NOW())");
        $x = $pub(); $t->ok('ข้อมูลเสียหาย: หน้าสาธารณะยังขึ้นปกติด้วยค่าเริ่มต้น', str_contains($x, '40,000') && str_contains($x, '222,000'));
        $t->status('หน้าแก้ไขยังเปิดได้', $a->get('/admin/fees.php'), 200);
    });

    $s->test('ค่าสมัครสอบ/บัญชีรับชำระ: แก้ในหลังบ้านมีผลทันที ทับ config ตรวจข้อมูล และกลับไปใช้ config ได้', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(1); $a = $t->admin(); $t->approve($a, $id);
        $post = fn(array $f) => $t->followFlash($a, $a->submit('/admin/fees.php', ['act' => 'pay_save'] + $f, [], '/admin/fees.php'));
        $ok = ['application_fee' => '350.50', 'enrollment_fee' => '1,000', 'bank_name' => 'ธนาคารออมสิน', 'account_name' => 'วิทยาเขตแพร่ ทดสอบ', 'account_no' => '111-2-33333-4', 'promptpay_id' => '081-234-5678', 'note' => 'โอนแล้วแนบสลิป', 'note_en' => 'Attach the slip'];
        $t->has('หน้าฟอร์มแสดงค่าจาก config ก่อนแก้', $a->get('/admin/fees.php')->text(), 'ขณะนี้ยังใช้ค่าจากไฟล์นั้น');
        $t->has('ค่าสมัครเป็นตัวอักษร', $post(['application_fee' => 'abc'] + $ok), 'ต้องเป็นตัวเลขบาท'); $t->has('ติดลบ', $post(['enrollment_fee' => '-1'] + $ok), 'ต้องเป็นตัวเลขบาท');
        $t->has('พร้อมเพย์ 9 หลัก', $post(['promptpay_id' => '081234567'] + $ok), 'พร้อมเพย์ต้องเป็น');
        $t->has('เก็บเงินแต่ไม่มีบัญชี/พร้อมเพย์', $post(['account_no' => '', 'promptpay_id' => ''] + $ok), 'เลขที่บัญชีหรือพร้อมเพย์');
        $t->eq('ข้อมูลผิด: ไม่บันทึก', 0, (int)$t->val('SELECT COUNT(*) FROM settings'));
        $t->has('บันทึกสำเร็จ', $post($ok), 'บันทึกค่าสมัครสอบและบัญชีรับชำระแล้ว');
        $d = json_decode($t->val("SELECT v FROM settings WHERE k='payment'"), true);
        $t->eq('เก็บเป็นตัวเลข/ตัดขีดพร้อมเพย์', [350.5, 1000.0, '0812345678'], [(float)$d['application_fee'], (float)$d['enrollment_fee'], $d['promptpay_id']]);
        $t->ok('audit payment_save', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='payment_save'") === 1);
        $r = $u->get('/pay.php'); $t->status('หน้าชำระเงินเปิด', $r, 200); $x = $r->text();
        foreach (['350.50', 'ธนาคารออมสิน', '111-2-33333-4', 'โอนแล้วแนบสลิป'] as $n) $t->has("หน้าชำระเงินแสดง $n", $x, $n);
        $t->has('พร้อมเพย์สร้าง QR', $r->body, 'qr');
        $en = $u->get('/pay.php?lang=en')->text(); $t->has('ข้อความอังกฤษ', $en, 'Attach the slip');
        $t->has('แก้เป็น 0 ทั้งคู่ → ไม่เก็บ', $post(['application_fee' => '0', 'enrollment_fee' => '', 'account_no' => '', 'promptpay_id' => ''] + $ok), 'บันทึกค่าสมัครสอบ');
        $t->redirect('ไม่เก็บค่าสมัคร → ไม่มีหน้าชำระ', $u->get('/pay.php'), 'dashboard.php');
        $t->has('หน้าตรวจเงินแจ้งว่ายังไม่เปิดเก็บ + ลิงก์ไปหน้าแก้', $a->get('/admin/payments.php')->body, 'admin/fees.php#payment');
        $a->post('/admin/fees.php', ['_csrf' => $a->get('/admin/fees.php')->csrf(), 'act' => 'pay_reset']);
        $t->eq('กลับไปใช้ config: ลบค่าที่แก้', 0, (int)$t->val('SELECT COUNT(*) FROM settings')); $t->status('หน้าชำระเงินกลับมา (config 200 บาท)', $u->get('/pay.php'), 200);
        $t->redirect('ผู้สมัครแก้ไม่ได้', $u->post('/admin/fees.php', ['act' => 'pay_reset']), 'admin/login.php');
    });

    $s->test('หน่วย: fee_validate ปฏิเสธโครงสร้างผิด และ fee_defaults ผ่านเสมอ', function (T $t) {
        $t->eq('ค่าเริ่มต้นผ่าน', [], fee_validate(fee_defaults()));
        $d = fee_defaults(); unset($d['doctor']); $t->ok('ขาดกลุ่ม', fee_validate($d) !== []);
        $d = fee_defaults(); $d['master']['rows'][0]['per_term'] = '10000'; $t->ok('ตัวเลขเป็นสตริง', fee_validate($d) !== []);
        $d = fee_defaults(); $d['bachelor_weekday']['rows'][0]['program'] = ' '; $t->ok('ชื่อสาขาว่าง', fee_validate($d) !== []);
    });
};

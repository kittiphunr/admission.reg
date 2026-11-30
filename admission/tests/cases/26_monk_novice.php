<?php
/** @group 26. ผู้สมัครพระภิกษุและสามเณร: แยกสถานภาพ ผู้ปกครองของสามเณร ที่พัก/การเดินทาง */
return function (Suite $s) {
    $s->test('ฟอร์มมีช่องใหม่ + สามเณรไม่ต้องกรอกพรรษา แต่ต้องมีผู้ปกครอง · พระต้องมีพรรษา', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('nv1@example.com'); $monk = $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]);
        $b = $u->get('/apply.php')->body; foreach (['monk_stay', 'monk_travel', 'monk_stay_note', 'monk_consent_name', 'monk_consent_phone', 'guardian'] as $n) $t->has("ฟอร์มมีช่อง $n", $b, 'name="' . $n . '"'); $t->has('มีกล่องผู้ปกครองสามเณร', $b, 'id="noviceBox"'); $t->has('พรรษามีเฉพาะพระ', $b, 'data-monk-only');
        $full = ['monk_ordain_date' => '2021-05-01', 'monk_preceptor' => 'พระครูสมาธิ', 'lay_first_name' => 'ก', 'lay_last_name' => 'ข', 'monk_temple_addr' => '9 ต.ในเวียง', 'monk_temple_province' => 'แพร่'];
        $r = $t->submitApp($u, 1, ['prefix' => 'สามเณร', 'monk_vassa' => '', 'monk_consent_name' => '', 'monk_consent_phone' => ''] + $full, $monk);
        $x = $r->text(); $t->has('สามเณร: ต้องมีชื่อผู้ปกครอง', $x, 'กรุณากรอกชื่อผู้ปกครองที่ให้ความยินยอม'); $t->has('สามเณร: ต้องมีเบอร์ผู้ปกครอง', $x, 'กรุณากรอกเบอร์โทรผู้ปกครอง'); $t->ok('สามเณรไม่ถูกบังคับพรรษา', !str_contains($x, 'กรุณากรอกพรรษา'));
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'monk_vassa' => ''] + $full, $monk); $t->has('พระ: ต้องมีพรรษา', $r->text(), 'กรุณากรอกพรรษา'); $t->ok('พระไม่ถูกบังคับผู้ปกครอง', !str_contains($r->text(), 'ชื่อผู้ปกครองที่ให้ความยินยอม'));
        $r = $t->submitApp($u, 1, ['prefix' => 'สามเณร', 'monk_vassa' => '', 'monk_consent_name' => 'นายสมชาย ใจดี', 'monk_consent_phone' => '12'] + $full, $monk); $t->has('เบอร์ผู้ปกครองต้องถูกรูปแบบ', $r->text(), 'ไม่ถูกต้อง');
    });
    $s->test('สามเณรส่งสำเร็จ: เก็บผู้ปกครอง/ที่พัก/หนังสือยินยอม · แสดงในหลังบ้านและใบสมัครพิมพ์ · ล้างเมื่อเปลี่ยนเป็นฆราวาส', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('nv2@example.com'); $monk = $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf'], 'guardian' => ['g.pdf', $t->pdf(), 'application/pdf']]);
        $r = $t->submitApp($u, 2, ['prefix' => 'สามเณร', 'monk_vassa' => '7', 'monk_ordain_date' => '2023-05-01', 'monk_preceptor' => 'พระครูสมาธิ', 'lay_first_name' => 'ก', 'lay_last_name' => 'ข', 'monk_temple_addr' => '9 ต.ในเวียง', 'monk_temple_province' => 'แพร่',
            'monk_consent_name' => 'นายสมชาย ใจดี', 'monk_consent_phone' => '081-234-5678', 'monk_stay' => 'Campus', 'monk_travel' => 'Pickup', 'monk_stay_note' => 'มาถึงบ่ายสอง'], $monk);
        $t->redirect('สามเณรส่งสำเร็จ', $r, 'dashboard.php'); $row = $t->one('SELECT * FROM applications WHERE user_id=(SELECT id FROM users WHERE email=?)', ['nv2@example.com']);
        $t->eq('เก็บข้อมูลผู้ปกครองและที่พัก', ['นายสมชาย ใจดี', '081-234-5678', 'Campus', 'Pickup', 'มาถึงบ่ายสอง'], [$row['monk_consent_name'], $row['monk_consent_phone'], $row['monk_stay'], $row['monk_travel'], $row['monk_stay_note']]);
        $t->ok('สามเณรไม่เก็บพรรษา', $row['monk_vassa'] === null); $t->ok('เก็บหนังสือยินยอม', (bool)preg_match('/^guardian_[0-9a-f]{16}\.pdf$/', (string)$row['doc_guardian']));
        $t->status('เจ้าหน้าที่เปิดหนังสือยินยอม', $a->get('/file.php?a=' . $row['id'] . '&t=guardian'), 200); $t->status('เจ้าของเปิดได้', $u->get('/file.php?a=' . $row['id'] . '&t=guardian'), 200);
        $x = $a->get('/admin/view.php?id=' . $row['id'])->text(); foreach (['นายสมชาย ใจดี', 'หอพักสงฆ์', 'มาถึงบ่ายสอง', 'หนังสือยินยอมจากผู้ปกครอง'] as $m) $t->has("หลังบ้านแสดง $m", $x, $m);
        $p = $u->get('/print.php')->text(); foreach (['ผู้ปกครองที่ให้ความยินยอม', 'นายสมชาย ใจดี', 'ที่พักระหว่างศึกษา', 'การเดินทาง'] as $m) $t->has("ใบสมัครพิมพ์: $m", $p, $m);
        $pe = $u->get('/print.php?lang=en')->text(); foreach (['Consenting guardian', 'Accommodation', 'Travel'] as $m) $t->has("ใบสมัครพิมพ์ EN: $m", $pe, $m);
        // ปฏิเสธตัวเลือกที่ไม่มี และล้างข้อมูลเมื่อเปลี่ยนเป็นฆราวาส
        $t->exec("UPDATE applications SET status='draft', submitted_at=NULL"); $r = $u->submit('/apply.php', ['action' => 'save', 'prefix' => 'สามเณร', 'monk_stay' => 'Hotel']); $t->ok('ที่พักไม่อยู่ในรายการ → ปฏิเสธ', str_contains($r->text(), 'ตัวเลือกไม่ถูกต้อง') || str_contains($r->text(), 'Invalid choice'));
        $u->submit('/apply.php', ['action' => 'save', 'prefix' => 'นาย', 'monk_stay' => 'Campus', 'monk_consent_name' => 'x', 'monk_stay_note' => 'y']);
        $d = $t->one('SELECT * FROM applications WHERE id=?', [$row['id']]); $t->eq('เปลี่ยนเป็นฆราวาส → ล้างที่พัก/ผู้ปกครอง', ['', '', '', ''], [$d['monk_stay'], $d['monk_stay_note'], $d['monk_consent_name'], $d['monk_consent_phone']]);
    });
    $s->test('พระภิกษุ: สมณศักดิ์และตำแหน่งทางปกครอง (ไม่บังคับ) · สามเณร/ฆราวาสไม่เก็บ · แสดงหลังบ้านและใบสมัครพิมพ์', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('rk1@example.com'); $monk = $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]);
        $b = $u->get('/apply.php?lang=th')->body; foreach (['monk_rank', 'monk_duty', 'monk_duty_note'] as $n) $t->has("ฟอร์มมีช่อง $n", $b, 'name="' . $n . '"');
        $full = ['monk_ordain_date' => '2021-05-01', 'monk_preceptor' => 'พระครูสมาธิ', 'lay_first_name' => 'ก', 'lay_last_name' => 'ข', 'monk_temple_addr' => '9 ต.ในเวียง', 'monk_temple_province' => 'แพร่'];
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ'] + $full + ['monk_rank' => '', 'monk_duty' => '', 'monk_duty_note' => ''], $monk); $t->redirect('ไม่กรอกสมณศักดิ์/ตำแหน่งก็ส่งได้ (ไม่บังคับ)', $r, 'dashboard.php');
        $t->exec("UPDATE applications SET status='draft', submitted_at=NULL"); $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'monk_duty' => 'Chancellor'] + $full, $monk); $t->has('ตำแหน่งที่ไม่มีในรายการถูกปฏิเสธ', $r->text(), 'ตัวเลือกไม่ถูกต้อง');
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'monk_rank' => str_repeat('ก', 101)] + $full, $monk); $t->ok('สมณศักดิ์ยาวเกินถูกปฏิเสธ', str_contains($r->text(), 'ยาวเกินไป') || str_contains($r->text(), 'Too long'));
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'monk_rank' => 'พระครูสมุห์', 'monk_duty' => 'Teacher', 'monk_duty_note' => 'สอนบาลีไวยากรณ์'] + $full, $monk); $t->redirect('กรอกครบส่งสำเร็จ', $r, 'dashboard.php');
        $row = $t->one('SELECT * FROM applications'); $t->eq('เก็บสมณศักดิ์/ตำแหน่ง', ['พระครูสมุห์', 'Teacher', 'สอนบาลีไวยากรณ์'], [$row['monk_rank'], $row['monk_duty'], $row['monk_duty_note']]);
        $x = $a->get('/admin/view.php?id=' . $row['id'])->text(); foreach (['สมณศักดิ์', 'พระครูสมุห์', 'ครูสอนปริยัติธรรม', 'สอนบาลีไวยากรณ์'] as $m) $t->has("หลังบ้านแสดง $m", $x, $m);
        $p = $u->get('/print.php?lang=th')->text(); foreach (['สมณศักดิ์', 'พระครูสมุห์', 'ตำแหน่ง/หน้าที่ในวัด'] as $m) $t->has("ใบสมัครพิมพ์: $m", $p, $m);
        $pe = $u->get('/print.php?lang=en')->text(); foreach (['Ecclesiastical rank', 'Post at the temple', 'Teacher of Dhamma'] as $m) $t->has("ใบสมัครพิมพ์ EN: $m", $pe, $m);
        // เปลี่ยนเป็นสามเณร → ล้าง
        $t->exec("UPDATE applications SET status='draft', submitted_at=NULL"); $u->submit('/apply.php', ['action' => 'save', 'ordination' => 'novice', 'monk_rank' => 'x', 'monk_duty' => 'Abbot']);
        $d = $t->one('SELECT * FROM applications'); $t->eq('เปลี่ยนเป็นสามเณร → ล้างสมณศักดิ์/ตำแหน่ง', ['', '', ''], [$d['monk_rank'], $d['monk_duty'], $d['monk_duty_note']]);
    });
};

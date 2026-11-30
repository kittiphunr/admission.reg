<?php
/** @group 28. ขั้นที่ 1: เลือกสถานภาพ (คฤหัสถ์/สามเณร/พระภิกษุ) ก่อนกรอกข้อมูล */
return function (Suite $s) {
    $s->test('ฟอร์มมีการ์ดสถานภาพเป็นขั้นแรก · คำนำหน้าถูกกำหนดตามสถานภาพที่เลือก', function (T $t) {
        $t->reset(); $u = $t->registerUser('od1@example.com'); $b = $u->get('/apply.php?lang=th')->body;
        $t->ok('การ์ดสถานภาพมาก่อนประเภทผู้สมัคร', ($i = strpos($b, 'id="ordination-card"')) !== false && $i < strpos($b, 'name="applicant_type"'));
        foreach (['lay', 'novice', 'monk'] as $v) $t->has("มีตัวเลือก $v", $b, 'name="ordination" value="' . $v . '"');
        $t->has('ช่องคำนำหน้าห่อด้วย data-prefix-wrap (ซ่อนได้)', $b, 'data-prefix-wrap');
        $monk = $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]);
        $full = ['monk_ordain_date' => '2021-05-01', 'monk_preceptor' => 'พระครูสมาธิ', 'lay_first_name' => 'ก', 'lay_last_name' => 'ข', 'monk_temple_addr' => '9 ต.ในเวียง', 'monk_temple_province' => 'แพร่'];
        $r = $t->submitApp($u, 1, ['ordination' => 'monk', 'prefix' => ''] + $full, $monk); $t->redirect('เลือกพระ (ไม่ส่งคำนำหน้า) ส่งสำเร็จ', $r, 'dashboard.php');
        $t->eq('คำนำหน้าถูกกำหนดเป็น พระ', 'พระ', $t->val('SELECT prefix FROM applications'));
        $t->exec("UPDATE applications SET status='draft', submitted_at=NULL"); $r = $t->submitApp($u, 1, ['ordination' => 'novice', 'prefix' => 'นาย', 'monk_vassa' => '', 'monk_consent_name' => 'นายสมชาย ใจดี', 'monk_consent_phone' => '081-234-5678'] + $full, $monk);
        $t->redirect('เลือกสามเณรทับคำนำหน้าเดิม', $r, 'dashboard.php'); $t->eq('คำนำหน้าเป็น สามเณร', 'สามเณร', $t->val('SELECT prefix FROM applications'));
        $t->exec("UPDATE applications SET status='draft', submitted_at=NULL"); $r = $t->submitApp($u, 1, ['ordination' => 'lay', 'prefix' => 'พระ'], $t->docs()); $t->has('คฤหัสถ์แต่เลือกคำนำหน้าพระ → ปฏิเสธ', $r->text(), 'ตัวเลือกไม่ถูกต้อง');
        $r = $t->submitApp($u, 1, ['ordination' => 'lay', 'prefix' => 'นาย'], $t->docs()); $t->redirect('คฤหัสถ์ + นาย ส่งสำเร็จ', $r, 'dashboard.php'); $t->eq('ไม่มีข้อมูลบรรพชิตค้าง', ['นาย', ''], [$t->val('SELECT prefix FROM applications'), $t->val('SELECT monk_name FROM applications')]);
    });
    $s->test('ส่งใบสมัครโดยไม่เลือกสถานภาพและไม่เลือกคำนำหน้า → แจ้งให้เลือก · ใบสมัครเดิมที่มีแต่คำนำหน้ายังใช้ได้ · ต่างชาติใช้ได้เหมือนกัน', function (T $t) {
        $t->reset(); $u = $t->registerUser('od2@example.com');
        $r = $t->submitApp($u, 2, ['prefix' => '']); $t->has('ต้องเลือกสถานภาพ', $r->text(), 'กรุณาเลือกสถานภาพ');
        $u->submit('/apply.php', ['action' => 'save', 'prefix' => 'พระ']); $x = $u->get('/apply.php?lang=th')->body; $t->ok('ใบสมัครเดิม (คำนำหน้าพระ) แสดงสถานภาพ พระภิกษุ ที่เลือกไว้', (bool)preg_match('/name="ordination" value="monk"[^>]*checked/', $x));
        $u->submit('/apply.php', ['action' => 'save', 'prefix' => 'สามเณร']); $x = $u->get('/apply.php?lang=th')->body; $t->ok('คำนำหน้าสามเณร → สถานภาพสามเณร', (bool)preg_match('/name="ordination" value="novice"[^>]*checked/', $x));
        $u2 = $t->registerUser('od3@example.com'); $u2->submit('/apply.php', ['action' => 'save', 'applicant_type' => 'foreign', 'ordination' => 'monk', 'prefix_f' => '']);
        $t->eq('ต่างชาติ: เลือก monk → Venerable', 'Venerable', $t->val('SELECT prefix FROM applications WHERE user_id=(SELECT id FROM users WHERE email=?)', ['od3@example.com']));
        $u2->submit('/apply.php', ['action' => 'save', 'applicant_type' => 'foreign', 'ordination' => 'novice']); $t->eq('ต่างชาติ: novice → Novice', 'Novice', $t->val('SELECT prefix FROM applications WHERE user_id=(SELECT id FROM users WHERE email=?)', ['od3@example.com']));
    });
};

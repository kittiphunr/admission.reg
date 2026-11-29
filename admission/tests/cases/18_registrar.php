<?php
/** @group 18. หน้างานของงานทะเบียน (คิวงานค้าง) */
return function (Suite $s) {
    $s->test('สิทธิ์: ผู้สมัคร/คนทั่วไปเข้าไม่ได้ · ผู้ดูแลเข้าได้ · เมนูมีลิงก์ · คิวว่างแสดงข้อความ', function (T $t) {
        $t->reset(); $u = $t->registerUser('rg0@example.com');
        $t->redirect('ผู้สมัครเข้าไม่ได้', $u->get('/admin/registrar.php'), 'admin/login.php'); $t->redirect('คนทั่วไปเข้าไม่ได้', $t->client()->get('/admin/registrar.php'), 'admin/login.php');
        $a = $t->admin(); $r = $a->get('/admin/registrar.php'); $t->status('ผู้ดูแลเข้าได้', $r, 200);
        $t->has('มีเมนูงานทะเบียน', $r->body, 'admin/registrar.php');
        foreach (['ไม่มีใบสมัครค้างตรวจ', 'ไม่มีสลิปค้างตรวจ', 'ไม่มีรายงานตัวค้างตรวจ'] as $m) $t->has("คิวว่าง: $m", $r->text(), $m);
    });

    $s->test('คิวงานค้าง: นับ/แสดงรายการ/ลิงก์ไปหน้าทำงาน และหายไปเมื่อดำเนินการแล้ว', function (T $t) {
        $t->reset(); $a = $t->admin();
        [$u1, $id1] = $t->makeApplicant(1); [$u2, $id2] = $t->makeApplicant(2);
        $r = $a->get('/admin/registrar.php'); $x = $r->text();
        $t->has('ใบสมัครรอตรวจ 2 ใบ แสดงเลขที่ใบสมัครทั้งคู่', $x, (string)$t->val('SELECT app_no FROM applications WHERE id=?', [$id1]));
        $t->has('มีเลขที่ใบสมัครที่สอง', $x, (string)$t->val('SELECT app_no FROM applications WHERE id=?', [$id2]));
        $t->has('ลิงก์ตรวจใบสมัคร', $r->body, "admin/view.php?id=$id1"); $t->has('ลิงก์การ์ดไปรายการที่รอตรวจ', $r->body, 'admin/index.php?status=pending');
        $t->ok('การ์ดใบสมัครรอตรวจ = 2', (bool)preg_match('~ใบสมัครรอตรวจเอกสาร</div><b[^>]*>2</b>~u', $r->body));
        $t->has('ใบสมัครที่ส่งวันนี้ แสดงจำนวน', $x, 'ใบสมัครที่ส่งวันนี้');
        $t->approve($a, $id1); $x = $a->get('/admin/registrar.php')->body;
        $t->ok('หลังผ่านเอกสาร 1 ใบ เหลือ 1', (bool)preg_match('~ใบสมัครรอตรวจเอกสาร</div><b[^>]*>1</b>~u', $x)); $t->lacks('ลิงก์ใบที่ผ่านแล้วหายไป', $x, "admin/view.php?id=$id1");
        // สลิปรอยืนยัน
        $u1->submit('/pay.php?kind=application', ['kind' => 'application', 'amount' => '200', 'paid_date' => date('Y-m-d', time() - 7200), 'paid_time' => date('H:i', time() - 7200), 'bank' => 'กสิกร'], ['slip' => ['s.png', $t->png(), 'image/png']], '/pay.php');
        $r = $a->get('/admin/registrar.php'); $t->ok('การ์ดสลิปรอยืนยัน = 1', (bool)preg_match('~สลิปรอยืนยัน</div><b[^>]*>1</b>~u', $r->body)); $t->has('แถวสลิป: ค่าสมัครสอบ', $r->text(), 'ค่าสมัครสอบ');
        $t->has('ลิงก์สลิปไปหน้าตรวจเงินพร้อมเลขที่ใบสมัคร', $r->body, 'admin/payments.php?status=pending&amp;q=');
        $pid = (int)$t->val('SELECT id FROM payments ORDER BY id DESC LIMIT 1'); $a->submit('/admin/payments.php', ['id' => $pid, 'act' => 'verify'], [], '/admin/payments.php');
        $r = $a->get('/admin/registrar.php'); $t->ok('ยืนยันแล้ว: สลิปค้างเหลือ 0', (bool)preg_match('~สลิปรอยืนยัน</div><b[^>]*>0</b>~u', $r->body)); $t->has('ยืนยันการชำระวันนี้ = 1', $r->text(), '1 ยืนยันการชำระวันนี้');
        // ต้องแก้ไขเอกสาร
        $t->setStatus($a, $id2, 'revision', 'ขอสำเนาทะเบียนบ้านที่ชัดกว่านี้'); $t->has('รอผู้สมัครแก้ไขเอกสาร = 1', $a->get('/admin/registrar.php')->text(), '1 รอผู้สมัครแก้ไขเอกสาร');
    });

    $s->test('ผู้ผ่านคัดเลือกที่ยังไม่รายงานตัว และรายงานตัวรอตรวจ', function (T $t) {
        $t->reset(); $a = $t->admin(); [$u, $id] = $t->makeApplicant(1); $t->approve($a, $id);
        $t->exec('UPDATE applications SET result="passed" WHERE id=?', [$id]);
        $r = $a->get('/admin/registrar.php'); $t->ok('ผู้ผ่านที่ยังไม่รายงานตัว = 1', (bool)preg_match('~ผู้ผ่านคัดเลือกที่ยังไม่รายงานตัว</div><b[^>]*>1</b>~u', $r->body));
        $t->exec("INSERT INTO reportins (application_id, decision, status, submitted_at, created_at, updated_at) VALUES (?, 'confirm', 'submitted', NOW(), NOW(), NOW())", [$id]);
        $r = $a->get('/admin/registrar.php'); $t->ok('รายงานตัวรอตรวจ = 1', (bool)preg_match('~รายงานตัวรอตรวจ</div><b[^>]*>1</b>~u', $r->body)); $t->has('ลิงก์ตรวจรายงานตัว', $r->body, "admin/reportin_view.php?id=$id");
        $t->ok('ผู้ผ่านที่ยังไม่รายงานตัว = 0 เมื่อรายงานตัวแล้ว', (bool)preg_match('~ผู้ผ่านคัดเลือกที่ยังไม่รายงานตัว</div><b[^>]*>0</b>~u', $r->body));
    });
};

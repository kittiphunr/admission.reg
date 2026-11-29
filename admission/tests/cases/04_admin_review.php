<?php
/** @group 4. หลังบ้าน: ตรวจใบสมัคร เปลี่ยนสถานะ ส่งอีเมล และส่งออก */
return function (Suite $s) {

    $s->test('รายการใบสมัคร: ตัวนับ/ค้นหา/กรอง/แบ่งหน้า (ไม่แสดงฉบับร่าง)', function (T $t) {
        $t->reset(); $a = $t->admin();
        foreach (range(1, 25) as $i) $t->seedApp(['status' => ['pending', 'approved', 'revision', 'rejected'][$i % 4], 'program' => $i % 2 ? 1 : 2, 'first' => "ชื่อ$i", 'last' => "สกุล$i", 'email' => "list$i@example.com", 'nid' => 1000 + $i]);
        $t->seedApp(['status' => 'draft', 'first' => 'ฉบับร่างลับ', 'email' => 'draft@example.com']);
        $r = $a->get('/admin/index.php'); $t->status('เปิดหน้ารายการ', $r, 200);
        $t->has('ส่งแล้วทั้งหมด 25', $r->text(), 'ส่งแล้วทั้งหมด'); $t->lacks('ไม่แสดงฉบับร่าง', $r->text(), 'ฉบับร่างลับ');
        $t->eq('แบ่งหน้า 20 รายการ/หน้า', 20, substr_count($r->body, 'admin/view.php?id='));
        $p2 = $a->get('/admin/index.php?page=2'); $t->eq('หน้า 2 มี 5 รายการ', 5, substr_count($p2->body, 'admin/view.php?id='));
        $t->has('ค้นหาตามชื่อ', $a->get('/admin/index.php?q=' . urlencode('ชื่อ7'))->text(), 'ชื่อ7');
        $r = $a->get('/admin/index.php?q=' . urlencode('MCUPR70-00003')); $t->eq('ค้นหาตามเลขที่ใบสมัคร → 1 รายการ', 1, substr_count($r->body, 'admin/view.php?id='));
        $r = $a->get('/admin/index.php?q=list12@example.com'); $t->eq('ค้นหาตามอีเมล → 1 รายการ', 1, substr_count($r->body, 'admin/view.php?id='));
        $exp = (int)$t->val("SELECT COUNT(*) FROM applications WHERE status='approved'");
        $r = $a->get('/admin/index.php?status=approved'); $t->eq("กรองสถานะ approved → $exp รายการ", $exp, substr_count($r->body, 'admin/view.php?id='));
        $exp = (int)$t->val("SELECT COUNT(*) FROM applications WHERE status<>'draft' AND program_id=2");
        $r = $a->get('/admin/index.php?program=2&page=1'); $t->eq("กรองสาขา 2 → $exp", $exp, substr_count($r->body, 'admin/view.php?id='));
        foreach (["' OR 1=1 --", "%' UNION SELECT password_hash FROM admin_users --", '"; DROP TABLE users; --'] as $inj) {
            $r = $a->get('/admin/index.php?q=' . urlencode($inj)); $t->status('ค้นหาด้วย SQL injection ไม่ทำให้พัง', $r, 200); $t->eq('ไม่ได้ผลลัพธ์ทั้งหมด', 0, substr_count($r->body, 'admin/view.php?id='));
        }
        $t->eq('ตาราง users ยังอยู่', 26, (int)$t->val('SELECT COUNT(*) FROM users'));
        $t->has('พารามิเตอร์ status แปลกปลอมไม่ทำให้พัง', $a->get('/admin/index.php?status=evil&page=-5&program=abc')->text(), 'รายการใบสมัคร');
    });

    $s->test('หน้าตรวจใบสมัคร: รายละเอียด เลขบัตรเต็ม เอกสาร และ audit log', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(1); $a = $t->admin();
        $r = $a->get("/admin/view.php?id=$id"); $t->status('เปิดได้', $r, 200);
        $t->has('เห็นเลขบัตรเต็ม (เจ้าหน้าที่ตรวจเอกสาร)', $r->text(), nid_format($t->nid(1))); $t->has('มีปุ่มพิมพ์ใบสมัคร', $r->text(), 'พิมพ์ใบสมัคร');
        foreach (['สำเนาทะเบียนบ้าน', 'หลักฐานคุณวุฒิการศึกษา', 'ระเบียนแสดงผลการเรียน'] as $d) $t->has("ปุ่มเอกสาร $d", $r->text(), $d);
        $t->lacks('ไม่มีคำเตือนเอกสารขาด', $r->text(), 'เอกสารที่ยังไม่ได้แนบ');
        $t->ok('audit log: เปิดดูใบสมัคร', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='view_app'") >= 1);
        $t->redirect('id ไม่มี → กลับรายการ', $a->get('/admin/view.php?id=99999'), 'admin/index.php');
        $d = $t->seedApp(['status' => 'draft']); $t->redirect('ฉบับร่างเปิดไม่ได้', $a->get("/admin/view.php?id=$d"), 'admin/index.php');
        $t->exec('UPDATE applications SET doc_housereg=NULL, doc_qualification=NULL WHERE id=?', [$id]);
        $r = $a->get("/admin/view.php?id=$id"); $t->has('เตือนเอกสารที่ยังไม่ได้แนบ (ใบสมัครเก่า)', $r->text(), 'เอกสารที่ยังไม่ได้แนบ'); $t->has('ระบุรายการที่ขาด', $r->text(), 'สำเนาทะเบียนบ้าน');
    });

    $s->test('เปลี่ยนสถานะ: เหตุผลบังคับ/ประวัติ/อีเมลถึงผู้สมัคร/ไม่ส่งอีเมลเมื่อไม่ติ๊ก', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(2); $a = $t->admin(); $t->clearMail();
        $r = $t->setStatus($a, $id, 'revision', '', true); $t->has('ส่งกลับแก้ไข ต้องมีข้อความ', $t->followFlash($a, $r), 'กรุณาระบุข้อความถึงผู้สมัคร');
        $r = $t->setStatus($a, $id, 'rejected', '', true); $t->has('ไม่ผ่านต้องมีเหตุผล', $t->followFlash($a, $r), 'กรุณาระบุข้อความถึงผู้สมัคร');
        $t->eq('สถานะยังเป็น pending', 'pending', $t->val('SELECT status FROM applications WHERE id=?', [$id]));
        $r = $a->submit("/admin/view.php?id=$id", ['id' => $id, 'status' => 'pending', 'note' => ''], [], '/admin/view.php', ['follow' => true]); $t->has('สถานะเดิมไม่มีข้อความ → แจ้งไม่เปลี่ยน', $r->flashText(), 'ไม่เปลี่ยนแปลง');
        $r = $a->submit("/admin/view.php?id=$id", ['id' => $id, 'status' => 'bogus', 'note' => 'x'], [], '/admin/view.php', ['follow' => true]); $t->has('สถานะแปลกปลอมถูกปฏิเสธ', $r->flashText(), 'สถานะไม่ถูกต้อง');
        $r = $t->setStatus($a, $id, 'revision', "สำเนาบัตรไม่ชัด\nกรุณาแนบใหม่", true); $t->redirect('ส่งกลับสำเร็จ', $r, 'admin/view.php');
        $t->eq('สถานะ revision', 'revision', $t->val('SELECT status FROM applications WHERE id=?', [$id]));
        $h = $t->one('SELECT * FROM status_history WHERE application_id=? ORDER BY id DESC LIMIT 1', [$id]); $t->eq('ประวัติ: สถานะ/ผู้ดำเนินการ', ['revision', true], [$h['status'], $h['admin_id'] !== null]); $t->has('ประวัติเก็บข้อความ', (string)$h['note'], 'กรุณาแนบใหม่');
        $m = $t->mailsWith('แจ้งผลการตรวจสอบใบสมัคร', 't2@example.com'); $t->eq('ส่งอีเมลแจ้งผู้สมัคร 1 ฉบับ', 1, count($m));
        $t->has('อีเมลระบุสถานะ ต้องแก้ไขเอกสาร', $m[0]['html'], 'ต้องแก้ไขเอกสาร'); $t->has('อีเมลมีข้อความของเจ้าหน้าที่', $m[0]['html'], 'กรุณาแนบใหม่'); $t->has('อีเมลมีเลขที่ใบสมัคร', $m[0]['subject'], 'MCUPR70-00001'); $t->has('ปุ่มแก้ไขใบสมัคร', $m[0]['html'], 'แก้ไขใบสมัคร');
        $t->clearMail(); $t->setStatus($a, $id, 'approved', '', false);
        $t->eq('ไม่ติ๊กส่งอีเมล → ไม่ส่ง', 0, count($t->mails())); $t->eq('แต่เปลี่ยนสถานะแล้ว', 'approved', $t->val('SELECT status FROM applications WHERE id=?', [$id]));
        $t->clearMail(); $t->setStatus($a, $id, 'rejected', 'ไม่เข้าเกณฑ์', true); $m = $t->mailsWith('ไม่ผ่านคุณสมบัติ', 't2@example.com'); $t->eq('อีเมลไม่ผ่านคุณสมบัติ', 1, count($m));
        $t->eq('ประวัติสถานะครบ 4 รายการ (ส่ง+3 ครั้ง)', 4, (int)$t->val('SELECT COUNT(*) FROM status_history WHERE application_id=?', [$id]));
        $t->ok('audit log: set_status', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='set_status'") >= 3);
        $r = $a->post('/admin/view.php', ['_csrf' => 'bad', 'id' => $id, 'status' => 'approved']); $t->status('CSRF ผิด → 419', $r, 419);
    });

    $s->test('ส่งกลับแก้ไข → ผู้สมัครแก้และส่งใหม่ (เอกสารเดิมถูกเก็บไว้)', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(3); $a = $t->admin(); $t->setStatus($a, $id, 'revision', 'กรุณาตรวจเลขที่บ้าน');
        $d = $u->get('/dashboard.php'); $t->has('ผู้สมัครเห็นข้อความจากเจ้าหน้าที่', $d->text(), 'กรุณาตรวจเลขที่บ้าน'); $t->has('มีปุ่มแก้ไขใบสมัคร', $d->text(), 'แก้ไขใบสมัครและส่งอีกครั้ง');
        $p = $u->get('/apply.php'); $t->status('หน้าแก้ไขเปิดได้', $p, 200); $t->has('แสดงข้อความให้แก้ไข', $p->text(), 'เจ้าหน้าที่แจ้งให้แก้ไขเอกสาร');
        $t->has('เอกสารเดิมยังแสดงว่าแนบแล้ว', $p->text(), 'แนบแล้ว');
        $old = $t->val('SELECT doc_idcard FROM applications WHERE id=?', [$id]);
        $r = $u->submit('/apply.php', $t->appForm(3, ['cur_same' => '', 'cur_line' => '99 แก้ไขแล้ว', 'cur_province' => 'แพร่', 'cur_district' => 'เมืองแพร่', 'cur_subdistrict' => 'ในเวียง', 'cur_zip' => '54000']), []);   // ไม่แนบไฟล์ใหม่
        $t->redirect('ส่งใหม่โดยใช้เอกสารเดิมได้', $r, 'dashboard.php');
        $t->eq('กลับเป็น pending', 'pending', $t->val('SELECT status FROM applications WHERE id=?', [$id])); $t->eq('เอกสารเดิมยังอยู่', $old, $t->val('SELECT doc_idcard FROM applications WHERE id=?', [$id]));
        $t->eq('บันทึกประวัติ “ส่งเอกสารที่แก้ไขแล้ว”', 'ผู้สมัครส่งเอกสารที่แก้ไขแล้ว', $t->val("SELECT note FROM status_history WHERE application_id=? AND status='pending' ORDER BY id DESC LIMIT 1", [$id]));
        $t->eq('เลขที่ใบสมัครเดิมไม่เปลี่ยน', 'MCUPR70-00001', $t->val('SELECT app_no FROM applications WHERE id=?', [$id]));
        $t->has('ที่อยู่ถูกแก้ไข', (string)$t->val('SELECT address FROM applications WHERE id=?', [$id]), 'แก้ไขแล้ว');
        $t->setStatus($a, $id, 'revision', 'ต้องแนบสำเนาทะเบียนบ้านใหม่'); $new = ['housereg' => ['h2.pdf', $t->pdf(), 'application/pdf']]; $oldH = $t->val('SELECT doc_housereg FROM applications WHERE id=?', [$id]);
        $u->submit('/apply.php', $t->appForm(3), $new); $nowH = $t->val('SELECT doc_housereg FROM applications WHERE id=?', [$id]);
        $t->ok('แนบไฟล์ใหม่แทนเดิม', $nowH !== $oldH && is_file($t->env->storage("uploads/$id/$nowH")) && !is_file($t->env->storage("uploads/$id/$oldH")));
    });

    $s->test('ส่งออก CSV: BOM/ปกปิดเลขบัตร/กัน CSV injection/ใช้ตัวกรองเดียวกัน', function (T $t) {
        $t->reset(); $a = $t->admin();
        $t->seedApp(['first' => '=HYPERLINK("http://evil","x")', 'last' => 'ทดสอบ', 'status' => 'approved', 'nid' => 77]); $t->seedApp(['first' => '+cmd', 'last' => '@SUM', 'status' => 'pending', 'nid' => 78]); $t->seedApp(['first' => 'ปกติ', 'last' => 'ทั่วไป', 'status' => 'pending', 'nid' => 79]);
        $r = $a->get('/admin/index.php?export=csv'); $t->status('ดาวน์โหลดได้', $r, 200);
        $t->has('Content-Type csv', (string)$r->header('content-type'), 'text/csv'); $t->eq('มี BOM UTF-8', "\xEF\xBB\xBF", substr($r->body, 0, 3));
        $t->has('มีหัวคอลัมน์ภาษาไทย', $r->body, 'เลขที่ใบสมัคร'); $t->has('มีข้อมูลผู้สมัคร', $r->body, 'ปกติ');
        foreach ([77, 78, 79] as $n) $t->lacks("ไม่มีเลขบัตรเต็ม ($n)", $r->body, $t->nid($n)); foreach ([77, 78, 79] as $n) $t->lacks("ไม่มีเลขบัตรเต็มแบบมีขีด ($n)", $r->body, nid_format($t->nid($n)));
        $t->has('ปกปิดเลขบัตร', $r->body, '1-xxxx-xxxxx-');
        $t->has('ชื่อขึ้นต้น = ถูกครอบด้วย \' (กัน formula)', $r->body, "'=HYPERLINK"); $t->has('+ ถูกครอบ', $r->body, "'+cmd"); $t->has('@ ถูกครอบ', $r->body, "'@SUM");
        $r = $a->get('/admin/index.php?export=csv&status=approved'); $t->has('กรองสถานะใน CSV', $r->body, 'HYPERLINK'); $t->lacks('ไม่รวมสถานะอื่น', $r->body, 'ปกติ');
        $t->ok('audit log: export_csv', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='export_csv'") >= 2);
        $t->redirect('ผู้ไม่ล็อกอินส่งออกไม่ได้', $t->client()->get('/admin/index.php?export=csv'), 'admin/login.php');
    });

    $s->test('XSS: ชื่อที่มีสคริปต์ถูก escape ทุกหน้า', function (T $t) {
        $t->reset(); $a = $t->admin(); $evil = '<script>alert("xss")</script>'; $id = $t->seedApp(['first' => $evil, 'last' => '<b>x</b>', 'school' => '"><img src=x onerror=alert(1)>', 'status' => 'approved']);
        $t->putUpload($id, 'photo_x.png');
        foreach (["/admin/index.php", "/admin/view.php?id=$id", "/admin/print.php?id=$id", '/admin/stats.php', '/admin/payments.php?status=all', '/admin/results.php?program=1'] as $p) {
            $r = $a->get($p); $t->lacks("ไม่มี <script> ดิบ: $p", $r->body, '<script>alert("xss")'); $t->lacks("ไม่มี img onerror ดิบ: $p", $r->body, '<img src=x onerror');
        }
        $t->has('แสดงเป็นข้อความที่ escape แล้ว', $a->get("/admin/view.php?id=$id")->body, '&lt;script&gt;alert(&quot;xss&quot;)');
    });
};

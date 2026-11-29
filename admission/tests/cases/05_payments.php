<?php
/** @group 5. การชำระเงิน: QR พร้อมเพย์ สลิป การตรวจ และหลักฐานการรับชำระ */
return function (Suite $s) {

    $s->test('เงื่อนไขเข้าหน้าชำระเงิน: ต้องผ่านเอกสารก่อน / ไม่เก็บเงิน = ไม่มีหน้านี้', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(1); $a = $t->admin();
        $t->redirect('ยังไม่ผ่านเอกสาร → กลับ dashboard', $u->get('/pay.php'), 'dashboard.php');
        $t->approve($a, $id); $t->status('ผ่านเอกสารแล้ว → เข้าได้', $u->get('/pay.php'), 200);
        $t->redirect('ค่าแรกเข้า: ต้องผ่านคัดเลือกก่อน', $u->get('/pay.php?kind=enrollment'), 'dashboard.php');
        $t->setConfig(['payment.application_fee' => 0]);
        $t->redirect('ไม่เก็บค่าสมัคร → ไม่มีหน้าชำระ', $u->get('/pay.php'), 'dashboard.php');
        $d = $u->get('/dashboard.php'); $t->lacks('dashboard ไม่แสดงการ์ดค่าสมัคร', $d->text(), 'ค่าสมัครสอบ'); $t->lacks('ไม่แสดงขั้นตอนชำระเงิน', $d->text(), 'ชำระค่าสมัคร');
        $t->setConfig(['payment.application_fee' => 200]);
        $d = $u->get('/dashboard.php'); $t->has('dashboard แสดงค่าสมัคร 200', $d->text(), 'ค่าสมัครสอบ 200.00 บาท'); $t->has('บอกให้ชำระเพื่อรับรอบสอบ', $d->text(), 'ชำระ');
        $t->redirect('ผู้ไม่ล็อกอิน → login', $t->client()->get('/pay.php'), 'login.php');
    });

    $s->test('หน้าชำระเงิน: บัญชี ยอดเป็นตัวอักษร และ QR พร้อมเพย์ที่ถูกต้อง', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(2); $t->approve($t->admin(), $id);
        $r = $u->get('/pay.php'); $t->has('ธนาคาร', $r->text(), 'ธนาคารทดสอบ'); $t->has('เลขบัญชี', $r->text(), '123-4-56789-0'); $t->has('ยอด', $r->text(), '200.00'); $t->has('ยอดเป็นตัวอักษร', $r->text(), 'สองร้อยบาทถ้วน');
        $t->has('หมายเหตุจากมหาวิทยาลัย', $r->text(), 'ระบุเลขที่ใบสมัคร'); $t->has('โหลดไลบรารี QR', $r->body, 'assets/vendor/qrcode/qrcode.js');
        $t->ok('มี payload QR', preg_match('/addData\(("00020101[^"]+")/', $r->body, $m) === 1);
        $payload = json_decode($m[1]); $t->eq('CRC ของ payload ถูกต้อง', crc16_ccitt(substr($payload, 0, -4)), substr($payload, -4));
        $t->has('payload มียอด 200.00', $payload, '5406200.00'); $t->has('payload มีเบอร์พร้อมเพย์ที่ตั้งไว้', $payload, '0066812345678');
        $t->setConfig(['payment.promptpay_id' => '']); $t->lacks('ไม่ตั้งพร้อมเพย์ → ไม่มี QR', $u->get('/pay.php')->body, 'addData(');
    });

    $s->test('ส่งสลิป: ตรวจข้อมูล/ไฟล์ปลอม/ส่งซ้ำขณะรอตรวจ/ควบคุมการเข้าถึงสลิป', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(3); $o = $t->registerUser('other3@example.com'); $t->approve($t->admin(), $id);
        $good = ['kind' => 'application', 'amount' => '200', 'paid_date' => date('Y-m-d'), 'paid_time' => '10:30', 'bank' => 'กสิกรไทย', 'note' => 'ทดสอบ']; $slip = ['slip' => ['s.png', $t->png(), 'image/png']];
        $r = $u->submit('/pay.php', ['kind' => 'application', 'amount' => '100', 'paid_date' => '2999-01-01', 'paid_time' => '10:00', 'bank' => ''], [], '/pay.php');
        foreach (['จำนวนเงินต้องไม่น้อยกว่า 200.00', 'วันและเวลาที่โอนไม่ถูกต้อง', 'กรุณาระบุธนาคาร', 'กรุณาแนบหลักฐานการโอนเงิน'] as $m) $t->has("แจ้ง: $m", $r->text(), $m);
        $r = $u->submit('/pay.php', ['paid_date' => date('Y-m-d', strtotime('-90 days'))] + $good, $slip, '/pay.php'); $t->has('โอนย้อนหลังเกิน 60 วัน', $r->text(), 'ย้อนหลังเกิน 60 วัน');
        $r = $u->submit('/pay.php', $good, ['slip' => ['evil.png', '<?php echo 1; ?>', 'image/png']], '/pay.php'); $t->has('สลิปปลอมถูกปฏิเสธ', $r->text(), 'ชนิดไฟล์ไม่ถูกต้อง');
        $t->eq('ยังไม่มีรายการชำระ', 0, (int)$t->val('SELECT COUNT(*) FROM payments')); $t->eq('ไม่มีไฟล์สลิปค้าง', 0, count(glob($t->env->storage("uploads/$id") . '/slip_*') ?: []));
        $r = $u->submit('/pay.php', $good, $slip, '/pay.php'); $t->redirect('ส่งสำเร็จ', $r, 'pay.php'); $t->eq('สถานะ pending', 'pending', $t->val('SELECT status FROM payments'));
        $t->has('หน้าแสดงรอตรวจสอบ', $u->get('/pay.php')->text(), 'อยู่ระหว่างตรวจสอบหลักฐาน'); $t->lacks('ซ่อนฟอร์มส่งซ้ำ', $u->get('/pay.php')->body, 'name="slip"');
        $u->submit('/pay.php', $good, $slip, '/pay.php'); $t->eq('ส่งซ้ำขณะรอตรวจไม่เพิ่มรายการ', 1, (int)$t->val('SELECT COUNT(*) FROM payments'));
        $pid = (int)$t->val('SELECT id FROM payments');
        $t->status('เจ้าของดูสลิป', $u->get("/file.php?a=$id&t=slip&p=$pid"), 200); $t->status('คนอื่นดูสลิปไม่ได้', $o->get("/file.php?a=$id&t=slip&p=$pid"), 404);
        $t->status('ผู้ไม่ล็อกอินดูไม่ได้', $t->client()->get("/file.php?a=$id&t=slip&p=$pid"), 404); $t->status('ผู้ดูแลดูได้', $t->admin()->get("/file.php?a=$id&t=slip&p=$pid"), 200);
        $t->status('p ผิดใบสมัคร → 404', $u->get("/file.php?a=$id&t=slip&p=9999"), 404);
    });

    $s->test('เจ้าหน้าที่ตรวจสลิป: ปฏิเสธ(ต้องมีเหตุผล)→ส่งใหม่→ยืนยัน→เลขหลักฐาน→อีเมล', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(4); $a = $t->admin(); $t->approve($a, $id); $t->clearMail();
        $pay = fn($amt = '200') => $u->submit('/pay.php', ['kind' => 'application', 'amount' => $amt, 'paid_date' => date('Y-m-d'), 'paid_time' => '09:00', 'bank' => 'SCB'], ['slip' => ['s.png', $t->png(), 'image/png']], '/pay.php');
        $pay('250'); $q = $a->get('/admin/payments.php'); $t->has('คิวแสดงรายการรอตรวจ', $q->text(), 'MCUPR70-00001'); $t->has('เตือนยอดไม่ตรง (ต้องชำระ 200.00)', $q->text(), 'ต้องชำระ 200.00');
        $r = $a->submit('/admin/payments.php', ['id' => 1, 'act' => 'reject', 'reason' => ''], [], '/admin/payments.php'); $t->has('ปฏิเสธต้องมีเหตุผล', $t->followFlash($a, $r), 'กรุณาระบุเหตุผลที่ปฏิเสธ');
        $a->submit('/admin/payments.php', ['id' => 1, 'act' => 'reject', 'reason' => 'สลิปไม่ชัด'], [], '/admin/payments.php');
        $t->eq('สถานะ rejected', 'rejected', $t->val('SELECT status FROM payments WHERE id=1')); $m = $t->mailsWith('หลักฐานการชำระเงินไม่ถูกต้อง', 't4@example.com'); $t->eq('อีเมลแจ้งปฏิเสธ', 1, count($m)); $t->has('มีเหตุผลในอีเมล', $m[0]['html'], 'สลิปไม่ชัด');
        $d = $u->get('/dashboard.php'); $t->has('ผู้สมัครเห็นเหตุผล', $d->text(), 'สลิปไม่ชัด'); $t->has('ส่งใหม่ได้', $u->get('/pay.php')->body, 'name="slip"');
        $pay(); $t->eq('รายการที่สอง pending', 'pending', $t->val('SELECT status FROM payments WHERE id=2'));
        $a->submit('/admin/payments.php', ['id' => 2, 'act' => 'verify'], [], '/admin/payments.php');
        $t->eq('verified + เลขหลักฐาน', ['verified', 'RC70-00002'], [$t->val('SELECT status FROM payments WHERE id=2'), $t->val('SELECT receipt_no FROM payments WHERE id=2')]);
        $m = $t->mailsWith('ยืนยันการชำระเงิน', 't4@example.com'); $t->eq('อีเมลยืนยัน', 1, count($m)); $t->has('มีเลขหลักฐานและยอด', $m[0]['text'], 'RC70-00002'); $t->has('ยอด 200.00', $m[0]['html'], '200.00');
        $r = $a->submit('/admin/payments.php', ['id' => 2, 'act' => 'verify'], [], '/admin/payments.php'); $t->has('ยืนยันซ้ำถูกกัน', $t->followFlash($a, $r), 'ยืนยันไปแล้ว');
        $r = $a->submit('/admin/payments.php', ['id' => 2, 'act' => 'reject', 'reason' => 'x'], [], '/admin/payments.php'); $t->has('ปฏิเสธหลังยืนยันไม่ได้', $t->followFlash($a, $r), 'ยืนยันไปแล้ว');
        $t->eq('ยังเป็น verified', 'verified', $t->val('SELECT status FROM payments WHERE id=2'));
        $d = $u->get('/dashboard.php'); $t->has('dashboard: ชำระเรียบร้อย', $d->text(), 'ชำระเรียบร้อยแล้ว'); $t->has('ลิงก์หลักฐาน', $d->body, 'print_receipt.php?id=2');
        $t->ok('audit log', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action IN ('pay_verify','pay_reject')") === 2);
        $r = $a->post('/admin/payments.php', ['_csrf' => 'bad', 'id' => 2, 'act' => 'verify']); $t->status('CSRF ผิด → 419', $r, 419);
    });

    $s->test('หลักฐานการรับชำระเงิน (พิมพ์): เจ้าของ/ผู้ดูแลเท่านั้น และแสดงยอดเป็นตัวอักษร', function (T $t) {
        $t->reset(); [$u, $id] = $t->makeApplicant(5); $a = $t->admin(); $o = $t->registerUser('o5@example.com'); $t->approve($a, $id); $pid = $t->payAndVerify($u, $a, $id);
        $r = $u->get("/print_receipt.php?id=$pid"); $t->status('เจ้าของพิมพ์ได้', $r, 200); $t->has('หัวเอกสาร', $r->text(), 'หลักฐานการรับชำระเงิน'); $t->has('เลขที่', $r->text(), 'RC70-00001'); $t->has('ยอดตัวอักษร', $r->text(), 'สองร้อยบาทถ้วน'); $t->has('ชื่อผู้ชำระ', $r->text(), 'สมหญิง');
        $t->has('มีปุ่ม PDF/PNG/พิมพ์', $r->body, 'id="bPdf"'); $t->has('ไม่ใช่ใบกำกับภาษี', $r->text(), 'ไม่ใช่ใบกำกับภาษี');
        $t->status('ผู้ดูแลพิมพ์ได้', $a->get("/print_receipt.php?id=$pid"), 200); $t->status('ผู้สมัครคนอื่นพิมพ์ไม่ได้', $o->get("/print_receipt.php?id=$pid"), 404);
        $t->redirect('ผู้ไม่ล็อกอิน → login', $t->client()->get("/print_receipt.php?id=$pid"), 'login.php'); $t->status('id ไม่มี', $u->get('/print_receipt.php?id=999'), 404);
        $u->submit('/pay.php', ['kind' => 'application', 'amount' => '200', 'paid_date' => date('Y-m-d'), 'paid_time' => '09:00', 'bank' => 'ธนาคารทดสอบ'], ['slip' => ['s.png', $t->png(), 'image/png']], '/pay.php');
        $pend = (int)$t->val('SELECT id FROM payments WHERE status="pending" LIMIT 1'); $t->eq('ยังไม่มีรายการ pending (มี verified แล้วจึงส่งซ้ำไม่ได้)', 0, $pend);
    });

    $s->test('การเงินในหลังบ้าน: ตัวกรอง/สรุปยอด/ส่งออก CSV', function (T $t) {
        $t->reset(); $a = $t->admin(); $ids = [];
        foreach ([1, 2, 3] as $i) { [$u, $id] = $t->makeApplicant($i); $t->approve($a, $id); $ids[] = [$u, $id]; }
        $t->payAndVerify($ids[0][0], $a, $ids[0][1]); $t->payAndVerify($ids[1][0], $a, $ids[1][1]);
        $ids[2][0]->submit('/pay.php', ['kind' => 'application', 'amount' => '200', 'paid_date' => date('Y-m-d'), 'paid_time' => '09:00', 'bank' => 'ธนาคารทดสอบ'], ['slip' => ['s.png', $t->png(), 'image/png']], '/pay.php');
        $r = $a->get('/admin/payments.php?status=verified'); $t->eq('กรอง verified = 2', 2, substr_count($r->body, 'print_receipt.php?id=')); $t->has('สรุปยอดรับแล้ว 400.00', $r->text(), '400.00');
        $r = $a->get('/admin/payments.php?status=pending'); $t->has('pending มี MCUPR70-00003', $r->text(), 'MCUPR70-00003'); $t->lacks('ไม่ปนรายการอื่น', $r->text(), 'MCUPR70-00001');
        $r = $a->get('/admin/payments.php?status=verified&export=csv'); $t->has('CSV มีเลขหลักฐาน', $r->body, 'RC70-00001'); $t->eq('BOM', "\xEF\xBB\xBF", substr($r->body, 0, 3)); $t->has('หัวภาษาไทย', $r->body, 'เลขที่หลักฐาน');
        $t->has('ค้นหาตามเลขที่ใบสมัคร', $a->get('/admin/payments.php?status=all&q=MCUPR70-00002')->text(), 'MCUPR70-00002');
        $t->has('ปิดเก็บเงิน → แจ้งในหลังบ้าน', (function () use ($t, $a) { $t->setConfig(['payment.application_fee' => 0, 'payment.enrollment_fee' => 0]); return $a->get('/admin/payments.php')->text(); })(), 'ยังไม่ได้เปิดเก็บค่าใช้จ่าย');
    });
};

<?php
/** @group 23. จัดการเจ้าหน้าที่หลังบ้าน (เพิ่ม/ตั้งรหัสผ่านใหม่/ปลดล็อก/ลบ) */
return function (Suite $s) {
    $post = fn(Http $a, array $d) => $a->submit('/admin/staff.php', $d, [], '/admin/staff.php');

    $s->test('สิทธิ์: ผู้สมัคร/คนทั่วไปเข้าไม่ได้ · ผู้ดูแลเข้าได้ · ชื่อมุมบนลิงก์มาหน้านี้', function (T $t) use ($post) {
        $t->reset(); $u = $t->registerUser('stf0@example.com');
        $t->redirect('ผู้สมัครเข้าไม่ได้', $u->get('/admin/staff.php'), 'admin/login.php'); $t->redirect('คนทั่วไปเพิ่มไม่ได้', $t->client()->post('/admin/staff.php', ['act' => 'add', 'username' => 'evil', 'name' => 'x', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']), 'admin/login.php');
        $a = $t->admin(); $r = $a->get('/admin/staff.php'); $t->status('ผู้ดูแลเข้าได้', $r, 200); $t->has('มีรายชื่อ staff', $r->text(), 'staff'); $t->has('มีฟอร์มเพิ่ม', $r->text(), 'เพิ่มเจ้าหน้าที่'); $t->has('ชื่อมุมบนลิงก์ไปหน้านี้', $r->body, 'admin/staff.php');
        $t->status('POST ไม่มี CSRF ถูกปฏิเสธ', $a->post('/admin/staff.php', ['act' => 'add', 'username' => 'nocsrf', 'name' => 'x', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']), 419); $t->eq('ไม่ถูกเพิ่ม', 0, (int)$t->val("SELECT COUNT(*) FROM admin_users WHERE username='nocsrf'"));
    });

    $s->test('เพิ่มเจ้าหน้าที่: ตรวจข้อมูล · สำเร็จแล้วล็อกอินได้ · รหัสผ่านถูกแฮช · audit ไม่มีรหัสผ่าน', function (T $t) use ($post) {
        $t->reset(); $a = $t->admin(); $ok = ['act' => 'add', 'username' => 'teacher.a', 'name' => 'เจ้าหน้าที่ ทดสอบ', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX'];
        $n = fn() => (int)$t->val('SELECT COUNT(*) FROM admin_users');
        $t->has('ชื่อผู้ใช้สั้นไป', $t->followFlash($a, $post($a, ['username' => 'ab'] + $ok)), 'ชื่อผู้ใช้ต้องยาว'); $t->has('ชื่อผู้ใช้มีอักขระแปลก', $t->followFlash($a, $post($a, ['username' => 'a b;drop'] + $ok)), 'ชื่อผู้ใช้ต้องยาว');
        $t->has('ไม่มีชื่อที่แสดง', $t->followFlash($a, $post($a, ['name' => ''] + $ok)), 'ชื่อที่แสดง'); $t->has('รหัสผ่านไม่ตรงกัน', $t->followFlash($a, $post($a, ['password2' => 'Different1'] + $ok)), 'ไม่ตรงกัน');
        $t->has('รหัสผ่านสั้น', $t->followFlash($a, $post($a, ['password' => 'ab1', 'password2' => 'ab1'] + $ok)), 'อย่างน้อย 8'); $t->has('รหัสผ่านไม่มีตัวเลข', $t->followFlash($a, $post($a, ['password' => 'abcdefghij', 'password2' => 'abcdefghij'] + $ok)), 'ตัวเลข');
        $t->has('ชื่อผู้ใช้ซ้ำกับที่มีอยู่', $t->followFlash($a, $post($a, ['username' => 'staff'] + $ok)), 'มีอยู่แล้ว'); $t->eq('ข้อมูลผิดไม่เพิ่มใคร (เหลือ staff คนเดียว)', 1, $n());
        $t->has('เพิ่มสำเร็จ', $t->followFlash($a, $post($a, $ok)), 'เพิ่มเจ้าหน้าที่ teacher.a แล้ว'); $t->eq('มี 2 คน', 2, $n());
        $h = (string)$t->val("SELECT password_hash FROM admin_users WHERE username='teacher.a'"); $t->ok('รหัสผ่านถูกแฮช (ไม่ใช่ข้อความจริง)', password_verify('Passw0rdX', $h) && !str_contains($h, 'Passw0rdX'));
        $b = $t->admin('teacher.a', 'Passw0rdX'); $t->status('เจ้าหน้าที่ใหม่ล็อกอินและเข้าหลังบ้านได้', $b->get('/admin/index.php'), 200); $t->status('เห็นหน้าเจ้าหน้าที่ได้ด้วย (สิทธิ์เท่ากัน)', $b->get('/admin/staff.php'), 200);
        $log = json_encode($t->q("SELECT action, detail FROM audit_log WHERE action LIKE 'admin_%'"), JSON_UNESCAPED_UNICODE); $t->has('audit บันทึกการเพิ่ม', $log, 'admin_create'); $t->has('audit มีชื่อผู้ใช้', $log, 'teacher.a'); $t->lacks('audit ไม่มีรหัสผ่าน', $log, 'Passw0rdX');
    });

    $s->test('ตั้งรหัสผ่านใหม่ · ปลดล็อก · ลบ (ห้ามลบตัวเอง/คนสุดท้าย) · บัญชีที่ถูกลบใช้ต่อไม่ได้ทันที', function (T $t) use ($post) {
        $t->reset(); $a = $t->admin(); $post($a, ['act' => 'add', 'username' => 'second', 'name' => 'คนที่สอง', 'password' => 'Passw0rdX', 'password2' => 'Passw0rdX']);
        $sid = (int)$t->val("SELECT id FROM admin_users WHERE username='second'"); $mid = (int)$t->val("SELECT id FROM admin_users WHERE username='staff'");
        $b = $t->admin('second', 'Passw0rdX');
        $t->has('รหัสผ่านใหม่สั้นเกิน → ปฏิเสธ', $t->followFlash($a, $post($a, ['act' => 'reset', 'id' => $sid, 'password' => 'short1'])), 'อย่างน้อย 8');
        $t->has('ตั้งรหัสผ่านใหม่สำเร็จ', $t->followFlash($a, $post($a, ['act' => 'reset', 'id' => $sid, 'password' => 'NewPassw0rd9'])), 'ตั้งรหัสผ่านใหม่ให้ second แล้ว');
        $thrown = false; try { $t->admin('second', 'Passw0rdX'); } catch (RuntimeException $e) { $thrown = true; } $t->ok('รหัสผ่านเก่าล็อกอินไม่ได้', $thrown); $t->status('รหัสผ่านใหม่ล็อกอินได้', $t->admin('second', 'NewPassw0rd9')->get('/admin/index.php'), 200);
        $t->exec("UPDATE admin_users SET failed_logins=5, locked_until=DATE_ADD(NOW(), INTERVAL 20 MINUTE) WHERE id=?", [$sid]); $page = $a->get('/admin/staff.php'); $t->has('แสดงป้ายถูกล็อก', $page->text(), 'ถูกล็อกถึง'); $t->has('มีปุ่มปลดล็อก', $page->text(), 'ปลดล็อก');
        $t->has('ปลดล็อกสำเร็จ', $t->followFlash($a, $post($a, ['act' => 'unlock', 'id' => $sid])), 'ปลดล็อกบัญชี second แล้ว'); $t->eq('ไม่ถูกล็อกแล้ว', [0, null], [(int)$t->val('SELECT failed_logins FROM admin_users WHERE id=?', [$sid]), $t->val('SELECT locked_until FROM admin_users WHERE id=?', [$sid])]);
        $t->has('ลบตัวเองไม่ได้', $t->followFlash($a, $post($a, ['act' => 'delete', 'id' => $mid])), 'ลบบัญชีของตัวเองไม่ได้'); $t->eq('ยังมี 2 คน', 2, (int)$t->val('SELECT COUNT(*) FROM admin_users'));
        $b2 = $t->admin('second', 'NewPassw0rd9'); $t->status('ก่อนลบ: second เข้าหลังบ้านได้', $b2->get('/admin/index.php'), 200);
        $t->has('ลบ second สำเร็จ', $t->followFlash($a, $post($a, ['act' => 'delete', 'id' => $sid])), 'ลบเจ้าหน้าที่ second แล้ว'); $t->eq('เหลือ 1 คน', 1, (int)$t->val('SELECT COUNT(*) FROM admin_users'));
        $t->redirect('session ที่ล็อกอินค้างของคนที่ถูกลบใช้ต่อไม่ได้ทันที', $b2->get('/admin/index.php'), 'admin/login.php');
        $t->has('คนสุดท้าย: ถ้าลบตัวเองก็ไม่ได้', $t->followFlash($a, $post($a, ['act' => 'delete', 'id' => $mid])), 'ลบบัญชีของตัวเองไม่ได้'); $t->has('id ที่ไม่มี → แจ้ง', $t->followFlash($a, $post($a, ['act' => 'reset', 'id' => 99999, 'password' => 'Passw0rdX9'])), 'ไม่พบเจ้าหน้าที่');
        $log = json_encode($t->q("SELECT action FROM audit_log WHERE action LIKE 'admin_%'")); foreach (['admin_create', 'admin_reset', 'admin_unlock', 'admin_delete'] as $x) $t->has("audit $x", $log, $x);
    });
};

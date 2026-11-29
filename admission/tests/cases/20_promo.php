<?php
/** @group 20. ภาพโปรโมตหน้าแรก: ย่อ/แปลงเป็น WebP, อัปโหลดหลังบ้าน, เสิร์ฟสาธารณะ */
return function (Suite $s) {
    /** สร้างภาพทดสอบ (PNG/JPEG/WebP) ขนาด $w×$h เป็นข้อมูลไบนารี */
    $mk = function (int $w, int $h, string $fmt = 'png', bool $alpha = false): string {
        $im = imagecreatetruecolor($w, $h);
        if ($alpha) { imagealphablending($im, false); imagesavealpha($im, true); imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 100)); }
        else imagefill($im, 0, 0, imagecolorallocate($im, 176, 0, 106));
        imagefilledellipse($im, (int)($w / 2), (int)($h / 2), (int)($w / 2), (int)($h / 2), imagecolorallocate($im, 255, 255, 255));
        ob_start(); match ($fmt) { 'jpg' => imagejpeg($im, null, 90), 'webp' => imagewebp($im, null, 90), default => imagepng($im) }; return (string)ob_get_clean();
    };
    $tmp = function (string $bytes): string { $f = tempnam(sys_get_temp_dir(), 'pm'); file_put_contents($f, $bytes); return $f; };

    $s->test('promo_process: ย่อภาพใหญ่เป็นกว้าง ๑๖๐๐ แปลงเป็น WebP ไม่ขยายภาพเล็ก ปฏิเสธไฟล์ผิด', function (T $t) use ($mk, $tmp) {
        $sup = promo_support(); $t->ok('เซิร์ฟเวอร์ทดสอบมี GD + WebP', $sup['gd'] && $sup['webp']);
        $f = $tmp($mk(3200, 1200)); $r = promo_process($f, $err);
        $t->ok('ผ่าน', $r !== null, (string)$err); $t->eq('ย่อเป็น 1600×600', [1600, 600, 3200, 1200], [$r['w'], $r['h'], $r['ow'], $r['oh']]);
        $t->eq('ผลลัพธ์เป็น WebP', ['image/webp', 'webp'], [$r['mime'], $r['ext']]); $t->ok('ไบต์เป็น RIFF/WEBP จริง', substr($r['data'], 0, 4) === 'RIFF' && substr($r['data'], 8, 4) === 'WEBP');
        $gi = getimagesizefromstring($r['data']); $t->eq('ถอดรหัสผลลัพธ์ได้ 1600×600', [1600, 600], [$gi[0], $gi[1]]); $t->ok('เล็กกว่าต้นฉบับ PNG', strlen($r['data']) < $r['obytes']);
        $r = promo_process($tmp($mk(800, 300, 'jpg')), $err); $t->eq('ภาพเล็กไม่ถูกขยาย', [800, 300], [$r['w'], $r['h']]);
        $r = promo_process($tmp($mk(500, 500, 'webp')), $err); $t->eq('รับ WebP เข้า', [500, 500, 'image/webp'], [$r['w'], $r['h'], $r['mime']]);
        $r = promo_process($tmp($mk(1000, 400, 'png', true)), $err); $gi = imagecreatefromstring($r['data']); $t->ok('PNG โปร่งใสยังโปร่งใสหลังแปลง', (imagecolorat($gi, 2, 2) >> 24) > 0);
        $r = promo_process($tmp("ไม่ใช่รูปภาพ <?php echo 1;"), $err); $t->ok('ไฟล์ข้อความถูกปฏิเสธ', $r === null && str_contains($err, 'ชนิดไฟล์'));
        $r = promo_process($tmp("GIF89a" . str_repeat("\0", 20)), $err); $t->ok('GIF/ไฟล์ไม่รองรับถูกปฏิเสธ', $r === null);
        $r = promo_process($tmp($mk(400, 400)), $err, 1000); $t->ok('พิกเซลเกินกำหนดถูกปฏิเสธ', $r === null && str_contains($err, 'พิกเซล'));
        $r = promo_process($tmp(substr($mk(600, 600), 0, 200)), $err); $t->ok('ไฟล์ภาพเสียหายถูกปฏิเสธ', $r === null);
        $t->eq('ลิงก์: https ผ่าน', 'https://example.com/a?b=1', promo_clean_link(' https://example.com/a?b=1 ')); $t->eq('ลิงก์: พาธในเว็บผ่าน', '/admission/register.php', promo_clean_link('/admission/register.php'));
        $t->eq('ลิงก์ว่าง', '', promo_clean_link('')); foreach (['javascript:alert(1)', '//evil.com', 'data:text/html,x', 'ftp://x.com', 'https://a b.com'] as $bad) $t->eq("ลิงก์ไม่ผ่าน: $bad", null, promo_clean_link($bad));
    });

    $s->test('สิทธิ์: ผู้สมัคร/คนทั่วไปเข้าหน้าตั้งภาพไม่ได้ และ promo.php ไม่มีภาพ = 404', function (T $t) {
        $t->reset(); $u = $t->registerUser('pm0@example.com');
        $t->redirect('ผู้สมัครเข้าไม่ได้', $u->get('/admin/promo.php'), 'admin/login.php'); $t->redirect('คนทั่วไปอัปโหลดไม่ได้', $t->client()->post('/admin/promo.php', ['act' => 'delete']), 'admin/login.php');
        $t->status('ยังไม่มีภาพ = 404', $t->client()->get('/promo.php'), 404); $t->status('ผู้ดูแลเปิดหน้าตั้งค่าได้', $t->admin()->get('/admin/promo.php'), 200);
        $t->lacks('หน้าแรกไม่มีโปสเตอร์', $t->client()->get('/index.php')->body, 'id="promo"');
    });

    $s->test('อัปโหลดจริง: ย่อ+WebP, เสิร์ฟสาธารณะ, แสดงหน้าแรก (ไทย/อังกฤษ), ลิงก์, ซ่อน, เปลี่ยนภาพ, ลบ', function (T $t) use ($mk) {
        $t->reset(); $a = $t->admin(); $c = $t->client(); $up = fn(array $d, ?string $bytes = null, string $name = 'poster.png', string $mime = 'image/png') => $a->submit('/admin/promo.php', ['act' => 'save'] + $d, $bytes === null ? [] : ['image' => [$name, $bytes, $mime]], '/admin/promo.php');
        $alt = 'โปสเตอร์รับสมัคร ปีการศึกษา ๒๕๗๐';
        $t->has('ไม่มี alt → ปฏิเสธ', $t->followFlash($a, $up(['alt' => '', 'enabled' => '1'], $mk(2400, 900))), 'คำอธิบายภาพ'); $t->eq('ยังไม่มีการตั้งค่า', 0, (int)$t->val('SELECT COUNT(*) FROM settings WHERE k="promo"'));
        $t->has('ไม่เลือกไฟล์ครั้งแรก → ปฏิเสธ', $t->followFlash($a, $up(['alt' => $alt])), 'เลือกไฟล์ภาพ');
        $t->has('ไฟล์ไม่ใช่ภาพ → ปฏิเสธ', $t->followFlash($a, $up(['alt' => $alt], "<?php echo 'x';", 'evil.png')), 'ชนิดไฟล์');
        $t->has('ลิงก์อันตราย → ปฏิเสธ', $t->followFlash($a, $up(['alt' => $alt, 'link' => 'javascript:alert(1)'], $mk(2400, 900))), 'ลิงก์ต้องขึ้นต้น'); $t->eq('ข้อมูลผิดไม่บันทึกอะไร', 0, (int)$t->val('SELECT COUNT(*) FROM settings WHERE k="promo"'));
        $f = $t->followFlash($a, $up(['alt' => $alt, 'alt_en' => 'Admission poster 2027', 'link' => 'https://phrae.mcu.ac.th', 'enabled' => '1'], $mk(2400, 900)));
        $t->has('บันทึกสำเร็จและแจ้งขนาดที่ย่อ', $f, '1600×600'); $t->has('แจ้งชนิด WEBP', $f, 'WEBP');
        $d = json_decode($t->val('SELECT v FROM settings WHERE k="promo"'), true); $t->eq('เก็บค่า', ['image/webp', 1600, 600, true, 'https://phrae.mcu.ac.th'], [$d['mime'], $d['w'], $d['h'], $d['enabled'], $d['link']]);
        $file = storage_dir('promo') . '/' . $d['file']; $t->ok('ไฟล์ .webp อยู่ใน storage/promo', is_file($file) && str_ends_with($d['file'], '.webp'));
        $r = $c->get('/promo.php'); $t->status('promo.php เสิร์ฟได้โดยไม่ต้องล็อกอิน', $r, 200); $t->eq('Content-Type', 'image/webp', $r->header('content-type')); $t->has('แคชได้ยาว', (string)$r->header('cache-control'), 'immutable');
        $t->eq('nosniff', 'nosniff', $r->header('x-content-type-options')); $t->ok('ไม่ตั้งคุกกี้เซสชันกับภาพสาธารณะ', $r->header('set-cookie') === null);
        $gi = getimagesizefromstring($r->body); $t->eq('ภาพที่เสิร์ฟคือ 1600×600', [1600, 600], [$gi[0], $gi[1]]);
        $r2 = $c->get('/promo.php', ['headers' => ['If-None-Match: ' . $r->header('etag')]]); $t->status('ETag ตรง → 304', $r2, 304);
        $t->status('ไม่รับชื่อไฟล์จากผู้เรียก (path traversal ไม่มีผล)', $c->get('/promo.php?file=../../config/config.php'), 200);
        $h = $c->get('/index.php'); $t->has('หน้าแรกมีโปสเตอร์', $h->body, 'id="promo"'); $t->has('ระบุ width/height กันหน้าเลื่อน', $h->body, 'width="1600" height="600"'); $t->has('alt ไทย', $h->body, 'alt="' . $alt . '"');
        $t->has('src ชี้ promo.php?v=', $h->body, 'promo.php?v='); $t->has('ครอบด้วยลิงก์', $h->body, 'href="https://phrae.mcu.ac.th"');
        $en = $c->get('/index.php?lang=en')->body; $t->has('alt อังกฤษ', $en, 'alt="Admission poster 2027"');
        $old = $file; $f = $t->followFlash($a, $up(['alt' => $alt, 'enabled' => '1'], $mk(900, 300, 'jpg'), 'new.jpg', 'image/jpeg'));
        $d = json_decode($t->val('SELECT v FROM settings WHERE k="promo"'), true); $t->eq('เปลี่ยนภาพ: ไม่ขยายภาพเล็ก', [900, 300, ''], [$d['w'], $d['h'], $d['link']]); $t->ok('ไฟล์เก่าถูกลบ ไฟล์ใหม่มีอยู่', !is_file($old) && is_file(storage_dir('promo') . '/' . $d['file']));
        $t->has('ไม่ตั้ง alt_en → ใช้ข้อความอังกฤษมาตรฐาน', $c->get('/index.php?lang=en')->body, 'alt="Admission announcement poster"');
        $t->has('แก้เฉพาะค่าตั้ง (ซ่อน) ไม่ต้องอัปโหลดซ้ำ', $t->followFlash($a, $up(['alt' => $alt])), 'บันทึกการตั้งค่าแล้ว'); $t->lacks('ซ่อน → หน้าแรกไม่มีโปสเตอร์', $c->get('/index.php')->body, 'id="promo"');
        $t->status('ซ่อนแล้ว promo.php ยังเสิร์ฟ (ใช้ดูตัวอย่างในหลังบ้าน)', $c->get('/promo.php'), 200);
        $t->ok('audit promo_save', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='promo_save'") >= 3);
        $cur = storage_dir('promo') . '/' . json_decode($t->val('SELECT v FROM settings WHERE k="promo"'), true)['file'];
        $a->post('/admin/promo.php', ['_csrf' => $a->get('/admin/promo.php')->csrf(), 'act' => 'delete']);
        $t->ok('ลบ: ไฟล์และค่าตั้งหายไป', !is_file($cur) && (int)$t->val('SELECT COUNT(*) FROM settings WHERE k="promo"') === 0); $t->status('ลบแล้ว promo.php = 404', $c->get('/promo.php'), 404);
    });
};

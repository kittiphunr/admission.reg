<?php
/** @group 13. QR Code ตรวจสอบใบสมัคร และไลบรารีที่ฝังในเว็บ (self-host) */
return function (Suite $s) {
    $s->test('QR: ลายเซ็น HMAC + ลิงก์ในใบสมัครทุกชนิดตรงกับระบบ และเจ้าหน้าที่ตรวจได้', function (T $t) {
        $t->reset(); $a = $t->admin();
        [$u, $id] = $t->makeApplicant(1); $t->approve($a, $id); $payId = $t->payAndVerify($u, $a, $id);
        $app = $t->one('SELECT * FROM applications WHERE id=?', [$id]); $no = $app['app_no'];
        $sig = null;

        // ---- เอกสารพิมพ์ทุกชนิดต้องมี QR ที่ลิงก์ถูกต้อง ----
        $pages = ['ใบสมัคร' => '/print.php', 'ใบสมัคร (ผู้ดูแล)' => "/admin/print.php?id=$id", 'หลักฐานการชำระเงิน' => "/print_receipt.php?id=$payId"];
        foreach ($pages as $name => $path) {
            $r = ($str = str_starts_with($path, '/admin')) ? $a->get($path) : $u->get($path);
            $t->status("$name เปิดได้", $r, 200);
            $t->ok("$name มี QR canvas (data-qr)", preg_match('~<canvas class="qr" data-qr="([^"]+)" data-app-no="' . preg_quote($no, '~') . '"~', $r->body, $m) === 1);
            $link = html_entity_decode($m[1] ?? '', ENT_QUOTES);
            parse_str((string)parse_url($link, PHP_URL_QUERY), $q); $sig = $q['k'] ?? '';
            $t->eq("$name: QR ชี้ admin/check.php ของเว็บนี้", true, str_starts_with($link, $t->env->base . '/admin/check.php?no='));
            $t->eq("$name: QR มีเลขที่ใบสมัครถูกต้อง", $no, $q['no'] ?? '');
            $t->ok("$name: ลายเซ็นใน QR ถูกต้อง", strlen($sig) === 12 && ctype_xdigit($sig));
            $t->has("$name: โหลด qrcode-generator จากเว็บเอง", $r->body, '/assets/vendor/qrcode/qrcode.js'); $t->has("$name: มีตัววาด QR", $r->body, '/assets/js/qr-render.js');
            $t->has("$name: ข้อความกำกับ QR สำหรับเจ้าหน้าที่", $r->text(), 'สแกนเพื่อตรวจสอบใบสมัคร');
            $t->ok("$name: มีบาร์โค้ด Code 128 ของเลขที่ใบสมัคร", preg_match('~<canvas class="bc" data-barcode="' . preg_quote($no, '~') . '"~', $r->body) === 1); $t->has("$name: โหลดตัววาดบาร์โค้ด", $r->body, '/assets/js/barcode-render.js');
        }
        $t->ok('ตัววาดบาร์โค้ด Code 128 เสิร์ฟได้และมีตาราง 107 รูปแบบ', substr_count($t->client()->get('/assets/js/barcode-render.js')->body, "'") >= 214 && str_contains($t->client()->get('/assets/js/barcode-render.js')->body, '2331112'));
        $t->status('JS วาด QR เสิร์ฟได้', $t->client()->get('/assets/js/qr-render.js'), 200);
        $t->ok('ไลบรารี qrcode-generator เสิร์ฟได้', str_contains($t->client()->get('/assets/vendor/qrcode/qrcode.js')->body, 'QR Code Generator for JavaScript'));

        // ---- บัตรสอบ + แบบรายงานตัวมี QR ด้วย ----
        $a->submit('/admin/exams.php?edit=new', ['act' => 'save', 'id' => '0', 'title' => 'สอบ', 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'ห้อง', 'room' => '1', 'program_id' => '', 'capacity' => '', 'note' => ''], [], '/admin/exams.php');
        $a->submit('/admin/exam_assign.php?id=1', ['id' => 1, 'act' => 'auto', 'notify' => ''], [], '/admin/exam_assign.php');
        $r = $u->get('/print_card.php'); $t->ok('บัตรประจำตัวผู้เข้าสอบมี QR', str_contains($r->body, 'data-qr=') && str_contains($r->body, 'data-app-no="' . $no . '"'));
        $t->exec("UPDATE applications SET result='passed' WHERE id=?", [$id]); $t->exec('UPDATE programs SET results_published_at=NOW() WHERE id=1');
        $u->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'truth' => '1'], [], '/reportin.php');
        $r = $u->get('/print_reportin.php'); $t->ok('แบบรายงานตัวมี QR', str_contains($r->body, 'data-qr=') && str_contains($r->body, 'data-app-no="' . $no . '"'));

        // ---- แดชบอร์ดผู้สมัครแสดง QR ----
        $d = $u->get('/dashboard.php'); $t->ok('แดชบอร์ดแสดงบาร์โค้ด', str_contains($d->body, 'data-barcode="' . $no . '"')); $t->ok('แดชบอร์ดแสดง QR ประจำใบสมัคร', str_contains($d->body, 'data-qr=') && str_contains($d->text(), "QR Code และบาร์โค้ดประจำใบสมัคร $no"));
        $t->ok('QR ไม่มีข้อมูลส่วนตัว (ไม่มีชื่อ/เลขบัตร/อีเมล ในลิงก์)', !preg_match('~data-qr="[^"]*(t1@|ทดสอบ|%E0)~u', $d->body));

        // ---- หน้าตรวจสอบสำหรับเจ้าหน้าที่ ----
        $ok = $a->get('/admin/check.php?no=' . rawurlencode($no) . '&k=' . $sig);
        $t->status('สแกนด้วย QR ถูกต้อง', $ok, 200); $t->has('แจ้งว่า QR ถูกต้อง', $ok->text(), 'QR Code ถูกต้อง'); $t->has('แสดงเลขที่ใบสมัคร', $ok->text(), $no);
        $t->has('แสดงชื่อผู้สมัคร', $ok->text(), $app['first_name']); $t->lacks('ไม่แสดงเลขบัตรเต็ม', $ok->body, $t->nid(1));
        $t->has('แสดงเอกสาร 8 รายการ', $ok->text(), 'เอกสารแนบ (8 รายการ)'); $t->has('แสดงสถานะชำระเงิน', $ok->text(), 'ยืนยันแล้ว'); $t->has('แสดงรอบสอบ', $ok->text(), 'สอบ');
        $t->has('หน้าตรวจบอกวิธีใช้เครื่องสแกนบาร์โค้ด', $ok->text(), 'เครื่องสแกนบาร์โค้ด'); $t->has('ช่องค้นหาเลือกข้อความอัตโนมัติ (สแกนต่อได้ทันที)', $ok->body, 'onfocus="this.select()"'); $t->ok('หน้าตรวจเปิดตัวอย่างบาร์โค้ดของใบสมัครให้เจ้าหน้าที่ในหน้าตรวจเอกสาร', str_contains($a->get("/admin/view.php?id=$id")->body, 'data-barcode="' . $no . '"'));
        $t->has('มีลิงก์เปิดตรวจเอกสาร', $ok->body, "admin/view.php?id=$id");
        $t->eq('บันทึก audit การสแกน', 1, (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='qr_check' AND detail LIKE ?", ["app $id %"]));
        $bad = $a->get('/admin/check.php?no=' . rawurlencode($no) . '&k=000000000000'); $t->has('QR ลายเซ็นผิด → เตือนปลอมแปลง', $bad->text(), 'QR Code ไม่ถูกต้อง'); $t->ok('QR ผิดไม่บันทึกว่าสแกนสำเร็จ', (int)$t->val("SELECT COUNT(*) FROM audit_log WHERE action='qr_check'") === 1);
        $t->lacks('ลายเซ็นผิดไม่แสดงว่า “ถูกต้อง”', $bad->text(), 'QR Code ถูกต้อง —');
        $manual = $a->get('/admin/check.php?no=' . rawurlencode(strtolower($no))); $t->has('ค้นด้วยเลขที่ (พิมพ์เอง) แยกจาก QR', $manual->text(), 'ไม่ได้สแกนจาก QR'); $t->has('ค้นเจอ (ไม่สนตัวพิมพ์เล็ก/ใหญ่)', $manual->text(), $no);
        $nf = $a->get('/admin/check.php?no=NOPE-1&k=abc'); $t->has('ไม่พบใบสมัคร', $nf->text(), 'ไม่พบใบสมัคร'); $t->has('QR ของใบสมัครที่ไม่มี → เตือน', $nf->text(), 'ไม่ตรงกับข้อมูลในระบบ');
        $t->eq('ลายเซ็นของเลขอื่นใช้ข้ามใบไม่ได้', true, str_contains($a->get('/admin/check.php?no=MCUPR70-99999&k=' . $sig)->text(), 'ไม่พบใบสมัคร'));
        $t->has('หน้าเริ่มต้นไม่ส่งอะไร', $a->get('/admin/check.php')->text(), 'ตรวจสอบใบสมัครด้วย QR Code');

        // ---- สิทธิ์การเข้าถึง + กลับหน้าเดิมหลังล็อกอิน ----
        $anon = $t->client(); $r = $anon->get('/admin/check.php?no=' . rawurlencode($no) . '&k=' . $sig); $t->redirect('ไม่ล็อกอิน → หน้าล็อกอิน', $r, 'admin/login.php'); $t->lacks('ไม่รั่วข้อมูลก่อนล็อกอิน', $r->body, $app['first_name']);
        $r = $anon->submit('/admin/login.php', ['username' => 'staff', 'password' => 'Test1234pw']);
        $t->ok('ล็อกอินแล้วกลับไปหน้า QR เดิม', $r->status === 302 && str_contains((string)$r->location(), 'admin/check.php?no=' . $no));
        $t->ok('ผู้สมัครทั่วไปเปิดหน้าตรวจไม่ได้', in_array($u->get('/admin/check.php?no=' . rawurlencode($no) . '&k=' . $sig)->status, [302, 403], true) && !str_contains($u->get('/admin/check.php?no=' . rawurlencode($no) . '&k=' . $sig)->body, 'QR Code ถูกต้อง'));
        $o = $t->client(); $o->get('/admin/index.php'); $r = $o->submit('/admin/login.php', ['username' => 'staff', 'password' => 'Test1234pw']); $t->redirect('ไม่มี next → หน้าแรกผู้ดูแล', $r, 'admin/index.php');
        $t->has('หน้ารายการมีปุ่มตรวจจาก QR', $a->get('/admin/index.php')->body, 'admin/check.php');
        $draft = $t->registerUser('qrdraft@example.com'); $t->exec('INSERT INTO applications (user_id, status, created_at, updated_at, app_no) SELECT id, "draft", NOW(), NOW(), "MCUPR70-DRAFT" FROM users WHERE email=?', ['qrdraft@example.com']);
        $t->has('ฉบับร่างตรวจด้วย QR ไม่ได้', $a->get('/admin/check.php?no=MCUPR70-DRAFT')->text(), 'ไม่พบใบสมัคร');
    });

    $s->test('ไลบรารีฝังในเว็บ (self-host): ฟอนต์ Sarabun, SweetAlert2, PDF.js, Anime.js, jsPDF, html2canvas — ไม่พึ่ง CDN', function (T $t) {
        $t->reset(); $a = $t->admin(); $c = $t->client();
        foreach (['assets/fonts/Sarabun-400Regular.woff2' => 'font', 'assets/fonts/Sarabun-600SemiBold.woff2' => 'font', 'assets/fonts/Sarabun-700Bold.woff2' => 'font', 'assets/fonts/OFL.txt' => 'SIL OPEN FONT LICENSE',
                  'assets/vendor/sweetalert2/sweetalert2.all.min.js' => 'sweetalert2', 'assets/vendor/animejs/anime.umd.min.js' => 'Anime.js', 'assets/vendor/animejs/LICENSE.md' => 'MIT',
                  'assets/vendor/pdf/html2canvas.min.js' => 'html2canvas', 'assets/vendor/pdf/jspdf.umd.min.js' => 'jsPDF', 'assets/vendor/pdf/LICENSE-jspdf.txt' => 'MIT', 'assets/vendor/pdf/LICENSE-html2canvas.txt' => 'MIT',
                  'assets/vendor/pdfjs/pdf.min.js' => 'pdf', 'assets/vendor/pdfjs/pdf.worker.min.js' => 'pdf', 'assets/vendor/pdfjs/LICENSE.txt' => 'Apache', 'assets/vendor/qrcode/qrcode.js' => 'QR Code Generator', 'assets/vendor/qrcode/LICENSE.txt' => 'MIT',
                  'assets/js/motion.js' => 'anime', 'assets/js/barcode-render.js' => 'Code 128', 'assets/js/doc-preview.js' => 'PDF.js'] as $path => $needle) {
            $r = $c->get('/' . $path); $t->status("เสิร์ฟได้: $path", $r, 200);
            if ($needle !== 'font') $t->ok("เนื้อหาถูกต้อง: $path", stripos($r->body, $needle) !== false); else $t->ok("เป็นไฟล์ woff2: $path", str_starts_with($r->body, 'wOF2'));
        }
        // หน้าเว็บ/เอกสารพิมพ์/ตัวติดตั้ง ไม่เรียก CDN ของไลบรารีเหล่านี้ และไม่ใช้ Google Fonts
        [$u, $id] = $t->makeApplicant(1); $t->approve($a, $id);
        $pages = ['/index.php' => $c, '/login.php' => $c, '/dashboard.php' => $u, '/print.php' => $u, '/pay.php' => $u, '/admin/view.php?id=' . $id => $a, '/admin/check.php' => $a];
        foreach ($pages as $p => $cl) {
            $b = $cl->get($p)->body;
            $t->ok("ไม่เรียก Google Fonts/jsdelivr/cdnjs: $p", !preg_match('~fonts\.googleapis|jsdelivr|cdnjs\.cloudflare~', $b));
            $t->ok("มี @font-face Sarabun ของเว็บเอง: $p", str_contains($b, "@font-face{font-family:'Sarabun'") && str_contains($b, '/assets/fonts/Sarabun-400Regular.woff2'));
        }
        $t->has('หน้าแรกโหลด Anime.js', $c->get('/index.php')->body, 'assets/vendor/animejs/anime.umd.min.js'); $t->has('หน้าแรกมีองค์ประกอบ data-anim', $c->get('/index.php')->body, 'data-anim');
        $t->has('หน้าตรวจใบสมัครมีปุ่มดูตัวอย่าง (PDF.js)', $a->get('/admin/view.php?id=' . $id)->body, 'data-preview=');
        $t->has('หน้าตรวจโหลดสคริปต์ดูตัวอย่าง', $a->get('/admin/view.php?id=' . $id)->body, 'assets/js/doc-preview.js');
        $t->setConfig(['payment.application_fee' => 200, 'payment.promptpay_id' => '0812345678']);
        $pb = $u->get('/pay.php')->body; $t->ok('pay.php: QR พร้อมเพย์ด้วย qrcode-generator', str_contains($pb, '/assets/vendor/qrcode/qrcode.js') && !str_contains($pb, 'qrcodejs'));
    });
};

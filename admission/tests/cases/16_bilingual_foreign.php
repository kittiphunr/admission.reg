<?php
/** @group 16. สองภาษา ไทย/อังกฤษ + ผู้สมัครต่างชาติ + ผู้ปกครอง/ผู้ติดต่อ */
return function (Suite $s) {
    $thai = fn(string $text, array $allow = []): string => preg_match('/[\x{0E00}-\x{0E7F}]+/u', str_replace((function ($l) { usort($l, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a)); return $l; })(array_merge(['ไทย'], $allow)), '', $text), $m) ? mb_substr($m[0], 0, 40) : '';   // “ไทย” = ป้ายสวิตช์ภาษา (ตั้งใจให้เป็นไทย)
    $visible = fn(Resp $r): string => trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('~<script.*?</script>|<style.*?</style>~s', ' ', $r->body)), ENT_QUOTES, 'UTF-8')));
    $en = fn(Http $c, string $path) => $c->get($path . (str_contains($path, '?') ? '&' : '?') . 'lang=en');

    $s->test('สลับภาษา: ค่าเริ่มต้น/คุกกี้/Accept-Language/บัญชีผู้ใช้ และหลังบ้านเป็นไทยเสมอ', function (T $t) {
        $t->reset(); $c = $t->client(); $b = $c->get('/index.php')->body;
        $t->has('ค่าเริ่มต้นเป็นไทย', $b, '<html lang="th"'); $t->has('มีสวิตช์ภาษา', $b, 'lang=en'); $t->has('มีลิงก์เปลี่ยนเป็นไทย', $b, 'lang=th');
        $r = $c->get('/index.php?lang=en'); $t->has('เปลี่ยนเป็น English', $r->body, '<html lang="en"'); $t->has('คุกกี้ภาษาถูกตั้ง', (string)$r->header('set-cookie'), 'lang=en');
        $t->has('จำภาษาในหน้าถัดไป', $c->get('/fees.php')->body, '<html lang="en"'); $t->has('กลับเป็นไทย', $c->get('/index.php?lang=th')->body, '<html lang="th"');
        $t->has('ค่าไม่ถูกต้องไม่เปลี่ยนภาษา', $c->get('/index.php?lang=xx')->body, '<html lang="th"');
        $r = $t->client()->get('/index.php', ['headers' => ['Accept-Language: en-US,en;q=0.9']]); $t->has('Accept-Language อังกฤษ', $r->body, '<html lang="en"');
        $r = $t->client()->get('/index.php', ['headers' => ['Accept-Language: th-TH,th;q=0.9,en;q=0.8']]); $t->has('Accept-Language ไทย', $r->body, '<html lang="th"');
        $u = $t->registerUser('l1@example.com', 'Lang Test', 'Passw0rdX', 'en'); $t->eq('บัญชีที่สมัครเป็นอังกฤษเก็บ lang=en', 'en', $t->val('SELECT lang FROM users WHERE email=?', ['l1@example.com']));
        $u->get('/index.php?lang=th'); $t->eq('สลับภาษาตอนล็อกอินแล้วบันทึกที่บัญชี', 'th', $t->val('SELECT lang FROM users WHERE email=?', ['l1@example.com']));
        $n = $t->client(); $r = $n->submit('/login.php', ['email' => 'l1@example.com', 'password' => 'Passw0rdX']); $t->has('ล็อกอินเครื่องใหม่ใช้ภาษาของบัญชี', $n->get('/dashboard.php')->body, '<html lang="th"');
        $a = $t->admin(); $a->get('/index.php?lang=en'); foreach (['/admin/index.php', '/admin/stats.php', '/admin/programs.php'] as $p) { $t->has("หลังบ้านเป็นไทยเสมอ: $p", $a->get($p . '?lang=en')->body, '<html lang="th"'); }
        $t->has('หน้าล็อกอินเจ้าหน้าที่เป็นไทย', $t->client()->get('/admin/login.php?lang=en')->body, '<html lang="th"');
        $t->eq('ฟังก์ชันป้ายสถานะ (ไทย)', 'ผ่านการตรวจเอกสาร', status_label('approved')); $t->eq('ปีหลักสูตร: ชื่อสาขา EN', ['Buddhism', 'Faculty of Buddhism'], [$t->val('SELECT name_en FROM programs WHERE id=1'), $t->val('SELECT faculty_en FROM programs WHERE id=1')]);
        $t->eq('วันที่อังกฤษเป็น ค.ศ.', '4 Mar 2000', lang_scope('en', fn() => thai_date('2000-03-04'))); $t->eq('วันที่ไทยเป็น พ.ศ.', '4 มี.ค. 2543', thai_date('2000-03-04')); $t->eq('lang_scope คืนค่าเดิม', 'th', lang());
        $t->eq('monk_prefixes', [true, true, true, true, false, false], array_map('is_monk_prefix', ['พระ', 'สามเณร', 'Venerable', 'Novice', 'นาย', 'Mr.']));
    });

    $s->test('ผู้สมัครต่างชาติ: ส่งใบสมัครได้ ข้อมูลถูกเก็บ/เข้ารหัส และไทยอ่านหลังบ้านได้', function (T $t) {
        $t->reset(); $a = $t->admin(); $t->clearMail();
        [$u, $id] = $t->makeForeign(1); $row = $t->one('SELECT * FROM applications WHERE id=?', [$id]);
        $t->eq('ประเภทผู้สมัคร', 'foreign', $row['applicant_type']); $t->eq('สถานะ pending + เลขที่ใบสมัคร', ['pending', 'MCUPR70-00001'], [$row['status'], $row['app_no']]);
        $t->eq('ชื่อ/นามสกุลตามหนังสือเดินทางถูกคัดลอกไป first/last', ['JOHN', 'SMITH', 'JOHN', 'SMITH', 'Mr.'], [$row['first_name'], $row['last_name'], $row['name_en_first'], $row['name_en_last'], $row['prefix']]);
        $t->eq('สัญชาติ/ประเทศเกิด/ประเทศที่พำนัก', ['Myanmar', 'Myanmar', 'Myanmar'], [$row['nationality'], $row['birth_country'], $row['home_country']]);
        $t->lacks('เลขหนังสือเดินทางไม่เก็บเป็นข้อความจริง', (string)$row['passport_no'], 'MM000001'); $t->eq('เลขหนังสือเดินทางถอดรหัสได้', 'MM000001', dec_value($row['passport_no'])); $t->eq('hash 64 ตัว', 64, strlen((string)$row['passport_hash']));
        $t->ok('ไม่มีเลขบัตรประชาชน (ต่างชาติ)', $row['national_id_enc'] === null && $row['national_id_hash'] === null); $t->eq('ไม่มี GPA ตัวเลข ใช้ grade_text', ['3.2 / 4.0', null], [$row['grade_text'], $row['gpa']]);
        $t->eq('เบอร์พม่าจัดรูปแบบตามประเทศ', '+95 91 234 5678', $row['phone']); $t->eq('ผู้ติดต่อ', ['U Aung', 'Father', '+95 91 234 5679', 'father@example.com'], [$row['contact_name'], $row['contact_relation'], $row['contact_phone'], $row['contact_email']]);
        $t->eq('การศึกษา/ภาษา/ทุน', ['Bachelor', 'University of Yangon', 'Myanmar', '2024', 'IELTS', '6.0', 'Basic', 'Family'], [$row['prev_edu_level'], $row['school'], $row['prev_country'], $row['grad_year'], $row['english_test'], $row['english_score'], $row['thai_level'], $row['funding']]);
        $t->eq('ไม่ได้อยู่ในไทย → ไม่มีวีซ่า/ที่พัก', [0, '', ''], [(int)$row['in_thailand'], $row['visa_type'], $row['cur_line']]);
        foreach (['passport', 'photo', 'qualification', 'transcript', 'financial'] as $k) $t->ok("เก็บไฟล์ $k", !empty($row['doc_' . $k]) && preg_match('/^' . $k . '_[0-9a-f]{16}\.(png|pdf)$/', $row['doc_' . $k]) === 1);
        $t->ok('ไฟล์ที่ไม่ได้แนบเป็นค่าว่าง (visa/english/monk)', empty($row['doc_visa']) && empty($row['doc_english']) && empty($row['doc_monk']));
        // อีเมลยืนยันเป็นอังกฤษ ไม่มีตัวอักษรไทย
        $m = $t->mailsTo('f1@example.com'); $last = end($m); $t->has('อีเมลรับใบสมัครเป็นอังกฤษ', $last['subject'], 'We have received your application'); $t->eq('ไม่มีอักษรไทยในอีเมล', '', preg_match('/[\x{0E00}-\x{0E7F}]/u', $last['subject'] . ($last['html'] ?? '') . ($last['text'] ?? '')) ? 'thai' : '');
        // หลังบ้าน (ไทย)
        $v = $a->get("/admin/view.php?id=$id"); $x = $v->text(); $t->has('หลังบ้าน: ต่างชาติ', $x, 'ผู้สมัครต่างชาติ (International)'); $t->has('หลังบ้านเห็นเลขหนังสือเดินทาง', $x, 'MM000001'); $t->has('หลังบ้าน: ประเทศ', $x, 'Yangon Myanmar'); $t->has('หลังบ้าน: ผู้ติดต่อ', $x, 'U Aung (Father)'); $t->has('หลังบ้าน: ภาษาไทย', $x, 'อังกฤษ: IELTS 6.0'); $t->has('ปุ่มดูตัวอย่างเอกสารหนังสือเดินทาง', $v->body, 'data-title="หนังสือเดินทาง');
        foreach (['passport', 'photo', 'qualification', 'transcript', 'financial'] as $k) $t->status("เจ้าหน้าที่เปิดไฟล์ $k", $a->get("/file.php?a=$id&t=$k"), 200);
        $t->status('เจ้าของเปิดหนังสือเดินทางได้', $u->get("/file.php?a=$id&t=passport"), 200); [$o, $oid] = $t->makeForeign(2); $t->status('ผู้สมัครอื่นเปิดไฟล์ไม่ได้ (IDOR)', $o->get("/file.php?a=$id&t=passport"), 404);
        $c = $a->get('/admin/check.php?no=' . $row['app_no']); $t->has('หน้าตรวจ QR แสดงเอกสาร 9 รายการ', $c->text(), 'เอกสารแนบ (9 รายการ)'); $t->has('หน้าตรวจ: หนังสือเดินทาง', $c->text(), 'หนังสือเดินทาง (หน้าข้อมูลและรูปถ่าย)');
        $csv = $a->get('/admin/index.php?export=csv'); $t->status('CSV ส่งออกได้', $csv, 200); $t->lacks('CSV ไม่มีเลขหนังสือเดินทางเต็ม', $csv->body, 'MM000001');
    });

    $s->test('ผู้สมัครต่างชาติ: ตรวจข้อมูลฝั่งเซิร์ฟเวอร์ (หนังสือเดินทาง วีซ่า เอกสาร ประเทศ ปี)', function (T $t) {
        $t->reset(); $u = $t->registerUser('f9@example.com', 'Foreign Nine', 'Passw0rdX', 'en'); $docs = $t->docsForeign();
        $try = function (array $over, string $msg, string $why, ?array $files = null) use ($t, $u, $docs) {
            $r = $u->submit('/apply.php', $t->appFormForeign(9, $over), $files ?? $docs); $t->has($why, $r->text(), $msg); $t->eq("ไม่ส่งสำเร็จ: $why", 'draft', $t->val('SELECT status FROM applications'));
        };
        $try(['f_given' => 'สมชาย'], 'Given name must use English letters only', 'ชื่อภาษาไทยในช่องต่างชาติ'); $try(['f_family' => 'Smith123'], 'Family name must use English letters only', 'นามสกุลมีตัวเลข');
        $try(['passport_no' => '12'], 'The passport number must be 6–15 letters or digits', 'เลขหนังสือเดินทางสั้น'); $try(['passport_no' => ''], 'Please enter: passport number', 'ไม่กรอกหนังสือเดินทาง');
        $try(['passport_expiry' => date('Y-m-d', strtotime('+2 months'))], 'at least 6 more months', 'หนังสือเดินทางเหลือไม่ถึง 6 เดือน'); $try(['passport_expiry' => date('Y-m-d', strtotime('-1 month'))], 'at least 6 more months', 'หนังสือเดินทางหมดอายุแล้ว');
        $try(['nationality_f' => 'Atlantis'], 'Invalid choice', 'ประเทศไม่อยู่ในรายการ'); $try(['home_country' => ''], 'Please enter: home country', 'ไม่เลือกประเทศที่พำนัก');
        $try(['prev_edu_level' => 'PhD++'], 'Invalid choice', 'ระดับการศึกษาไม่ถูกต้อง'); $try(['grad_year' => '1899'], 'graduation year is not valid', 'ปีสำเร็จการศึกษา'); $try(['grad_year' => (string)((int)date('Y') + 5)], 'graduation year is not valid', 'ปีสำเร็จการศึกษาในอนาคต');
        $try(['english_test' => 'Klingon'], 'Invalid choice', 'ผลภาษาอังกฤษไม่ถูกต้อง'); $try(['funding' => ''], 'Please enter: source of funding', 'ไม่เลือกแหล่งทุน'); $try(['grade_text' => ''], 'Please enter: grade / GPA', 'ไม่กรอกเกรด');
        $try(['contact_email' => ''], 'Please enter: e-mail of the contact person', 'ผู้ติดต่อต่างชาติต้องมีอีเมล'); $try(['contact_email' => 'bad'], 'The e-mail address is not valid', 'อีเมลผู้ติดต่อผิดรูปแบบ'); $try(['contact_name' => ''], 'Please enter: name of your guardian / contact person', 'ไม่มีชื่อผู้ติดต่อ');
        $try(['contact_phone' => '12'], 'The contact person phone number is not valid', 'เบอร์ผู้ติดต่อผิด'); $try(['phone' => '+999 123'], 'phone number is not valid', 'เบอร์ผู้สมัครผิด'); $try(['in_thailand' => ''], 'Please choose an option', 'ไม่เลือกว่าอยู่ในไทยหรือไม่');
        $try([], 'Please attach: Passport (data / photo page)', 'ไม่แนบหนังสือเดินทาง', array_diff_key($docs, ['passport' => 1])); $try([], 'Please attach: Proof of finances', 'ไม่แนบหลักฐานการเงิน', array_diff_key($docs, ['financial' => 1]));
        $try([], 'Invalid file type', 'ไฟล์ผิดชนิด', ['passport' => ['x.txt', 'hello', 'text/plain']] + $docs);
        // อยู่ในไทย: ต้องมีวีซ่า วันหมดอายุ ที่พักในไทย และไฟล์วีซ่า
        $in = ['in_thailand' => '1'];
        $r = $u->submit('/apply.php', $t->appFormForeign(9, $in), $docs); foreach (['Please enter: visa type', 'Please enter: visa expiry date', 'Please enter: House no., village, street', 'Please enter: Province', 'Please attach: Thai visa'] as $m) $t->has("อยู่ในไทยต้องมี: $m", $r->text(), $m);
        $good = $in + ['visa_type' => 'Non-Immigrant ED', 'visa_no' => 'ED 12345/67', 'visa_expiry' => date('Y-m-d', strtotime('+1 year')), 'th_line' => '5 Soi 3', 'th_province' => 'แพร่', 'th_district' => 'เมืองแพร่', 'th_subdistrict' => 'ในเวียง', 'th_zip' => '54000'];
        $r = $u->submit('/apply.php', $t->appFormForeign(9, $good), $t->docsForeign(['visa' => ['v.png', $t->png(), 'image/png']]));
        $t->redirect('อยู่ในไทย ครบถ้วน → ส่งสำเร็จ', $r, 'dashboard.php'); $row = $t->one('SELECT * FROM applications');
        $t->eq('วีซ่า/ที่พักในไทยถูกเก็บ', [1, 'Non-Immigrant ED', 'ED 12345/67', '5 Soi 3 ตำบลในเวียง อำเภอเมืองแพร่ จังหวัดแพร่ 54000'], [(int)$row['in_thailand'], $row['visa_type'], $row['visa_no'], $row['address']]); $t->ok('ไฟล์วีซ่าถูกเก็บ', !empty($row['doc_visa']));
    });

    $s->test('ผู้สมัครต่างชาติ: ซ้ำหนังสือเดินทาง, บรรพชิต (Venerable), สลับประเภทแล้วล้างข้อมูลอีกประเภท', function (T $t) {
        $t->reset(); [$u1] = $t->makeForeign(5);
        $u2 = $t->registerUser('f6@example.com', 'Second', 'Passw0rdX', 'en'); $r = $u2->submit('/apply.php', $t->appFormForeign(6, ['passport_no' => 'MM000005']), $t->docsForeign());
        $t->has('หนังสือเดินทางซ้ำถูกปฏิเสธ', $r->text(), 'This passport number has already been used'); $t->eq('ยังเป็น draft', 'draft', $t->val("SELECT status FROM applications WHERE user_id=(SELECT id FROM users WHERE email='f6@example.com')"));
        $r = $u2->submit('/apply.php', $t->appFormForeign(6, ['prefix_f' => 'Venerable', 'passport_no' => 'MM000006']), $t->docsForeign()); foreach (['Please enter: monastic name', 'Please enter: temple', 'Please enter: years as a monk', 'Please attach: Ordination certificate'] as $m) $t->has("พระภิกษุต่างชาติต้องมี: $m", $r->text(), $m);
        $r = $u2->submit('/apply.php', $t->appFormForeign(6, ['prefix_f' => 'Venerable', 'monk_name' => 'Dhammadipa', 'monk_temple' => 'Wat Test', 'monk_vassa' => '3', 'monk_ordain_date' => '2022-02-02', 'monk_preceptor' => 'Ven. Test, Wat Test', 'lay_first_name' => 'John', 'lay_last_name' => 'Smith', 'monk_temple_province' => 'Yangon', 'monk_temple_addr' => 'Wat Test Rd 1', 'passport_no' => 'MM000006']), $t->docsForeign(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]));
        $t->redirect('พระภิกษุต่างชาติส่งสำเร็จ', $r, 'dashboard.php'); $row = $t->one("SELECT * FROM applications WHERE user_id=(SELECT id FROM users WHERE email='f6@example.com')"); $t->eq('ข้อมูลบรรพชิต', ['Venerable', 'Dhammadipa', 'Wat Test', 3], [$row['prefix'], $row['monk_name'], $row['monk_temple'], (int)$row['monk_vassa']]);
        // สลับประเภท: ร่างต่างชาติ → ร่างไทย ล้างข้อมูลต่างชาติ
        $u3 = $t->registerUser('f7@example.com', 'Third', 'Passw0rdX', 'en'); $u3->submit('/apply.php', ['action' => 'save'] + $t->appFormForeign(7));
        $d = $t->one("SELECT * FROM applications WHERE user_id=(SELECT id FROM users WHERE email='f7@example.com')"); $t->eq('บันทึกร่างต่างชาติ', ['foreign', 'MM000007', 'Yangon'], [$d['applicant_type'], dec_value($d['passport_no']), $d['home_city']]);
        $u3->submit('/apply.php', ['action' => 'save', 'applicant_type' => 'thai', 'prefix' => 'นาย', 'first_name' => 'ไทย', 'last_name' => 'ทดสอบ', 'national_id' => $t->nid(7), 'gender' => 'ชาย']);
        $d = $t->one("SELECT * FROM applications WHERE user_id=(SELECT id FROM users WHERE email='f7@example.com')"); $t->eq('สลับเป็นไทย → ล้างข้อมูลต่างชาติ', ['thai', '', '', '', null, ''], [$d['applicant_type'], $d['passport_no'], $d['home_city'], $d['birth_country'], $d['passport_hash'], $d['funding']]); $t->ok('มีเลขบัตรประชาชน (เข้ารหัส)', !empty($d['national_id_enc']));
        $b = $u3->get('/apply.php')->body; $t->has('ฟอร์มกลับมาเป็นไทย: ตัวเลือก thai ถูกเลือก', $b, 'name="applicant_type" value="thai" class="mt-1 h-5 w-5" checked');
        // ผู้สมัครไทย: ผู้ติดต่อบังคับ
        $u4 = $t->registerUser('f8@example.com', 'Fourth'); $r = $t->submitApp($u4, 8, ['contact_name' => '', 'contact_relation' => '', 'contact_phone' => '']); foreach (['กรุณากรอกชื่อผู้ปกครองหรือบุคคลที่ติดต่อได้', 'กรุณากรอกความสัมพันธ์ของผู้ติดต่อ', 'กรุณากรอกเบอร์โทรผู้ติดต่อ'] as $m) $t->has("ไทย: $m", $r->text(), $m);
        $r = $t->submitApp($u4, 8, ['contact_email' => '']); $t->redirect('ไทย: อีเมลผู้ติดต่อไม่บังคับ', $r, 'dashboard.php');
    });

    $s->test('หน้าภาษาอังกฤษไม่มีอักษรไทยหลงเหลือ: ผู้เยี่ยมชม ผู้สมัครทุกสถานะ เอกสารพิมพ์ อีเมล', function (T $t) use ($thai, $en, $visible) {
        $t->reset(); $a = $t->admin(); $c = $t->client(); $bad = [];
        $chk = function (string $name, Resp $r, array $allow = []) use (&$bad, $thai, $visible, $t) { $t->status("เปิดได้: $name", $r, 200); if (($x = $thai($visible($r), array_merge(['กสิกร', 'ธนาคารทดสอบ', 'งานรับสมัครนิสิต', 'มหาวิทยาลัยทดสอบ', 'ระบุเลขที่ใบสมัคร', 'นางสาว', 'นาย', 'นาง', 'พระ', 'สามเณร', 'อื่น ๆ', 'พุทธ'], $allow))) !== '') $bad[] = "$name → [$x]"; };
        foreach (['/index.php', '/fees.php', '/schedule.php', '/results.php', '/login.php', '/register.php', '/forgot.php'] as $p) $chk("ผู้เยี่ยมชม $p", $en($c, $p));
                // ผู้สมัครต่างชาติทุกขั้นตอน
        $a->submit('/admin/exams.php?edit=new', ['act' => 'save', 'id' => '0', 'title' => 'Entrance exam', 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'Room', 'room' => '1', 'program_id' => '', 'capacity' => '', 'note' => ''], [], '/admin/exams.php');
        $t->setConfig(['payment.application_fee' => 200, 'payment.promptpay_id' => '0812345678']);
        $f = $t->registerUser('fe1@example.com', 'Eng Applicant', 'Passw0rdX', 'en');
        foreach (['/apply.php', '/dashboard.php', '/schedule.php', '/results.php'] as $p) $chk("ต่างชาติ (ร่าง) $p", $en($f, $p), []);
        $r = $f->submit('/apply.php', $t->appFormForeign(21, ['program_id' => '1']), $t->docsForeign()); $t->redirect('ต่างชาติส่งใบสมัคร', $r, 'dashboard.php'); $id = (int)$t->val("SELECT id FROM applications WHERE user_id=(SELECT id FROM users WHERE email='fe1@example.com')");
        $r = $f->submit('/apply.php', $t->appFormForeign(21, ['action' => 'submit']), $t->docsForeign()); $t->has('แก้ไขหลังส่งแล้วเปิดไม่ได้ (EN)', $t->followFlash($f, $r), 'already been submitted');
        foreach (['/dashboard.php', '/print.php'] as $p) $chk("ต่างชาติ (รอตรวจ) $p", $en($f, $p));
        $t->approve($a, $id); foreach (['/dashboard.php', '/pay.php'] as $p) $chk("ต่างชาติ (ผ่านเอกสาร) $p", $en($f, $p));
        $pid = $t->payAndVerify($f, $a, $id); foreach (['/dashboard.php', "/print_receipt.php?id=$pid"] as $p) $chk("ต่างชาติ (ชำระแล้ว) $p", $en($f, $p));
        $a->submit('/admin/exam_assign.php?id=1', ['id' => 1, 'act' => 'auto', 'notify' => '1'], [], '/admin/exam_assign.php'); foreach (['/dashboard.php', '/print_card.php', '/schedule.php'] as $p) $chk("ต่างชาติ (มีรอบสอบ) $p", $en($f, $p), ['Entrance exam']);
        $t->exec("UPDATE applications SET result='passed' WHERE id=?", [$id]); $t->exec('UPDATE programs SET results_published_at=NOW() WHERE id=1');
        foreach (['/dashboard.php', '/results.php?program=1'] as $p) $chk("ต่างชาติ (ประกาศผล) $p", $en($f, $p));
        $r = $f->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'U Aung', 'emergency_phone' => '+95 91 234 5679', 'emergency_relation' => 'Father', 'truth' => '1'], ['house_reg' => ['h.pdf', $t->pdf(), 'application/pdf'], 'grad_proof' => ['g.pdf', $t->pdf(), 'application/pdf']], '/reportin.php'); $t->redirect('รายงานตัว', $r, 'reportin.php');
        foreach (['/reportin.php', '/dashboard.php', '/print_reportin.php'] as $p) $chk("ต่างชาติ (รายงานตัว) $p", $en($f, $p));
        $t->payAndVerify($f, $a, $id, 'enrollment'); $a->submit("/admin/reportin_view.php?id=$id", ['id' => $id, 'act' => 'verify', 'student_no' => '7000021', 'notify' => '1'], [], '/admin/reportin_view.php'); $chk('ต่างชาติ (รายงานตัวแล้ว) /dashboard.php', $en($f, '/dashboard.php'));
        // อีเมลทุกฉบับที่ผู้สมัครต่างชาติได้รับเป็นอังกฤษ
        $mails = $t->mailsTo('fe1@example.com'); $t->ok('ผู้สมัครต่างชาติได้รับอีเมลหลายฉบับ', count($mails) >= 5, (string)count($mails));
        foreach ($mails as $i => $m) { $x = $thai(($m['subject'] ?? '') . ' ' . strip_tags((string)($m['html'] ?? '')) . ' ' . ($m['text'] ?? ''), ['Entrance exam']); if ($x !== '') $bad[] = 'อีเมล #' . $i . ' ' . ($m['subject'] ?? '') . ' → [' . $x . ']'; }
        // ผู้สมัครไทยดูหน้าเป็นภาษาอังกฤษ (ข้อมูลผู้ใช้ภาษาไทยยังเป็นไทยได้)
        [$tu, $tid] = $t->makeApplicant(31); $allow = ['สมหญิง', 'ทดสอบ', 'ผู้สมัคร 31', 'โรงเรียนทดสอบ', 'นายสมชาย', 'นางสมบัติ', 'มารดา', 'แพร่', 'เมืองแพร่', 'ในเวียง', 'หมู่ 5', 'ตำบล', 'อำเภอ', 'จังหวัด', 'นางสาว', 'ฉายาทดสอบ', 'วัดทดสอบ', 'ไม่มี', 'ไทย'];
        foreach (['/dashboard.php', '/print.php'] as $p) $chk("ไทย (ดูเป็น EN) $p", $en($tu, $p), $allow);
        $t->eq('ไม่มีอักษรไทยหลงเหลือในหน้า/อีเมลภาษาอังกฤษ', [], $bad);
    });
};

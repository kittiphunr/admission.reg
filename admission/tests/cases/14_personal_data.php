<?php
/** @group 14. ข้อมูลส่วนบุคคลในใบสมัคร: เลขบัตร/เบอร์โทรแบบ Formsmith, ที่อยู่, บรรพชิต, ครอบครัว */
return function (Suite $s) {
    $s->test('ฟังก์ชัน: จัดรูปแบบ/ตรวจเบอร์โทร เลขบัตร และที่อยู่ (เหมือน Formsmith)', function (T $t) {
        foreach ([['0812345678', '081-234-5678', true], ['081-234-5678', '081-234-5678', true], ['081 234 5678', '081-234-5678', true], ['+66 81 234 5678', '081-234-5678', true], ['+66812345678', '081-234-5678', true],
                  ['021234567', '02-123-4567', true], ['02-123-4567', '02-123-4567', true], ['+856 20 1234 5678', '+856 20 1234 5678', true], ['+85620 12345678', '+856 20 1234 5678', true],
                  ['+1 202 555 0123', '+1 (202) 555-0123', true], ['+81 90 1234 5678', '+81 90 1234 5678', true], ['', '', true]] as [$in, $out, $ok]) {
            [$f, $o] = phone_normalize($in); $t->eq("เบอร์ [$in]", [$out, $ok], [$f, $o]);
        }
        foreach (['12345', '081234567', '08123456789', '+999 123456', 'abc', '081-234-567x', '+66', '0212345678'] as $bad) $t->eq("เบอร์ไม่ถูกต้อง [$bad]", false, phone_normalize($bad)[1]);
        $t->eq('เลขบัตร 1-4-5-2-1', '1-2340-00000-03-5', nid_format('1234000000035')); $t->eq('เลขบัตรไม่ครบ จัดรูปบางส่วน', '1-2340-0', nid_format('123400')); $t->eq('เลขบัตรมีขีดอยู่แล้ว', '1-2340-00000-03-5', nid_format('1-2340-00000-03-5'));
        $t->eq('ที่อยู่ที่ถูกต้อง', [true, '54000'], address_lookup('แพร่', 'เมืองแพร่', 'ในเวียง')); $t->eq('ที่อยู่สลับอำเภอ', false, address_lookup('แพร่', 'พระนคร', 'ในเวียง')[0]); $t->eq('จังหวัดไม่มี', false, address_lookup('ไม่มี', 'x', 'y')[0]);
        $t->eq('มีครบ 77 จังหวัด', 77, count(address_data()));
        $t->eq('ที่อยู่ครบ ไม่มี error', [], address_errors(['line' => '1', 'province' => 'แพร่', 'district' => 'เมืองแพร่', 'subdistrict' => 'ในเวียง', 'zip' => '54000'], true));
        $t->eq('ตอนส่งต้องครบ 5 ส่วน', ['line', 'province', 'district', 'subdistrict', 'zip'], array_keys(address_errors([], true))); $t->eq('ร่าง: ว่างได้ทั้งชุด', [], address_errors([], false));
        $t->eq('ไปรษณีย์ต้อง 5 หลัก', ['zip'], array_keys(address_errors(['line' => '1', 'province' => 'แพร่', 'district' => 'เมืองแพร่', 'subdistrict' => 'ในเวียง', 'zip' => '540'], true)));
        $t->eq('รวมที่อยู่ (ต่างจังหวัด)', '111 หมู่ 5 ตำบลในเวียง อำเภอเมืองแพร่ จังหวัดแพร่ 54000', address_compose(['line' => '111 หมู่ 5', 'province' => 'แพร่', 'district' => 'เมืองแพร่', 'subdistrict' => 'ในเวียง', 'zip' => '54000']));
        $t->eq('รวมที่อยู่ (กรุงเทพฯ ใช้ แขวง/เขต)', '1 แขวงพระบรมมหาราชวัง เขตพระนคร กรุงเทพมหานคร 10200', address_compose(['line' => '1', 'province' => 'กรุงเทพมหานคร', 'district' => 'พระนคร', 'subdistrict' => 'พระบรมมหาราชวัง', 'zip' => '10200']));
    });

    $s->test('แบบฟอร์ม: ช่องเลขบัตร 13 ช่อง เบอร์โทรเลือกประเทศ ที่อยู่ 2 ชุด ครอบครัว บรรพชิต', function (T $t) {
        $t->reset(); $u = $t->registerUser('p1@example.com'); $b = $u->get('/apply.php')->body;
        $t->eq('เลขบัตรมี 13 ช่อง', 13, substr_count($b, 'data-nid-box="national_id"')); $t->has('จัดกลุ่ม 1-4-5-2-1', $b, 'max-width:12rem'); $t->has('input ซ่อนเก็บเลขบัตร', $b, '<input type="hidden" id="national_id" name="national_id"');
        $t->eq('มีช่องเบอร์ 2 ช่อง (มือถือ+ผู้ปกครอง)', 2, substr_count($b, 'data-phone-wrap=')); $t->has('ปุ่มเลือกประเทศ', $b, 'data-phone-cc="phone"'); $t->has('input เบอร์ซ่อน', $b, 'name="phone"');
        $t->eq('ที่อยู่ 3 ชุด (ทะเบียนบ้าน, ปัจจุบัน, ที่พักในไทยของผู้สมัครต่างชาติ)', 3, substr_count($b, 'data-addr-set=')); foreach (['reg', 'cur'] as $p) foreach (['line', 'province', 'district', 'subdistrict', 'zip'] as $pt) $t->has("ช่อง {$p}_$pt", $b, 'name="' . $p . '_' . $pt . '"');
        $t->has('ปุ่มใช้ที่อยู่เดียวกัน', $b, 'data-addr-copy="reg"'); $t->has('ค่าเริ่มต้นสัญชาติ ไทย', $b, 'name="nationality" list="dl-nat" value="ไทย"'); $t->has('ค่าเริ่มต้นศาสนา พุทธ', $b, 'name="religion" list="dl-rel" value="พุทธ"');
        foreach (['name_en_first', 'name_en_last', 'gender', 'father_name', 'mother_name', 'line_id', 'monk_name', 'monk_temple', 'monk_vassa'] as $n) $t->has("มีช่อง $n", $b, 'name="' . $n . '"');
        $t->has('กล่องบรรพชิตซ่อนไว้ก่อน', $b, 'id="monkBox"'); $t->ok('กล่องบรรพชิตซ่อนเมื่อไม่ใช่พระ', (bool)preg_match('~id="monkBox"[^>]*hidden~', $b));
        $t->has('โหลด fields.js', $b, 'assets/js/fields.js'); $t->has('บอกที่มาข้อมูลที่อยู่', $b, 'assets/data/th-address.json'); $t->has('โหลดธงชาติ', $b, 'assets/vendor/flag-icons/flag-icons.js');
        foreach (['assets/js/fields.js' => 'data-nid-boxes', 'assets/vendor/flag-icons/flag-icons.js' => 'FlagIcons', 'assets/data/th-address.json' => '"p"', 'assets/data/th-address.LICENSE.txt' => 'MIT'] as $path => $needle) { $r = $t->client()->get('/' . $path); $t->status("เสิร์ฟได้ $path", $r, 200); $t->has("เนื้อหา $path", $r->body, $needle); }
        $j = json_decode($t->client()->get('/assets/data/th-address.json')->body, true); $t->eq('ข้อมูลที่อยู่ 77 จังหวัด', 77, count($j['p']));
        $r = $u->submit('/apply.php', ['action' => 'save', 'national_id' => '1-2340-00000-03-5', 'phone' => '+66 81 234 5678', 'reg_province' => 'แพร่', 'reg_district' => 'เมืองแพร่', 'reg_subdistrict' => 'ในเวียง']);
        $b = $u->get('/apply.php')->body; $t->redirect('บันทึกร่างจากเลขบัตรแบบมีขีด', $r, 'apply.php'); $t->has('เลขบัตรกลับมาเป็น 13 ช่อง (หลักแรก)', $b, 'data-nid-i="1" aria-label="เลขบัตรประชาชน หลักที่ 1" value="1"'); $t->has('หลักที่ 13', $b, 'data-nid-i="13" aria-label="เลขบัตรประชาชน หลักที่ 13" value="5"');
        $t->has('hidden เก็บเลขแบบมีขีด', $b, 'name="national_id" value="1-2340-00000-03-5"'); $t->has('เบอร์จัดรูปแบบแล้ว', $b, 'name="phone" value="081-234-5678"'); $t->has('จังหวัดที่เลือกคืนค่า', $b, 'data-value="แพร่"');
    });

    $s->test('ตรวจข้อมูลฝั่งเซิร์ฟเวอร์: ชื่ออังกฤษ เพศ เบอร์ ที่อยู่ ครอบครัว บรรพชิต', function (T $t) {
        $t->reset(); $u = $t->registerUser('p2@example.com'); $files = $t->docs();
        $has = fn(Resp $r, string $m, string $msg) => $t->has($msg, $r->text(), $m);
        $r = $t->submitApp($u, 1, ['name_en_first' => '', 'name_en_last' => '', 'gender' => '', 'father_name' => '', 'mother_name' => '', 'reg_line' => '', 'reg_province' => '', 'reg_district' => '', 'reg_subdistrict' => '', 'reg_zip' => '', 'cur_same' => '', 'cur_line' => '', 'nationality' => '', 'ethnicity' => '', 'religion' => ''], $files);
        foreach (['กรุณากรอกชื่อภาษาอังกฤษ', 'กรุณากรอกนามสกุลภาษาอังกฤษ', 'กรุณากรอกเพศ', 'กรุณากรอกสัญชาติ', 'กรุณากรอกเชื้อชาติ', 'กรุณากรอกศาสนา', 'กรุณากรอกชื่อบิดา', 'กรุณากรอกชื่อมารดา', 'กรุณากรอกบ้านเลขที่ หมู่ ถนน', 'กรุณากรอกจังหวัด', 'กรุณากรอกอำเภอ/เขต', 'กรุณากรอกตำบล/แขวง', 'กรุณากรอกรหัสไปรษณีย์'] as $m) $has($r, $m, "ขาด → $m");
        $t->eq('ยังเป็นร่าง', 'draft', $t->val('SELECT status FROM applications'));
        $bad = [['name_en_first' => 'สมชาย', 'ต้องเป็นตัวอักษรภาษาอังกฤษ'], ['name_en_last' => 'Tad123', 'ต้องเป็นตัวอักษรภาษาอังกฤษ'], ['gender' => 'อื่น', 'ตัวเลือกไม่ถูกต้อง'], ['phone' => '12345', 'รูปแบบเบอร์โทรศัพท์ไม่ถูกต้อง'], ['phone' => '+999 123', 'รูปแบบเบอร์โทรศัพท์ไม่ถูกต้อง'],
                ['contact_phone' => '081', 'รูปแบบเบอร์โทรผู้ติดต่อไม่ถูกต้อง'], ['line_id' => 'bad id!', 'LINE ID ใช้ได้เฉพาะ'], ['reg_district' => 'พระนคร', 'จังหวัด อำเภอ และตำบลไม่สัมพันธ์กัน'], ['reg_zip' => '54x00', 'รหัสไปรษณีย์ต้องเป็นตัวเลข 5 หลัก'],
                ['cur_same' => '', 'cur_province' => 'ไม่มีจังหวัดนี้', 'cur_line' => '1', 'cur_district' => '', 'cur_subdistrict' => '', 'cur_zip' => '54000', 'ไม่พบจังหวัดนี้'], ['reg_line' => str_repeat('ก', 201), 'ยาวเกินไป']];
        foreach ($bad as $row) { $msg = array_pop($row); $r = $t->submitApp($u, 1, $row, $files); $has($r, $msg, 'ปฏิเสธ: ' . array_key_first($row) . ' → ' . $msg); $t->eq('ไม่ส่งสำเร็จ: ' . array_key_first($row), 'draft', $t->val('SELECT status FROM applications')); }
        // บรรพชิต
        $monk = $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]);
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'monk_name' => '', 'monk_temple' => '', 'monk_vassa' => ''], $monk);
        foreach (['กรุณากรอกฉายา', 'กรุณากรอกวัดที่สังกัด', 'กรุณากรอกพรรษา'] as $m) $has($r, $m, "พระต้องกรอก: $m");
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'monk_vassa' => '1x'], $monk); $has($r, 'พรรษาต้องเป็นตัวเลข 0–99', 'พรรษาไม่ใช่ตัวเลข'); $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'monk_vassa' => '100'], $monk); $has($r, 'พรรษาต้องเป็นตัวเลข 0–99', 'พรรษาเกิน 99');
        $r = $t->submitApp($u, 1, ['prefix' => 'นางสาว', 'monk_name' => '', 'monk_temple' => '', 'monk_vassa' => ''], $files); $t->redirect('ไม่ใช่พระ ไม่ต้องกรอกข้อมูลบรรพชิต', $r, 'dashboard.php');
    });

    $s->test('บันทึกข้อมูลส่วนบุคคลครบ: จัดรูปแบบเบอร์ ที่อยู่รวม ใช้ที่อยู่เดียวกัน แสดงในหลังบ้าน/ใบสมัครพิมพ์', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('p3@example.com');
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ', 'first_name' => 'สุเมโธ', 'last_name' => 'ทดสอบ', 'name_en_first' => 'Sumedho', 'name_en_last' => "O'Test-Smith", 'gender' => 'ชาย', 'phone' => '+66 81 234 5678', 'line_id' => 'sumedho.test',
            'monk_name' => 'สุเมโธ', 'monk_temple' => 'วัดพระธาตุทดสอบ', 'monk_vassa' => '7', 'reg_line' => '99 หมู่ 3', 'reg_province' => 'กรุงเทพมหานคร', 'reg_district' => 'พระนคร', 'reg_subdistrict' => 'พระบรมมหาราชวัง', 'reg_zip' => '10200',
            'cur_same' => '1', 'cur_line' => 'ทิ้งไว้ไม่ใช้', 'contact_phone' => '021234567', 'father_name' => 'นายพ่อ ทดสอบ', 'mother_name' => '-'], $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]));
        $t->redirect('ส่งสำเร็จ', $r, 'dashboard.php'); $row = $t->one('SELECT * FROM applications');
        $t->eq('เบอร์ +66 เก็บเป็น 081-234-5678', '081-234-5678', $row['phone']); $t->eq('เบอร์ผู้ติดต่อโทรบ้าน', '02-123-4567', $row['contact_phone']); $t->eq('ชื่ออังกฤษ', ['Sumedho', "O'Test-Smith"], [$row['name_en_first'], $row['name_en_last']]);
        $t->eq('ใช้ที่อยู่เดียวกัน: cur = reg', [$row['reg_line'], $row['reg_province'], $row['reg_district'], $row['reg_subdistrict'], $row['reg_zip']], [$row['cur_line'], $row['cur_province'], $row['cur_district'], $row['cur_subdistrict'], $row['cur_zip']]);
        $t->eq('cur_line ที่ส่งมาถูกทับด้วยที่อยู่ทะเบียนบ้าน', '99 หมู่ 3', $row['cur_line']); $t->eq('ที่อยู่รวม (กรุงเทพฯ)', '99 หมู่ 3 แขวงพระบรมมหาราชวัง เขตพระนคร กรุงเทพมหานคร 10200', $row['address']);
        $t->eq('ข้อมูลบรรพชิต', ['สุเมโธ', 'วัดพระธาตุทดสอบ', 7], [$row['monk_name'], $row['monk_temple'], (int)$row['monk_vassa']]); $t->eq('เพศ/สัญชาติ/เชื้อชาติ/ศาสนา', ['ชาย', 'ไทย', 'ไทย', 'พุทธ'], [$row['gender'], $row['nationality'], $row['ethnicity'], $row['religion']]);
        $t->eq('ครอบครัว', ['นายพ่อ ทดสอบ', '-'], [$row['father_name'], $row['mother_name']]); $t->eq('LINE', 'sumedho.test', $row['line_id']);
        $v = $a->get('/admin/view.php?id=' . $row['id'])->text();
        foreach (['Sumedho', "O'Test-Smith", 'ชาย · ไทย', 'ฉายา สุเมโธ', 'วัดพระธาตุทดสอบ', 'พรรษา 7', 'sumedho.test', 'แขวงพระบรมมหาราชวัง เขตพระนคร กรุงเทพมหานคร 10200', 'นายพ่อ ทดสอบ / -', '1-2340-00000-0'] as $m) $t->has("หลังบ้านแสดง: $m", $v, $m);
        $p = $u->get('/print.php')->text();
        foreach (['Sumedho', 'ฉายา', 'พรรษา', 'แขวงพระบรมมหาราชวัง', 'นายพ่อ ทดสอบ', 'เพศ', 'ศาสนา', '081-234-5678', '02-123-4567', 'ที่อยู่ตามทะเบียนบ้าน', 'ที่อยู่ปัจจุบัน'] as $m) $t->has("ใบสมัครพิมพ์แสดง: $m", $p, $m);
        $csv = $a->get('/admin/index.php?export=csv'); $t->status('ส่งออก CSV ยังทำงาน', $csv, 200); $t->has('CSV มีเบอร์จัดรูปแบบ', $csv->body, '081-234-5678');
        // ผู้สมัครอีกคนใช้ที่อยู่ต่างกัน + เบอร์ต่างประเทศ
        $u2 = $t->registerUser('p4@example.com'); $r = $t->submitApp($u2, 2, ['phone' => '+856 20 1234 5678', 'cur_same' => '', 'cur_line' => '5 ซอย 2', 'cur_province' => 'แพร่', 'cur_district' => 'เมืองแพร่', 'cur_subdistrict' => 'ในเวียง', 'cur_zip' => '54000'], $t->docs());
        $t->redirect('ส่งสำเร็จ (ที่อยู่ต่างกัน)', $r, 'dashboard.php'); $r2 = $t->one('SELECT * FROM applications WHERE id=2'); $t->eq('เบอร์ลาว', '+856 20 1234 5678', $r2['phone']); $t->eq('ที่อยู่ปัจจุบันต่างจากทะเบียนบ้าน', '5 ซอย 2 ตำบลในเวียง อำเภอเมืองแพร่ จังหวัดแพร่ 54000', $r2['address']); $t->eq('ที่อยู่ทะเบียนบ้านคงเดิม', 'แพร่', $r2['reg_province']);
        $b = $u2->get('/dashboard.php'); $t->status('แดชบอร์ดเปิดได้', $b, 200); $t->has('แดชบอร์ดแสดงเบอร์', $b->text(), '+856 20 1234 5678');
        $t->eq('เปิดแก้ไขไม่ได้หลังส่ง', true, str_contains($t->followFlash($u2, $u2->get('/apply.php')), 'ถูกส่งแล้ว'));
    });

    $s->test('อัปเดตฐานข้อมูล: คอลัมน์ข้อมูลส่วนบุคคลที่ขาดถูกเพิ่มให้ (ผู้ใช้ระบบเก่า) โดยไม่ลบข้อมูล', function (T $t) {
        $t->reset(); $a = $t->admin(); $t->makeApplicant(1);
        foreach (['line_id', 'reg_zip', 'father_name'] as $c) $t->exec("ALTER TABLE applications DROP COLUMN $c");
        $p = schema_pending(); foreach (['line_id', 'reg_zip', 'father_name'] as $c) $t->ok("ตรวจพบขาด $c", in_array("applications.$c", $p, true));
        $t->has('แถบเตือนอัปเดต', $a->get('/admin/stats.php')->text(), 'ฐานข้อมูลยังไม่ได้อัปเดต');
        $r = $a->submit('/admin/migrate.php', [], [], '/admin/migrate.php'); $t->has('อัปเดตสำเร็จ', $t->followFlash($a, $r), 'อัปเดตฐานข้อมูลเรียบร้อย');
        $t->eq('ไม่มีรายการค้าง', [], schema_pending()); $t->eq('ข้อมูลเดิมยังอยู่', 1, (int)$t->val('SELECT COUNT(*) FROM applications')); $t->eq('คอลัมน์กลับมาแล้ว (ค่าเริ่มต้นว่าง)', '', (string)$t->val('SELECT line_id FROM applications'));
    });
    $s->test('กรุ๊ปเลือดและโรคประจำตัว: บังคับตอนส่ง ตรวจค่า บันทึก แสดงในหลังบ้าน/ใบสมัครพิมพ์ (ไทย+ต่างชาติ)', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('h1@example.com'); $b = $u->get('/apply.php')->body;
        $t->has('ช่องเลือกกรุ๊ปเลือด', $b, 'name="blood_type"'); foreach (['A', 'B', 'AB', 'O', 'ไม่ทราบ'] as $o) $t->has("ตัวเลือกกรุ๊ปเลือด $o", $b, ">$o</option>"); $t->has('ช่องโรคประจำตัว', $b, 'name="chronic_disease"'); $t->has('ข้อความกำกับการใช้ข้อมูลสุขภาพ', $b, 'เป็นข้อมูลสุขภาพ');
        $r = $t->submitApp($u, 1, ['blood_type' => '', 'chronic_disease' => '']); foreach (['กรุณากรอกกรุ๊ปเลือด', 'กรุณากรอกโรคประจำตัว'] as $m) $t->has("ขาด: $m", $r->text(), $m);
        $r = $t->submitApp($u, 1, ['blood_type' => 'Z']); $t->has('กรุ๊ปเลือดไม่อยู่ในรายการ', $r->text(), 'ตัวเลือกไม่ถูกต้อง'); $r = $t->submitApp($u, 1, ['chronic_disease' => str_repeat('ก', 256)]); $t->has('โรคประจำตัวยาวเกิน', $r->text(), 'ยาวเกินไป (ไม่เกิน 255 ตัวอักษร)');
        $t->eq('ยังเป็นร่าง', 'draft', $t->val('SELECT status FROM applications')); $r = $u->submit('/apply.php', ['action' => 'save', 'blood_type' => 'AB', 'chronic_disease' => 'เบาหวาน']); $t->redirect('บันทึกร่างได้ไม่ต้องครบ', $r, 'apply.php');
        $d = $u->get('/apply.php')->body; $t->ok('กรุ๊ปเลือดกลับมาในฟอร์ม', (bool)preg_match('~<option value="AB" selected>~', $d)); $t->has('โรคประจำตัวกลับมาในฟอร์ม', $d, 'value="เบาหวาน"');
        $r = $t->submitApp($u, 1, ['blood_type' => 'AB', 'chronic_disease' => 'เบาหวาน, ภูมิแพ้']); $t->redirect('ส่งสำเร็จ', $r, 'dashboard.php'); $row = $t->one('SELECT * FROM applications'); $t->eq('บันทึกกรุ๊ปเลือด/โรคประจำตัว', ['AB', 'เบาหวาน, ภูมิแพ้'], [$row['blood_type'], $row['chronic_disease']]);
        $v = $a->get('/admin/view.php?id=' . $row['id'])->text(); $t->has('หลังบ้านแสดงกรุ๊ปเลือด/โรคประจำตัว', $v, 'AB / เบาหวาน, ภูมิแพ้'); $p = $u->get('/print.php')->text(); $t->has('ใบสมัครพิมพ์: กรุ๊ปเลือด', $p, 'กรุ๊ปเลือด'); $t->has('ใบสมัครพิมพ์: โรคประจำตัว', $p, 'เบาหวาน, ภูมิแพ้');
        $dash = $u->get('/dashboard.php')->text(); $t->lacks('แดชบอร์ดไม่แสดงข้อมูลสุขภาพ', $dash, 'เบาหวาน');
        [$f, $fid] = $t->makeForeign(41, ['blood_type' => 'Unknown', 'chronic_disease' => 'Asthma']); $fr = $t->one('SELECT * FROM applications WHERE id=?', [$fid]); $t->eq('ต่างชาติบันทึกค่า', ['Unknown', 'Asthma'], [$fr['blood_type'], $fr['chronic_disease']]);
        $fp = $f->get('/print.php?lang=en')->text(); $t->has('ใบสมัครต่างชาติ: Blood group', $fp, 'Blood group'); $t->has('ใบสมัครต่างชาติ: Unknown', $fp, 'Unknown'); $t->has('ใบสมัครต่างชาติ: Chronic illness Asthma', $fp, 'Asthma'); $t->has('หลังบ้านต่างชาติแสดง', $a->get('/admin/view.php?id=' . $fid)->text(), 'ไม่ทราบ / Asthma');
        $r = $f->get('/apply.php?lang=en'); $t->ok('ต่างชาติ (ส่งแล้ว) เปิดแก้ไขไม่ได้', in_array($r->status, [200, 302], true));
        $u2 = $t->registerUser('h2@example.com', 'Eng Two', 'Passw0rdX', 'en'); $r = $u2->submit('/apply.php', $t->appFormForeign(42, ['blood_type' => '', 'chronic_disease' => '']), $t->docsForeign()); $t->has('ต่างชาติ: ต้องกรอก Blood group', $r->text(), 'Please enter: blood group'); $t->has('ต่างชาติ: ต้องกรอก chronic illness', $r->text(), 'Please enter: chronic illness (enter "None" if you have none)');
        $t->exec('ALTER TABLE applications DROP COLUMN blood_type'); $t->ok('migrate ตรวจพบคอลัมน์ที่ขาด', in_array('applications.blood_type', schema_pending(), true)); schema_migrate(); $t->eq('migrate เติมคอลัมน์แล้ว', [], schema_pending());
    });
    $s->test('ข้อมูลบรรพชิตเพิ่มเติม: บังคับ (ชื่อเดิม วันบวช อุปัชฌาย์ ที่อยู่วัด) + ไม่บังคับ (นักธรรม เปรียญธรรม นิกาย หนังสือเจ้าอาวาส)', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('m9@example.com'); $monk = $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]);
        $b = $u->get('/apply.php')->body; foreach (['lay_first_name', 'lay_last_name', 'monk_ordain_date', 'monk_preceptor', 'monk_temple_addr', 'monk_temple_province', 'naktham', 'parian', 'nikaya', 'abbot'] as $n) $t->has("ฟอร์มมีช่อง $n", $b, 'name="' . $n . '"');
        $blank = ['lay_first_name' => '', 'lay_last_name' => '', 'monk_ordain_date' => '', 'monk_preceptor' => '', 'monk_temple_addr' => '', 'monk_temple_province' => ''];
        $r = $t->submitApp($u, 1, ['prefix' => 'พระ'] + $blank, $monk); foreach (['กรุณากรอกชื่อเดิมก่อนบวช', 'กรุณากรอกนามสกุลเดิมก่อนบวช', 'กรุณากรอกวันที่บรรพชา/อุปสมบท', 'กรุณากรอกพระอุปัชฌาย์', 'กรุณากรอกจังหวัดที่ตั้งวัด', 'กรุณากรอกที่อยู่วัดที่จำพรรษา'] as $m) $t->has("พระต้องกรอก: $m", $r->text(), $m);
        $r = $t->submitApp($u, 1, ['prefix' => 'สามเณร'] + $blank, $monk); $t->has('สามเณรก็ต้องกรอก', $r->text(), 'กรุณากรอกพระอุปัชฌาย์');
        $r = $t->submitApp($u, 1, ['prefix' => 'นาย'] + $blank, $t->docs()); $t->redirect('ฆราวาสไม่ต้องกรอกข้อมูลบรรพชิตเลย', $r, 'dashboard.php');
        $t->exec("UPDATE applications SET status='draft', submitted_at=NULL"); $u2 = $t->registerUser('m10@example.com');
        foreach ([['monk_ordain_date' => '2999-01-01'], ['monk_ordain_date' => '2005-01-01', 'birth_date' => '2010-01-01'], ['monk_ordain_date' => 'abc'], ['naktham' => 'นักธรรมพิเศษ'], ['parian' => 'Parian 12'], ['nikaya' => 'x'], ['monk_preceptor' => str_repeat('ก', 191)]] as $bad) {
            $r = $t->submitApp($u2, 2, ['prefix' => 'พระ'] + $bad, $monk); $k = array_key_first($bad); $t->ok("ปฏิเสธ $k", str_contains($r->text(), 'ไม่ถูกต้อง') || str_contains($r->text(), 'ยาวเกินไป'), $k);
        }
        // ส่งสำเร็จพร้อมข้อมูลไม่บังคับ + ไฟล์หนังสือเจ้าอาวาส
        $r = $t->submitApp($u2, 2, ['prefix' => 'พระ', 'monk_ordain_date' => '2021-05-01', 'monk_preceptor' => 'พระครูสมาธิ วัดพระธาตุ', 'lay_first_name' => 'สมศักดิ์', 'lay_last_name' => 'ใจดี', 'monk_temple_addr' => '9 ต.ในเวียง อ.เมือง', 'monk_temple_province' => 'แพร่', 'naktham' => 'Naktham Tho', 'parian' => 'Parian 5', 'nikaya' => 'Dhammayut'], $monk + ['abbot' => ['a.pdf', $t->pdf(), 'application/pdf']]);
        $t->redirect('พระส่งสำเร็จ', $r, 'dashboard.php'); $row = $t->one('SELECT * FROM applications WHERE user_id=(SELECT id FROM users WHERE email=?)', ['m10@example.com']);
        $t->eq('บันทึกข้อมูลบรรพชิต', ['2021-05-01', 'พระครูสมาธิ วัดพระธาตุ', 'สมศักดิ์', 'ใจดี', '9 ต.ในเวียง อ.เมือง', 'แพร่', 'Naktham Tho', 'Parian 5', 'Dhammayut'], [$row['monk_ordain_date'], $row['monk_preceptor'], $row['lay_first_name'], $row['lay_last_name'], $row['monk_temple_addr'], $row['monk_temple_province'], $row['naktham'], $row['parian'], $row['nikaya']]);
        $t->ok('เก็บไฟล์หนังสือเจ้าอาวาส', (bool)preg_match('/^abbot_[0-9a-f]{16}\.pdf$/', (string)$row['doc_abbot']));
        $t->status('เจ้าหน้าที่เปิดไฟล์หนังสือเจ้าอาวาส', $a->get('/file.php?a=' . $row['id'] . '&t=abbot'), 200); $t->status('เจ้าของเปิดได้', $u2->get('/file.php?a=' . $row['id'] . '&t=abbot'), 200); $t->status('ผู้สมัครอื่นเปิดไม่ได้', $u->get('/file.php?a=' . $row['id'] . '&t=abbot'), 404);
        $v = $a->get('/admin/view.php?id=' . $row['id']); $x = $v->text(); foreach (['สมศักดิ์ ใจดี', 'พระครูสมาธิ วัดพระธาตุ', '9 ต.ในเวียง อ.เมือง แพร่', 'นักธรรมโท', 'เปรียญธรรม ๕ ประโยค', 'ธรรมยุต'] as $m) $t->has("หลังบ้าน: $m", $x, $m); $t->has('หลังบ้านมีลิงก์ดูหนังสือเจ้าอาวาส', $v->body, 't=abbot');
        $p = $u2->get('/print.php')->text(); foreach (['ชื่อเดิมก่อนบวช', 'สมศักดิ์ ใจดี', 'พระอุปัชฌาย์', 'พระครูสมาธิ วัดพระธาตุ', 'วัดที่จำพรรษา', 'นักธรรมโท'] as $m) $t->has("ใบสมัครพิมพ์: $m", $p, $m);
        $pe = $u2->get('/print.php?lang=en')->text(); foreach (['Lay name', 'Preceptor', 'Temple address', 'Naktham Tho'] as $m) $t->has("ใบสมัครพิมพ์ EN: $m", $pe, $m);
        // เปลี่ยนจากพระเป็นฆราวาสในร่าง → ข้อมูลบรรพชิตถูกล้าง
        $u3 = $t->registerUser('m11@example.com'); $u3->submit('/apply.php', ['action' => 'save', 'prefix' => 'พระ', 'monk_preceptor' => 'xx', 'naktham' => 'Naktham Ek', 'lay_first_name' => 'ก', 'monk_temple_addr' => 'y']); $u3->submit('/apply.php', ['action' => 'save', 'prefix' => 'นาย', 'monk_preceptor' => 'xx', 'naktham' => 'Naktham Ek']);
        $d = $t->one('SELECT * FROM applications WHERE user_id=(SELECT id FROM users WHERE email=?)', ['m11@example.com']); $t->eq('เปลี่ยนเป็นฆราวาส → ล้างข้อมูลบรรพชิต', ['', '', '', '', null], [$d['monk_preceptor'], $d['naktham'], $d['lay_first_name'], $d['monk_temple_addr'], $d['monk_ordain_date']]);
        // ต่างชาติ: Venerable ต้องกรอก
        $e = $t->registerUser('m12@example.com', 'Ven Test', 'Passw0rdX', 'en'); $r = $e->submit('/apply.php', $t->appFormForeign(77, ['prefix_f' => 'Venerable', 'monk_name' => 'Dhammadipa', 'monk_temple' => 'Wat Test', 'monk_vassa' => '3']), $t->docsForeign(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']]));
        foreach (['Please enter: lay first name (before ordination)', 'Please enter: ordination date', 'Please enter: preceptor (name and affiliation)', 'Please enter: address of the temple where you stay', 'Please enter: province / state of the temple'] as $m) $t->has("Venerable ต้องกรอก: $m", $r->text(), $m);
    });
};

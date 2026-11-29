<?php
/** @group 15. ค่าใช้จ่ายตลอดหลักสูตร (ตารางค่าธรรมเนียม ปีการศึกษา 2570) และมาสคอต */
return function (Suite $s) {
    $s->test('ข้อมูลค่าธรรมเนียม: ตรงตามประกาศ และตัวเลขสอดคล้องกัน', function (T $t) {
        $d = fee_data();
        $t->eq('4 กลุ่มตาราง', ['bachelor_weekday', 'bachelor_weekend', 'master', 'doctor'], array_keys($d));
        $t->eq('ปริญญาตรี จันทร์–ศุกร์ 4 สาขา', 4, count($d['bachelor_weekday']['rows'])); $t->eq('ปริญญาตรี เสาร์–อาทิตย์ 4 แถว', 4, count($d['bachelor_weekend']['rows']));
        $by = []; foreach ($d as $g) foreach ($g['rows'] as $r) $by[$r['program']] = $r;
        $t->eq('พระพุทธศาสนา (ตรี) ภาคละ 1,500 ตลอด 12,000', [1500, 12000], [$by['พระพุทธศาสนา']['term'][1], $by['พระพุทธศาสนา']['total'][1]]);
        $t->eq('รัฐศาสตร์ (ตรี ปกติ)', [[4500, 6000], [3000, 4000], [33000, 44000]], [$by['รัฐศาสตร์']['term'], $by['รัฐศาสตร์']['summer'], $by['รัฐศาสตร์']['total']]);
        $t->eq('สังคมศึกษา', [[4500, 6000], [3000, 4000], [34500, 46000]], [$by['สังคมศึกษา']['term'], $by['สังคมศึกษา']['summer'], $by['สังคมศึกษา']['total']]);
        $t->eq('การสอนภาษาอังกฤษ (ไม่มีภาคฤดูร้อน)', [[4500, 6000], [null, null], [31500, 42000]], [$by['การสอนภาษาอังกฤษ']['term'], $by['การสอนภาษาอังกฤษ']['summer'], $by['การสอนภาษาอังกฤษ']['total']]);
        $t->eq('นิติศาสตร์ 4 ปี (เสาร์–อาทิตย์)', [[6000, 6500], [6000, 6500], 65000], [$by['นิติศาสตร์ (4 ปี)']['term'], $by['นิติศาสตร์ (4 ปี)']['summer'], $by['นิติศาสตร์ (4 ปี)']['total'][1]]);
        $t->eq('นิติศาสตร์ เทียบโอน', [[8000, 10000], [8000, 10000], 70000], [$by['นิติศาสตร์ (เทียบโอน)']['term'], $by['นิติศาสตร์ (เทียบโอน)']['summer'], $by['นิติศาสตร์ (เทียบโอน)']['total'][1]]);
        $t->eq('รัฐศาสตร์ 4 ปี (เสาร์–อาทิตย์)', [[6500, 6500], [6500, 6500], 65000], [$by['รัฐศาสตร์ (4 ปี)']['term'], $by['รัฐศาสตร์ (4 ปี)']['summer'], $by['รัฐศาสตร์ (4 ปี)']['total'][1]]);
        $t->eq('รัฐศาสตร์ เทียบโอน', [[7500, 7500], [7500, 7500], 52500], [$by['รัฐศาสตร์ (เทียบโอน)']['term'], $by['รัฐศาสตร์ (เทียบโอน)']['summer'], $by['รัฐศาสตร์ (เทียบโอน)']['total'][1]]);
        $t->eq('พระพุทธมหาบัณฑิต 4 ภาค × 10,000 = 40,000', [4, 10000, 40000], [$by['พระพุทธมหาบัณฑิต']['terms'], $by['พระพุทธมหาบัณฑิต']['per_term'], $by['พระพุทธมหาบัณฑิต']['total']]);
        $t->eq('รัฐศาสตรมหาบัณฑิต 5 ภาค × 16,000 = 80,000', [5, 16000, 80000], [$by['รัฐศาสตรมหาบัณฑิต']['terms'], $by['รัฐศาสตรมหาบัณฑิต']['per_term'], $by['รัฐศาสตรมหาบัณฑิต']['total']]);
        $t->eq('ดุษฎีบัณฑิต 6 ภาค × 28,000 + ดุษฎีนิพนธ์ 54,000 = 222,000', [6, 28000, 54000, 222000], [$by['พระพุทธศาสตรดุษฎีบัณฑิต']['terms'], $by['พระพุทธศาสตรดุษฎีบัณฑิต']['per_term'], $by['พระพุทธศาสตรดุษฎีบัณฑิต']['thesis'], $by['พระพุทธศาสตรดุษฎีบัณฑิต']['total']]);
        foreach (['พระพุทธมหาบัณฑิต', 'รัฐศาสตรมหาบัณฑิต', 'พระพุทธศาสตรดุษฎีบัณฑิต'] as $n) { $r = $by[$n]; $t->eq("$n: ผลรวมตรงกับตลอดหลักสูตร", $r['total'], $r['terms'] * $r['per_term'] + ($r['thesis'] ?? 0)); }
        foreach ($d['bachelor_weekday']['rows'] + $d['bachelor_weekend']['rows'] as $r) if ($r['term'][0] !== null) $t->ok($r['program'] . ': บรรพชิตไม่แพงกว่าคฤหัสถ์', $r['term'][0] <= $r['term'][1] && ($r['total'][0] ?? 0) <= $r['total'][1]);
        $t->eq('ช่วงค่าใช้จ่ายสรุป', ['ปริญญาตรี' => ['min' => 12000, 'max' => 70000], 'ปริญญาโท' => ['min' => 40000, 'max' => 80000], 'ปริญญาเอก' => ['min' => 222000, 'max' => 222000]], fee_ranges());
        $t->eq('รูปแบบตัวเลข', ['-', '1,500', '33,000 / 44,000', '12,000'], [fee_baht(null), fee_baht(1500), fee_total_text($by['รัฐศาสตร์']), fee_total_text($by['พระพุทธศาสนา'])]);
    });

    $s->test('หน้าค่าใช้จ่าย: ตาราง 4 กลุ่ม เมนู หน้าแรก กล่องในฟอร์มสมัครตามสาขา', function (T $t) {
        $t->reset(); $c = $t->client(); $r = $c->get('/fees.php'); $t->status('เปิดได้โดยไม่ต้องล็อกอิน', $r, 200); $x = $r->text();
        foreach (['ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐', 'ระดับปริญญาตรี — ภาคปกติ (จันทร์–ศุกร์)', 'ระดับปริญญาตรี — ภาคพิเศษ (เสาร์–อาทิตย์)', 'ระดับปริญญาโท', 'ระดับปริญญาเอก', 'ไม่รวมค่าสมัครสอบ', 'พระพุทธมหาบัณฑิต', 'รัฐศาสตรมหาบัณฑิต', 'พระพุทธศาสตรดุษฎีบัณฑิต', 'บัณฑิตวิทยาลัย', 'ค่าดุษฎีนิพนธ์',
                  '33,000 / 44,000', '34,500 / 46,000', '31,500 / 42,000', '12,000', '65,000', '70,000', '52,500', '40,000', '80,000', '222,000', '54,000', '28,000', 'นิติศาสตร์ (เทียบโอน)', 'รัฐศาสตร์ (4 ปี)'] as $m) $t->has("หน้าค่าใช้จ่ายมี: $m", $x, $m);
        $t->eq('มีตาราง 4 ตาราง', 4, substr_count($r->body, '<table')); $t->has('ตารางเลื่อนแนวนอนได้บนมือถือ', $r->body, 'overflow-x-auto');
        $idx = $c->get('/index.php'); $t->ok('เมนูมีลิงก์ค่าใช้จ่าย', str_contains($idx->body, 'fees.php')); $t->has('หน้าแรกสรุปค่าใช้จ่ายปริญญาตรี', $idx->text(), '12,000 – 70,000'); $t->has('หน้าแรกสรุปปริญญาโท', $idx->text(), '40,000 – 80,000'); $t->has('หน้าแรกสรุปปริญญาเอก', $idx->text(), '222,000'); $t->has('ลิงก์ไปตารางเต็ม', $idx->body, 'fees.php');
        $u = $t->registerUser('f1@example.com'); $b = $u->get('/apply.php')->body;
        $t->has('มีกล่องค่าใช้จ่ายในฟอร์ม', $b, 'id="feeBox"'); $t->eq('มีรายการค่าใช้จ่ายครบ 8 สาขา', 8, substr_count($b, 'data-fee-for="'));
        $t->ok('สาขา 1 (พุทธ ตรี): ตลอดหลักสูตร 12,000', (bool)preg_match('~data-fee-for="1"[^>]*>.*?ตลอดหลักสูตร 12,000 บาท~su', $b));
        $t->ok('สาขา 4 (รัฐศาสตร์ ตรี): 3 บรรทัด (ปกติ + เสาร์–อาทิตย์ 4 ปี/เทียบโอน)', (bool)preg_match('~data-fee-for="4"[^>]*>((?:<li>.*?</li>){3})</ul>~su', $b));
        $t->has('บรรทัดภาคพิเศษ', $b, 'ภาคพิเศษ (เสาร์–อาทิตย์) · เทียบโอน'); $t->has('ปริญญาเอก: ค่าดุษฎีนิพนธ์', $b, '+ ค่าดุษฎีนิพนธ์ 54,000 บาท'); $t->has('ปริญญาโท: 4 ภาคการศึกษา', $b, 'พระพุทธมหาบัณฑิต: 4 ภาคการศึกษา ภาคการศึกษาละ 10,000 บาท');
        $lines = fee_summary_lines(['level' => 'ปริญญาตรี', 'name' => 'สาขาวิชานิติศาสตร์']); $t->eq('นิติศาสตร์ 2 บรรทัด (4 ปี/เทียบโอน)', 2, count($lines)); $t->eq('สาขาที่ไม่มีข้อมูลค่าธรรมเนียม', [], fee_summary_lines(['level' => 'ปริญญาตรี', 'name' => 'สาขาวิชาไม่มีอยู่']));
        $t->has('ลิงก์ในกล่องไปหน้าตาราง', $b, 'ดูตารางค่าธรรมเนียมทั้งหมด');
        $t->exec("UPDATE programs SET name='สาขาวิชาพยาบาลศาสตร์', faculty='คณะพยาบาลศาสตร์' WHERE id=2"); $b = $u->get('/apply.php')->body; $t->eq('สาขาที่ไม่มีในตารางไม่แสดงกล่อง (เหลือ 7)', 7, substr_count($b, 'data-fee-for="'));
    });

    $s->test('มาสคอต (จาก page-mascot ตาม Formsmith): ไฟล์ภาพ สคริปต์ ตัวเลือก และไม่โผล่ในหลังบ้าน/เอกสารพิมพ์', function (T $t) {
        $t->reset(); $c = $t->client(); $a = $t->admin(); $u = $t->registerUser('m1@example.com');
        foreach (['fox', 'cat', 'otter', 'panda', 'penguin', 'bunny'] as $n) foreach (['directions', 'reactions'] as $k) { $r = $c->get("/assets/mascots/$n-$k.webp"); $t->status("ภาพ $n-$k", $r, 200); $t->ok("เป็นไฟล์ WebP: $n-$k", str_starts_with($r->body, 'RIFF') && substr($r->body, 8, 4) === 'WEBP'); }
        $t->has('มีไฟล์สัญญาอนุญาต MIT', $c->get('/assets/mascots/LICENSE.txt')->body, 'Kamran Ahmed'); $js = $c->get('/assets/js/mascot.js'); $t->status('สคริปต์เสิร์ฟได้', $js, 200); $t->has('อ้างอิง page-mascot', $js->body, 'github.com/nilbuild/page-mascot'); $t->has('API', $js->body, 'window.Mascot');
        foreach (['/index.php' => $c, '/fees.php' => $c, '/login.php' => $c, '/register.php' => $c, '/dashboard.php' => $u, '/apply.php' => $u] as $p => $cl) {
            $b = $cl->get($p)->body; $t->has("มีที่วางมาสคอต: $p", $b, 'id="mascot-host"'); $t->has("โหลดสคริปต์มาสคอต: $p", $b, 'assets/js/mascot.js'); $t->has("ตัวเลือกมาสคอต: $p", $b, 'id="mascotSelect"'); $t->has("ที่อยู่ภาพ: $p", $b, 'data-dir="' . '/assets/mascots/"');
        }
        $b = $c->get('/index.php')->body; foreach (['จิ้งจอก', 'แมว', 'นากน้ำ', 'แพนด้า', 'เพนกวิน', 'กระต่าย'] as $n) $t->has("ตัวเลือก $n", $b, ">$n</option>"); $t->has('ตัวเลือกปิด', $b, '<option value="off">ปิด</option>'); $t->has('ซ่อนบนกระดาษ', $b, 'print:hidden');
        foreach (['/admin/index.php', '/admin/stats.php', '/admin/check.php'] as $p) { $b = $a->get($p)->body; $t->lacks("หลังบ้านไม่มีมาสคอต: $p", $b, 'id="mascot-host"'); $t->lacks("หลังบ้านไม่มีตัวเลือกมาสคอต: $p", $b, 'mascotSelect'); }
        $t->lacks('หน้าล็อกอินเจ้าหน้าที่ไม่มีมาสคอต', $t->client()->get('/admin/login.php')->body, 'id="mascot-host"');
        [$pu, $pid] = $t->makeApplicant(1); $t->lacks('เอกสารพิมพ์ไม่มีมาสคอต', $pu->get('/print.php')->body, 'mascot'); $t->has('แจ้งสถานะ flash ให้มาสคอตแสดงอารมณ์', $c->get('/index.php')->body, "Mascot.react({success:'heart',error:'surprised',warning:'bashful'}");
        $t->has('THIRD_PARTY เอ่ยถึง page-mascot', (string)file_get_contents(APP_ROOT . '/THIRD_PARTY.md'), 'page-mascot');
    });
    $s->test('ผู้รับผิดชอบการรับสมัคร: แสดงท้ายเว็บและท้ายอีเมล (ไทย/อังกฤษ) เมื่อตั้งค่า', function (T $t) {
        $t->reset(); $c = $t->client();
        foreach (['/index.php', '/fees.php'] as $pg) { $t->lacks("ยังไม่ตั้งชื่อ → ไม่แสดง ($pg)", $c->get($pg)->text(), 'ผู้รับผิดชอบการรับสมัคร'); $t->lacks("ยังไม่ตั้งชื่อ → ไม่แสดง EN ($pg)", $c->get("$pg?lang=en")->text(), 'Admissions officer in charge'); }
        $t->setConfig(['contact.person' => 'นางสาวสมหญิง ใจดี (นักวิชาการศึกษา)', 'contact.person_en' => 'Ms. Somying Jaidee (Academic Officer)', 'contact.person_phone' => '054-646585 ต่อ 12', 'contact.person_email' => 'somying@mcu.ac.th']);
        $th = $c->get('/index.php?lang=th')->text(); foreach (['ผู้รับผิดชอบการรับสมัคร:', 'นางสาวสมหญิง ใจดี (นักวิชาการศึกษา)', 'โทร. 054-646585 ต่อ 12', 'somying@mcu.ac.th'] as $m) $t->has("ท้ายเว็บ (ไทย): $m", $th, $m);
        $en = $c->get('/index.php?lang=en')->text(); foreach (['Admissions officer in charge:', 'Ms. Somying Jaidee (Academic Officer)', 'Tel. 054-646585 ต่อ 12', 'somying@mcu.ac.th'] as $m) $t->has("ท้ายเว็บ (EN): $m", $en, $m); $t->lacks('EN ไม่ใช้ชื่อไทย', $en, 'นางสาวสมหญิง');
        $t->setConfig(['contact.person_phone' => '', 'contact.person_email' => '']); $x = $c->get('/index.php?lang=th')->text();
        $t->ok('โทร/อีเมลว่าง → ใช้ของหน่วยงาน', substr_count($x, '054-000000') >= 2 && substr_count($x, 'admission@example.com') >= 2);
        $t->setConfig(['contact.person_phone' => '054-646585 ต่อ 12', 'contact.person_email' => 'somying@mcu.ac.th']);
        $a = $t->admin(); $t->has('หลังบ้านก็แสดง (ไทย)', $a->get('/admin/index.php')->text(), 'ผู้รับผิดชอบการรับสมัคร: นางสาวสมหญิง');
        // อีเมล: ไทย + อังกฤษ
        $t->clearMail(); $t->registerUser('rp1@example.com', 'คุณไทย'); $m = $t->mailsTo('rp1@example.com'); $t->ok('อีเมลไทยมีผู้รับผิดชอบ', str_contains(($m[0]['html'] ?? ''), 'ผู้รับผิดชอบการรับสมัคร: </b>นางสาวสมหญิง ใจดี') && str_contains($m[0]['text'] . $m[0]['html'], 'somying@mcu.ac.th'));
        $t->registerUser('rp2@example.com', 'Mr English', 'Passw0rdX', 'en'); $m = $t->mailsTo('rp2@example.com'); $t->ok('อีเมลอังกฤษมีผู้รับผิดชอบ (ชื่ออังกฤษ)', str_contains(($m[0]['html'] ?? ''), 'Admissions officer in charge: </b>Ms. Somying Jaidee (Academic Officer)') && !str_contains($m[0]['html'], 'นางสาวสมหญิง'));
    });
};

<?php
/** @group 19. หน้าแรก: กำหนดการรับสมัคร ๓ รอบ คุณสมบัติ สวัสดิการ ช่องทางติดต่อ */
return function (Suite $s) {
    $s->test('รอบรับสมัคร: ค่าเริ่มต้นตามประกาศ / หารอบปัจจุบัน / ปรับด้วย config', function (T $t) {
        $r = admission_rounds();
        $t->eq('3 รอบตามประกาศ', [[1, '2026-09-01', '2026-11-22'], [2, '2026-11-23', '2027-03-21'], [3, '2027-03-22', '2027-05-23']], $r);
        $at = fn(string $d) => admission_round_now(strtotime($d));
        $t->eq('1 ก.ย. 2569 = รอบ 1', 0, $at('2026-09-01 00:00:00')); $t->eq('22 พ.ย. 2569 สิ้นวัน = รอบ 1', 0, $at('2026-11-22 23:59:59'));
        $t->eq('23 พ.ย. 2569 = รอบ 2', 1, $at('2026-11-23 00:00:00')); $t->eq('22 มี.ค. 2570 = รอบ 3', 2, $at('2027-03-22 12:00:00')); $t->eq('23 พ.ค. 2570 = รอบ 3', 2, $at('2027-05-23 23:59:59'));
        $t->eq('ก่อนเปิด = ไม่อยู่ในรอบ', null, $at('2026-08-31 23:59:59')); $t->eq('หลังปิด = ไม่อยู่ในรอบ', null, $at('2027-05-24 00:00:00'));
        $GLOBALS['CFG']['cycle']['rounds'] = [[1, '2027-01-01', '2027-01-31'], ['x', 'ไม่ใช่วันที่', '2027-02-01']];
        $t->eq('config ใช้แทนค่าเริ่มต้น และข้ามแถวที่วันที่ผิด', [[1, '2027-01-01', '2027-01-31']], admission_rounds());
        $GLOBALS['CFG']['cycle']['rounds'] = [['bad']]; $t->eq('config ผิดรูป → ใช้ค่าเริ่มต้น', 3, count(admission_rounds()));
        unset($GLOBALS['CFG']['cycle']['rounds']);
    });

    $s->test('หน้าแรก: แสดงรอบ คุณสมบัติ สวัสดิการ ติดต่อ (ไทย/อังกฤษ) และกลุ่มหลักสูตรตามวันเรียน', function (T $t) {
        $t->reset(); $c = $t->client(); $r = $c->get('/index.php'); $t->status('เปิดได้', $r, 200); $x = $r->text();
        foreach (['รอบที่ 1', 'รอบที่ 2', 'รอบที่ 3', '1 ก.ย. 2569', '22 พ.ย. 2569', '23 พ.ย. 2569', '21 มี.ค. 2570', '22 มี.ค. 2570', '23 พ.ค. 2570'] as $n) $t->has("แสดง $n", $x, $n);
        foreach (['ผู้จบ ม.6, กศน., ปวช., ปวส. หรือเทียบเท่า', 'ผู้สอบได้ ป.ธ.๓ ขึ้นไป', 'คุรุสภา', 'เนติบัณฑิตยสภา', 'ฟรีอาหารกลางวัน (ทุกวันอังคาร)', 'รถรับ-ส่งฟรี', 'กองทุนกู้ยืมเพื่อการศึกษา (กยศ.)', 'ห้องเรียนศาลจำลอง', 'หอพักนิสิต'] as $n) $t->has("แสดง $n", $x, $n);
        $t->has('ช่องทางติดต่อ: เว็บ', $r->body, 'phrae.mcu.ac.th'); $t->has('ช่องทางติดต่อ: Facebook', $x, 'มจร วิทยาเขตแพร่'); $t->has('มีแถบสอบถามเพิ่มเติม', $x, 'สอบถามเพิ่มเติม');
        $t->has('มีกลุ่มหลักสูตร', $r->body, 'id="programme-groups"'); foreach (fee_defaults() as $g) $t->has('กลุ่ม: ' . $g['title'], $x, $g['title']);
        $en = $c->get('/index.php?lang=en')->text();
        foreach (['Round 1', 'Round 3', '1 Sep 2026', '23 May 2027', 'Eligibility', 'Welfare and facilities', 'Free lunch (every Tuesday)', 'Free shuttle service', 'Mock-court classroom', 'Contact us', 'MCU Phrae Campus'] as $n) $t->has("EN: $n", $en, $n);
        $t->ok('หน้าอังกฤษไม่มีอักษรไทยในส่วนใหม่', !preg_match('/รอบที่|คุณสมบัติผู้สมัคร|สวัสดิการ/u', $en));
    });
    $s->test('ป.บัณฑิต (วิชาชีพครู): แสดงในหน้าแรก/ฟอร์มสมัคร ไทย–อังกฤษ และไม่มีกล่องค่าใช้จ่ายเมื่อยังไม่ตั้งค่าเทอม', function (T $t) {
        $t->reset();
        $t->exec("INSERT INTO programs (name, level, faculty, name_en, faculty_en, sort_order) VALUES ('ป.บัณฑิต (วิชาชีพครู)', 'ประกาศนียบัตรบัณฑิต', 'คณะครุศาสตร์', 'Graduate Diploma in Teaching Profession', 'Faculty of Education', 9)");
        $id = (int)$t->val("SELECT id FROM programs WHERE name='ป.บัณฑิต (วิชาชีพครู)'"); $c = $t->client();
        $th = $c->get('/index.php')->text(); $t->has('หน้าแรกไทย: ชื่อหลักสูตร', $th, 'ป.บัณฑิต (วิชาชีพครู)'); $t->has('หน้าแรกไทย: ระดับ', $th, 'ประกาศนียบัตรบัณฑิต');
        $en = $c->get('/index.php?lang=en')->text(); $t->has('หน้าแรกอังกฤษ: ชื่อ', $en, 'Graduate Diploma in Teaching Profession'); $t->has('หน้าแรกอังกฤษ: ระดับ', $en, 'Graduate diploma'); $t->lacks('หน้าแรกอังกฤษ: ไม่มี ป.บัณฑิต ภาษาไทย', $en, 'ป.บัณฑิต');
        $u = $t->registerUser('pbt@example.com'); $b = $u->get('/apply.php')->body;
        $t->ok('ฟอร์มสมัครเลือกหลักสูตรนี้ได้', (bool)preg_match('~<option value="' . $id . '"[^>]*>[^<]*ป.บัณฑิต~u', $b)); $t->lacks('ยังไม่มีค่าเทอม → ไม่มีกล่องค่าใช้จ่ายของหลักสูตรนี้', $b, 'data-fee-for="' . $id . '"');
        $t->status('ฟอร์มสมัครอังกฤษเปิดได้', $u->get('/apply.php?lang=en'), 200);
    });
};

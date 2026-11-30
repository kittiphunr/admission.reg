<?php
/** @group 27. ผู้สมัครไทย: วุฒิที่จบ/ปีที่จบ (พ.ศ.) และความต้องการพิเศษ */
return function (Suite $s) {
    $s->test('ฟอร์มมีช่องใหม่ · วุฒิและปีที่จบบังคับสำหรับผู้สมัครไทย · ปีที่จบเป็น พ.ศ. และตรวจรูปแบบ', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('ed1@example.com');
        $b = $u->get('/apply.php?lang=th')->body; foreach (['prev_edu_level_t', 'grad_year_t', 'special_needs', 'special_needs_note'] as $n) $t->has("ฟอร์มมีช่อง $n", $b, 'name="' . $n . '"');
        $t->ok('ไม่มี id ซ้ำของช่องใหม่', substr_count($b, 'id="prev_edu_level_t"') === 1 && substr_count($b, 'id="grad_year_t"') === 1 && substr_count($b, 'id="special_needs"') === 1);
        $r = $t->submitApp($u, 1, ['prev_edu_level_t' => '', 'grad_year_t' => '']); $x = $r->text(); $t->has('ต้องเลือกวุฒิ', $x, 'กรุณากรอกระดับการศึกษาที่จบ'); $t->has('ต้องกรอกปีที่จบ', $x, 'กรุณากรอกปีที่จบการศึกษา');
        foreach (['2400', '3000', 'abc', '25'] as $bad) { $r = $t->submitApp($u, 1, ['grad_year_t' => $bad]); $t->has("ปีที่จบ $bad ไม่ถูกต้อง", $r->text(), 'ปีที่จบ (พ.ศ.) ไม่ถูกต้อง'); }
        $r = $t->submitApp($u, 1, ['prev_edu_level_t' => 'PhD']); $t->has('วุฒิที่ไม่มีในรายการถูกปฏิเสธ', $r->text(), 'ตัวเลือกไม่ถูกต้อง');
        $r = $t->submitApp($u, 1, ['special_needs' => 'Teleport']); $t->has('ความต้องการพิเศษที่ไม่มีในรายการถูกปฏิเสธ', $r->text(), 'ตัวเลือกไม่ถูกต้อง');
    });
    $s->test('บันทึก: ปีที่จบเก็บเป็น ค.ศ. · ความต้องการพิเศษแสดงในหลังบ้านและใบสมัครพิมพ์ · ไม่มีความต้องการ = ล้างหมายเหตุ', function (T $t) {
        $t->reset(); $a = $t->admin(); $u = $t->registerUser('ed2@example.com');
        $u->submit('/apply.php', ['action' => 'save', 'prev_edu_level_t' => 'Pali', 'grad_year_t' => '2565']); $f = $u->get('/apply.php?lang=th')->body; $t->ok('ฟอร์มแสดงปีที่จบเป็น พ.ศ. หลังบันทึกร่าง', (bool)preg_match('/name="grad_year_t"[^>]*value="2565"/', $f) || (bool)preg_match('/value="2565"[^>]*name="grad_year_t"/', $f));
        $r = $t->submitApp($u, 2, ['prev_edu_level_t' => 'Pali', 'grad_year_t' => '2565', 'special_needs' => 'Vision', 'special_needs_note' => 'ข้อสอบตัวพิมพ์ใหญ่ ที่นั่งหน้าห้อง']);
        $t->redirect('ส่งสำเร็จ', $r, 'dashboard.php'); $row = $t->one('SELECT * FROM applications WHERE user_id=(SELECT id FROM users WHERE email=?)', ['ed2@example.com']);
        $t->eq('เก็บวุฒิ/ปีที่จบ (ค.ศ.)/ความต้องการพิเศษ', ['Pali', '2022', 'Vision', 'ข้อสอบตัวพิมพ์ใหญ่ ที่นั่งหน้าห้อง'], [$row['prev_edu_level'], $row['grad_year'], $row['special_needs'], $row['special_needs_note']]);
        $x = $a->get('/admin/view.php?id=' . $row['id'])->text(); foreach (['เปรียญธรรม (ป.ธ.) / นักธรรม', '2565', 'ด้านการมองเห็น', 'ข้อสอบตัวพิมพ์ใหญ่ ที่นั่งหน้าห้อง'] as $m) $t->has("หลังบ้านแสดง $m", $x, $m);
        $p = $u->get('/print.php?lang=th')->text(); foreach (['ระดับการศึกษาที่จบ', 'ปีที่จบ', '2565', 'ความต้องการพิเศษ', 'ด้านการมองเห็น'] as $m) $t->has("ใบสมัครพิมพ์: $m", $p, $m);
        $pe = $u->get('/print.php?lang=en')->text(); foreach (['Level completed', 'Special needs', 'Vision'] as $m) $t->has("ใบสมัครพิมพ์ EN: $m", $pe, $m);
        $t->exec("UPDATE applications SET status='draft', submitted_at=NULL"); $u->submit('/apply.php', ['action' => 'save', 'special_needs' => 'None', 'special_needs_note' => 'ลืมลบ']);
        $d = $t->one('SELECT * FROM applications WHERE id=?', [$row['id']]); $t->eq('ไม่มีความต้องการพิเศษ → ล้างหมายเหตุ', ['None', ''], [$d['special_needs'], $d['special_needs_note']]);
    });
};

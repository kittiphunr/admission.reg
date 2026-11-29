<?php
/** @group 12. เบราว์เซอร์จริง (Chromium): SweetAlert, พิมพ์/PDF/PNG, QR, กราฟ, มือถือ — เปิดด้วย --browser */
return function (Suite $s) {
    $s->test('ทดสอบการใช้งานจริงผ่านเบราว์เซอร์ (Playwright)', function (T $t) {
        if (!getenv('TEST_BROWSER')) $t->skip('ใส่ --browser เพื่อรัน (ต้องมี node + playwright + อินเทอร์เน็ตสำหรับ CDN)');
        exec('node -v 2>&1', $o, $rc); if ($rc !== 0) $t->skip('ไม่พบ node');
        $t->reset(); $a = $t->admin();
        $t->registerUser('b_draft@example.com');
        [$pu, $pid] = $t->makeApplicant(1); $t->approve($a, $pid);   // ผ่านเอกสาร ยังไม่ชำระ
        [$fu, $fid] = $t->makeApplicant(2, 1, ['prefix' => 'พระ'], $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']])); $t->approve($a, $fid); $payId = $t->payAndVerify($fu, $a, $fid);
        $a->submit('/admin/exams.php?edit=new', ['act' => 'save', 'id' => '0', 'title' => 'สอบ', 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'ห้อง', 'room' => '1', 'program_id' => '', 'capacity' => '', 'note' => ''], [], '/admin/exams.php');
        $a->submit('/admin/exam_assign.php?id=1', ['id' => 1, 'act' => 'auto', 'notify' => ''], [], '/admin/exam_assign.php');
        $t->exec("UPDATE applications SET result='passed' WHERE id=?", [$fid]); $t->exec('UPDATE programs SET results_published_at=NOW() WHERE id=1');
        $fu->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'truth' => '1'], [], '/reportin.php');
        $t->payAndVerify($fu, $a, $fid, 'enrollment'); $a->submit("/admin/reportin_view.php?id=$fid", ['id' => $fid, 'act' => 'verify', 'student_no' => '7000001', 'notify' => ''], [], '/admin/reportin_view.php');
        $data = ['base' => $t->env->base, 'draft' => ['email' => 'b_draft@example.com', 'pass' => 'Passw0rdX'], 'pay' => ['email' => 't1@example.com', 'pass' => 'Passw0rdX'], 'full' => ['email' => 't2@example.com', 'pass' => 'Passw0rdX'],
                 'admin' => ['user' => 'staff', 'pass' => 'Test1234pw'], 'receiptId' => $payId, 'appId' => $pid, 'studentNo' => '7000001'];
        $out = (string)shell_exec('cd ' . escapeshellarg(__DIR__ . '/..') . ' && node browser/browser.test.js ' . escapeshellarg(json_encode($data)) . ' 2>&1');
        $line = trim((string)array_slice(array_filter(explode("\n", $out)), -1)[0]); $j = json_decode($line, true);
        if (!$j) throw new RuntimeException('อ่านผลจากสคริปต์เบราว์เซอร์ไม่ได้: ' . mb_substr($out, 0, 400));
        if (isset($j['skip'])) $t->skip($j['skip']); if (isset($j['fatal']) && empty($j['results'])) $t->skip($j['fatal']);
        foreach ($j['results'] ?? [] as $r) $t->ok($r['name'], $r['ok'], $r['detail']);
        if (isset($j['fatal'])) $t->ok('สคริปต์เบราว์เซอร์ทำงานจบ', false, $j['fatal']);
    });
};

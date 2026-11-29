<?php
/** @group 12. เบราว์เซอร์จริง (Chromium): SweetAlert, พิมพ์/PDF/PNG, QR, กราฟ, มือถือ — เปิดด้วย --browser */
return function (Suite $s) {
    $s->test('ทดสอบการใช้งานจริงผ่านเบราว์เซอร์ (Playwright)', function (T $t) {
        if (!getenv('TEST_BROWSER')) $t->skip('ใส่ --browser เพื่อรัน (ต้องมี node + playwright + อินเทอร์เน็ตสำหรับ CDN)');
        exec('node -v 2>&1', $o, $rc); if ($rc !== 0) $t->skip('ไม่พบ node');
        $t->reset(); $a = $t->admin();
        $t->registerUser('b_draft@example.com'); $t->registerUser('b_e2e@example.com'); $t->registerUser('b_fe2e@example.com', 'Foreign E2E', 'Passw0rdX', 'en');
        [$pu, $pid] = $t->makeApplicant(1); $t->approve($a, $pid);   // ผ่านเอกสาร ยังไม่ชำระ
        [$fu, $fid] = $t->makeApplicant(2, 1, ['prefix' => 'พระ', 'line_id' => 'sumedho.line', 'naktham' => 'Naktham Ek', 'parian' => 'Parian 9', 'nikaya' => 'Dhammayut', 'chronic_disease' => 'เบาหวาน ความดันโลหิตสูง ภูมิแพ้ฝุ่น และโรคหอบหืด (รักษาต่อเนื่อง)', 'father_name' => 'นายสมชาย ทดสอบนามสกุลยาวมากเป็นพิเศษ', 'monk_preceptor' => 'พระครูสมาธิวิหารกิจ เจ้าอาวาสวัดพระธาตุช่อแฮ จังหวัดแพร่'], $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']])); $t->approve($a, $fid); $payId = $t->payAndVerify($fu, $a, $fid);
        $a->submit('/admin/exams.php?edit=new', ['act' => 'save', 'id' => '0', 'title' => 'สอบ', 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'ห้อง', 'room' => '1', 'program_id' => '', 'capacity' => '', 'note' => ''], [], '/admin/exams.php');
        $a->submit('/admin/exam_assign.php?id=1', ['id' => 1, 'act' => 'auto', 'notify' => ''], [], '/admin/exam_assign.php');
        $t->exec("UPDATE applications SET result='passed' WHERE id=?", [$fid]); $t->exec('UPDATE programs SET results_published_at=NOW() WHERE id=1');
        $fu->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'truth' => '1'], [], '/reportin.php');
        $t->payAndVerify($fu, $a, $fid, 'enrollment'); $a->submit("/admin/reportin_view.php?id=$fid", ['id' => $fid, 'act' => 'verify', 'student_no' => '7000001', 'notify' => ''], [], '/admin/reportin_view.php');
        $qrDir = $t->env->tmp . '/qr'; @mkdir($qrDir, 0777, true);
        $data = ['base' => $t->env->base, 'draft' => ['email' => 'b_draft@example.com', 'pass' => 'Passw0rdX'], 'e2e' => ['email' => 'b_e2e@example.com', 'pass' => 'Passw0rdX'], 'fe2e' => ['email' => 'b_fe2e@example.com', 'pass' => 'Passw0rdX'], 'pdfBase64' => base64_encode($t->pdf()), 'pay' => ['email' => 't1@example.com', 'pass' => 'Passw0rdX'], 'full' => ['email' => 't2@example.com', 'pass' => 'Passw0rdX'],
                 'admin' => ['user' => 'staff', 'pass' => 'Test1234pw'], 'receiptId' => $payId, 'appId' => $pid, 'fullId' => $fid, 'studentNo' => '7000001', 'qrDir' => $qrDir, 'appNo' => $t->val('SELECT app_no FROM applications WHERE id=?', [$fid]), 'appSig' => app_qr_sig((string)$t->val('SELECT app_no FROM applications WHERE id=?', [$fid])), 'shotDir' => getenv('TEST_SHOTS') ?: ''];
        $out = (string)shell_exec('cd ' . escapeshellarg(__DIR__ . '/..') . ' && node browser/browser.test.js ' . escapeshellarg(json_encode($data)) . ' 2>&1');
        $line = trim((string)array_slice(array_filter(explode("\n", $out)), -1)[0]); $j = json_decode($line, true);
        if (!$j) throw new RuntimeException('อ่านผลจากสคริปต์เบราว์เซอร์ไม่ได้: ' . mb_substr($out, 0, 400));
        if (isset($j['skip'])) $t->skip($j['skip']); if (isset($j['fatal']) && empty($j['results'])) $t->skip($j['fatal']);
        foreach ($j['results'] ?? [] as $r) $t->ok($r['name'], $r['ok'], $r['detail']);
        if (isset($j['fatal'])) $t->ok('สคริปต์เบราว์เซอร์ทำงานจบ', false, $j['fatal']);
        // ถอดรหัส QR จากภาพที่เบราว์เซอร์วาดจริง (ต้องมี python3 + opencv; ไม่มีก็ข้ามเฉพาะส่วนนี้)
        exec('python3 -c "import cv2" 2>&1', $o2, $rc2);
        if ($rc2 === 0) {
            $py = 'import cv2,sys;im=cv2.imread(sys.argv[1]);v,_,_=cv2.QRCodeDetector().detectAndDecode(im);print(v)';
            foreach (glob($qrDir . '/qr_*.png') as $png) { $expect = trim((string)file_get_contents(substr($png, 0, -4) . '.txt')); $got = trim((string)shell_exec('python3 -c ' . escapeshellarg($py) . ' ' . escapeshellarg($png) . ' 2>&1'));
                $t->eq('สแกน QR ' . basename($png) . ' ได้ลิงก์ตรวจสอบตรงกับในระบบ', $expect, $got); }
            exec('python3 -c "import zxingcpp" 2>&1', $o3, $rc3);   // ถอดรหัสบาร์โค้ดด้วย zxing-cpp (pip install zxing-cpp)
            $pyb = 'import cv2,zxingcpp,sys;im=cv2.imread(sys.argv[1]);r=zxingcpp.read_barcodes(im);print(r[0].text if r and r[0].format.name=="Code128" else "")';
            if ($rc3 === 0) foreach (glob($qrDir . '/bc_*.png') as $png) { $expect = trim((string)file_get_contents(substr($png, 0, -4) . '.txt')); $got = trim((string)shell_exec('python3 -c ' . escapeshellarg($pyb) . ' ' . escapeshellarg($png) . ' 2>&1'));
                $t->eq('สแกนบาร์โค้ด ' . basename($png) . ' ได้เลขที่ใบสมัครตรงกับในระบบ', $expect, $got); }
            $t->ok('ถอดรหัส QR ได้อย่างน้อย 4 ภาพ', count(glob($qrDir . '/qr_*.png')) >= 4);
        }
    });
};

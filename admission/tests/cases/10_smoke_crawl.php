<?php
/** @group 10. ไล่เปิดทุกหน้า (Smoke crawl): ไม่มีหน้าพัง ไม่มีข้อผิดพลาด PHP ในทุกบทบาท */
return function (Suite $s) {
    /** ไล่ตามลิงก์ภายในแบบกว้าง (BFS) → [url => Resp] */
    $crawl = function (Http $c, array $seeds, int $limit = 220): array {
        $seen = []; $queue = $seeds;
        while ($queue && count($seen) < $limit) {
            $u = array_shift($queue); $key = preg_replace('/#.*/', '', $u);
            if (isset($seen[$key])) continue;
            $r = $c->get($key); $seen[$key] = $r;
            if ($r->status !== 200 || !str_contains((string)$r->header('content-type'), 'text/html')) continue;
            preg_match_all('/href="([^"#]+)"/', $r->body, $m);
            foreach ($m[1] as $h) {
                $h = html_entity_decode($h);
                if (preg_match('#^(mailto:|tel:|javascript:|https?://(?!127\.0\.0\.1))#', $h) || str_contains($h, 'fonts.googleapis') || $h === '/' ) continue;
                if (preg_match('#^https?://127\.0\.0\.1:\d+(/.*)$#', $h, $mm)) $h = $mm[1];
                if (!str_starts_with($h, '/')) $h = '/' . ltrim($h, '/');
                if (str_contains($h, '/logout')) continue;
                if (!isset($seen[$h])) $queue[] = $h;
            }
        }
        return $seen;
    };
    $errRe = '/(Warning|Notice|Fatal error|Parse error|Deprecated|Uncaught \w+)\s*[:(]|Stack trace:|on line \d+/';
    $audit = function (T $t, array $pages, string $who, array $okStatus = [200]) use ($errRe) {
        $bad = [];
        foreach ($pages as $url => $r) {
            if (!in_array($r->status, $okStatus, true)) $bad[] = "$url → HTTP {$r->status}";
            elseif (str_contains((string)$r->header('content-type'), 'text/html') && preg_match($errRe, strip_tags($r->body), $m)) $bad[] = "$url → พบข้อความข้อผิดพลาด “{$m[0]}”";
            elseif (str_contains((string)$r->header('content-type'), 'text/html') && !preg_match('#</html>\s*$#', $r->body) && !str_contains($url, 'print')) $bad[] = "$url → HTML ไม่สมบูรณ์";
        }
        $t->ok("$who: เปิดได้ " . count($pages) . ' หน้า ไม่มีข้อผิดพลาด', !$bad, implode(' ; ', array_slice($bad, 0, 6)));
        return count($pages);
    };

    $s->test('ผู้เยี่ยมชม (ไม่ล็อกอิน): หน้าสาธารณะทั้งหมด', function (T $t) use ($crawl, $audit) {
        $t->reset(); $a = $t->admin(); $t->makeApplicant(1);   // มีข้อมูลบางส่วนให้หน้าสาธารณะ
        $pages = $crawl($t->client(), ['/index.php', '/schedule.php', '/results.php', '/register.php', '/login.php', '/forgot.php', '/admin/login.php']);
        $n = $audit($t, $pages, 'anon'); $t->ok('ครอบคลุมหน้าหลัก', count(array_intersect(['/schedule.php', '/results.php', '/register.php', '/login.php'], array_keys($pages))) === 4);
        $pages = array_filter($pages, fn($r) => $r->status === 200);
        $t->ok('ทุกหน้ามีชื่อเรื่อง <title>', !array_filter($pages, fn($r) => str_contains((string)$r->header('content-type'), 'html') && !preg_match('#<title>[^<]{3,}</title>#u', $r->body)));
        $t->ok('ทุกหน้าโหลด Tailwind + SweetAlert + ฟอนต์ไทย', !array_filter($pages, fn($r) => str_contains((string)$r->header('content-type'), 'html') && (!str_contains($r->body, 'tailwindcss') || !str_contains($r->body, 'sweetalert2') || !str_contains($r->body, 'Sarabun'))));
        $t->ok('ทุกหน้าระบุ lang="th" และ viewport (รองรับมือถือ)', !array_filter($pages, fn($r) => str_contains((string)$r->header('content-type'), 'html') && (!str_contains($r->body, 'lang="th"') || !str_contains($r->body, 'viewport'))));
    });

    $s->test('ผู้สมัครในทุกสถานะ: ไล่ทุกหน้าที่เข้าถึงได้', function (T $t) use ($crawl, $audit) {
        $t->reset(); $a = $t->admin(); $total = 0;
        $draft = $t->registerUser('crawl_draft@example.com'); $draft->submit('/apply.php', $t->appForm(1, ['action' => 'save']), [], '/apply.php');
        [$pend] = $t->makeApplicant(2); [$rev, $rid] = $t->makeApplicant(3); $t->setStatus($a, $rid, 'revision', 'แก้ไข'); [$rej, $xid] = $t->makeApplicant(4); $t->setStatus($a, $xid, 'rejected', 'ไม่เข้าเกณฑ์');
        [$ok, $oid] = $t->makeApplicant(5); $t->approve($a, $oid);
        [$full, $fid] = $t->makeApplicant(6, 1, ['prefix' => 'พระ'], $t->docs(['monk' => ['m.pdf', $t->pdf(), 'application/pdf']])); $t->approve($a, $fid); $t->payAndVerify($full, $a, $fid);
        $a->submit('/admin/exams.php?edit=new', ['act' => 'save', 'id' => '0', 'title' => 'สอบ', 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00', 'end_time' => '12:00', 'venue' => 'ห้อง', 'room' => '1', 'program_id' => '', 'capacity' => '', 'note' => ''], [], '/admin/exams.php');
        $a->submit('/admin/exam_assign.php?id=1', ['id' => 1, 'act' => 'auto', 'notify' => '1'], [], '/admin/exam_assign.php');
        $t->exec("UPDATE applications SET result='passed' WHERE id=?", [$fid]); $t->exec('UPDATE programs SET results_published_at=NOW(), report_note=\'ประกาศ\' WHERE id=1');
        $full->submit('/reportin.php', ['decision' => 'confirm', 'emergency_name' => 'นางสมบัติ ทดสอบ', 'emergency_phone' => '0898765432', 'emergency_relation' => 'มารดา', 'truth' => '1'], [], '/reportin.php');
        $t->payAndVerify($full, $a, $fid, 'enrollment'); $a->submit("/admin/reportin_view.php?id=$fid", ['id' => $fid, 'act' => 'verify', 'student_no' => '7000001', 'notify' => '1'], [], '/admin/reportin_view.php');
        $seeds = ['/dashboard.php', '/apply.php', '/pay.php', '/pay.php?kind=enrollment', '/reportin.php', '/print.php', '/print_card.php', '/print_reportin.php', '/schedule.php', '/results.php?program=1'];
        $pid = (int)$t->val('SELECT id FROM payments WHERE application_id=? AND kind="application"', [$fid]); $receipt = "/print_receipt.php?id=$pid";
        foreach (['draft' => $draft, 'รอตรวจ' => $pend, 'ส่งกลับแก้ไข' => $rev, 'ไม่ผ่าน' => $rej, 'ผ่านเอกสาร(ยังไม่ชำระ)' => $ok, 'ครบทุกขั้นตอน' => $full] as $who => $c) {
            $pages = []; foreach (array_merge($seeds, $c === $full ? [$receipt] : []) as $sd) { $r = $c->get($sd); $pages[$sd] = $r; }
            $pages = $crawl($c, array_keys(array_filter($pages, fn($r) => $r->status === 200)) ?: ['/dashboard.php']) + $pages;
            $bad = []; foreach ($pages as $u => $r) { if (!in_array($r->status, [200, 302], true)) $bad[] = "$u → {$r->status}"; elseif (preg_match($GLOBALS['__errRe'] ?? '/(Warning|Notice|Fatal error|Parse error|Deprecated|Uncaught \w+)\s*[:(]|Stack trace:/', strip_tags($r->body))) $bad[] = "$u → ข้อผิดพลาด PHP"; }
            $t->ok("ผู้สมัคร [$who]: " . count($pages) . ' หน้า ไม่มีข้อผิดพลาด', !$bad, implode(' ; ', array_slice($bad, 0, 5))); $total += count($pages);
        }
        $r = $full->get('/dashboard.php'); $t->has('ครบทุกขั้นตอน: รหัสนิสิต', $r->text(), '7000001'); $t->ok("ไล่รวม $total หน้า", $total > 40);
    });

    $s->test('ผู้ดูแลระบบ: ไล่ทุกเมนู/ทุกใบสมัคร/ดาวน์โหลดทุกไฟล์', function (T $t) use ($crawl, $errRe) {
        $t->reset(); $a = $t->admin();
        foreach (range(1, 6) as $i) { [$u, $id] = $t->makeApplicant($i, $i % 2 ? 1 : 2); if ($i > 1) $t->approve($a, $id); if ($i > 2) $t->payAndVerify($u, $a, $id); }
        $a->submit('/admin/exams.php?edit=new', ['act' => 'save', 'id' => '0', 'title' => 'สอบ', 'kind' => 'both', 'exam_date' => '2027-01-17', 'start_time' => '09:00', 'end_time' => '', 'venue' => 'ห้อง', 'room' => '', 'program_id' => '', 'capacity' => '', 'note' => ''], [], '/admin/exams.php');
        $a->submit('/admin/exam_assign.php?id=1', ['id' => 1, 'act' => 'auto', 'notify' => ''], [], '/admin/exam_assign.php'); $t->exec("UPDATE applications SET result='passed' WHERE id IN (3,4)"); $t->exec('UPDATE programs SET results_published_at=NOW()');
        $a->submit('/admin/backups.php', ['act' => 'run'], [], '/admin/backups.php');
        $pages = $crawl($a, ['/admin/index.php', '/admin/stats.php', '/admin/exams.php', '/admin/results.php', '/admin/payments.php', '/admin/reportins.php', '/admin/programs.php', '/admin/backups.php', '/admin/migrate.php']);
        $bad = []; foreach ($pages as $u => $r) { if ($r->status !== 200) $bad[] = "$u → {$r->status}"; elseif (str_contains((string)$r->header('content-type'), 'html') && preg_match($errRe, strip_tags($r->body), $m)) $bad[] = "$u → “{$m[0]}”"; }
        $t->ok('ผู้ดูแล: เปิดได้ ' . count($pages) . ' หน้า ไม่มีข้อผิดพลาด', !$bad, implode(' ; ', array_slice($bad, 0, 6)));
        $keys = array_keys($pages);
        $t->ok('ครอบคลุมหน้าตรวจใบสมัคร ≥ 6', count(array_filter($keys, fn($k) => str_contains($k, 'admin/view.php?id='))) >= 6); $t->ok('ครอบคลุมหน้าจัดผู้เข้าสอบ', (bool)array_filter($keys, fn($k) => str_contains($k, 'exam_assign.php')));
        $t->ok('ครอบคลุมการดาวน์โหลดชุดสำรอง', (bool)array_filter($keys, fn($k) => str_contains($k, 'backup_download.php'))); $t->ok('ครอบคลุมไฟล์เอกสารผู้สมัคร', (bool)array_filter($keys, fn($k) => str_contains($k, 'file.php?a=')));
        $t->ok('ครอบคลุมส่งออก CSV', (bool)array_filter($keys, fn($k) => str_contains($k, 'export=csv'))); $t->ok('ครอบคลุมหน้าพิมพ์ใบสมัคร/ใบเสร็จ', (bool)array_filter($keys, fn($k) => str_contains($k, 'admin/print.php')) && (bool)array_filter($keys, fn($k) => str_contains($k, 'print_receipt.php')));
        $t->ok('เมนูผู้ดูแลครบ 8 รายการ', preg_match_all('~class="px-[0-9.]+ py-3 font-semibold border-b-\[3px\]~', $pages['/admin/index.php']->body) >= 8);
    });
};

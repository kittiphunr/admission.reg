<?php
/** @group 24. เวอร์ชัน หมายเลขบิลด์ ข้อมูลผู้พัฒนา และชุดติดตั้ง (deploy/build.sh) */
return function (Suite $s) {
    $s->test('app_version: อ่าน VERSION/version.json ถูกต้อง รูปแบบผิด/ไฟล์หายไม่ทำให้พัง', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php';
        $v = trim((string)file_get_contents(APP_ROOT . '/VERSION')); $t->ok('VERSION เป็น MAJOR.MINOR.PATCH', (bool)preg_match('/^\d+\.\d+\.\d+$/', $v), $v);
        $r = app_version(); $t->eq('เวอร์ชันตรงไฟล์', $v, $r['version']); $t->has('ป้ายไทย', $r['label'], 'เวอร์ชัน ' . $v); $t->has('ป้ายอังกฤษ', $r['label_en'], 'Version ' . $v);
        $d = sys_get_temp_dir() . '/ver_' . bin2hex(random_bytes(4)); mkdir($d);
        $t->eq('ไม่มีไฟล์ = 0.0.0 ไม่มีบิลด์', ['0.0.0', null], [app_version($d)['version'], app_version($d)['build']]);
        file_put_contents("$d/VERSION", "2.5.7\n"); $a = app_version($d); $t->eq('มีแต่ VERSION: ไม่มีบิลด์', ['2.5.7', null, 'เวอร์ชัน 2.5.7'], [$a['version'], $a['build'], $a['label']]);
        file_put_contents("$d/version.json", '{"version":"2.5.7","build":123,"commit":"abc1234","built_at":"2026-11-30"}'); $a = app_version($d);
        $t->eq('มี version.json: บิลด์/คอมมิต/วันที่', [123, 'abc1234', '2026-11-30', 'เวอร์ชัน 2.5.7 (บิลด์ 123)', 'Version 2.5.7 (build 123)'], [$a['build'], $a['commit'], $a['built_at'], $a['label'], $a['label_en']]);
        file_put_contents("$d/version.json", '{"build":"<script>","commit":"; rm -rf","built_at":"วันนี้"}'); $a = app_version($d); $t->eq('ค่าใน version.json ที่ผิดรูปแบบถูกทิ้ง (ไม่ลงหน้าเว็บ)', [null, null, null], [$a['build'], $a['commit'], $a['built_at']]);
        file_put_contents("$d/VERSION", "1.2\n"); $t->eq('VERSION รูปแบบผิด → 0.0.0', '0.0.0', app_version($d)['version']); array_map('unlink', glob("$d/*")); rmdir($d);
    });

    $s->test('ข้อมูลผู้พัฒนา (data/developer.json) และเครดิต (จาก THIRD_PARTY.md)', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $dev = app_developer();
        foreach (['name_th', 'name_en', 'role', 'role_en', 'org', 'org_en', 'email', 'tel'] as $k) $t->ok("developer.json มี $k", !empty($dev[$k]));
        $t->ok('อีเมลถูกรูปแบบ', filter_var($dev['email'] ?? '', FILTER_VALIDATE_EMAIL) !== false); foreach (['github', 'web'] as $k) $t->ok("$k เป็น https", str_starts_with((string)($dev[$k] ?? ''), 'https://'));
        $cr = credits_list(); $t->ok('อ่านเครดิตได้ ≥ 10 รายการ', count($cr) >= 10, (string)count($cr));
        foreach ($cr as $c) { $t->ok('เครดิตมีชื่อและสัญญาอนุญาต: ' . $c['name'], $c['name'] !== '' && $c['license'] !== ''); if ($c['url'] !== '') $t->ok('ลิงก์เครดิตเป็น http(s): ' . $c['name'], (bool)preg_match('~^https?://~', $c['url'])); }
        $names = implode(' | ', array_column($cr, 'name')); foreach (['Sarabun', 'SweetAlert2', 'qrcode-generator', 'PDF.js', 'Anime.js'] as $n) $t->has("เครดิตมี $n", $names, $n);
    });

    $s->test('ป๊อปอัป “เกี่ยวกับ” (about.php เป็น JSON) และท้ายเว็บ: เวอร์ชัน บิลด์ ผู้พัฒนา เครดิต (ไทย/อังกฤษ)', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $c = $t->client(); $v = app_version(); $dev = app_developer();
        $r = $c->get('/about.php'); $t->status('เปิดได้โดยไม่ต้องล็อกอิน', $r, 200); $t->has('ตอบเป็น JSON', (string)$r->header('content-type'), 'application/json');
        $j = json_decode($r->body, true); $t->ok('มีฟิลด์ html', is_array($j) && !empty($j['html'])); $h = (string)($j['html'] ?? ''); $x = trim(preg_replace('/\s+/', ' ', strip_tags($h)));
        foreach ([$v['version'], 'ผู้พัฒนา', $dev['name_th'], $dev['role'], $dev['email'], $dev['tel'], 'เครดิตและสัญญาอนุญาต', 'Sarabun', 'เทคโนโลยีที่ใช้'] as $n) $t->has("ไทยมี $n", $x, $n);
        $t->has('อีเมลเป็นลิงก์ mailto', $h, 'mailto:' . $dev['email']); $t->ok('ลิงก์ภายนอกมี rel=noopener', substr_count($h, 'target="_blank"') === substr_count($h, 'rel="noopener noreferrer"') && substr_count($h, 'target="_blank"') >= 5);
        $t->ok('มีรูปผู้พัฒนา (ฝังเป็น data URI) เมื่อมีไฟล์ assets/img/developer.jpg', !is_file(APP_ROOT . '/assets/img/developer.jpg') || str_contains($h, 'src="data:image/jpeg;base64,'));
        $t->ok('รายการเครดิตเลื่อนได้ด้วยแป้นพิมพ์ (tabindex)', str_contains($h, 'class="ab-credits" tabindex="0"'));
        $en = json_decode($c->get('/about.php?lang=en')->body, true)['html'] ?? ''; $ex = trim(preg_replace('/\s+/', ' ', strip_tags($en)));
        foreach (['Developer', $dev['name_en'], $dev['role_en'], $dev['org_en'], 'Credits and licences', 'Technology'] as $n) $t->has("EN มี $n", $ex, $n);
        $t->ok('ป๊อปอัปภาษาอังกฤษไม่มีอักษรไทย', !preg_match('/\p{Thai}/u', $ex), preg_match('/.{0,30}\p{Thai}+.{0,30}/u', $ex, $mm) ? $mm[0] : '');
        $home = $c->get('/index.php?lang=th'); $t->has('ท้ายหน้าไทยแสดงเวอร์ชัน', $home->text(), 'เกี่ยวกับระบบ · ' . $v['label']); $t->has('ท้ายหน้ามีปุ่มเปิดป๊อปอัป', $home->body, 'data-about'); $t->ok('ไม่มีลิงก์ไปหน้า about.php แยกแล้ว', !str_contains($home->body, 'href="/about.php"') && !preg_match('~<a [^>]*about\.php~', $home->body)); $t->has('ท้ายหน้าอังกฤษ', $c->get('/index.php?lang=en')->text(), $v['label_en']);
        $t->has('ท้ายหน้ามี © และสงวนลิขสิทธิ์', $home->text(), 'สงวนลิขสิทธิ์'); $t->has('ท้ายหน้ามีลิงก์ช่วยเหลือการเข้าถึง', $home->body, 'accessibility.php');
        $a = $t->admin()->get('/admin/stats.php'); $t->has('หลังบ้านแสดงเวอร์ชันท้ายหน้า', $a->text(), $v['label']); $t->has('หลังบ้านมีปุ่มเปิดป๊อปอัป', $a->body, 'data-about');
    });

    $s->test('deploy/build.sh: สร้างชุดติดตั้ง (ชื่อไฟล์/version.json/sha256/ไม่มี tests-config-storage) และปฏิเสธ VERSION ผิดรูปแบบ', function (T $t) {
        foreach (['rsync', 'zip'] as $b) if (!trim((string)shell_exec("command -v $b"))) $t->skip("ไม่มี $b สำหรับทดสอบ build.sh");
        $out = sys_get_temp_dir() . '/bld_' . bin2hex(random_bytes(4)); $root = APP_ROOT; $ver = trim((string)file_get_contents("$root/VERSION"));
        exec('DIST_DIR=' . escapeshellarg($out) . ' BUILD_NUMBER=321 bash ' . escapeshellarg("$root/deploy/build.sh") . ' 2>&1', $log, $rc); $t->eq('สร้างสำเร็จ (exit 0)', 0, $rc, implode("\n", $log));
        $zip = "$out/admission-$ver-b321.zip"; $t->ok('ชื่อไฟล์ admission-<เวอร์ชัน>-b<บิลด์>.zip', is_file($zip)); $t->ok('มีไฟล์ .sha256 และตรงกับ zip', is_file("$zip.sha256") && str_starts_with((string)file_get_contents("$zip.sha256"), hash_file('sha256', $zip)));
        $names = []; $z = new ZipArchive(); if ($z->open($zip) === true) { for ($i = 0; $i < $z->numFiles; $i++) $names[] = $z->getNameIndex($i); $vj = json_decode((string)$z->getFromName('admission/version.json'), true); $z->close(); } else $vj = null;
        $t->eq('version.json ในชุด', [$ver, 321], [$vj['version'] ?? null, $vj['build'] ?? null]); $t->ok('version.json มีวันที่สร้างและรหัสคอมมิต (หรือว่างเมื่อไม่มี git)', isset($vj['built_at']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $vj['built_at']));
        foreach (['admission/VERSION', 'admission/install.php', 'admission/about.php', 'admission/database/schema.sql', 'admission/config/config.sample.php', 'admission/deploy/build.sh', 'admission/storage/.htaccess', 'admission/storage/uploads/'] as $must) $t->ok("ชุดมี $must", in_array($must, $names, true));
        foreach (['admission/tests/', 'admission/config/config.php', 'admission/storage/promo/', 'admission/storage/install.lock', 'admission/deploy/dist/'] as $no) $t->ok("ชุดไม่มี $no", !preg_grep('~^' . preg_quote($no, '~') . '~', $names));
        $t->ok('ไม่มีไฟล์ใน storage/uploads', !preg_grep('~^admission/storage/uploads/.+~', $names));
        // VERSION ผิดรูปแบบ → ปฏิเสธ (ทดสอบบนสำเนา)
        $cp = sys_get_temp_dir() . '/bldcp_' . bin2hex(random_bytes(4)); mkdir("$cp/deploy", 0777, true); copy("$root/deploy/build.sh", "$cp/deploy/build.sh"); file_put_contents("$cp/VERSION", "1.2\n");
        exec('bash ' . escapeshellarg("$cp/deploy/build.sh") . ' 2>&1', $log2, $rc2); $t->ok('VERSION ผิดรูปแบบ → สร้างไม่ได้ + แจ้งเหตุผล', $rc2 !== 0 && str_contains(implode("\n", $log2), 'MAJOR.MINOR.PATCH'), implode("\n", $log2));
        exec('rm -rf ' . escapeshellarg($out) . ' ' . escapeshellarg($cp));
    });
};

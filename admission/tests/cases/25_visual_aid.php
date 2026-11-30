<?php
/** @group 25. เครื่องมือช่วยการมองเห็น (แถบ/แผง ขนาดอักษร ความคมชัดสูง) + หน้าคำแถลงการเข้าถึง */
return function (Suite $s) {
    $s->test('ทุกหน้า: ลิงก์ข้ามบล็อก, main#main, ปุ่ม+แผงช่วยการมองเห็น, ไฟล์ CSS/JS โหลดได้', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $c = $t->client();
        foreach (['/index.php?lang=th' => 'ไทย', '/index.php?lang=en' => 'EN', '/login.php?lang=en' => 'login EN', '/accessibility.php' => 'a11y'] as $u => $n) {
            $r = $c->get($u); $t->status("เปิดได้ $n", $r, 200); $b = $r->body;
            $t->ok("$n: ลิงก์ข้ามไปเนื้อหาหลักเป็นลิงก์แรกของ body", (bool)preg_match('~<body[^>]*>\s*<a href="#main" class="a11y-skip"~u', $b));
            $t->ok("$n: มี main id=main", str_contains($b, '<main id="main"')); $t->ok("$n: มีปุ่มเปิดแผงที่มี aria-expanded/aria-controls", str_contains($b, 'id="a11y-btn"') && str_contains($b, 'aria-expanded="false"') && str_contains($b, 'aria-controls="a11y-panel"'));
            $t->ok("$n: แผงเป็น dialog มีชื่อและซ่อนไว้", (bool)preg_match('~id="a11y-panel" role="dialog" aria-labelledby="a11y-title" hidden~', $b));
            $t->ok("$n: ไม่มีปุ่มขนาดอักษรแบบเก่า data-fs", !str_contains($b, 'data-fs='));
            $t->ok("$n: สคริปต์เริ่มต้นอยู่ก่อน Tailwind (กันหน้ากะพริบ)", strpos($b, 'a11y-early.js') !== false && strpos($b, 'a11y-early.js') < strpos($b, 'cdn.tailwindcss.com'));
        }
        foreach (['/assets/css/a11y.css' => 'html[data-contrast="dark"]', '/assets/js/a11y.js' => 'adm-a11y', '/assets/js/a11y-early.js' => 'data-contrast'] as $u => $need) { $r = $c->get($u); $t->status("โหลด $u", $r, 200); $t->has("$u มีเนื้อหาที่คาด", $r->body, $need); }
        $t->has('motion.js ปิดเมื่อตั้งปิดการเคลื่อนไหว', $c->get('/assets/js/motion.js')->body, 'a11y-nomotion');
        $a = $t->admin()->get('/admin/stats.php'); $t->has('หลังบ้านมีแผงช่วยการมองเห็น (ภาษาไทย)', $a->body, 'id="a11y-panel"'); $t->has('หลังบ้าน: ข้ามไปยังเนื้อหาหลัก', $a->text(), 'ข้ามไปยังเนื้อหาหลัก');
    });

    $s->test('แผงช่วยการมองเห็น: ข้อความสองภาษา + ตัวควบคุมครบ', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $c = $t->client();
        $th = $c->get('/index.php?lang=th')->text(); foreach (['ช่วยการมองเห็น', 'ขนาดตัวอักษร', 'สีและความคมชัด', 'เพิ่มระยะบรรทัดและตัวอักษร', 'ขีดเส้นใต้ลิงก์ทั้งหมด', 'ปิดแอนิเมชันและมาสคอต', 'ล้างการตั้งค่าทั้งหมด'] as $x) $t->has("ไทยมี $x", $th, $x);
        $en = $c->get('/index.php?lang=en'); $ex = $en->text(); foreach (['Visual assistance', 'Text size', 'Colour and contrast', 'Increase line and letter spacing', 'Underline all links', 'Stop animations and mascot', 'Reset all', 'Skip to main content'] as $x) $t->has("EN มี $x", $ex, $x);
        foreach (['data-size="up"', 'data-size="down"', 'data-size="reset"', 'data-contrast="dark"', 'data-contrast="light"', 'data-opt="space"', 'data-opt="links"', 'data-opt="nomotion"', 'data-reset', 'role="status" data-live'] as $x) $t->has("มีตัวควบคุม $x", $en->body, $x);
        $t->ok('ปุ่มไอคอน/สัญลักษณ์มี aria-label', substr_count($en->body, 'aria-label="Decrease text size"') === 1 && substr_count($en->body, 'aria-label="Close visual assistance panel"') === 1);
    });

    $s->test('หน้า accessibility.php: คำแถลงตรงตามจริง (ไม่อ้างการรับรอง) + ช่องทางติดต่อ ไทย/อังกฤษ', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $c = $t->client();
        $th = $c->get('/accessibility.php?lang=th')->text(); foreach (['เครื่องมือช่วยการมองเห็น', 'ข้อจำกัดที่ทราบ', 'ยังไม่ได้ผ่านการรับรองจากหน่วยงานภายนอก', 'PDF/PNG เป็นภาพ', 'ต้องการความช่วยเหลือในการสมัคร', 'ข้ามไปยังเนื้อหาหลัก'] as $x) $t->has("ไทยมี $x", $th, $x);
        $r = $c->get('/accessibility.php?lang=en'); $ex = $r->text(); foreach (['Visual assistance tools', 'Known limitations', 'has not been certified by an external body', 'images and cannot be read by screen readers', 'Need help applying'] as $x) $t->has("EN มี $x", $ex, $x);
        $main = preg_match('~<main\b.*?</main>~su', $r->body, $m) ? preg_replace('~<(style|script)\b.*?</\1>|<[^>]*>~su', ' ', $m[0]) : '';
        $t->ok('เนื้อหาหน้าอังกฤษไม่มีอักษรไทย', !preg_match('/\p{Thai}/u', $main));
        $t->ok('ไม่อ้างว่าผ่านการรับรอง/สอดคล้องครบ', !preg_match('/certified by DGA|fully compliant|ได้รับการรับรองจาก/u', $r->body . $th));
        $t->has('มีลิงก์ไปคำแถลงจากแผง', $c->get('/index.php')->body, 'accessibility.php');
    });
    $s->test('โหมดกลางวัน/กลางคืน: ปุ่มบนแถบ + ตัวเลือกในแผง + สคริปต์ตั้งค่าก่อนวาดหน้า + CSS โหมดมืด', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $c = $t->client();
        foreach (['/index.php?lang=th', '/index.php?lang=en', '/login.php'] as $u) { $b = $c->get($u)->body;
            $t->has("$u: ปุ่มสลับโหมด", $b, 'id="theme-btn"'); $t->has("$u: ตัวเลือกกลางวัน", $b, 'data-theme="light"'); $t->has("$u: ตัวเลือกกลางคืน", $b, 'data-theme="dark"'); $t->has("$u: ตัวเลือกตามเครื่อง", $b, 'data-theme="auto"'); }
        $t->has('ปุ่มสลับโหมดมีชื่อ (ไทย)', $c->get('/index.php?lang=th')->body, 'aria-label="สลับโหมดกลางวัน/กลางคืน"'); $t->has('ปุ่มสลับโหมดมีชื่อ (EN)', $c->get('/index.php?lang=en')->body, 'aria-label="Switch day / night mode"');
        $e = $c->get('/assets/js/a11y-early.js')->body; $t->has('สคริปต์เริ่มต้นตั้ง data-theme', $e, "data-theme"); $t->has('รองรับตามเครื่อง', $e, 'prefers-color-scheme');
        $css = $c->get('/assets/css/app.css')->body; $t->has('มี CSS โหมดมืด', $css, 'html[data-theme="dark"]'); $t->has('โหมดมืดมีตัวแปรสีของแถบ/การ์ด', $css, '--ui-card:#111a2e');
        $t->has('แผงในโหมดมืด', $c->get('/assets/css/a11y.css')->body, 'html[data-theme="dark"] #a11y-panel');
        $t->ok('ไอคอนดวงอาทิตย์/ดวงจันทร์ใช้ icon()', str_contains(icon('sun'), '<circle') && str_contains(icon('moon'), '<path'));
    });
    $s->test('ค้นหาด่วน (Ctrl/Cmd K) + แถบบนแบบแคปซูลยาวของผู้เยี่ยมชม/ผู้สมัคร', function (T $t) {
        require_once __DIR__ . '/../lib/unit_boot.php'; $c = $t->client();
        foreach (['/index.php?lang=th', '/index.php?lang=en', '/login.php'] as $u) { $b = $c->get($u)->body;
            $t->has("$u: แถบบนแบบยาว", $b, 'class="topbar tb-long"'); $t->has("$u: ปุ่มค้นหา", $b, 'data-search-open'); $t->has("$u: กล่องค้นหา (dialog)", $b, 'id="qs"'); $t->has("$u: ช่องค้นหามีป้าย", $b, 'id="qs-q"');
            $t->ok("$u: ไม่มีแถบเมนูซ้ายบนจอกว้าง (ลิ้นชักมือถือเท่านั้น)", str_contains($b, 'rail-wrap rail-m')); }
        $t->has('สคริปต์ค้นหาโหลดได้', $c->get('/assets/js/search.js')->body, "e.key === 'k'"); $t->has('มีทางลัด /', $c->get('/assets/js/search.js')->body, "e.key === '/'");
        $a = $t->admin(); $ab = $a->get('/admin/stats.php')->body; $t->has('หลังบ้านใช้แถบบนแบบแคปซูลยาวเหมือนกัน', $ab, 'class="topbar tb-long"'); $t->has('หลังบ้านมีเมนูดรอปดาวน์ 3 กลุ่ม', $ab, 'id="dd-2"'); $t->ok('หลังบ้านไม่มีแถบเมนูข้างบนจอกว้าง', str_contains($ab, 'rail-wrap rail-m') && !str_contains($ab, 'rail-toggle')); $t->has('หลังบ้านมีกล่องค้นหาใบสมัคร', $ab, 'data-staff="1"');
        $t->status('ผู้ไม่ได้ล็อกอินเรียกค้นหาใบสมัครไม่ได้', $c->get('/admin/search.php?q=a'), 302);
        $r = $a->get('/admin/search.php?q=%25'); $t->status('ค้นหาใบสมัครคืน JSON', $r, 200); $t->has('เป็น JSON', (string)$r->header('content-type'), 'application/json'); $t->ok('มีฟิลด์ items', is_array(json_decode($r->body, true)['items'] ?? null));
        $t->ok('ไม่รับคำค้นยาวเกินไป', json_decode($a->get('/admin/search.php?q=' . rawurlencode(str_repeat('ก', 61)))->body, true)['items'] === []);
    });
};

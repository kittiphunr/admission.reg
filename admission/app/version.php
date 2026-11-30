<?php
declare(strict_types=1);

/**
 * เลขเวอร์ชัน (ไฟล์ VERSION: MAJOR.MINOR.PATCH) และหมายเลขบิลด์ (version.json สร้างโดย deploy/build.sh) — เกณฑ์ดู VERSIONING.md
 * แนวทางพอร์ตมาจากระบบเงินเดือน (Payroll-System) ของเจ้าของโครงการเดียวกัน
 * @return array{version:string,build:?int,commit:?string,built_at:?string,label:string,label_en:string}
 */
function app_version(?string $root = null): array
{
    $root ??= defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__);
    $v = is_file("$root/VERSION") ? trim((string)file_get_contents("$root/VERSION")) : '0.0.0';
    if (!preg_match('/^\d+\.\d+\.\d+$/', $v)) $v = '0.0.0';
    $info = ['version' => $v, 'build' => null, 'commit' => null, 'built_at' => null];
    $j = is_file("$root/version.json") ? json_decode((string)file_get_contents("$root/version.json"), true) : null;
    if (is_array($j)) {
        if (isset($j['build']) && is_numeric($j['build'])) $info['build'] = (int)$j['build'];
        if (isset($j['commit']) && preg_match('/^[0-9a-f]{4,40}$/', (string)$j['commit'])) $info['commit'] = (string)$j['commit'];
        if (isset($j['built_at']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$j['built_at'])) $info['built_at'] = (string)$j['built_at'];
    }
    $info['label'] = 'เวอร์ชัน ' . $v . ($info['build'] !== null ? ' (บิลด์ ' . $info['build'] . ')' : '');
    $info['label_en'] = 'Version ' . $v . ($info['build'] !== null ? ' (build ' . $info['build'] . ')' : '');
    return $info;
}
/** ข้อความเวอร์ชันตามภาษาของหน้า */
function app_version_label(): string { $v = app_version(); return is_en() ? $v['label_en'] : $v['label']; }

/** ข้อมูลผู้พัฒนาระบบจาก data/developer.json (ค่าว่าง = ไม่แสดงรายการนั้น) */
function app_developer(): array
{
    $f = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . '/data/developer.json';
    $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    return is_array($d) ? $d : [];
}

/**
 * รายการเครดิตไลบรารี/ฟอนต์/ข้อมูลที่ใช้ — อ่านจากตารางใน THIRD_PARTY.md (แหล่งเดียว ไม่ซ้ำซ้อน)
 * @return list<array{name:string,url:string,use:string,license:string,where:string}>
 */
function credits_list(): array
{
    $f = (defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__)) . '/THIRD_PARTY.md';
    $out = [];
    foreach (is_file($f) ? (file($f, FILE_IGNORE_NEW_LINES) ?: []) : [] as $line) {
        if (!preg_match('/^\|(.+)\|\s*$/', $line, $m)) continue;
        $c = array_map('trim', explode('|', $m[1]));
        if (count($c) < 4 || str_starts_with($c[0], '---') || $c[0] === 'ไลบรารี') continue;
        $url = preg_match('/\]\((https?:\/\/[^)\s]+)\)/', $c[0], $u) ? $u[1] : '';
        $name = trim(preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', str_replace('`', '', $c[0])));
        $out[] = ['name' => $name, 'url' => $url, 'use' => str_replace('`', '', $c[1]), 'license' => str_replace('`', '', $c[2]), 'where' => str_replace('`', '', $c[3])];
    }
    return $out;
}

/** เนื้อหาหน้าต่าง “เกี่ยวกับ” (เวอร์ชัน/บิลด์ ผู้พัฒนา เทคโนโลยี เครดิต) — เรียกจาก about.php เป็น JSON แล้วแสดงใน SweetAlert2 เหมือนระบบเงินเดือน */
function about_html(bool $inline = true): string
{
    $v = app_version(); $dev = app_developer(); $en = is_en();
    // รายการเครดิต: หน้าอังกฤษไม่แสดงข้อความภาษาไทยในรายการ (ตัดวงเล็บ/ส่วนท้ายที่เป็นไทย, สัญญาอนุญาตของโค้ดเราแปลเป็นอังกฤษ)
    $credits = array_map(function ($c) use ($en) {
        if (!$en) return $c;
        $c['name'] = trim((string)preg_replace('/\s*\([^)]*\p{Thai}[^)]*\)/u', '', (string)$c['name']));
        $c['name'] = trim((string)preg_replace('/\s*\p{Thai}.*$/u', '', $c['name']));
        $c['license'] = preg_match('/\p{Thai}/u', $c['license']) ? 'Project code' : $c['license'];
        return $c;
    }, credits_list());
    $db = '';
    try { $dv = (string)(row('SELECT VERSION() v')['v'] ?? ''); $db = ($dv !== '' ? (stripos($dv, 'mariadb') !== false ? 'MariaDB ' : 'MySQL ') . implode('.', array_slice(explode('.', preg_replace('/[^0-9.].*$/', '', $dv)), 0, 2)) : ''); } catch (Throwable $e) { }
    $stack = array_filter(['PHP ' . implode('.', array_slice(explode('.', PHP_VERSION), 0, 2)), $db, 'JavaScript · HTML5 · CSS3', 'Tailwind CSS', 'SweetAlert2', 'AES-256-GCM']);
    $name = $en ? ($dev['name_en'] ?? '') : (($dev['name_th'] ?? '') . (empty($dev['name_en']) ? '' : ' (' . $dev['name_en'] . ')'));
    $ini = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string)($dev['name_en'] ?? 'KR'))) ?: ['K'], 0, 2))));
    $photoRel = (string)($dev['photo'] ?? ''); $photoFile = APP_ROOT . '/' . $photoRel;
    $hasPhoto = $photoRel !== '' && is_file($photoFile) && filesize($photoFile) > 0 && filesize($photoFile) < 400000;
    $rel = $photoRel;
    $fallback = '<span class="ab-av" aria-hidden="true">' . e($ini) . '</span>';
    $photo = $fallback;
    if ($hasPhoto) {
        $src = $inline ? 'data:image/jpeg;base64,' . base64_encode((string)file_get_contents($photoFile)) : href($rel);
        $photo = '<img src="' . e($src) . '" alt="" width="88" height="88">';
    }
    $link = fn(string $label, string $href, string $text) => $text === '' ? '' : '<li><span>' . e($label) . '</span><a href="' . e($href) . '"' . (str_starts_with($href, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . e($text) . '</a></li>';
    $chips = implode('', array_map(fn($x) => '<span class="ab-chip">' . e($x) . '</span>', array_values(array_unique($stack))));
    $li = '';
    foreach ($credits as $c) {
        $nm = $c['url'] !== '' ? '<a href="' . e($c['url']) . '" target="_blank" rel="noopener noreferrer">' . e($c['name']) . '</a>' : '<span>' . e($c['name']) . '</span>';
        $li .= '<li>' . $nm . ' — ' . e($c['license']) . '</li>';
    }
    $feat = [t('ใบสมัครออนไลน์ ไทย/อังกฤษ พร้อมผู้สมัครต่างชาติ พระภิกษุและสามเณร', 'Online application in Thai/English, incl. international applicants, monks and novices'), t('ชำระค่าสมัครด้วยพร้อมเพย์/สลิป ใบเสร็จ และบัตรประจำตัวสอบพร้อม QR', 'PromptPay/slip payment, receipts and exam admission cards with QR'), t('จัดรอบสอบ ประกาศผล และรายงานตัวออนไลน์', 'Exam scheduling, results announcement and online report-in'), t('เลขบัตรประชาชนและหนังสือเดินทางเข้ารหัส AES-256-GCM · สำรองข้อมูลอัตโนมัติ', 'National ID and passport numbers encrypted with AES-256-GCM · automatic backups')];
    return '<div class="ab">'
        . '<header class="ab-head"><img src="' . e(href('assets/logo-crest.png')) . '" alt="" width="64" height="64"><div><h3>' . e(t('ระบบรับสมัครนิสิต ๒๕๗๐', 'Student Admission System 2027')) . '</h3><p>' . e(t('มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่', 'Mahachulalongkornrajavidyalaya University, Phrae Campus')) . '</p><p class="ab-ver">' . e($en ? $v['label_en'] : $v['label']) . ($v['commit'] !== null ? ' · ' . e($v['commit']) : '') . ($v['built_at'] !== null ? ' · ' . e(t('สร้างเมื่อ', 'built')) . ' ' . e($en ? $v['built_at'] : thai_date($v['built_at'])) : '') . '</p></div></header>'
        . ($dev ? '<section><h4>' . e(t('ผู้พัฒนา', 'Developer')) . '</h4><div class="ab-dev">' . $photo . '<div>'
        . '<p class="ab-name">' . e($name) . '</p><p class="ab-role">' . e($en ? ($dev['role_en'] ?? '') : ($dev['role'] ?? '')) . '</p><p class="ab-org">' . e($en ? ($dev['org_en'] ?? '') : ($dev['org'] ?? '')) . '</p>' . (!empty($dev['tag']) ? '<p class="ab-tag">' . e($dev['tag']) . '</p>' : '') . '</div></div>'
        . '<ul class="ab-contact">' . $link(t('อีเมล', 'E-mail'), 'mailto:' . ($dev['email'] ?? ''), (string)($dev['email'] ?? '')) . $link(t('โทร', 'Phone'), 'tel:' . preg_replace('/\D/', '', (string)($dev['tel'] ?? '')), (string)($dev['tel'] ?? '')) . $link('GitHub', (string)($dev['github'] ?? ''), preg_replace('#^https?://#', '', rtrim((string)($dev['github'] ?? ''), '/'))) . $link(t('เว็บไซต์', 'Website'), (string)($dev['web'] ?? ''), preg_replace('#^https?://#', '', rtrim((string)($dev['web'] ?? ''), '/'))) . '</ul></section>' : '')
        . '<section><h4>' . e(t('เกี่ยวกับโครงการ', 'About the project')) . '</h4><ul class="ab-list">' . implode('', array_map(fn($f) => '<li>' . e($f) . '</li>', $feat)) . '</ul>'
        . '<p class="ab-label">' . e(t('เทคโนโลยีที่ใช้', 'Technology')) . '</p><div class="ab-chips">' . $chips . '</div></section>'
        . '<section><h4>' . e(t('เครดิตและสัญญาอนุญาต', 'Credits and licences')) . '</h4><p class="ab-note">' . e(t('ทุกรายการเป็นสิทธิ์ของเจ้าของแต่ละรายและใช้ภายใต้สัญญาอนุญาตที่ระบุ', 'Every item belongs to its owner and is used under the licence shown')) . '</p><div class="ab-credits" tabindex="0" role="region" aria-label="' . e(t('รายการเครดิต (เลื่อนดูได้)', 'Credits list (scrollable)')) . '"><ul class="ab-list">' . $li . '</ul></div></section>'
        . '</div>';
}

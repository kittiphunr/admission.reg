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

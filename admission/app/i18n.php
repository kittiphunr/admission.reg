<?php
declare(strict_types=1);
/**
 * สองภาษา ไทย / English (Bilingual Thai–English)
 *  - ภาษาของผู้เยี่ยมชม: ?lang=th|en → จำในคุกกี้ `lang` (และบันทึกที่บัญชีผู้ใช้ users.lang เมื่อล็อกอินอยู่)
 *    ถ้ายังไม่เคยเลือก ใช้ภาษาแรกใน Accept-Language (en → อังกฤษ) ไม่เช่นนั้นไทย
 *  - ข้อความ: t('ข้อความไทย', 'English text')  — คืนข้อความตามภาษาปัจจุบัน (ไม่ escape; ใช้ e(t(...)) ในหน้าเว็บ)
 *  - หน้าเจ้าหน้าที่ (admin/) และสคริปต์ CLI ใช้ภาษาไทยเสมอ  · อีเมลส่งเป็นภาษาของผู้รับ (users.lang) ด้วย lang_scope()
 */
function lang_force(?string $l = null): ?string
{
    static $forced = null;
    if (func_num_args() > 0) $forced = $l === null ? null : ($l === 'en' ? 'en' : 'th');
    return $forced;
}
function lang(): string
{
    if (($f = lang_force()) !== null) return $f;
    $c = $_COOKIE['lang'] ?? '';
    if ($c === 'th' || $c === 'en') return $c;
    $al = strtolower(trim(explode(',', (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''))[0] ?? ''));
    return str_starts_with($al, 'en') ? 'en' : 'th';
}
function is_en(): bool { return lang() === 'en'; }
/** ข้อความตามภาษา: t('ไทย', 'English') */
function t(string $th, string $en): string { return lang() === 'en' ? $en : $th; }
/** ทำงานชั่วคราวในภาษาที่ระบุ (ใช้สร้างอีเมลเป็นภาษาของผู้รับ) */
function lang_scope(string $l, callable $fn)
{
    $prev = lang_force(); lang_force($l);
    try { return $fn(); } finally { lang_force($prev); }
}
/** ภาษาที่ผู้ใช้ตั้งไว้ (users.lang) จากแถวผู้ใช้หรือใบสมัคร (มี user_id) */
function user_lang(array $row): string
{
    if (isset($row['lang'])) return $row['lang'] === 'en' ? 'en' : 'th';
    static $cache = [];
    $uid = (int)($row['user_id'] ?? 0);
    if ($uid <= 0) return 'th';
    return $cache[$uid] ??= ((row('SELECT lang FROM users WHERE id=?', [$uid])['lang'] ?? 'th') === 'en' ? 'en' : 'th');
}
/** ตั้งค่าภาษาจาก ?lang= (เรียกต้นสคริปต์ก่อนส่งเอาต์พุต) */
function lang_init(): void
{
    $want = $_GET['lang'] ?? null;
    if ($want !== 'th' && $want !== 'en') return;
    if (lang_force() !== null) return;   // หน้าเจ้าหน้าที่ไม่เปลี่ยนภาษา
    $_COOKIE['lang'] = $want;
    if (!headers_sent()) setcookie('lang', $want, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    if (function_exists('current_user') && ($u = current_user())) q('UPDATE users SET lang=? WHERE id=?', [$want, $u['id']]);
}
/** ลิงก์สลับภาษา (คงพารามิเตอร์อื่นของหน้าไว้) */
function lang_url(string $to): string
{
    $q = $_GET; $q['lang'] = $to;
    return strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?') . '?' . http_build_query($q);
}

// ---------- ป้ายสถานะ/ข้อความช่วยเหลือ ตามภาษา ----------
function status_label(string $s): string
{
    return lang() === 'en' ? ['draft' => 'Draft', 'pending' => 'Under review', 'approved' => 'Documents approved', 'revision' => 'Revision required', 'rejected' => 'Not eligible'][$s] ?? $s : STATUS_LABELS[$s] ?? $s;
}
function status_help(string $s): string
{
    if (lang() !== 'en') return STATUS_HELP[$s] ?? '';
    return [
        'draft' => 'You have not submitted your application yet. Please complete the information, attach all documents and press "Submit application".',
        'pending' => 'The staff have received your application and are reviewing your documents. You will be notified by e-mail when the review is complete. You can also check back here at any time.',
        'approved' => 'Your documents have been approved. Please follow the announcements of the examination / interview schedule.',
        'revision' => 'Some items need correcting. Please read the message from the staff, correct your information or documents, and submit again.',
        'rejected' => 'Sorry, your application does not meet the eligibility criteria in the announcement.',
    ][$s] ?? '';
}
function result_label(string $r): string
{
    return lang() === 'en' ? ['passed' => 'Selected', 'reserve' => 'Waiting list', 'failed' => 'Not selected'][$r] ?? $r : RESULT_LABELS[$r] ?? $r;
}
function pay_label(string $s): string
{
    return lang() === 'en' ? ['pending' => 'Awaiting verification', 'verified' => 'Payment confirmed', 'rejected' => 'Evidence not accepted'][$s] ?? $s : PAY_LABELS[$s] ?? $s;
}
function pay_kind_label(string $k): string
{
    return lang() === 'en' ? ['application' => 'Application fee', 'enrollment' => 'Enrolment fee'][$k] ?? $k : PAY_KINDS[$k] ?? $k;
}
function report_label(string $s): string
{
    return lang() === 'en' ? ['submitted' => 'Awaiting document check', 'verified' => 'Report-in complete', 'revision' => 'Documents need correcting'][$s] ?? $s : REPORT_LABELS[$s] ?? $s;
}
/** ผู้รับผิดชอบการรับสมัคร (ตั้งที่ contact.person / person_en / person_phone / person_email) — null ถ้ายังไม่ได้ตั้งชื่อ; โทร/อีเมลว่างใช้ของหน่วยงาน */
function contact_person(): ?array
{
    $c = (array)cfg('contact', []); $en = lang() === 'en';
    $name = trim((string)($en && !empty($c['person_en']) ? $c['person_en'] : ($c['person'] ?? '')));
    if ($name === '') return null;
    return ['name' => $name, 'phone' => (string)(($c['person_phone'] ?? '') !== '' ? $c['person_phone'] : ($c['phone'] ?? '')), 'email' => (string)(($c['person_email'] ?? '') !== '' ? $c['person_email'] : ($c['email'] ?? ''))];
}
/** ข้อความสำเร็จรูปในประวัติสถานะที่ระบบบันทึกเป็นภาษาไทย → แสดงเป็นอังกฤษเมื่อใช้ภาษาอังกฤษ (ข้อความที่เจ้าหน้าที่พิมพ์เองแสดงตามที่พิมพ์) */
function history_note(string $note): string
{
    if (lang() !== 'en') return $note;
    return ['ผู้สมัครส่งใบสมัคร' => 'Application submitted', 'ผู้สมัครส่งเอกสารที่แก้ไขแล้ว' => 'Corrected documents submitted'][$note] ?? $note;
}
/** ระดับการศึกษา (ค่าในฐานข้อมูลเป็นภาษาไทย) */
function level_label(string $level): string
{
    return lang() === 'en' ? ['ปริญญาตรี' => 'Bachelor\'s degree', 'ปริญญาโท' => 'Master\'s degree', 'ปริญญาเอก' => 'Doctoral degree', 'ประกาศนียบัตรบัณฑิต' => 'Graduate diploma'][$level] ?? $level : $level;
}
/** ชื่อสาขา/คณะ ตามภาษา (ใช้ name_en/faculty_en ถ้ามี) */
function prog_name(array $p): string
{
    if (lang() === 'en' && !empty($p['name_en'])) return (string)$p['name_en'];
    return (string)($p['name'] ?? $p['pname'] ?? $p['program_name'] ?? '');
}
function prog_faculty(array $p): string
{
    if (lang() === 'en' && !empty($p['faculty_en'])) return (string)$p['faculty_en'];
    return (string)($p['faculty'] ?? '');
}
/** ตัวเลือกคำนำหน้า (ค่าที่เก็บ => ป้ายตามภาษา) แยกตามประเภทผู้สมัคร */
function prefix_options(string $type = 'thai'): array
{
    if ($type === 'foreign') return ['Mr.' => 'Mr.', 'Ms.' => 'Ms.', 'Mrs.' => 'Mrs.', 'Venerable' => t('พระภิกษุ (Venerable)', 'Venerable (Bhikkhu)'), 'Novice' => t('สามเณร (Novice)', 'Novice (Samanera)'), 'Other' => t('อื่น ๆ', 'Other')];
    return ['นาย' => t('นาย', 'Mr. (นาย)'), 'นางสาว' => t('นางสาว', 'Ms. (นางสาว)'), 'นาง' => t('นาง', 'Mrs. (นาง)'), 'พระ' => t('พระ', 'Venerable (พระ)'), 'สามเณร' => t('สามเณร', 'Novice (สามเณร)'), 'อื่น ๆ' => t('อื่น ๆ', 'Other')];
}
function monk_prefixes(): array { return ['พระ', 'สามเณร', 'Venerable', 'Novice']; }
function is_monk_prefix(string $p): bool { return in_array($p, monk_prefixes(), true); }
/** สามเณร (ไม่มีพรรษา · ใช้ผู้ปกครองให้ความยินยอม) */
function is_novice_prefix(string $p): bool { return in_array($p, ['สามเณร', 'Novice'], true); }
/** ชื่อเต็มสำหรับแสดง: ไทยต่อคำนำหน้าติดชื่อ, อังกฤษเว้นวรรค */
function full_name(string $prefix, string $first, string $last): string
{
    return preg_match('/^[A-Za-z]/', $prefix) ? trim($prefix . ' ' . $first . ' ' . $last) : trim($prefix . $first . ' ' . $last);
}

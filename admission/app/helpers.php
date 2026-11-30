<?php
declare(strict_types=1);

const STATUS_LABELS = [
    'draft'    => 'กำลังกรอกใบสมัคร',
    'pending'  => 'รอตรวจสอบ',
    'approved' => 'ผ่านการตรวจเอกสาร',
    'revision' => 'ต้องแก้ไขเอกสาร',
    'rejected' => 'ไม่ผ่านคุณสมบัติ',
];
const STATUS_HELP = [
    'draft'    => 'ท่านยังไม่ได้ส่งใบสมัคร กรุณากรอกข้อมูลและแนบเอกสารให้ครบถ้วน แล้วกดส่งใบสมัคร',
    'pending'  => 'เจ้าหน้าที่ได้รับใบสมัครแล้ว และอยู่ระหว่างการตรวจสอบเอกสาร ท่านยังไม่ต้องดำเนินการใด',
    'approved' => 'เอกสารของท่านผ่านการตรวจสอบแล้ว กรุณาติดตามประกาศกำหนดการสอบ/สัมภาษณ์ต่อไป',
    'revision' => 'พบรายการที่ต้องแก้ไข กรุณาอ่านข้อความจากเจ้าหน้าที่ แก้ไขข้อมูล/เอกสาร แล้วส่งใบสมัครอีกครั้ง',
    'rejected' => 'ขออภัย ใบสมัครของท่านไม่ผ่านเกณฑ์คุณสมบัติตามประกาศ',
];
const STATUS_COLORS = [   // [bg, text]
    'draft' => ['#EEE8DA', '#6B5F63'], 'pending' => ['#FFF1CC', '#9A6200'], 'approved' => ['#DDF0E4', '#17633A'],
    'revision' => ['#E1EDF8', '#1F5E8C'], 'rejected' => ['#F9DEDC', '#B3261E'],
];

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim((string)cfg('base_url'), '/') . '/' . ltrim($path, '/');
}
// ลิงก์ภายในเว็บ (path สัมพัทธ์จากโฟลเดอร์ระบบ) — ใช้ path เสมอเพื่อไม่ผูกกับโดเมน
function href(string $path = ''): string
{
    $p = parse_url((string)cfg('base_url'), PHP_URL_PATH) ?: '';
    return rtrim($p, '/') . '/' . ltrim($path, '/');
}
function redirect(string $path): never
{
    header('Location: ' . href($path));
    exit;
}

function flash(string $type, string $msg, string $title = ''): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg, 'title' => $title];
}
function pull_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): void
{
    $ok = isset($_POST['_csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['_csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('หน้าเว็บหมดอายุ กรุณากลับไปโหลดหน้าใหม่แล้วลองอีกครั้ง');
    }
}

function post(string $k, string $default = ''): string
{
    return trim((string)($_POST[$k] ?? $default));
}
function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}
function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

// ---------- วันที่ไทย ----------
function thai_date(?string $dt, bool $time = false): string
{
    if (!$dt) return '-';
    $t = strtotime($dt);
    if (!$t) return '-';
    if (lang() === 'en') return date('j M Y', $t) . ($time ? ', ' . date('H:i', $t) : '');   // อังกฤษ: ปี ค.ศ.
    $m = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $s = (int)date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . ((int)date('Y', $t) + 543);
    return $time ? $s . ' เวลา ' . date('H:i', $t) . ' น.' : $s;
}

// ---------- เข้ารหัสเลขบัตรประชาชน (AES-256-GCM) ----------
function app_key(): string
{
    $k = (string)cfg('app_key');
    if (!preg_match('/^[0-9a-f]{64}$/i', $k)) {
        throw new RuntimeException('app_key ต้องเป็นเลขฐาน 16 ยาว 64 ตัวอักษร');
    }
    return hex2bin($k);
}
function enc_value(string $plain): string
{
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function dec_value(?string $b64): string
{
    if (!$b64) return '';
    $raw = base64_decode($b64, true);
    if ($raw === false || strlen($raw) < 29) return '';
    $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $pt === false ? '' : $pt;
}
function hash_value(string $plain): string
{
    return hash_hmac('sha256', $plain, app_key());
}
function mask_nid(string $nid): string
{
    return strlen($nid) === 13 ? substr($nid, 0, 1) . '-xxxx-xxxxx-' . substr($nid, 10, 2) . '-' . substr($nid, 12) : '-';
}
// ตรวจเลขบัตรประชาชนไทย (checksum)
function valid_thai_nid(string $n): bool
{
    if (!preg_match('/^\d{13}$/', $n)) return false;
    $s = 0;
    for ($i = 0; $i < 12; $i++) $s += (int)$n[$i] * (13 - $i);
    return ((11 - $s % 11) % 10) === (int)$n[12];
}

function cycle_open(): bool
{
    $n = time();
    return $n >= strtotime((string)cfg('cycle.open')) && $n <= strtotime((string)cfg('cycle.close'));
}

/** รอบรับสมัครที่แสดงหน้าแรก [ [n, from(Y-m-d), to(Y-m-d)] ] — ปรับได้ด้วย config cycle.rounds (ค่าเริ่มต้นตามประกาศ ปีการศึกษา ๒๕๗๐) */
function admission_rounds(): array
{
    $cfg = cfg('cycle.rounds');
    $def = [[1, '2026-09-01', '2026-11-22'], [2, '2026-11-23', '2027-03-21'], [3, '2027-03-22', '2027-05-23']];
    $out = [];
    foreach (is_array($cfg) && $cfg ? $cfg : $def as $i => $r) if (is_array($r) && count($r) >= 3 && strtotime((string)$r[1]) && strtotime((string)$r[2])) $out[] = [(int)$r[0] ?: $i + 1, (string)$r[1], (string)$r[2]];
    return $out ?: $def;
}
/** ดัชนีรอบที่กำลังรับสมัครอยู่ตอนนี้ (null = ไม่อยู่ในรอบใด) */
function admission_round_now(?int $ts = null): ?int
{
    $ts ??= time();
    foreach (admission_rounds() as $i => [$n, $f, $to]) if ($ts >= strtotime($f . ' 00:00:00') && $ts <= strtotime($to . ' 23:59:59')) return $i;
    return null;
}

function status_badge(string $s): string
{
    [$bg, $fg] = STATUS_COLORS[$s] ?? ['#eee', '#333'];
    return '<span class="inline-block rounded-full px-3 py-0.5 text-sm font-bold" style="background:' . $bg . ';color:' . $fg . '">' . e(status_label($s)) . '</span>';
}

function audit(string $action, string $detail = ''): void
{
    q('INSERT INTO audit_log (admin_id, action, detail, ip, created_at) VALUES (?,?,?,?,?)',
        [$_SESSION['admin_id'] ?? null, $action, mb_substr($detail, 0, 255), client_ip(), now()]);
}

const INPUT_CLS = 'inp min-h-[44px]';
const BTN_CLS = 'btn btn-primary';
const BTN2_CLS = 'btn btn-accent';
const CARD_CLS = 'card p-6';

function field_err(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<p class="text-sm text-[#B3261E] mt-1">' . e($errors[$k]) . '</p>' : '';
}
function password_ok(string $p): ?string
{
    if (mb_strlen($p) < 8) return 'รหัสผ่านต้องยาวอย่างน้อย 8 ตัวอักษร';
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) return 'รหัสผ่านต้องมีทั้งตัวอักษรและตัวเลข';
    return null;
}

// ---------- กำหนดการสอบ / ประกาศผล ----------
const RESULT_LABELS = ['passed' => 'ผ่านการคัดเลือก', 'reserve' => 'สำรอง', 'failed' => 'ไม่ผ่านการคัดเลือก'];
const RESULT_COLORS = ['passed' => ['#DDF0E4', '#17633A'], 'reserve' => ['#FFF1CC', '#9A6200'], 'failed' => ['#F9DEDC', '#B3261E']];
const EXAM_KINDS = ['written' => 'สอบข้อเขียน', 'interview' => 'สอบสัมภาษณ์', 'both' => 'สอบข้อเขียนและสัมภาษณ์'];

function thai_date_long(?string $d): string
{
    if (!$d || !($t = strtotime($d))) return '-';
    if (lang() === 'en') return date('l, j F Y', $t);
    $days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
    $m = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    return 'วัน' . $days[(int)date('w', $t)] . 'ที่ ' . (int)date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . ((int)date('Y', $t) + 543);
}
function hm(?string $t): string
{
    return $t ? substr($t, 0, 5) : '';
}
function exam_time_range(array $s): string
{
    return hm($s['start_time']) . ($s['end_time'] ? '–' . hm($s['end_time']) : '') . (lang() === 'en' ? '' : ' น.');
}
// ปกปิดนามสกุลในประกาศสาธารณะ เช่น "นายสมชาย ใ***"
function mask_name(string $prefix, string $first, string $last): string
{
    return trim($prefix . $first . ' ' . (mb_strlen($last) > 0 ? mb_substr($last, 0, 1) . '***' : ''));
}
function result_badge(string $r, ?int $rank = null): string
{
    [$bg, $fg] = RESULT_COLORS[$r] ?? ['#eee', '#333'];
    $label = result_label($r) . ($r === 'reserve' && $rank ? t(' ลำดับที่ ', ' no. ') . $rank : '');
    return '<span class="inline-block rounded-full px-3 py-0.5 text-sm font-bold" style="background:' . $bg . ';color:' . $fg . '">' . e($label) . '</span>';
}
function results_published(?array $program): bool
{
    return $program && !empty($program['results_published_at']) && strtotime($program['results_published_at']) <= time();
}

// ---------- การชำระเงิน / รายงานตัว ----------
const PAY_LABELS = ['pending' => 'รอตรวจสอบหลักฐาน', 'verified' => 'ยืนยันการชำระแล้ว', 'rejected' => 'หลักฐานไม่ถูกต้อง'];
const PAY_COLORS = ['pending' => ['#FFF1CC', '#9A6200'], 'verified' => ['#DDF0E4', '#17633A'], 'rejected' => ['#F9DEDC', '#B3261E']];
const PAY_KINDS = ['application' => 'ค่าสมัครสอบ', 'enrollment' => 'ค่าธรรมเนียมแรกเข้า'];
const REPORT_LABELS = ['submitted' => 'รอตรวจเอกสารรายงานตัว', 'verified' => 'รายงานตัวเรียบร้อย', 'revision' => 'ต้องแก้ไขเอกสาร'];
const REPORT_COLORS = ['submitted' => ['#FFF1CC', '#9A6200'], 'verified' => ['#DDF0E4', '#17633A'], 'revision' => ['#E1EDF8', '#1F5E8C'], 'waived' => ['#EEE8DA', '#6B5F63'], 'none' => ['#F9DEDC', '#B3261E']];

function pay_badge(string $s): string
{
    [$bg, $fg] = PAY_COLORS[$s] ?? ['#eee', '#333'];
    return '<span class="inline-block rounded-full px-3 py-0.5 text-sm font-bold" style="background:' . $bg . ';color:' . $fg . '">' . e(pay_label($s)) . '</span>';
}
function report_badge(string $key, string $label): string
{
    [$bg, $fg] = REPORT_COLORS[$key] ?? ['#eee', '#333'];
    return '<span class="inline-block rounded-full px-3 py-0.5 text-sm font-bold" style="background:' . $bg . ';color:' . $fg . '">' . e($label) . '</span>';
}
function money($n): string
{
    return number_format((float)$n, 2);
}
function fee_amount(string $kind): float
{
    return max(0.0, (float)cfg('payment.' . $kind . '_fee', 0));
}
function fee_enabled(string $kind): bool
{
    return fee_amount($kind) > 0;
}
function latest_payment(int $appId, string $kind): ?array
{
    return row('SELECT * FROM payments WHERE application_id=? AND kind=? ORDER BY (status="verified") DESC, id DESC LIMIT 1', [$appId, $kind]);
}
function is_paid(int $appId, string $kind = 'application'): bool
{
    return !fee_enabled($kind) || (bool)row('SELECT 1 FROM payments WHERE application_id=? AND kind=? AND status="verified" LIMIT 1', [$appId, $kind]);
}
/** เงื่อนไข SQL “ชำระค่าสมัครแล้ว (หรือไม่เก็บค่าสมัคร)” สำหรับตาราง applications ที่ใช้ alias นี้ */
function sql_paid(string $alias = 'a'): string
{
    return fee_enabled('application') ? "EXISTS (SELECT 1 FROM payments pm WHERE pm.application_id=$alias.id AND pm.kind='application' AND pm.status='verified')" : '1=1';
}
function in_report_window(array $prog): bool
{
    $today = date('Y-m-d');
    if (!empty($prog['report_open']) && $today < $prog['report_open']) return false;
    if (!empty($prog['report_close']) && $today > $prog['report_close']) return false;
    return true;
}

// ---------- PromptPay (EMV QR) ----------
function crc16_ccitt(string $s): string
{
    $crc = 0xFFFF;
    for ($i = 0, $n = strlen($s); $i < $n; $i++) {
        $crc ^= ord($s[$i]) << 8;
        for ($b = 0; $b < 8; $b++) $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
    }
    return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
}
/** สร้างข้อความ QR พร้อมเพย์ จากเบอร์โทร (10 หลัก) / เลขบัตรประชาชนหรือเลขผู้เสียภาษี (13 หลัก) / e-Wallet (15 หลัก) */
function promptpay_payload(string $id, ?float $amount = null): ?string
{
    $id = preg_replace('/\D/', '', $id);
    if (strlen($id) === 10 && $id[0] === '0') { $type = '01'; $proxy = '0066' . substr($id, 1); }
    elseif (strlen($id) === 13) { $type = '02'; $proxy = $id; }
    elseif (strlen($id) === 15) { $type = '03'; $proxy = $id; }
    else return null;
    $tlv = fn(string $tag, string $val) => $tag . str_pad((string)strlen($val), 2, '0', STR_PAD_LEFT) . $val;
    $merchant = $tlv('00', 'A000000677010111') . $tlv($type, $proxy);
    $p = $tlv('00', '01') . $tlv('01', $amount ? '12' : '11') . $tlv('29', $merchant) . $tlv('53', '764');
    if ($amount) $p .= $tlv('54', number_format($amount, 2, '.', ''));
    $p .= $tlv('58', 'TH') . '6304';
    return $p . crc16_ccitt($p);
}

function thai_num_text(int $n): string
{
    if ($n >= 1000000) return thai_num_text(intdiv($n, 1000000)) . 'ล้าน' . ($n % 1000000 ? thai_num_text($n % 1000000) : '');
    $w = ['ศูนย์', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
    $pos = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน'];
    $s = strrev((string)$n);
    $len = strlen($s);
    $out = '';
    for ($i = $len - 1; $i >= 0; $i--) {
        $d = (int)$s[$i];
        if ($d === 0) continue;
        if ($i === 0 && $d === 1 && $len > 1) $out .= 'เอ็ด';
        elseif ($i === 1 && $d === 2) $out .= 'ยี่สิบ';
        elseif ($i === 1 && $d === 1) $out .= 'สิบ';
        else $out .= $w[$d] . $pos[$i];
    }
    return $out === '' ? $w[0] : $out;
}
function thai_baht_text($amount): string
{
    $amount = round((float)$amount, 2);
    $baht = (int)floor($amount);
    $satang = (int)round(($amount - $baht) * 100);
    return ($baht === 0 ? 'ศูนย์' : thai_num_text($baht)) . 'บาท' . ($satang === 0 ? 'ถ้วน' : thai_num_text($satang) . 'สตางค์');
}

/**
 * ตรวจและบันทึกไฟล์อัปโหลดลง storage/uploads/{appId}/ — คืนชื่อไฟล์ที่บันทึก หรือ null พร้อมข้อความใน $err
 * ($err = null และคืน null เมื่อไม่ได้เลือกไฟล์)
 */
function store_upload(?array $fi, string $prefix, int $appId, array $mimes, ?string &$err): ?string
{
    $err = null;
    if (!$fi || $fi['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($fi['error'] !== UPLOAD_ERR_OK) { $err = 'อัปโหลดไม่สำเร็จ (ไฟล์อาจใหญ่เกินไป)'; return null; }
    $max = (int)cfg('upload.max_mb', 5) * 1024 * 1024;
    if ($fi['size'] > $max) { $err = 'ไฟล์ต้องมีขนาดไม่เกิน ' . cfg('upload.max_mb', 5) . ' MB'; return null; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fi['tmp_name']);
    if (!isset($mimes[$mime])) { $err = 'ชนิดไฟล์ไม่ถูกต้อง (รับเฉพาะ ' . implode('/', array_map('strtoupper', array_values($mimes))) . ')'; return null; }
    $dir = storage_dir('uploads') . '/' . $appId;
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $mimes[$mime];
    if (!move_uploaded_file($fi['tmp_name'], "$dir/$name")) { $err = 'บันทึกไฟล์ไม่สำเร็จ'; return null; }
    return $name;
}


// ---------- เอกสารประกอบการสมัคร (8 รายการตามประกาศ) ----------
/** req: always = จำเป็นเสมอ · monk = พระภิกษุ/สามเณร · namechange = เมื่อเคยเปลี่ยนชื่อ · visa = เมื่อพำนักในไทย (ผู้สมัครต่างชาติ) · opt = ไม่บังคับ · auto = ระบบสร้างให้ (ไม่ต้องแนบ)
 *  $type: 'thai' (8 รายการตามประกาศ) | 'foreign' (ผู้สมัครต่างชาติ: หนังสือเดินทาง วีซ่า หลักฐานการเงิน ฯลฯ) */
function application_docs(string $type = 'thai'): array
{
    $any = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png']; $img = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    $D = fn(string $key, int $n, string $col, string $req, array $mimes, string $hint, string $th, string $en, string $dth, string $den, string $tth = '', string $ten = '') =>
        ['key' => $key, 'n' => $n, 'label' => $th, 'label_en' => $en, 'desc' => $dth, 'desc_en' => $den, 'col' => $col ?: null, 'req' => $req, 'mimes' => $mimes, 'hint' => $hint] + ($tth !== '' ? ['tag' => $tth, 'tag_en' => $ten] : []);
    if ($type === 'foreign') return [
        $D('form', 1, '', 'auto', [], '', 'แบบสมัครหรือข้อมูลการสมัคร', 'Application form', 'หลักฐานยืนยันการสมัครออนไลน์จากระบบ (พิมพ์/บันทึก PDF ได้จากหน้าสถานะ)', 'The online application confirmation generated by the system (print / save as PDF from your status page)'),
        $D('passport', 2, 'doc_passport', 'always', $any, 'JPG/PNG/PDF', 'หนังสือเดินทาง (หน้าข้อมูลและรูปถ่าย)', 'Passport (data / photo page)', 'หน้าที่มีรูปถ่ายและข้อมูลส่วนตัว อายุคงเหลืออย่างน้อย 6 เดือน', 'The page with your photo and personal details; valid for at least 6 more months'),
        $D('photo', 3, 'doc_photo', 'always', $img, 'JPG/PNG', 'รูปถ่ายสำหรับการสมัคร', 'Passport-style photo', 'รูปถ่ายสุภาพ หน้าตรง เห็นใบหน้าชัดเจน', 'A recent, clear, front-facing photo'),
        $D('qualification', 4, 'doc_qualification', 'always', $any, 'JPG/PNG/PDF', 'วุฒิการศึกษาที่สำเร็จล่าสุด', 'Certificate / diploma of your previous education', 'ใบประกาศนียบัตร/ปริญญาบัตร (ถ้าไม่ใช่ภาษาไทยหรืออังกฤษ ให้แนบคำแปล)', 'Certificate or degree (attach a translation if not in Thai or English)'),
        $D('transcript', 5, 'doc_transcript', 'always', $any, 'JPG/PNG/PDF', 'ระเบียนแสดงผลการเรียน', 'Academic transcript', 'ฉบับสมบูรณ์ (ถ้าไม่ใช่ภาษาไทยหรืออังกฤษ ให้แนบคำแปล)', 'Complete transcript (attach a translation if not in Thai or English)'),
        $D('visa', 6, 'doc_visa', 'visa', $any, 'JPG/PNG/PDF', 'วีซ่า/ตราประทับตรวจลงตราในประเทศไทย', 'Thai visa / current permission to stay', 'จำเป็นเมื่อท่านพำนักอยู่ในประเทศไทยแล้ว', 'Required if you are already in Thailand', 'จำเป็นเมื่อพำนักในประเทศไทย', 'Required if you are in Thailand'),
        $D('financial', 7, 'doc_financial', 'always', $any, 'JPG/PNG/PDF', 'หลักฐานการเงินหรือหนังสือรับรองผู้ให้ทุน', 'Proof of finances or sponsor / scholarship letter', 'รายการเดินบัญชีล่าสุด หรือหนังสือรับรองจากผู้ปกครอง/ผู้สนับสนุน/ผู้ให้ทุน', 'A recent bank statement, or a letter from your guardian, sponsor or scholarship provider'),
        $D('english', 8, 'doc_english', 'opt', $any, 'JPG/PNG/PDF', 'หลักฐานความสามารถทางภาษา', 'Language proficiency evidence', 'เช่น IELTS / TOEFL / ผลภาษาไทย (ถ้ามี)', 'e.g. IELTS / TOEFL / Thai-language result (if available)', 'ไม่บังคับ', 'Optional'),
        $D('monk', 9, 'doc_monk', 'monk', $any, 'JPG/PNG/PDF', 'หลักฐานการบรรพชา/อุปสมบทและหนังสือรับรองจากวัด', 'Ordination certificate and letter from your temple', 'สำหรับผู้สมัครที่เป็นพระภิกษุ/สามเณร: ใบสุทธิหรือหลักฐานการบวช และหนังสือรับรอง/แนะนำจากเจ้าอาวาสหรือคณะสงฆ์', 'For monks and novices: ordination certificate and a recommendation letter from your abbot or Sangha authority', 'จำเป็นสำหรับพระภิกษุ/สามเณร', 'Required for monks and novices'),
    ];
    return [
        $D('form', 1, '', 'auto', [], '', 'แบบสมัครหรือข้อมูลการสมัคร', 'Application form', 'แบบสมัครที่กรอกครบถ้วน หรือหลักฐานยืนยันการสมัครออนไลน์จากระบบรับสมัคร', 'The completed application form, or the online application confirmation generated by the system'),
        $D('idcard', 2, 'doc_idcard', 'always', $any, 'JPG/PNG/PDF', 'สำเนาบัตรประจำตัวประชาชน', 'Copy of national ID card', 'ใช้เอกสารที่ยังไม่หมดอายุ และข้อมูลในเอกสารต้องตรงกับข้อมูลของผู้สมัคร', 'Use an unexpired document whose details match your application'),
        $D('housereg', 3, 'doc_housereg', 'always', $any, 'JPG/PNG/PDF', 'สำเนาทะเบียนบ้าน', 'Copy of house registration', 'สำเนาทะเบียนบ้านหน้าที่มีชื่อและข้อมูลของผู้สมัครปรากฏอย่างชัดเจน', 'The house-registration page showing your name and details clearly'),
        $D('qualification', 4, 'doc_qualification', 'always', $any, 'JPG/PNG/PDF', 'หลักฐานคุณวุฒิการศึกษา', 'Educational qualification', 'ใบประกาศนียบัตร ใบรับรองคุณวุฒิ หรือเอกสารแสดงการสำเร็จการศึกษา', 'Certificate, qualification letter or proof of graduation'),
        $D('transcript', 5, 'doc_transcript', 'always', $any, 'JPG/PNG/PDF', 'ระเบียนแสดงผลการเรียน', 'Academic transcript', 'ระเบียนผลการเรียนฉบับสมบูรณ์ หรือเอกสารที่สถานศึกษาออกให้ตามประกาศ', 'The complete transcript, or the document issued by your school as announced'),
        $D('photo', 6, 'doc_photo', 'always', $img, 'JPG/PNG', 'รูปถ่ายสำหรับการสมัคร', 'Application photo', 'ใช้รูปถ่ายสุภาพ เหมาะสม และมีขนาดตามประกาศรับสมัครของปีการศึกษานั้น', 'A neat, appropriate photo in the size set by the admission announcement'),
        $D('monk', 7, 'doc_monk', 'monk', $any, 'JPG/PNG/PDF', 'เอกสารสำหรับบรรพชิต', 'Documents for monks and novices', 'เช่น หนังสือสุทธิ หนังสือรับรองสถานภาพ หรือเอกสารจากวัดตามที่หลักสูตรกำหนด', 'e.g. ordination certificate (Suthi), status letter, or temple documents required by the programme', 'จำเป็นสำหรับพระภิกษุ/สามเณร', 'Required for monks and novices'),
        $D('namechange', 8, 'doc_namechange', 'namechange', $any, 'JPG/PNG/PDF', 'เอกสารกรณีเปลี่ยนชื่อ', 'Name-change document', 'กรณีเปลี่ยนชื่อหรือนามสกุล ให้แนบหลักฐานทางราชการประกอบการสมัคร', 'If you changed your first name or surname, attach the official document', 'จำเป็นเมื่อเคยเปลี่ยนชื่อ/นามสกุล', 'Required if your name has changed'),
    ];
}
/** แถวข้อมูลที่พักการเดินทางและผู้ปกครอง (สามเณร) สำหรับเอกสารพิมพ์/หน้าตรวจ: [[ป้าย, ค่า, เต็มแถว?]] ว่างถ้าไม่มีข้อมูล */
function monk_extra_rows(array $app): array
{
    $stay = trim(option_label('monk_stay', (string)($app['monk_stay'] ?? '')) . (($app['monk_stay_note'] ?? '') !== '' ? ' — ' . $app['monk_stay_note'] : ''));
    $rows = [];
    if (!is_novice_prefix((string)($app['prefix'] ?? ''))) {
        if (($app['monk_rank'] ?? '') !== '') $rows[] = [t('สมณศักดิ์', 'Ecclesiastical rank'), $app['monk_rank']];
        $duty = trim(option_label('monk_duty', (string)($app['monk_duty'] ?? '')) . (($app['monk_duty_note'] ?? '') !== '' ? ' — ' . $app['monk_duty_note'] : ''));
        if ($duty !== '') $rows[] = [t('ตำแหน่ง/หน้าที่ในวัด', 'Post at the temple'), $duty, true];
    }
    if ($stay !== '') $rows[] = [t('ที่พักระหว่างศึกษา', 'Accommodation'), $stay, true];
    if (($app['monk_travel'] ?? '') !== '') $rows[] = [t('การเดินทาง', 'Travel'), option_label('monk_travel', (string)$app['monk_travel'])];
    if (is_novice_prefix((string)($app['prefix'] ?? '')) && ($app['monk_consent_name'] ?? '') !== '') $rows[] = [t('ผู้ปกครองที่ให้ความยินยอม', 'Consenting guardian'), trim($app['monk_consent_name'] . ' · ' . ($app['monk_consent_phone'] ?? ''), ' ·')];
    return $rows;
}
/** แถวความต้องการพิเศษ (ถ้ามี) สำหรับเอกสารพิมพ์/หน้าตรวจ */
function special_needs_rows(array $app): array
{
    $k = (string)($app['special_needs'] ?? ''); if ($k === '' || $k === 'None') return [];
    $v = option_label('special', $k) . (($app['special_needs_note'] ?? '') !== '' ? ' — ' . $app['special_needs_note'] : '');
    return [[t('ความต้องการพิเศษ', 'Special needs'), $v, true]];
}
function doc_label(array $d): string { return lang() === 'en' ? ($d['label_en'] ?? $d['label']) : $d['label']; }
function doc_desc(array $d): string { return lang() === 'en' ? ($d['desc_en'] ?? $d['desc']) : $d['desc']; }
function doc_tag(array $d): string { return lang() === 'en' ? ($d['tag_en'] ?? ($d['tag'] ?? '')) : ($d['tag'] ?? ''); }
function doc_required(array $d, string $prefix, bool $nameChanged, bool $inThailand = false): bool
{
    return match ($d['req']) { 'always' => true, 'monk' => is_monk_prefix($prefix), 'namechange' => $nameChanged, 'visa' => $inThailand, default => false };
}
/** ชุดสีการ์ด (วนซ้ำ 4 สี ตามแบบ): ชมพู ฟ้า ทอง เขียว */
function doc_tone(int $i): array
{
    $t = [['#8B0057', '#FDF6FA', '#EBD3E0'], ['#3D5FA8', '#F5F8FE', '#D6DFF3'], ['#A67F1F', '#FFFCF0', '#EDE3B8'], ['#4C8C5A', '#F5FAF6', '#D3E6D8']];
    $c = $t[$i % 4];
    $title = [2 => '#7A5A0C', 3 => '#2F6B3F'][$i % 4] ?? $c[0];   // สีป้ายเลขและหัวการ์ดทอง/เขียวเข้มขึ้นให้ผ่านคอนทราสต์ AA (ตัวอักษรขาวบนป้าย / บนพื้นการ์ดอ่อน)
    return ['badge' => $title, 'bg' => $c[1], 'bd' => $c[2], 'title' => $title];
}
/** ลิงก์ดูไฟล์ของเอกสารใบสมัครที่แนบแล้ว: [ [label, type(ใน file.php)] ] */
function app_doc_links(array $app): array
{
    $out = [];
    foreach (application_docs(($app['applicant_type'] ?? 'thai') === 'foreign' ? 'foreign' : 'thai') as $d) if ($d['col'] && !empty($app[$d['col']])) $out[] = [doc_label($d), $d['key']];
    if (!empty($app['doc_abbot'])) $out[] = [t('หนังสือรับรอง/อนุญาตจากเจ้าอาวาส', 'Abbot\'s letter'), 'abbot'];
    if (!empty($app['doc_guardian'])) $out[] = [t('หนังสือยินยอมจากผู้ปกครอง (สามเณร)', 'Guardian\'s consent letter (novice)'), 'guardian'];
    return $out;
}


/** โฟลเดอร์เก็บข้อมูลที่เขียนได้ (ไฟล์แนบ/บันทึกอีเมล) — ปรับได้ด้วย config storage.dir (ใช้แยกสภาพแวดล้อมทดสอบ) */
function storage_dir(string $sub = ''): string
{
    $base = rtrim((string)cfg('storage.dir', APP_ROOT . '/storage'), '/\\');
    return $sub === '' ? $base : $base . '/' . ltrim($sub, '/');
}

/**
 * ไอคอน Feather Icons (https://feathericons.com — MIT License, Copyright (c) 2013-2017 Cole Bemis)
 * ฝังเป็น SVG ในหน้าโดยตรง (ไม่ต้องโหลดไฟล์ภายนอก) สีตามตัวอักษร ขนาดเท่าตัวอักษร (1em)
 * ใช้: <?= icon('check') ?>  หรือกำหนดขนาด/คลาส: icon('printer', '1.25em')
 */
function icon(string $name, string $size = '1.1em', string $class = ''): string
{
    static $paths = [
    'sun' => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
    'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
    'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    'bar-chart-2' => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    'list' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
    'check-square' => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
    'book-open' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    'dollar-sign' => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
    'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
    'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
    'chevron-down' => '<polyline points="6 9 12 15 18 9"/>',
    'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
    'clipboard' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
    'user-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
    'log-in' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>',
    'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
    'alert-triangle' => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    'arrow-left' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
    'arrow-right' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
    'award' => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
    'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    'check' => '<polyline points="20 6 9 17 4 12"/>',
    'check-circle' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
    'clock' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    'corner-up-left' => '<polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/>',
    'credit-card' => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
    'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
    'edit-3' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
    'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>',
    'heart' => '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>',
    'image' => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
    'life-buoy' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><line x1="4.93" y1="4.93" x2="9.17" y2="9.17"/><line x1="14.83" y1="14.83" x2="19.07" y2="19.07"/><line x1="14.83" y1="9.17" x2="19.07" y2="4.93"/><line x1="14.83" y1="9.17" x2="18.36" y2="5.64"/><line x1="4.93" y1="19.07" x2="9.17" y2="14.83"/>',
    'lock' => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    'mail' => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
    'map-pin' => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
    'printer' => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
    'repeat' => '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
    'save' => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
    'scissors' => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><line x1="20" y1="4" x2="8.12" y2="15.88"/><line x1="14.47" y1="14.48" x2="20" y2="20"/><line x1="8.12" y1="8.12" x2="12" y2="12"/>',
    'search' => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
    'send' => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
    'info' => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'trash-2' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>',
    'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'volume-2' => '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/>',
    'x' => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
    'zap' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
    ];
    if (!isset($paths[$name])) return '';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="display:inline-block;vertical-align:-0.16em;flex:none"' . ($class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES) . '"' : '') . '>' . $paths[$name] . '</svg>';
}

// ---------- QR Code ตรวจสอบใบสมัคร (สำหรับเจ้าหน้าที่) ----------
// ลิงก์ใน QR = admin/check.php?no=เลขที่ใบสมัคร&k=ลายเซ็น HMAC (สร้างจาก app_key เดาไม่ได้)
// เจ้าหน้าที่ต้องล็อกอินจึงจะเห็นข้อมูล — QR เองไม่มีข้อมูลส่วนบุคคล มีแค่เลขที่ใบสมัครกับลายเซ็น
function app_qr_sig(string $appNo): string
{
    return substr(hash_hmac('sha256', 'qr|' . $appNo, app_key()), 0, 12);
}
function app_qr_valid(string $appNo, string $sig): bool
{
    return $appNo !== '' && $sig !== '' && hash_equals(app_qr_sig($appNo), $sig);
}
function app_qr_url(array $app): string
{
    return url('admin/check.php') . '?no=' . rawurlencode((string)$app['app_no']) . '&k=' . app_qr_sig((string)$app['app_no']);
}
/** แท็ก canvas ที่ assets/js/qr-render.js วาด QR ให้ (qrcode-generator) — ถ้าไม่มี JS แสดงเลขที่ใบสมัครแทน */
function app_qr_tag(array $app, string $size = '18mm', string $class = 'qr'): string
{
    return '<canvas class="' . e($class) . '" data-qr="' . e(app_qr_url($app)) . '" data-app-no="' . e($app['app_no']) . '" width="2" height="2" style="width:' . e($size) . ';height:' . e($size) . ';image-rendering:pixelated" role="img" aria-label="' . e(t('QR Code ตรวจสอบใบสมัคร ', 'QR code for verifying application ')) . e($app['app_no']) . '"></canvas>';
}
/** บาร์โค้ด Code 128 ของเลขที่ใบสมัคร (สำหรับเครื่องสแกนบาร์โค้ดของเจ้าหน้าที่) — วาดโดย assets/js/barcode-render.js */
function app_barcode_tag(array $app, string $w = '48mm', string $h = '9mm', string $class = 'bc'): string
{
    return '<canvas class="' . e($class) . '" data-barcode="' . e($app['app_no']) . '" data-app-no="' . e($app['app_no']) . '" width="2" height="2" style="width:' . e($w) . ';height:' . e($h) . '" role="img" aria-label="' . e(t('บาร์โค้ดเลขที่ใบสมัคร ', 'Barcode of application number ')) . e($app['app_no']) . '"></canvas>';
}
/** สคริปต์ที่หน้าที่มี QR ต้องโหลด */
function qr_scripts(): string
{
    return '<script src="' . e(href('assets/vendor/qrcode/qrcode.js')) . '"></script><script src="' . e(href('assets/js/qr-render.js')) . '"></script><script src="' . e(href('assets/js/barcode-render.js')) . '"></script>';
}
/** @font-face ของ Sarabun (ฝังในเว็บ ไม่ต้องพึ่ง Google Fonts) — Sarabun (Cadson Demak) SIL OFL 1.1 */
function font_face_css(?string $dir = null): string
{
    $dir = $dir ?? href('assets/fonts/');   // ตัวติดตั้งส่ง path สัมพัทธ์ เพราะยังไม่มี base_url
    $f = fn(int $w, string $file) => "@font-face{font-family:'Sarabun';font-style:normal;font-weight:$w;font-display:swap;src:url('" . $dir . $file . "') format('woff2')}";
    return $f(400, 'Sarabun-400Regular.woff2') . $f(600, 'Sarabun-600SemiBold.woff2') . $f(700, 'Sarabun-700Bold.woff2') . $f(800, 'Sarabun-700Bold.woff2');
}

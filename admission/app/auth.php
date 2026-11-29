<?php
declare(strict_types=1);

const MAX_FAILS = 5;
const LOCK_MINUTES = 15;

// ================= ผู้สมัคร =================
function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = isset($_SESSION['uid']) ? row('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]) : null;
    if ($u && !$u['email_verified_at']) $u = null;
    return $u;
}
function require_user(): array
{
    $u = current_user();
    if (!$u) {
        flash('info', t('กรุณาเข้าสู่ระบบก่อน', 'Please sign in first.'));
        redirect('login.php');
    }
    return $u;
}

/** แปลข้อความจาก password_ok() (helpers.php คืนภาษาไทย) ให้ตรงตามภาษาปัจจุบัน */
if (!function_exists('pw_msg')) {
    function pw_msg(?string $m): ?string
    {
        if ($m === null || !is_en()) return $m;
        return ['รหัสผ่านต้องยาวอย่างน้อย 8 ตัวอักษร' => 'Your password must be at least 8 characters long.', 'รหัสผ่านต้องมีทั้งตัวอักษรและตัวเลข' => 'Your password must contain both letters and numbers.'][$m] ?? $m;
    }
}

/** @return array{0:bool,1:string,2:?array} [ok, code, user] code: ok|bad|locked|unverified */
function user_login(string $email, string $pass): array
{
    $u = row('SELECT * FROM users WHERE email=?', [mb_strtolower($email)]);
    if (!$u) {
        password_verify($pass, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // กัน timing
        return [false, 'bad', null];
    }
    if ($u['locked_until'] && strtotime($u['locked_until']) > time()) return [false, 'locked', null];
    if (!password_verify($pass, $u['password_hash'])) {
        $f = $u['failed_logins'] + 1;
        q('UPDATE users SET failed_logins=?, locked_until=? WHERE id=?',
            [$f >= MAX_FAILS ? 0 : $f, $f >= MAX_FAILS ? date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60) : null, $u['id']]);
        return [false, $f >= MAX_FAILS ? 'locked' : 'bad', null];
    }
    if (!$u['email_verified_at']) return [false, 'unverified', $u];
    q('UPDATE users SET failed_logins=0, locked_until=NULL, last_login_at=? WHERE id=?', [now(), $u['id']]);
    // ภาษา: ถ้าเบราว์เซอร์เลือกภาษาไว้แล้ว ให้บันทึกเป็นภาษาของบัญชี (อีเมลจะส่งเป็นภาษานี้) ไม่เช่นนั้นใช้ภาษาที่บัญชีเคยตั้งไว้
    if (in_array($_COOKIE['lang'] ?? '', ['th', 'en'], true)) { if (($u['lang'] ?? '') !== $_COOKIE['lang']) q('UPDATE users SET lang=? WHERE id=?', [$_COOKIE['lang'], $u['id']]); }
    elseif (in_array($u['lang'] ?? '', ['th', 'en'], true)) { $_COOKIE['lang'] = $u['lang']; if (!headers_sent()) setcookie('lang', $u['lang'], ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']); }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    return [true, 'ok', $u];
}

function new_token(): array
{
    $t = bin2hex(random_bytes(32));
    return [$t, hash('sha256', $t)];
}

/** สร้างลิงก์ยืนยันอีเมลแล้วส่งเมล (จำกัดส่งซ้ำ 60 วินาที) */
function send_verification(array $u, bool $force = false): bool
{
    if (!$force && $u['verify_sent_at'] && time() - strtotime($u['verify_sent_at']) < 60) return false;
    [$plain, $hash] = new_token();
    q('UPDATE users SET verify_token_hash=?, verify_expires=?, verify_sent_at=? WHERE id=?',
        [$hash, date('Y-m-d H:i:s', time() + 86400), now(), $u['id']]);
    $link = url('verify.php?t=' . $plain);
    [$subject, $html, $text] = mail_verify($u['full_name'], $link, user_lang($u));
    return send_mail($u['email'], $u['full_name'], $subject, $html, $text);
}

function send_password_reset(array $u): bool
{
    [$plain, $hash] = new_token();
    q('UPDATE users SET reset_token_hash=?, reset_expires=? WHERE id=?', [$hash, date('Y-m-d H:i:s', time() + 3600), $u['id']]);
    [$subject, $html, $text] = mail_reset($u['full_name'], url('reset.php?t=' . $plain), user_lang($u));
    return send_mail($u['email'], $u['full_name'], $subject, $html, $text);
}

// ================= เจ้าหน้าที่ =================
function current_admin(): ?array
{
    static $a = false;
    if ($a !== false) return $a;
    $a = isset($_SESSION['admin_id']) ? row('SELECT id, username, name FROM admin_users WHERE id=?', [$_SESSION['admin_id']]) : null;
    return $a;
}
function require_admin(): array
{
    lang_force('th');   // หน้าเจ้าหน้าที่ใช้ภาษาไทยเสมอ
    $a = current_admin();
    if (!$a) {
        // จำหน้าที่ตั้งใจเข้า (เช่น เปิดจาก QR) เพื่อกลับมาหลังล็อกอิน — เฉพาะหน้าใน admin/ ด้วยเมธอด GET
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') $_SESSION['admin_next'] = (string)($_SERVER['REQUEST_URI'] ?? '');
        redirect('admin/login.php');
    }
    if (function_exists('bk_auto_if_due') && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'backup_download.php') bk_auto_if_due();
    return $a;
}
function admin_login(string $username, string $pass): array
{
    $a = row('SELECT * FROM admin_users WHERE username=?', [$username]);
    if (!$a) {
        password_verify($pass, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return [false, 'bad'];
    }
    if ($a['locked_until'] && strtotime($a['locked_until']) > time()) return [false, 'locked'];
    if (!password_verify($pass, $a['password_hash'])) {
        $f = $a['failed_logins'] + 1;
        q('UPDATE admin_users SET failed_logins=?, locked_until=? WHERE id=?',
            [$f >= MAX_FAILS ? 0 : $f, $f >= MAX_FAILS ? date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60) : null, $a['id']]);
        return [false, $f >= MAX_FAILS ? 'locked' : 'bad'];
    }
    q('UPDATE admin_users SET failed_logins=0, locked_until=NULL WHERE id=?', [$a['id']]);
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$a['id'];
    audit('admin_login', $username);
    return [true, 'ok'];
}

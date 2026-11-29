<?php
declare(strict_types=1);

/**
 * ส่งอีเมลแบบ HTML + ข้อความธรรมดา (multipart/alternative)
 * driver: smtp (SMTP ตรง ไม่ต้องใช้ Composer) | mail (PHP mail()) | log (เขียนลงไฟล์ ใช้ตอนทดสอบ)
 * แนวทางการส่งให้ถึง Gmail/Hotmail พอร์ตมาจากระบบเงินเดือน (Payroll-System) — ผู้ส่งที่ใช้จริง, EHLO ด้วยโดเมนผู้ส่ง,
 * AUTH PLAIN, ตรวจใบรับรอง TLS, mail() ไม่ใส่ -f เป็นค่าเริ่มต้น, หน้าตรวจระบบอีเมลที่ admin/mail_check.php
 */
function send_mail(string $to, string $toName, string $subject, string $html, string $text): bool
{
    $c = cfg('mail');
    $err = null;
    $GLOBALS['MAIL_LAST_ERROR'] = null;
    try {
        if (!mail_valid_address($to)) throw new RuntimeException('อีเมลปลายทางไม่ถูกต้อง');
        $driver = (string)($c['driver'] ?? 'log');
        $msg = build_mime($to, $toName, $subject, $html, $text, $driver === 'mail');
        switch ($driver) {
            case 'smtp': smtp_send($c, $to, $msg['data']); break;
            case 'mail': mail_native($to, $msg); break;
            default:
                file_put_contents(storage_dir('mail.log'), "=== " . now() . " TO {$to}\n" . $msg['data'] . "\n\n", FILE_APPEND | LOCK_EX);
        }
    } catch (Throwable $ex) {
        $err = mb_substr(preg_replace('/\s+/', ' ', $ex->getMessage()), 0, 250);
        $GLOBALS['MAIL_LAST_ERROR'] = $err;
        error_log('[mail] ' . $err);
    }
    try {
        q('INSERT INTO email_log (to_email, subject, ok, error, created_at) VALUES (?,?,?,?,?)',
            [$to, mb_substr($subject, 0, 250), $err === null ? 1 : 0, $err, now()]);
    } catch (Throwable $e) {
    }
    mail_attempt_log(['t' => time(), 'driver' => (string)($c['driver'] ?? 'log'), 'from' => mail_effective_from(), 'to' => '@' . substr((string)strrchr($to, '@'), 1), 'ok' => $err === null, 'r' => (string)$err]);
    return $err === null;
}

function mail_valid_address(string $a): bool
{
    return strlen($a) <= 190 && !preg_match('/[\r\n\s<>]/', $a) && filter_var($a, FILTER_VALIDATE_EMAIL) !== false;
}
function mime_header_text(string $s): string
{
    $s = str_replace(["\r", "\n"], ' ', $s);
    // แบ่งเป็น encoded-word ไม่เกิน 75 ตัวอักษรตาม RFC 2047
    return preg_match('/[^\x20-\x7E]/', $s) ? mb_encode_mimeheader($s, 'UTF-8', 'B', "\r\n") : $s;
}
function clean_addr(string $s): string
{
    return str_replace(["\r", "\n", '<', '>', '"'], '', $s);
}

/** โดเมนหลักของเว็บ (ใช้เป็นผู้ส่งสำรอง): จาก base_url — ตัดชื่อย่อย เก็บ .ac.th/.co.th ไว้ครบ ('' = ใช้ไม่ได้: localhost/IP) */
function mail_site_domain(): string
{
    $h = strtolower((string)(parse_url((string)cfg('base_url', ''), PHP_URL_HOST) ?: ''));
    if ($h === '' || $h === 'localhost' || filter_var($h, FILTER_VALIDATE_IP) || !str_contains($h, '.')) return '';
    $p = explode('.', $h);
    $n = count($p) >= 3 && in_array($p[count($p) - 2], ['ac', 'co', 'go', 'or', 'in', 'mi', 'net'], true) && $p[count($p) - 1] === 'th' ? 3 : 2;
    return implode('.', array_slice($p, -$n));
}
/** from_email ตั้งไว้ถูกต้องหรือไม่ (ที่อยู่ถูกรูปแบบ โดเมนจริง ไม่ใช่ localhost/example) */
function mail_from_usable(): bool
{
    $f = (string)cfg('mail.from_email', '');
    $d = strtolower((string)substr((string)strrchr($f, '@'), 1));
    return mail_valid_address($f) && str_contains($d, '.') && $d !== 'localhost' && !str_ends_with($d, '.localhost') && !in_array($d, ['example.com', 'example.org', 'example.net'], true);
}
/**
 * อีเมลผู้ส่งที่ใช้จริง (ทั้ง From และ MAIL FROM): from_email ถ้าใช้ได้ · ไม่ได้ → อีเมลของกล่อง SMTP ที่ล็อกอิน
 * (เซิร์ฟเวอร์ SMTP ส่วนใหญ่ปฏิเสธผู้ส่งที่ไม่ตรงกับกล่องที่ล็อกอิน) · ยังไม่ได้ และเปิด mail.from_auto → no-reply@โดเมนเว็บ · มิฉะนั้นคืน from_email เดิม
 */
function mail_effective_from(): string
{
    $f = (string)cfg('mail.from_email', '');
    if (mail_from_usable()) return $f;
    $u = (string)cfg('mail.username', '');
    if (cfg('mail.driver') === 'smtp' && mail_valid_address($u) && str_contains($u, '.')) return $u;
    if (cfg('mail.from_auto')) { $d = mail_site_domain(); if ($d !== '') return 'no-reply@' . $d; }
    return $f;
}
/** โดเมนของผู้ส่งที่ใช้จริง (ใช้ใน Message-ID และ EHLO) */
function mail_from_domain(): string
{
    $d = strtolower((string)substr((string)strrchr(mail_effective_from(), '@') ?: '@localhost', 1));
    return preg_match('/^[a-z0-9.-]+$/', $d) ? $d : 'localhost';
}

/**
 * ประกอบข้อความอีเมล · $forMail = true (โหมด mail()): ไม่ใส่ Date/Message-ID/Auto-* ให้เซิร์ฟเวอร์ (MTA) เติมเอง
 * ตามที่ระบบเงินเดือนใช้ได้ผลจริง — ส่วนหัวเพิ่มเคยทำให้อีเมลหยุดถึงผู้รับบนบางโฮสต์ (โหมด smtp/log ใส่ครบ)
 */
function build_mime(string $to, string $toName, string $subject, string $html, string $text, bool $forMail = false): array
{
    $c = cfg('mail');
    $from = clean_addr(mail_effective_from());
    $domain = mail_from_domain();
    $b = 'b' . bin2hex(random_bytes(12));
    $subj = mime_header_text($subject);

    $h = [];
    if (!$forMail) $h[] = 'Date: ' . date('r');
    $h[] = 'From: ' . mime_header_text((string)($c['from_name'] ?? '')) . " <{$from}>";
    $h[] = 'To: ' . ($toName !== '' ? mime_header_text($toName) . ' ' : '') . '<' . clean_addr($to) . '>';
    if (!empty($c['reply_to'])) $h[] = 'Reply-To: <' . clean_addr((string)$c['reply_to']) . '>';
    $h[] = 'Subject: ' . $subj;
    if (!$forMail) $h[] = 'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $domain . '>';
    $h[] = 'MIME-Version: 1.0';
    if (!$forMail) { $h[] = 'Auto-Submitted: auto-generated'; $h[] = 'X-Auto-Response-Suppress: All'; }
    $h[] = "Content-Type: multipart/alternative; boundary=\"{$b}\"";

    $part = fn(string $type, string $content) =>
        "--{$b}\r\nContent-Type: {$type}; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($content));
    $body = $part('text/plain', $text) . $part('text/html', $html) . "--{$b}--\r\n";

    return [
        'subject' => $subj,
        // สำหรับ mail(): ตัดหัว To/Subject ออก เพราะ PHP เติมให้เอง
        'headers' => implode("\r\n", array_filter($h, fn($l) => !str_starts_with($l, 'To:') && !str_starts_with($l, 'Subject:'))),
        'body'    => $body,
        'data'    => implode("\r\n", $h) . "\r\n\r\n" . $body,
    ];
}

/**
 * ส่งด้วย mail() ของ PHP — ค่าเริ่มต้นไม่ใส่ -f (ใส่แล้วบางโฮสต์ปฏิเสธ/อีเมลหยุดถึงผู้รับ เคยเกิดกับระบบเงินเดือน)
 * ตั้ง mail.envelope_sender = true เมื่อโฮสต์ต้องการ envelope sender: จะลองใส่ -f ก่อน ถ้าไม่สำเร็จลองใหม่แบบไม่ใส่
 */
function mail_native(string $to, array $msg): void
{
    $ok = false;
    if (cfg('mail.envelope_sender')) $ok = @mail($to, $msg['subject'], $msg['body'], $msg['headers'], '-f' . escapeshellarg(clean_addr(mail_effective_from())));
    if (!$ok) $ok = @mail($to, $msg['subject'], $msg['body'], $msg['headers']);
    if (!$ok) throw new RuntimeException('PHP mail() ส่งไม่สำเร็จ — เซิร์ฟเวอร์ปฏิเสธหรือปิดฟังก์ชัน mail · แนะนำเปลี่ยนเป็นโหมด smtp');
}

// ---------- บันทึกสำหรับหน้า "ตรวจระบบอีเมล" (ไม่มีรหัสผ่าน ไม่เก็บที่อยู่ผู้รับเต็ม) ----------
/** บทสนทนา SMTP ล่าสุดของคำขอนี้ (ปิดรหัสผ่านเป็น ***) */
function mail_trace(?string $line = null, bool $reset = false): array
{
    static $t = [];
    if ($reset) $t = [];
    if ($line !== null && count($t) < 80) $t[] = mb_substr($line, 0, 300);
    return $t;
}
function mail_trace_redact(string $c): string
{
    if (preg_match('/^AUTH (PLAIN|LOGIN) \S+/i', $c, $m)) return 'AUTH ' . strtoupper($m[1]) . ' ***';
    return preg_match('/^[A-Za-z0-9+\/=]{8,}$/', $c) ? '*** (credentials)' : $c;   // บรรทัดผู้ใช้/รหัสผ่านของ AUTH LOGIN
}
/** ประวัติความพยายามส่งล่าสุด 100 รายการ (เวลา วิธี ผู้ส่ง โดเมนปลายทาง ผล เหตุผล) */
function mail_attempt_log(?array $rec = null): array
{
    $f = storage_dir('mail-attempts.json');
    $all = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    if ($rec !== null) {
        array_unshift($all, $rec); $all = array_slice($all, 0, 100);
        @file_put_contents($f, json_encode($all, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    return $all;
}

/** อ่านการตอบกลับของ SMTP (รวมบรรทัดต่อ "250-") @return array{0:int,1:string} */
function smtp_read($fp): array
{
    $text = ''; $code = 0;
    while (($line = fgets($fp, 1024)) !== false) {
        $text .= $line; $code = (int)substr($line, 0, 3); mail_trace('S: ' . rtrim($line));
        if (strlen($line) < 4 || $line[3] !== '-') break;
    }
    return [$code, trim($text)];
}

/**
 * ส่งผ่าน SMTP (ยืนยันตัวตนตามที่ตั้งไว้) · $probe=true = ตรวจการเชื่อมต่อ/เข้ารหัส/ล็อกอินแล้วเลิก ไม่ส่งอีเมล
 * ตรวจใบรับรองเซิร์ฟเวอร์เป็นค่าเริ่มต้น (ปิดได้เฉพาะทดสอบด้วย mail.verify_peer = false)
 */
function smtp_send(array $c, string $to, string $data, bool $probe = false): void
{
    $host = (string)($c['host'] ?? ''); $port = (int)($c['port'] ?? 587); $enc = (string)($c['encryption'] ?? 'tls');
    $user = (string)($c['username'] ?? ''); $pass = (string)($c['password'] ?? ''); $vp = ($c['verify_peer'] ?? true) !== false;
    if ($host === '') throw new RuntimeException('ยังไม่ได้ตั้งค่าเซิร์ฟเวอร์ SMTP (host)');
    $from = clean_addr(mail_effective_from());
    if (!mail_valid_address($from)) throw new RuntimeException('ไม่มีอีเมลผู้ส่งที่ใช้ได้ — ตั้ง from_email เป็นอีเมลของโดเมนจริง หรือใส่ username เป็นอีเมลของกล่อง SMTP');
    $ctx = stream_context_create(['ssl' => ['verify_peer' => $vp, 'verify_peer_name' => $vp, 'peer_name' => $host, 'SNI_enabled' => true]]);
    $fp = @stream_socket_client(($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $en, $es, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) throw new RuntimeException("เชื่อมต่อ SMTP ไม่ได้ ($host:$port): " . trim((string)$es));
    stream_set_timeout($fp, 20);

    $done = function () use ($fp): void { @fwrite($fp, "QUIT\r\n"); @fclose($fp); };
    $send = function (string $line) use ($fp): void { mail_trace('C: ' . mail_trace_redact($line)); fwrite($fp, $line . "\r\n"); };
    $cmd = function (string $line, array $ok) use ($fp, $send, $done): string {
        if ($line !== '') $send($line);
        [$code, $full] = smtp_read($fp);
        if (!in_array($code, $ok, true)) { $done(); throw new RuntimeException('SMTP: ' . $full); }
        return $full;
    };

    $cmd('', [220]);
    $ehlo = mail_from_domain();
    $caps = $cmd("EHLO {$ehlo}", [250]);
    if ($enc === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            $done(); throw new RuntimeException('เริ่มการเข้ารหัส TLS ไม่สำเร็จ (ตรวจใบรับรองของเซิร์ฟเวอร์อีเมลและชื่อโฮสต์ SMTP)');
        }
        $caps = $cmd("EHLO {$ehlo}", [250]);
    }
    if ($user !== '') {
        if (stripos($caps, 'AUTH') !== false && stripos($caps, 'PLAIN') !== false) $cmd('AUTH PLAIN ' . base64_encode("\0$user\0$pass"), [235]);
        else { $cmd('AUTH LOGIN', [334]); $cmd(base64_encode($user), [334]); $cmd(base64_encode($pass), [235]); }
    }
    if ($probe) { $done(); return; }
    $cmd("MAIL FROM:<{$from}>", [250]);
    $cmd('RCPT TO:<' . clean_addr($to) . '>', [250, 251]);
    $cmd('DATA', [354]);
    $data = preg_replace('/(?<!\r)\n/', "\r\n", $data);
    $data = preg_replace('/^\./m', '..', $data);        // dot-stuffing
    fwrite($fp, rtrim($data, "\r\n") . "\r\n.\r\n");
    [$code, $full] = smtp_read($fp);
    $done();
    if ($code !== 250) throw new RuntimeException('SMTP: ' . $full);
}

// ---------- เครื่องมือวินิจฉัย (admin/mail_check.php) ----------
/** ทดสอบว่าเชื่อมต่อ host:port ออกไปได้หรือไม่ (บางโฮสต์บล็อกพอร์ตส่งอีเมลขาออก) @return array{ok:bool,ms:int,err:string} */
function mail_port_probe(string $host, int $port, int $timeout = 4): array
{
    $t0 = microtime(true);
    $fp = @stream_socket_client("tcp://$host:$port", $en, $es, $timeout);
    $ms = (int)round((microtime(true) - $t0) * 1000);
    if ($fp) { @fclose($fp); return ['ok' => true, 'ms' => $ms, 'err' => '']; }
    return ['ok' => false, 'ms' => $ms, 'err' => trim((string)$es) ?: 'เชื่อมต่อไม่ได้ (หมดเวลาหรือถูกบล็อก)'];
}
/** ตรวจ DNS ของโดเมนผู้ส่ง (SPF/DKIM/DMARC) แคช 1 ชม. @return array<string,array{ok:bool,detail:string}> */
function mail_dns_check(?string $domain = null): array
{
    $domain = $domain ?? mail_from_domain();
    $cache = storage_dir('dns-check.json');
    $c = is_file($cache) ? json_decode((string)file_get_contents($cache), true) : null;
    if (is_array($c) && ($c['d'] ?? '') === $domain && ($c['t'] ?? 0) > time() - 3600) return $c['r'];
    $txt = function (string $name): array { $o = []; foreach ((function_exists('dns_get_record') ? (@dns_get_record($name, DNS_TXT) ?: []) : []) as $r) $o[] = (string)($r['txt'] ?? ''); return $o; };
    $r = ['spf' => ['ok' => false, 'detail' => ''], 'dmarc' => ['ok' => false, 'detail' => ''], 'dkim' => ['ok' => false, 'detail' => '']];
    foreach ($txt($domain) as $t) if (stripos($t, 'v=spf1') === 0) { $r['spf'] = ['ok' => true, 'detail' => mb_substr($t, 0, 160)]; break; }
    foreach ($txt('_dmarc.' . $domain) as $t) if (stripos($t, 'v=DMARC1') === 0) { $r['dmarc'] = ['ok' => true, 'detail' => mb_substr($t, 0, 160)]; break; }
    foreach (['default', 'mail', 'google', 'selector1', 'selector2', 'k1', 's1'] as $sel) foreach ($txt("$sel._domainkey.$domain") as $t) if (stripos($t, 'v=DKIM1') !== false || stripos($t, 'p=') !== false) { $r['dkim'] = ['ok' => true, 'detail' => "selector $sel"]; break 2; }
    @file_put_contents($cache, json_encode(['d' => $domain, 't' => time(), 'r' => $r]), LOCK_EX);
    return $r;
}
/** รายงานการตั้งค่าอีเมลของเครื่องนี้ (ไม่มีรหัสผ่าน) */
function mail_env_report(): array
{
    $dis = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    return ['driver' => (string)cfg('mail.driver', ''), 'from_email' => (string)cfg('mail.from_email', ''), 'effective_from' => mail_effective_from(), 'from_usable' => mail_from_usable(),
        'mail_fn' => function_exists('mail') && !in_array('mail', $dis, true), 'sendmail_path' => (string)ini_get('sendmail_path'),
        'smtp' => ['host' => (string)cfg('mail.host', ''), 'port' => (int)cfg('mail.port', 0), 'enc' => (string)cfg('mail.encryption', ''), 'user' => (string)cfg('mail.username', ''), 'has_pass' => (string)cfg('mail.password', '') !== '',
            'verify_peer' => cfg('mail.verify_peer', true) !== false],
        'base_url' => (string)cfg('base_url', ''), 'site_domain' => mail_site_domain(), 'envelope_sender' => (bool)cfg('mail.envelope_sender'), 'from_auto' => (bool)cfg('mail.from_auto')];
}
/** คำแนะนำภาษาไทยจากข้อความผิดพลาด ('' = ไม่มีคำแนะนำเฉพาะ) */
function mail_advice(string $m): string
{
    $r = [['/535|authentication|auth/i', 'ชื่อผู้ใช้หรือรหัสผ่านของกล่องอีเมล SMTP ไม่ถูกต้อง — ตรวจ username/password ใน config (บางบริการต้องใช้ App Password ไม่ใช่รหัสผ่านปกติ)'],
          ['/เชื่อมต่อ SMTP ไม่ได้|timed out|refused|หมดเวลา/i', 'เชื่อมต่อเซิร์ฟเวอร์ SMTP ไม่ได้ — ตรวจ host/พอร์ต/วิธีเข้ารหัส (587=tls, 465=ssl) และให้ผู้ดูแลเครือข่ายเปิดพอร์ตขาออก (ดูปุ่ม “ทดสอบพอร์ตขาออก”)'],
          ['/TLS|certificate|ใบรับรอง/i', 'เข้ารหัส TLS ไม่สำเร็จ — ใบรับรองของเซิร์ฟเวอร์อีเมลไม่ผ่านการตรวจหรือชื่อโฮสต์ไม่ตรง ให้ใช้ชื่อโฮสต์ตามใบรับรอง (ทดสอบเท่านั้นจึงตั้ง verify_peer = false ได้)'],
          ['/relay|5\.7\.1|554|spf|dmarc|blocked|policy|reputation/i', 'ถูกปฏิเสธตามนโยบาย — ใช้ from_email เป็นอีเมลเดียวกับกล่องที่ล็อกอิน SMTP หรือตั้ง SPF/DKIM/DMARC ของโดเมนผู้ส่ง (ดูปุ่ม “ตรวจ DNS”)'],
          ['/550|mailbox|user unknown|no such/i', 'ปลายทางไม่รับ/ไม่มีกล่องอีเมลนี้ หรือผู้รับปฏิเสธผู้ส่ง — ตรวจที่อยู่ปลายทางและผู้ส่ง'],
          ['/mail\(\)/i', 'ฟังก์ชัน mail() ของโฮสต์ใช้ไม่ได้ — เปลี่ยนเป็นโหมด smtp'],
          ['/from_email|ผู้ส่ง/i', 'ตั้ง from_email เป็นอีเมลของโดเมนจริง (หรือให้ username เป็นอีเมลของกล่อง SMTP)']];
    foreach ($r as [$re, $tip]) if (preg_match($re, $m)) return $tip;
    return '';
}

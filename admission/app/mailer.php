<?php
declare(strict_types=1);

/**
 * ส่งอีเมลแบบ HTML + ข้อความธรรมดา (multipart/alternative)
 * driver: smtp (SMTP ตรง ไม่ต้องใช้ Composer) | mail (PHP mail()) | log (เขียนลงไฟล์ ใช้ตอนทดสอบ)
 */
function send_mail(string $to, string $toName, string $subject, string $html, string $text): bool
{
    $c = cfg('mail');
    $err = null;
    $GLOBALS['MAIL_LAST_ERROR'] = null;
    try {
        $msg = build_mime($to, $toName, $subject, $html, $text);
        switch ($c['driver'] ?? 'log') {
            case 'smtp': smtp_send($c, $to, $msg['data']); break;
            case 'mail':
                if (!mail($to, $msg['subject'], $msg['body'], $msg['headers'], '-f' . $c['from_email'])) throw new RuntimeException('mail() ล้มเหลว');
                break;
            default:
                file_put_contents(APP_ROOT . '/storage/mail.log', "=== " . now() . " TO {$to}\n" . $msg['data'] . "\n\n", FILE_APPEND | LOCK_EX);
        }
    } catch (Throwable $ex) {
        $err = mb_substr($ex->getMessage(), 0, 250);
        $GLOBALS['MAIL_LAST_ERROR'] = $err;
        error_log('[mail] ' . $err);
    }
    try {
        q('INSERT INTO email_log (to_email, subject, ok, error, created_at) VALUES (?,?,?,?,?)',
            [$to, mb_substr($subject, 0, 250), $err === null ? 1 : 0, $err, now()]);
    } catch (Throwable $e) {
    }
    return $err === null;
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

function build_mime(string $to, string $toName, string $subject, string $html, string $text): array
{
    $c = cfg('mail');
    $from = clean_addr($c['from_email']);
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
    $b = 'b' . bin2hex(random_bytes(12));
    $subj = mime_header_text($subject);

    $h = [];
    $h[] = 'Date: ' . date('r');
    $h[] = 'From: ' . mime_header_text($c['from_name']) . " <{$from}>";
    $h[] = 'To: ' . ($toName !== '' ? mime_header_text($toName) . ' ' : '') . '<' . clean_addr($to) . '>';
    if (!empty($c['reply_to'])) $h[] = 'Reply-To: <' . clean_addr($c['reply_to']) . '>';
    $h[] = 'Subject: ' . $subj;
    $h[] = 'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . $domain . '>';
    $h[] = 'MIME-Version: 1.0';
    $h[] = 'Auto-Submitted: auto-generated';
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

function smtp_send(array $c, string $to, string $data): void
{
    $host = $c['host'];
    $enc = $c['encryption'] ?? 'tls';
    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $c['port'];
    $fp = @stream_socket_client($remote, $en, $es, 20, STREAM_CLIENT_CONNECT);
    if (!$fp) throw new RuntimeException("เชื่อมต่อ SMTP ไม่ได้: $es");
    stream_set_timeout($fp, 20);

    $read = function () use ($fp): array {
        $full = '';
        while (($l = fgets($fp, 1024)) !== false) {
            $full .= $l;
            if (strlen($l) < 4 || $l[3] === ' ') break;
        }
        return [(int)substr($full, 0, 3), $full];
    };
    $cmd = function (string $line, array $ok) use ($fp, $read): string {
        fwrite($fp, $line . "\r\n");
        [$code, $full] = $read();
        if (!in_array($code, $ok, true)) throw new RuntimeException('SMTP: ' . trim($full));
        return $full;
    };

    [$code, $full] = $read();
    if ($code !== 220) throw new RuntimeException('SMTP: ' . trim($full));
    $ehlo = gethostname() ?: 'localhost';
    $cmd("EHLO {$ehlo}", [250]);
    if ($enc === 'tls') {
        $cmd('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('เริ่ม TLS ไม่สำเร็จ');
        }
        $cmd("EHLO {$ehlo}", [250]);
    }
    if (!empty($c['username'])) {
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($c['username']), [334]);
        $cmd(base64_encode($c['password']), [235]);
    }
    $cmd('MAIL FROM:<' . clean_addr($c['from_email']) . '>', [250]);
    $cmd('RCPT TO:<' . clean_addr($to) . '>', [250, 251]);
    $cmd('DATA', [354]);
    $data = preg_replace('/(?<!\r)\n/', "\r\n", $data);
    $data = preg_replace('/^\./m', '..', $data);        // dot-stuffing
    fwrite($fp, $data . "\r\n.\r\n");
    [$code, $full] = $read();
    if ($code !== 250) throw new RuntimeException('SMTP: ' . trim($full));
    $cmd('QUIT', [221]);
    fclose($fp);
}

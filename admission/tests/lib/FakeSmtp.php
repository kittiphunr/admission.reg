<?php
/**
 * เซิร์ฟเวอร์ SMTP จำลอง (รับ 1 การเชื่อมต่อ) ใช้ทดสอบ app/mailer.php ด้วยซ็อกเก็ตจริง
 * รองรับ STARTTLS / SSL โดยตรง / AUTH PLAIN / AUTH LOGIN · $log = คำสั่งที่ได้รับ · $data = ข้อความ · $auth = ข้อมูล AUTH ที่ถอดรหัสแล้ว
 */
final class FakeSmtp
{
    public array $log = []; public string $data = ''; public string $auth = ''; public int $port = 0; public string $mailFrom = ''; public string $ehlo = '';
    private $srv;
    public function __construct(private ?string $pem = null, private bool $implicit = false, private bool $starttls = false, private bool $rejectRcpt = false, private bool $badAuth = false, private bool $plainOnly = false)
    {
        $ctx = stream_context_create($pem ? ['ssl' => ['local_cert' => $pem, 'verify_peer' => false, 'allow_self_signed' => true]] : []);
        $this->srv = stream_socket_server(($implicit && $pem ? 'ssl' : 'tcp') . '://127.0.0.1:0', $en, $es, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $ctx);
        if (!$this->srv) throw new RuntimeException("เริ่มเซิร์ฟเวอร์ SMTP จำลองไม่ได้: $es");
        $this->port = (int)substr((string)strrchr((string)stream_socket_get_name($this->srv, false), ':'), 1);
    }
    /** รอรับ 1 การเชื่อมต่อแล้วคุยจนจบ (ต้องเรียกหลังเริ่มกระบวนการลูก) */
    public function serve(int $timeout = 10): void
    {
        $c = @stream_socket_accept($this->srv, $timeout);
        if (!$c) { $this->log[] = 'ไม่มีการเชื่อมต่อ'; return; }
        stream_set_timeout($c, $timeout);
        $w = fn(string $s) => fwrite($c, $s . "\r\n");
        $w('220 fake ESMTP');
        $tls = $this->implicit;
        while (($line = fgets($c, 8192)) !== false) {
            $line = rtrim($line, "\r\n"); $u = strtoupper($line);
            $this->log[] = preg_match('/^(MAIL|RCPT|EHLO)/i', $line) ? $line : explode(' ', $line)[0];
            if (str_starts_with($u, 'EHLO')) {
                $this->ehlo = trim(substr($line, 5));
                $w('250-fake'); if ($this->starttls && !$tls) $w('250-STARTTLS');
                $w($this->plainOnly ? '250 AUTH LOGIN' : '250 AUTH PLAIN LOGIN');
            } elseif ($u === 'STARTTLS') {
                $w('220 go');
                if (!@stream_socket_enable_crypto($c, true, STREAM_CRYPTO_METHOD_TLSv1_2_SERVER | STREAM_CRYPTO_METHOD_TLSv1_3_SERVER)) { $this->log[] = 'TLS-FAIL'; break; }
                $tls = true;
            } elseif (str_starts_with($u, 'AUTH PLAIN')) {
                $this->auth = (string)base64_decode(explode(' ', $line, 3)[2] ?? ''); $w($this->badAuth ? '535 5.7.8 Authentication failed' : '235 ok');
            } elseif ($u === 'AUTH LOGIN') {
                $w('334 VXNlcm5hbWU6'); $usr = base64_decode(rtrim((string)fgets($c, 512))); $w('334 UGFzc3dvcmQ6'); $pwd = base64_decode(rtrim((string)fgets($c, 512)));
                $this->auth = "\0$usr\0$pwd"; $w($this->badAuth ? '535 5.7.8 Authentication failed' : '235 ok');
            } elseif (str_starts_with($u, 'MAIL')) { $this->mailFrom = $line; $w('250 ok'); }
            elseif (str_starts_with($u, 'RCPT')) $w($this->rejectRcpt ? '550 5.1.1 mailbox unavailable' : '250 ok');
            elseif ($u === 'DATA') {
                $w('354 go'); $buf = '';
                while (!str_ends_with($buf, "\r\n.\r\n") && ($ln = fgets($c, 8192)) !== false) $buf .= $ln;
                $this->data = $buf; $w('250 queued');
            } elseif ($u === 'QUIT') { $w('221 bye'); break; }
            else $w('250 ok');
        }
        @fclose($c);
    }
    public function __destruct() { if (is_resource($this->srv)) @fclose($this->srv); }

    /** ใบรับรองเซ็นเองสำหรับทดสอบ TLS (ไฟล์ PEM รวมกุญแจ) หรือ null ถ้าสร้างไม่ได้ */
    public static function selfSignedPem(): ?string
    {
        if (!function_exists('openssl_pkey_new')) return null;
        $k = @openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]); if (!$k) return null;
        $csr = @openssl_csr_new(['commonName' => 'localhost'], $k); if (!$csr) return null;
        $crt = @openssl_csr_sign($csr, null, $k, 1); if (!$crt) return null;
        openssl_x509_export($crt, $c); openssl_pkey_export($k, $pk);
        $f = tempnam(sys_get_temp_dir(), 'fs'); file_put_contents($f, $c . $pk); return $f;
    }
}

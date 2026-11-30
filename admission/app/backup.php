<?php
declare(strict_types=1);

/**
 * ระบบสำรองข้อมูลอัตโนมัติ (ฐานข้อมูล + ไฟล์แนบ) — เขียนด้วย PHP ล้วน ไม่ต้องพึ่ง mysqldump/zip/exec
 *  - ฐานข้อมูล → db.sql.gz   (dump แบบ snapshot เดียวกันทุกตาราง)
 *  - ไฟล์แนบ    → files.tar.gz (tar มาตรฐาน กู้ด้วย `tar xzf` ได้)
 *  - เข้ารหัสได้ (AES-256-CBC + HMAC-SHA256) ด้วยรหัสผ่านที่ตั้งเอง
 *  - ตรวจความสมบูรณ์ + manifest (sha256) · เก็บตามนโยบาย (รายวัน/รายสัปดาห์/รายเดือน) · คัดลอกไปที่อื่น (โฟลเดอร์/FTP)
 */

const BK_CHUNK = 1048576;

// ====================== การตั้งค่า / เส้นทาง ======================
function bk_cfg(string $k, $d = null)
{
    return cfg('backup.' . $k, $d);
}
function bk_enabled(): bool
{
    return (bool)bk_cfg('enabled', true);
}
function bk_dir(): string
{
    $d = (string)bk_cfg('dir', 'storage/backups');
    $abs = str_starts_with($d, '/') || preg_match('#^[A-Za-z]:[\\\\/]#', $d);
    $path = rtrim($abs ? $d : APP_ROOT . '/' . $d, '/\\');
    if (!is_dir($path)) @mkdir($path, 0750, true);
    // กันเข้าถึงผ่านเว็บ (กรณีอยู่ใต้ web root)
    if (is_dir($path) && is_writable($path)) {
        if (!is_file($path . '/.htaccess')) @file_put_contents($path . '/.htaccess', "Require all denied\n");
        if (!is_file($path . '/index.php')) @file_put_contents($path . '/index.php', "<?php http_response_code(403);\n");
    }
    return $path;
}
function bk_valid_id(string $id): bool
{
    return (bool)preg_match('/^\d{8}_\d{6}$/', $id);
}
function bk_passphrase(): string
{
    return (string)bk_cfg('passphrase', '');
}

// ====================== สตรีมไฟล์ (gz หรือธรรมดา) ======================
final class BkStream
{
    private $h;
    private bool $gz;
    private bool $write;

    public function __construct(string $path, string $mode)
    {
        $this->write = $mode[0] === 'w';
        $this->gz = str_ends_with($path, '.gz');
        if ($this->gz && !function_exists('gzopen')) throw new RuntimeException('ไม่มีส่วนขยาย zlib');
        $this->h = $this->gz ? gzopen($path, $this->write ? 'wb6' : 'rb') : fopen($path, $mode . 'b');
        if (!$this->h) throw new RuntimeException('เปิดไฟล์ไม่ได้: ' . basename($path));
    }
    public function write(string $s): void
    {
        $r = $this->gz ? gzwrite($this->h, $s) : fwrite($this->h, $s);
        if ($r === false || ($s !== '' && $r === 0)) throw new RuntimeException('เขียนไฟล์ไม่สำเร็จ (พื้นที่เต็มหรือไม่มีสิทธิ์)');
    }
    public function read(int $n): string
    {
        $r = $this->gz ? gzread($this->h, $n) : fread($this->h, $n);
        return $r === false ? '' : $r;
    }
    public function readExact(int $n): string
    {
        $buf = '';
        while (strlen($buf) < $n) {
            $c = $this->read($n - strlen($buf));
            if ($c === '') break;
            $buf .= $c;
        }
        return $buf;
    }
    public function gets(): ?string
    {
        $l = $this->gz ? gzgets($this->h) : fgets($this->h);
        return $l === false ? null : $l;
    }
    public function eof(): bool
    {
        return $this->gz ? gzeof($this->h) : feof($this->h);
    }
    public function close(): void
    {
        if ($this->h) { $this->gz ? gzclose($this->h) : fclose($this->h); $this->h = null; }
    }
}

// ====================== 1) Dump ฐานข้อมูล ======================
function bk_pdo(?string $dbname = null): PDO
{
    $c = cfg('db');
    $dsn = "mysql:host={$c['host']};" . (isset($c['port']) ? "port={$c['port']};" : '') . 'dbname=' . ($dbname ?? $c['name']) . ";charset={$c['charset']}";
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false]);
    return $pdo;
}

/** @return array{tables:array<string,int>, rows:int} จำนวนแถวต่อตาราง */
function bk_dump_db(string $file): array
{
    $pdo = bk_pdo();
    $out = new BkStream($file, 'w');
    $counts = [];
    try {
        $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        $out->write("-- MCU Phrae Admission backup\n-- created: " . date('c') . "\n-- database: " . cfg('db.name') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\n");
        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
        if (db_prefix() !== '') {   // ฐานข้อมูลที่ใช้ร่วมกับระบบอื่น (เช่น WordPress): สำรอง/กู้เฉพาะตารางของระบบนี้ (คำนำหน้า + DB_TABLES) ไม่แตะตารางของระบบอื่น
            $mine = array_map('db_table', DB_TABLES);
            $tables = array_values(array_filter($tables, fn($r) => in_array($r[0], $mine, true)));
        }
        foreach ($tables as [$t]) {
            $q = '`' . str_replace('`', '``', $t) . '`';
            $create = $pdo->query("SHOW CREATE TABLE $q")->fetchAll(PDO::FETCH_NUM)[0][1];
            $out->write("\n-- table $t\nDROP TABLE IF EXISTS $q;\n" . $create . ";\n");
            $st = $pdo->query("SELECT * FROM $q");
            $n = 0; $batch = []; $size = 0; $cols = null;
            $flush = function () use (&$batch, &$size, $out, $q, &$cols) {
                if (!$batch) return;
                $out->write("INSERT INTO $q ($cols) VALUES " . implode(',', $batch) . ";\n");
                $batch = []; $size = 0;
            };
            while (($row = $st->fetch(PDO::FETCH_ASSOC)) !== false) {
                if ($cols === null) $cols = implode(',', array_map(fn($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row)));
                $vals = [];
                foreach ($row as $v) $vals[] = $v === null ? 'NULL' : (is_int($v) ? (string)$v : $pdo->quote((string)$v));
                $tuple = '(' . implode(',', $vals) . ')';
                $batch[] = $tuple; $size += strlen($tuple); $n++;
                if (count($batch) >= 200 || $size > 262144) $flush();
            }
            $flush();
            $st->closeCursor();
            $counts[$t] = $n;
        }
        $pdo->exec('COMMIT');
        $out->write("\nSET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n-- Dump completed " . date('c') . "\n");
    } finally {
        $out->close();
    }
    return ['tables' => $counts, 'rows' => array_sum($counts)];
}

// ====================== 2) tar.gz ไฟล์แนบ (ustar เขียนเอง) ======================
function bk_tar_header(string $name, int $size, int $mtime, bool $dir): string
{
    $prefix = '';
    if (strlen($name) > 100) {
        $pos = strrpos(substr($name, 0, 156), '/');
        if ($pos === false || strlen($name) - $pos - 1 > 100) throw new RuntimeException('ชื่อไฟล์ยาวเกินไปสำหรับ tar: ' . $name);
        $prefix = substr($name, 0, $pos); $name = substr($name, $pos + 1);
    }
    $h = str_pad($name, 100, "\0") . sprintf('%07o', $dir ? 0750 : 0640) . "\0" . sprintf('%07o', 0) . "\0" . sprintf('%07o', 0) . "\0"
        . sprintf('%011o', $size) . "\0" . sprintf('%011o', $mtime) . "\0" . '        ' . ($dir ? '5' : '0') . str_pad('', 100, "\0")
        . "ustar\0" . '00' . str_pad('', 32, "\0") . str_pad('', 32, "\0") . str_pad('', 8, "\0") . str_pad('', 8, "\0") . str_pad($prefix, 155, "\0");
    $h = str_pad($h, 512, "\0");
    $sum = array_sum(array_map('ord', str_split($h)));
    return substr($h, 0, 148) . sprintf('%06o', $sum) . "\0 " . substr($h, 156);
}

/** @return array{files:int, bytes:int, skipped:int} */
function bk_tar_dir(string $srcDir, string $baseName, string $file): array
{
    $out = new BkStream($file, 'w');
    $files = $bytes = $skipped = 0;
    try {
        $srcDir = rtrim($srcDir, '/');
        $it = is_dir($srcDir) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator($srcDir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST) : [];
        $out->write(bk_tar_header($baseName . '/', 0, time(), true));
        foreach ($it as $p) {
            $path = $p->getPathname();
            $rel = $baseName . '/' . ltrim(substr($path, strlen($srcDir)), '/');
            if ($p->isLink()) { $skipped++; continue; }                       // ไม่เก็บ symlink
            if ($p->isDir()) { $out->write(bk_tar_header($rel . '/', 0, $p->getMTime(), true)); continue; }
            if (basename($path) === '.gitkeep') continue;
            $size = (int)$p->getSize();
            $fh = @fopen($path, 'rb');
            if (!$fh) { $skipped++; continue; }
            $out->write(bk_tar_header($rel, $size, $p->getMTime(), false));
            $left = $size;
            while ($left > 0) {
                $c = fread($fh, min(BK_CHUNK, $left));
                if ($c === false || $c === '') { $c = str_repeat("\0", $left); }   // ไฟล์หดระหว่างอ่าน → เติมศูนย์ให้ขนาดตรง
                $out->write($c); $left -= strlen($c);
            }
            fclose($fh);
            $pad = (512 - $size % 512) % 512;
            if ($pad) $out->write(str_repeat("\0", $pad));
            $files++; $bytes += $size;
        }
        $out->write(str_repeat("\0", 1024));
    } finally {
        $out->close();
    }
    return ['files' => $files, 'bytes' => $bytes, 'skipped' => $skipped];
}

/** อ่าน tar ทีละรายการ: $cb(name, size, isDir, readFn) — readFn(n) อ่านข้อมูลของรายการ; คืนจำนวนไฟล์ */
function bk_tar_walk(string $file, callable $cb): array
{
    $in = new BkStream($file, 'r');
    $files = $bytes = 0;
    try {
        while (true) {
            $h = $in->readExact(512);
            if (strlen($h) < 512 || trim($h, "\0") === '') break;
            $chk = octdec(trim(substr($h, 148, 8), "\0 "));
            $calc = array_sum(array_map('ord', str_split(substr($h, 0, 148) . '        ' . substr($h, 156))));
            if ($chk !== $calc) throw new RuntimeException('tar เสียหาย (checksum ไม่ตรง)');
            $name = rtrim(substr($h, 0, 100), "\0");
            $prefix = rtrim(substr($h, 345, 155), "\0");
            if ($prefix !== '') $name = $prefix . '/' . $name;
            $size = (int)octdec(trim(substr($h, 124, 12), "\0 "));
            $type = $h[156];
            $isDir = $type === '5';
            $isFile = $type === '0' || $type === "\0";
            $left = $size;
            $reader = function (int $n = BK_CHUNK) use ($in, &$left): string {
                if ($left <= 0) return '';
                $c = $in->read(min($n, $left));
                $left -= strlen($c);
                return $c;
            };
            $cb($name, $size, $isDir, $isFile, $reader);
            while ($left > 0) { $skip = $in->read(min(BK_CHUNK, $left)); if ($skip === '') throw new RuntimeException('tar ถูกตัดทอน'); $left -= strlen($skip); }   // ข้ามส่วนที่ callback ไม่อ่าน
            $pad = (512 - $size % 512) % 512;
            if ($pad && strlen($in->readExact($pad)) < $pad) throw new RuntimeException('tar ถูกตัดทอน');
            if ($isFile) { $files++; $bytes += $size; }
        }
    } finally {
        $in->close();
    }
    return ['files' => $files, 'bytes' => $bytes];
}

// ====================== 3) เข้ารหัสไฟล์ (AES-256-CBC + HMAC) ======================
function bk_encrypt_file(string $in, string $out, string $pass): void
{
    if (!function_exists('openssl_encrypt')) throw new RuntimeException('ไม่มี OpenSSL');
    $salt = random_bytes(16); $iv = random_bytes(16);
    $keys = hash_pbkdf2('sha256', $pass, $salt, 100000, 64, true);
    $ek = substr($keys, 0, 32); $mk = substr($keys, 32);
    $w = fopen($out, 'wb'); $r = fopen($in, 'rb');
    if (!$w || !$r) throw new RuntimeException('เปิดไฟล์เพื่อเข้ารหัสไม่ได้');
    $mac = hash_init('sha256', HASH_HMAC, $mk);
    $header = "MCUBK1\0\0" . $salt . $iv;
    fwrite($w, $header); hash_update($mac, $header);
    $cur = $iv; $pending = '';
    $put = function (string $blk) use (&$cur, $ek, $w, $mac) {
        $ct = openssl_encrypt($blk, 'aes-256-cbc', $ek, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $cur);
        $cur = substr($ct, -16);
        fwrite($w, $ct); hash_update($mac, $ct);
    };
    while (($c = fread($r, BK_CHUNK)) !== false && $c !== '') {
        $pending .= $c;
        $take = strlen($pending) - strlen($pending) % 16;
        if ($take > 0) { $put(substr($pending, 0, $take)); $pending = substr($pending, $take); }
    }
    $pad = 16 - strlen($pending) % 16;
    $put($pending . str_repeat(chr($pad), $pad));
    fwrite($w, hash_final($mac, true));
    fclose($r); fclose($w);
}

function bk_enc_keys(string $file, string $pass): array
{
    clearstatcache(true, $file);
    $size = filesize($file);
    if ($size < 40 + 16 + 32 || ($size - 72) % 16 !== 0) throw new RuntimeException('ไฟล์เข้ารหัสไม่ถูกต้อง');
    $h = fopen($file, 'rb'); $head = fread($h, 40); fclose($h);
    if (substr($head, 0, 6) !== 'MCUBK1') throw new RuntimeException('ไม่ใช่ไฟล์สำรองข้อมูลที่เข้ารหัส');
    $keys = hash_pbkdf2('sha256', $pass, substr($head, 8, 16), 100000, 64, true);
    return [substr($keys, 0, 32), substr($keys, 32), substr($head, 24, 16), $size];
}
/** ตรวจ HMAC (รหัสผ่านถูกและไฟล์ไม่เสียหาย) */
function bk_enc_verify(string $file, string $pass): bool
{
    [, $mk, , $size] = bk_enc_keys($file, $pass);
    $h = fopen($file, 'rb'); $mac = hash_init('sha256', HASH_HMAC, $mk); $left = $size - 32;
    while ($left > 0) { $c = fread($h, min(BK_CHUNK, $left)); if ($c === false || $c === '') break; hash_update($mac, $c); $left -= strlen($c); }
    $tag = fread($h, 32); fclose($h);
    return $left === 0 && hash_equals(hash_final($mac, true), $tag);
}
function bk_decrypt_file(string $in, string $out, string $pass): void
{
    if (!bk_enc_verify($in, $pass)) throw new RuntimeException('รหัสผ่านไม่ถูกต้อง หรือไฟล์ถูกแก้ไข/เสียหาย');
    [$ek, , $iv, $size] = bk_enc_keys($in, $pass);
    $r = fopen($in, 'rb'); fseek($r, 40); $w = fopen($out, 'wb');
    $left = $size - 72; $cur = $iv; $prev = null;
    while ($left > 0) {
        $c = fread($r, min(BK_CHUNK, $left)); $left -= strlen($c);
        $plain = openssl_decrypt($c, 'aes-256-cbc', $ek, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $cur);
        $cur = substr($c, -16);
        if ($prev !== null) fwrite($w, $prev);
        $prev = $plain;
    }
    $pad = ord($prev[strlen($prev) - 1]);
    if ($pad < 1 || $pad > 16) throw new RuntimeException('padding ไม่ถูกต้อง');
    fwrite($w, substr($prev, 0, -$pad));
    fclose($r); fclose($w);
}

// ====================== 4) ตรวจสอบความสมบูรณ์ ======================
/** @return array{sql_ok:bool, rows:array<string,int>, msg:string} */
function bk_scan_sql(string $file): array
{
    $in = new BkStream($file, 'r'); $rows = []; $completed = false;
    try {
        while (($line = $in->gets()) !== null) {
            if (str_starts_with($line, '-- Dump completed')) $completed = true;
            if (str_starts_with($line, 'INSERT INTO ')) {
                if (!preg_match('/^INSERT INTO `([^`]+)`/', $line, $m)) continue;
                $rows[$m[1]] = ($rows[$m[1]] ?? 0) + bk_count_tuples($line);
            }
        }
    } finally { $in->close(); }
    return ['sql_ok' => $completed, 'rows' => $rows, 'msg' => $completed ? 'ok' : 'ไม่พบบรรทัด “Dump completed” (ไฟล์ไม่ครบ)'];
}
/** นับจำนวน tuple ในคำสั่ง INSERT บรรทัดเดียว (สนใจเครื่องหมายคำพูดและ backslash) */
function bk_count_tuples(string $line): int
{
    $i = strpos($line, ' VALUES ') + 8; $n = strlen($line); $depth = 0; $inStr = false; $count = 0;
    for (; $i < $n; $i++) {
        $ch = $line[$i];
        if ($inStr) {
            if ($ch === '\\') { $i++; continue; }
            if ($ch === "'") { if (($line[$i + 1] ?? '') === "'") { $i++; continue; } $inStr = false; }
            continue;
        }
        if ($ch === "'") $inStr = true;
        elseif ($ch === '(') { if ($depth === 0) $count++; $depth++; }
        elseif ($ch === ')') $depth--;
    }
    return $count;
}

/** ตรวจชุดสำรอง: sha256 ตรง manifest, gzip/tar อ่านได้ครบ, จำนวนแถว/ไฟล์ตรง — คืน [ok, รายการข้อความ] */
function bk_verify(string $id, ?string $pass = null): array
{
    clearstatcache();
    $dir = bk_dir() . '/' . $id; $msgs = []; $ok = true;
    $mf = is_file("$dir/manifest.json") ? json_decode((string)file_get_contents("$dir/manifest.json"), true) : null;
    if (!$mf) return [false, ['ไม่พบ manifest.json']];
    $pass = $pass ?? bk_passphrase();
    foreach ($mf['artifacts'] as $name => $a) {
        $path = "$dir/$name";
        if (!is_file($path)) { $ok = false; $msgs[] = "ไม่พบไฟล์ $name"; continue; }
        if (filesize($path) !== $a['size'] || hash_file('sha256', $path) !== $a['sha256']) { $ok = false; $msgs[] = "$name: ขนาด/sha256 ไม่ตรง manifest (ไฟล์เสียหายหรือถูกแก้ไข)"; continue; }
        $msgs[] = "$name: sha256 ตรง (" . bk_fmt_size($a['size']) . ')';
        $tmp = null; $inspect = $path;
        if (!empty($mf['encrypted'])) {
            if ($pass === '') { $msgs[] = "$name: เข้ารหัสไว้ — ไม่ได้ตั้งรหัสผ่านจึงตรวจ HMAC ไม่ได้"; continue; }
            try {
                if (!bk_enc_verify($path, $pass)) { $ok = false; $msgs[] = "$name: HMAC ไม่ผ่าน (รหัสผ่านไม่ตรงหรือไฟล์เสียหาย)"; continue; }
                $msgs[] = "$name: HMAC ผ่าน (เข้ารหัสสมบูรณ์)";
            } catch (Throwable $e) { $ok = false; $msgs[] = "$name: " . $e->getMessage(); }
            continue;   // ตรวจเนื้อในของไฟล์ที่เข้ารหัสไม่ได้โดยไม่ถอดรหัส — ตรวจไว้แล้วตอนสำรองก่อนเข้ารหัส
        }
        try {
            if (str_starts_with($name, 'db.sql')) {
                $s = bk_scan_sql($inspect);
                if (!$s['sql_ok']) { $ok = false; $msgs[] = "$name: " . $s['msg']; }
                else {
                    $diff = [];
                    foreach ($mf['tables'] as $t => $n) if (($s['rows'][$t] ?? 0) !== $n) $diff[] = "$t (manifest $n / พบ " . ($s['rows'][$t] ?? 0) . ')';
                    if ($diff) { $ok = false; $msgs[] = "$name: จำนวนแถวไม่ตรง: " . implode(', ', $diff); }
                    else $msgs[] = "$name: อ่านครบ " . array_sum($s['rows']) . ' แถว / ' . count($mf['tables']) . ' ตาราง';
                }
            } elseif (str_starts_with($name, 'files.tar')) {
                $w = bk_tar_walk($inspect, function () {});
                if ($w['files'] !== $mf['files']['count']) { $ok = false; $msgs[] = "$name: จำนวนไฟล์ไม่ตรง (manifest {$mf['files']['count']} / พบ {$w['files']})"; }
                else $msgs[] = "$name: อ่านครบ {$w['files']} ไฟล์";
            }
        } catch (Throwable $e) { $ok = false; $msgs[] = "$name: " . $e->getMessage(); }
    }
    return [$ok, $msgs];
}

function bk_fmt_size($b): string
{
    $b = (float)$b; $u = ['B', 'KB', 'MB', 'GB', 'TB']; $i = 0;
    while ($b >= 1024 && $i < 4) { $b /= 1024; $i++; }
    return ($i ? number_format($b, 1) : (string)(int)$b) . ' ' . $u[$i];
}

// ====================== 5) รายการ / สถานะ / นโยบายเก็บรักษา ======================
function bk_list(): array
{
    $out = [];
    foreach (glob(bk_dir() . '/*', GLOB_ONLYDIR) ?: [] as $d) {
        $id = basename($d);
        if (!bk_valid_id($id) || !is_file("$d/manifest.json") || is_file("$d/.incomplete")) continue;
        $mf = json_decode((string)file_get_contents("$d/manifest.json"), true);
        if ($mf) { $mf['id'] = $id; $out[] = $mf; }
    }
    usort($out, fn($a, $b) => strcmp($b['id'], $a['id']));
    return $out;
}
function bk_status(): array
{
    $f = bk_dir() . '/status.json';
    return is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
}
function bk_set_status(array $patch): void
{
    $st = array_replace_recursive(bk_status(), $patch);
    @file_put_contents(bk_dir() . '/status.json', json_encode($st, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}
function bk_log(string $msg): void
{
    @file_put_contents(bk_dir() . '/backup.log', '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND | LOCK_EX);
}
/** ชั่วโมงนับจากการสำรองสำเร็จล่าสุด (null = ยังไม่เคย) */
function bk_age_hours(): ?float
{
    $s = bk_status();
    if (empty($s['last_success']['at'])) return null;
    return (time() - strtotime($s['last_success']['at'])) / 3600;
}
function bk_is_stale(): bool
{
    if (!bk_enabled()) return false;
    $age = bk_age_hours();
    return $age === null || $age > (float)bk_cfg('warn_hours', 48);
}

/** ตัดสินใจว่าชุดไหนเก็บ: ล่าสุด N ชุด + ชุดแรกของทุกสัปดาห์ (W สัปดาห์) + ชุดแรกของทุกเดือน (M เดือน) */
function bk_retention_plan(array $ids, int $last, int $weekly, int $monthly): array
{
    rsort($ids);
    $keep = array_slice($ids, 0, max(1, $last));
    $weeks = $months = [];
    foreach ($ids as $id) {
        $t = DateTime::createFromFormat('Ymd_His', $id);
        if (!$t) continue;
        $w = $t->format('o-W'); $m = $t->format('Y-m');
        if (!isset($weeks[$w]) && count($weeks) < $weekly) { $weeks[$w] = $id; $keep[] = $id; }
        elseif (!isset($weeks[$w])) $weeks[$w] = null;
        if (!isset($months[$m]) && count($months) < $monthly) { $months[$m] = $id; $keep[] = $id; }
        elseif (!isset($months[$m])) $months[$m] = null;
    }
    $keep = array_values(array_unique($keep));
    return ['keep' => $keep, 'delete' => array_values(array_diff($ids, $keep))];
}
function bk_rmtree(string $dir): void
{
    if (!is_dir($dir)) return;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $p) {
        $p->isDir() && !$p->isLink() ? @rmdir($p->getPathname()) : @unlink($p->getPathname());
    }
    @rmdir($dir);
}
function bk_prune(): array
{
    $ids = array_column(bk_list(), 'id');
    $plan = bk_retention_plan($ids, (int)bk_cfg('keep_last', 7), (int)bk_cfg('keep_weekly', 4), (int)bk_cfg('keep_monthly', 6));
    foreach ($plan['delete'] as $id) { bk_rmtree(bk_dir() . '/' . $id); bk_log("prune: ลบชุด $id"); }
    // ล้างชุดที่ทำไม่สำเร็จค้างอยู่เกิน 1 วัน
    foreach (glob(bk_dir() . '/*', GLOB_ONLYDIR) ?: [] as $d) {
        if (bk_valid_id(basename($d)) && is_file("$d/.incomplete") && time() - filemtime("$d/.incomplete") > 86400) { bk_rmtree($d); bk_log('prune: ลบชุดที่ไม่สมบูรณ์ ' . basename($d)); }
    }
    return $plan;
}

// ====================== 6) คัดลอกไปที่อื่น ======================
function bk_copy_local(string $id, string $dest): int
{
    $dest = rtrim($dest, '/\\');
    if (!is_dir($dest) && !@mkdir($dest, 0750, true)) throw new RuntimeException("สร้างโฟลเดอร์ปลายทางไม่ได้: $dest");
    $to = "$dest/$id";
    @mkdir($to, 0750, true);
    $n = 0;
    foreach (glob(bk_dir() . "/$id/*") ?: [] as $f) {
        if (!is_file($f)) continue;
        if (!copy($f, "$to/" . basename($f)) || filesize($f) !== filesize("$to/" . basename($f))) throw new RuntimeException('คัดลอกไม่สมบูรณ์: ' . basename($f));
        $n++;
    }
    $plan = bk_retention_plan(array_values(array_filter(array_map('basename', glob("$dest/*", GLOB_ONLYDIR) ?: []), 'bk_valid_id')), (int)bk_cfg('copy_keep', 14), 0, 0);
    foreach ($plan['delete'] as $old) bk_rmtree("$dest/$old");
    return $n;
}
function bk_copy_ftp(string $id): int
{
    $c = (array)bk_cfg('ftp', []);
    if (!function_exists('ftp_connect')) throw new RuntimeException('ไม่มีส่วนขยาย FTP ของ PHP');
    $port = (int)($c['port'] ?? 21);
    $h = !empty($c['ssl']) ? @ftp_ssl_connect($c['host'], $port, 20) : @ftp_connect($c['host'], $port, 20);
    if (!$h) throw new RuntimeException('เชื่อมต่อ FTP ไม่ได้');
    try {
        if (!@ftp_login($h, (string)$c['user'], (string)$c['pass'])) throw new RuntimeException('ล็อกอิน FTP ไม่สำเร็จ');
        @ftp_pasv($h, $c['passive'] ?? true);
        $base = rtrim((string)($c['path'] ?? '/'), '/');
        $mk = function (string $p) use ($h) { @ftp_mkdir($h, $p); };
        $parts = array_values(array_filter(explode('/', $base), 'strlen'));
        foreach ($parts as $i => $_) $mk('/' . implode('/', array_slice($parts, 0, $i + 1)));   // สร้างโฟลเดอร์แม่ทีละชั้น
        $remote = ($base === '' ? '' : $base) . '/' . $id;
        $mk($remote);
        $n = 0;
        foreach (glob(bk_dir() . "/$id/*") ?: [] as $f) {
            if (!is_file($f)) continue;
            $rp = $remote . '/' . basename($f);
            if (!@ftp_put($h, $rp, $f, FTP_BINARY)) throw new RuntimeException('อัปโหลด FTP ไม่สำเร็จ: ' . basename($f));
            $sz = @ftp_size($h, $rp);
            if ($sz !== -1 && $sz !== filesize($f)) throw new RuntimeException('ขนาดไฟล์บน FTP ไม่ตรง: ' . basename($f));
            $n++;
        }
        // ลบชุดเก่าบนปลายทาง (เก็บล่าสุด N ชุด)
        $dirs = array_filter(array_map(fn($p) => basename($p), (array)@ftp_nlist($h, $base === '' ? '/' : $base)), 'bk_valid_id');
        $plan = bk_retention_plan(array_values($dirs), (int)($c['keep'] ?? 14), 0, 0);
        foreach ($plan['delete'] as $old) {
            foreach ((array)@ftp_nlist($h, "$base/$old") as $f) @ftp_delete($h, "$base/$old/" . basename((string)$f));   // ftp_nlist คืนชื่อสัมพัทธ์ ต้องประกอบพาธเต็ม
            @ftp_rmdir($h, "$base/$old");
        }
        return $n;
    } finally { @ftp_close($h); }
}

// ====================== 7) สั่งสำรอง ======================
function bk_dir_size(string $dir): int
{
    $s = 0;
    if (is_dir($dir)) foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) if ($f->isFile()) $s += $f->getSize();
    return $s;
}
function bk_db_size_estimate(): int
{
    $r = row('SELECT COALESCE(SUM(data_length+index_length),0) s FROM information_schema.TABLES WHERE table_schema=DATABASE()');
    return (int)($r['s'] ?? 0);
}

/**
 * ทำการสำรองข้อมูลหนึ่งครั้ง
 * @param array{files?:bool, prune?:bool, copy?:bool, source?:string} $opt
 * @return array{ok:bool, id?:string, msg:string, steps:string[]}
 */
function bk_run(array $opt = []): array
{
    @set_time_limit(0);
    @ignore_user_abort(true);
    $opt += ['files' => (bool)bk_cfg('include_files', true), 'prune' => true, 'copy' => true, 'source' => 'manual'];
    $steps = []; $t0 = microtime(true);
    if (!bk_enabled()) return ['ok' => false, 'msg' => 'ปิดการสำรองข้อมูลไว้ (backup.enabled = false)', 'steps' => []];
    $root = bk_dir();
    if (!is_dir($root) || !is_writable($root)) return ['ok' => false, 'msg' => "เขียนโฟลเดอร์สำรองข้อมูลไม่ได้: $root", 'steps' => []];

    $lock = fopen($root . '/.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return ['ok' => false, 'msg' => 'มีการสำรองข้อมูลกำลังทำงานอยู่', 'steps' => []];

    $id = date('Ymd_His');
    for ($w = 0; is_dir("$root/$id") && $w < 40; $w++) { usleep(250000); $id = date('Ymd_His'); }   // รหัสชุดอิงวินาที: ถ้าชนกับชุดที่เพิ่งสร้าง ให้รอวินาทีถัดไป ไม่เขียนทับ
    $dir = "$root/$id";
    try {
        // พื้นที่ว่าง
        $uploads = storage_dir('uploads');
        $need = (int)((bk_db_size_estimate() + ($opt['files'] ? bk_dir_size($uploads) : 0)) * 1.3) + 5 * 1048576;
        $free = @disk_free_space($root);
        if ($free !== false && $free < $need) throw new RuntimeException('พื้นที่ดิสก์ไม่พอ (ต้องการประมาณ ' . bk_fmt_size($need) . ' เหลือ ' . bk_fmt_size($free) . ')');
        if (is_dir($dir) || !@mkdir($dir, 0750)) throw new RuntimeException('สร้างโฟลเดอร์สำรองข้อมูลไม่ได้ (หรือมีชุดรหัสเดียวกันอยู่แล้ว)');
        touch("$dir/.incomplete");
        bk_log("เริ่มสำรอง $id (" . $opt['source'] . ')');

        $zlib = function_exists('gzopen'); $gz = $zlib ? '.gz' : '';
        $mf = ['id' => $id, 'created_at' => date('c'), 'source' => $opt['source'], 'php' => PHP_VERSION, 'app_version' => app_version()['version'], 'app_build' => app_version()['build'], 'database' => cfg('db.name'), 'encrypted' => false, 'artifacts' => [], 'tables' => [], 'files' => ['count' => 0, 'bytes' => 0, 'included' => false]];

        // 1) ฐานข้อมูล
        $d = bk_dump_db("$dir/db.sql$gz");
        $mf['tables'] = $d['tables'];
        $steps[] = 'ฐานข้อมูล: ' . count($d['tables']) . ' ตาราง ' . $d['rows'] . ' แถว';

        // 2) ไฟล์แนบ
        if ($opt['files']) {
            $t = bk_tar_dir($uploads, 'uploads', "$dir/files.tar$gz");
            $mf['files'] = ['count' => $t['files'], 'bytes' => $t['bytes'], 'included' => true, 'skipped' => $t['skipped']];
            $steps[] = "ไฟล์แนบ: {$t['files']} ไฟล์ (" . bk_fmt_size($t['bytes']) . ')';
        }

        // 3) ตรวจสอบก่อนเข้ารหัส/ปิดชุด
        $names = array_map('basename', glob("$dir/{db.sql,files.tar}*", GLOB_BRACE) ?: []);
        $s = bk_scan_sql("$dir/db.sql$gz");
        if (!$s['sql_ok']) throw new RuntimeException('ตรวจพบไฟล์ฐานข้อมูลไม่สมบูรณ์: ' . $s['msg']);
        foreach ($mf['tables'] as $tbl => $n) if (($s['rows'][$tbl] ?? 0) !== $n) throw new RuntimeException("จำนวนแถวของตาราง $tbl ไม่ตรงหลังตรวจสอบ");
        if ($opt['files']) { $w = bk_tar_walk("$dir/files.tar$gz", function () {}); if ($w['files'] !== $mf['files']['count']) throw new RuntimeException('จำนวนไฟล์ในไฟล์บีบอัดไม่ตรง'); }
        $steps[] = 'ตรวจสอบความสมบูรณ์ผ่าน';

        // 4) เข้ารหัส (ถ้าตั้งรหัสผ่าน)
        $pass = bk_passphrase();
        if ($pass !== '') {
            foreach ($names as $n) { bk_encrypt_file("$dir/$n", "$dir/$n.enc", $pass); unlink("$dir/$n"); if (!bk_enc_verify("$dir/$n.enc", $pass)) throw new RuntimeException("ตรวจ HMAC ของ $n.enc ไม่ผ่าน"); }
            $mf['encrypted'] = true;
            $steps[] = 'เข้ารหัส AES-256 แล้ว';
        }

        // 5) manifest
        clearstatcache();
        foreach (array_map('basename', array_filter(glob("$dir/*") ?: [], 'is_file')) as $n) {
            if (in_array($n, ['manifest.json', '.incomplete'], true)) continue;
            $mf['artifacts'][$n] = ['size' => filesize("$dir/$n"), 'sha256' => hash_file('sha256', "$dir/$n")];
        }
        $mf['total_size'] = array_sum(array_column($mf['artifacts'], 'size'));
        $mf['duration_sec'] = round(microtime(true) - $t0, 1);
        file_put_contents("$dir/manifest.json", json_encode($mf, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        unlink("$dir/.incomplete");
        $steps[] = 'บันทึกชุดสำรอง ' . bk_fmt_size($mf['total_size']);
        bk_set_status(['last_success' => ['id' => $id, 'at' => date('c'), 'size' => $mf['total_size'], 'duration' => $mf['duration_sec'], 'source' => $opt['source']], 'last_attempt' => ['at' => date('c'), 'ok' => true, 'error' => null]]);
        bk_log("สำเร็จ $id " . bk_fmt_size($mf['total_size']) . " ใช้เวลา {$mf['duration_sec']} วินาที");
    } catch (Throwable $e) {
        bk_rmtree($dir);
        $err = $e->getMessage();
        bk_set_status(['last_attempt' => ['at' => date('c'), 'ok' => false, 'error' => $err]]);
        bk_log("ล้มเหลว: $err");
        flock($lock, LOCK_UN); fclose($lock);
        bk_notify_failure($err);
        return ['ok' => false, 'msg' => $err, 'steps' => $steps];
    }

    // 6) คัดลอกไปที่อื่น + เก็บรักษา (ถ้าล้มเหลวไม่ทำให้ชุดสำรองหลักเสีย แต่แจ้งเตือน)
    $warn = [];
    if ($opt['copy']) {
        if ((string)bk_cfg('copy_dir', '') !== '') {
            try { $n = bk_copy_local($id, (string)bk_cfg('copy_dir')); $steps[] = "คัดลอกไปโฟลเดอร์สำรองอีกที่ ($n ไฟล์)"; }
            catch (Throwable $e) { $warn[] = 'คัดลอกโฟลเดอร์: ' . $e->getMessage(); }
        }
        if (!empty(bk_cfg('ftp.enabled'))) {
            try { $n = bk_copy_ftp($id); $steps[] = "อัปโหลด FTP ($n ไฟล์)"; }
            catch (Throwable $e) { $warn[] = 'FTP: ' . $e->getMessage(); }
        }
    }
    if ($opt['prune']) { $p = bk_prune(); if ($p['delete']) $steps[] = 'ลบชุดเก่าตามนโยบาย ' . count($p['delete']) . ' ชุด'; }
    if ($warn) { foreach ($warn as $w) bk_log("คำเตือน: $w"); bk_set_status(['last_warning' => ['at' => date('c'), 'msg' => implode(' | ', $warn)]]); bk_notify_failure(implode("\n", $warn), true); }
    flock($lock, LOCK_UN); fclose($lock);
    return ['ok' => true, 'id' => $id, 'msg' => 'สำรองข้อมูลสำเร็จ' . ($warn ? ' (มีคำเตือน: ' . implode(' | ', $warn) . ')' : ''), 'steps' => $steps, 'warnings' => $warn];
}

function bk_notify_failure(string $error, bool $warning = false): void
{
    $to = array_filter(array_map('trim', explode(',', (string)bk_cfg('notify_email', ''))));
    if (!$to || !function_exists('send_mail') || !function_exists('mail_layout')) return;
    $title = $warning ? 'คำเตือนการสำรองข้อมูล' : 'การสำรองข้อมูลล้มเหลว';
    $inner = mail_p('เรียน ผู้ดูแลระบบ') . mail_p('ระบบสำรองข้อมูลของระบบรับสมัครนิสิตแจ้งว่า<b>' . e($title) . '</b> เมื่อ ' . e(thai_date(now(), true)))
        . '<div style="margin:0 0 14px;padding:14px 16px;background:#FDECEA;border:1px solid #F3B8B3;border-radius:8px;font-size:15px">' . nl2br(e($error)) . '</div>'
        . mail_p('กรุณาตรวจสอบพื้นที่ดิสก์ สิทธิ์โฟลเดอร์ และการตั้งค่าปลายทางสำรอง แล้วสั่งสำรองใหม่ในหน้าหลังบ้าน');
    $html = mail_layout($title, $title, $inner, ['url' => url('admin/backups.php'), 'label' => 'เปิดหน้าสำรองข้อมูล']);
    foreach ($to as $addr) if (filter_var($addr, FILTER_VALIDATE_EMAIL)) send_mail($addr, 'ผู้ดูแลระบบ', '[แจ้งเตือน] ' . $title . ' — ระบบรับสมัครนิสิต', $html, "$title\n$error\n" . url('admin/backups.php'));
}

// ====================== 8) กู้คืน ======================
/** นำเข้าไฟล์ SQL (db.sql[.gz]) เข้าฐานข้อมูล (ไม่ผ่าน shell) — คืนจำนวนคำสั่ง */
function bk_restore_sql(string $file, ?string $intoDb = null): int
{
    $c = cfg('db');
    $pdo = new PDO("mysql:host={$c['host']};" . (isset($c['port']) ? "port={$c['port']};" : '') . 'dbname=' . ($intoDb ?? $c['name']) . ';charset=utf8mb4', $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $in = new BkStream($file, 'r'); $stmt = ''; $n = 0;
    try {
        while (($line = $in->gets()) !== null) {
            if ($stmt === '' && (trim($line) === '' || str_starts_with($line, '--'))) continue;
            $stmt .= $line;
            if (substr(rtrim($line), -1) === ';') { $pdo->exec($stmt); $stmt = ''; $n++; }
        }
        if (trim($stmt) !== '') throw new RuntimeException('ไฟล์ SQL ท้ายไฟล์ไม่สมบูรณ์');
    } finally { $in->close(); }
    return $n;
}
/** แตก files.tar[.gz] ลงโฟลเดอร์ปลายทาง (ป้องกัน path traversal) — คืนจำนวนไฟล์ */
function bk_restore_files(string $file, string $destParent): int
{
    $destParent = rtrim($destParent, '/\\');
    if (!is_dir($destParent)) mkdir($destParent, 0750, true);
    $real = realpath($destParent);
    $n = 0;
    bk_tar_walk($file, function (string $name, int $size, bool $isDir, bool $isFile, callable $read) use ($real, &$n) {
        if (str_contains($name, '..') || str_starts_with($name, '/')) throw new RuntimeException("พบเส้นทางไม่ปลอดภัยในไฟล์สำรอง: $name");
        $target = $real . '/' . $name;
        if ($isDir) { if (!is_dir($target)) mkdir($target, 0750, true); return; }
        if (!$isFile) return;
        if (!is_dir(dirname($target))) mkdir(dirname($target), 0750, true);
        $w = fopen($target, 'wb');
        while (($c = $read()) !== '') fwrite($w, $c);
        fclose($w); $n++;
    });
    return $n;
}

/** โหมดไม่มี cron: สำรองให้เองเมื่อผู้ดูแลเปิดหลังบ้าน และชุดล่าสุดเก่ากว่า 24 ชม. (ลองใหม่ได้ทุก 1 ชม. เมื่อพลาด) */
function bk_auto_if_due(): void
{
    if (!bk_enabled() || !bk_cfg('auto_on_admin_visit', false)) return;
    $age = bk_age_hours();
    if ($age !== null && $age < 24) return;
    $last = bk_status()['last_attempt']['at'] ?? null;
    if ($last && time() - strtotime($last) < 3600) return;
    $r = bk_run(['source' => 'auto-admin']);
    flash($r['ok'] ? 'info' : 'warning', $r['ok'] ? 'ระบบสำรองข้อมูลอัตโนมัติให้แล้ว (' . ($r['id'] ?? '') . ')' : 'สำรองข้อมูลอัตโนมัติไม่สำเร็จ: ' . $r['msg'], 'สำรองข้อมูล');
}

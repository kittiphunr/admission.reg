<?php
declare(strict_types=1);

/** สภาพแวดล้อมทดสอบ (เซิร์ฟเวอร์ ฐานข้อมูล ไฟล์ config ชั่วคราว) */
final class Env
{
    public array $config = [];
    public ?PDO $pdo = null;
    public function __construct(public string $root, public string $tmp, public string $base, public string $configPath, public array $dbConf, array $config)
    {
        $this->config = $config;
        $this->pdo = new PrefixedPDO("mysql:host={$dbConf['host']};port={$dbConf['port']};dbname={$dbConf['name']};charset=utf8mb4", $dbConf['user'], $dbConf['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $this->pdo->pfx = (string)($dbConf['prefix'] ?? '');
        $this->pdo->exec("SET time_zone = '+07:00'");
        $this->defaults = $config;
    }
    public array $defaults = [];
    public function storage(string $sub = ''): string { return $this->tmp . '/storage' . ($sub === '' ? '' : '/' . $sub); }
    public function writeConfig(): void
    {
        file_put_contents($this->configPath, "<?php\nreturn " . var_export($this->config, true) . ";\n");
    }
    public function setConfig(array $patch): void
    {
        foreach ($patch as $path => $v) {
            $ref = &$this->config;
            foreach (explode('.', $path) as $k) { if (!isset($ref[$k]) || !is_array($ref[$k])) $ref[$k] = $ref[$k] ?? []; $last = &$ref; $ref = &$ref[$k]; }
            $ref = $v; unset($ref);
        }
        $this->writeConfig();
    }
    public function resetConfig(): void { $this->config = $this->defaults; $this->writeConfig(); }
}

/** ตัวรวบรวมและรันการทดสอบ */
final class Suite
{
    /** @var array<int,array{group:string,name:string,fn:callable}> */
    public array $tests = [];
    public string $group = '';
    public int $assertions = 0;
    public array $failures = [];
    public array $results = [];
    public string $current = '';
    public int $curAssert = 0, $curFail = 0;
    public function __construct(public Env $env) {}

    public function test(string $name, callable $fn): void { $this->tests[] = ['group' => $this->group, 'name' => $name, 'fn' => $fn]; }

    public function run(?string $filter, bool $verbose): void
    {
        $lastGroup = null; $t0 = microtime(true);
        foreach ($this->tests as $t) {
            $full = $t['group'] . ' › ' . $t['name'];
            if ($filter && stripos($full, $filter) === false) continue;
            if ($t['group'] !== $lastGroup) { echo "\n\033[1m" . $t['group'] . "\033[0m\n"; $lastGroup = $t['group']; $this->current = 'reset'; (new T($this))->reset(); }
            $this->current = $full; $this->curAssert = $this->curFail = 0; $err = null; $start = microtime(true);
            $T = new T($this);
            try { ($t['fn'])($T); }
            catch (SkipTest $s) { $this->results[] = ['name' => $full, 'status' => 'skip', 'msg' => $s->getMessage(), 'time' => 0, 'assertions' => 0]; echo "  \033[33m⊘\033[0m {$t['name']} — ข้าม: {$s->getMessage()}\n"; continue; }
            catch (Throwable $e) { $err = $e; $this->curFail++; $this->failures[] = [$full, 'EXCEPTION', get_class($e) . ': ' . $e->getMessage(), basename($e->getFile()) . ':' . $e->getLine()]; }
            $ok = $this->curFail === 0;
            $this->results[] = ['name' => $full, 'status' => $ok ? 'pass' : 'fail', 'msg' => '', 'time' => microtime(true) - $start, 'assertions' => $this->curAssert];
            printf("  %s %s \033[2m(%d ตรวจ, %.1fs)\033[0m\n", $ok ? "\033[32m✔\033[0m" : "\033[31m✖\033[0m", $t['name'], $this->curAssert, microtime(true) - $start);
            if (!$ok || $verbose) foreach (array_filter($this->failures, fn($f) => $f[0] === $full) as $f) echo "      \033[31m↳ {$f[1]}\033[0m" . ($f[2] !== '' ? " — {$f[2]}" : '') . " \033[2m[{$f[3]}]\033[0m\n";
        }
        $this->elapsed = microtime(true) - $t0;
    }
    public float $elapsed = 0;

    public function summary(): int
    {
        $c = array_count_values(array_column($this->results, 'status'));
        $fail = $c['fail'] ?? 0;
        echo "\n" . str_repeat('─', 60) . "\n";
        printf("ทดสอบ %d รายการ · ตรวจ %d จุด · %s%d ผ่าน\033[0m · %s%d ล้มเหลว\033[0m · %d ข้าม · %.1f วินาที\n", count($this->results), $this->assertions,
            "\033[32m", $c['pass'] ?? 0, $fail ? "\033[31m" : '', $fail, $c['skip'] ?? 0, $this->elapsed);
        if ($this->failures) {
            echo "\n\033[31mรายการที่ล้มเหลว:\033[0m\n";
            foreach ($this->failures as $f) echo " ✖ {$f[0]}\n    {$f[1]}" . ($f[2] !== '' ? " — {$f[2]}" : '') . " [{$f[3]}]\n";
        }
        return $fail ? 1 : 0;
    }

    public function junit(string $file): void
    {
        $x = new SimpleXMLElement('<testsuite/>');
        $x['name'] = 'admission'; $x['tests'] = (string)count($this->results); $x['failures'] = (string)count(array_filter($this->results, fn($r) => $r['status'] === 'fail')); $x['time'] = sprintf('%.2f', $this->elapsed);
        foreach ($this->results as $r) {
            $tc = $x->addChild('testcase'); $tc['name'] = $r['name']; $tc['time'] = sprintf('%.3f', $r['time']);
            if ($r['status'] === 'fail') { $f = $tc->addChild('failure', htmlspecialchars(implode("\n", array_map(fn($f) => $f[1] . ' ' . $f[2], array_filter($this->failures, fn($f) => $f[0] === $r['name']))))); $f['message'] = 'failed'; }
            if ($r['status'] === 'skip') { $tc->addChild('skipped'); }
        }
        $x->asXML($file);
    }
}

final class SkipTest extends Exception {}

/** บริบทของการทดสอบหนึ่งรายการ: assertion + ตัวช่วยสร้างข้อมูล */
final class T
{
    const PNG_B64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
    public Env $env;
    public function __construct(private Suite $s) { $this->env = $s->env; }

    // ---------- assertions ----------
    private function rec(bool $cond, string $label, string $detail = ''): bool
    {
        clearstatcache(); $this->s->assertions++; $this->s->curAssert++;
        if (!$cond) {
            $this->s->curFail++;
            $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3); $loc = '';
            foreach ($bt as $f) if (isset($f['file']) && str_contains($f['file'], '/cases/')) { $loc = basename($f['file']) . ':' . $f['line']; break; }
            $this->s->failures[] = [$this->s->current, $label, $detail, $loc];
        }
        return $cond;
    }
    public function ok(string $label, $cond, string $detail = ''): bool { return $this->rec((bool)$cond, $label, $detail); }
    public function eq(string $label, $expected, $actual): bool
    {
        $same = $expected === $actual || (is_scalar($expected) && is_scalar($actual) && (string)$expected === (string)$actual);
        return $this->rec($same, $label, 'คาดหวัง ' . var_export($expected, true) . ' ได้ ' . var_export($actual, true));
    }
    public function has(string $label, string $hay, string $needle): bool { return $this->rec(str_contains($hay, $needle), $label, 'ไม่พบ “' . mb_substr($needle, 0, 80) . '” ใน ' . mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($hay))), 0, 160)); }
    public function lacks(string $label, string $hay, string $needle): bool { return $this->rec(!str_contains($hay, $needle), $label, 'พบข้อความที่ไม่ควรมี “' . mb_substr($needle, 0, 80) . '”'); }
    public function matches(string $label, string $re, string $subject): bool { return $this->rec((bool)preg_match($re, $subject), $label, "ไม่ตรง $re"); }
    public function status(string $label, Resp $r, int $code): bool { return $this->rec($r->status === $code, $label, "HTTP {$r->status} (คาดหวัง $code) {$r->url}"); }
    public function redirect(string $label, Resp $r, string $to): bool { return $this->rec($r->status >= 300 && $r->status < 400 && str_contains((string)$r->location(), $to), $label, "status {$r->status} location=" . ($r->location() ?? '-') . " (คาดหวัง ...$to)"); }
    public function flash(string $label, Resp $r, string $needle): bool { return $this->rec(str_contains($r->flashText(), $needle) || str_contains($r->text(), $needle), $label, 'flash=“' . mb_substr($r->flashText(), 0, 150) . '”'); }
    public function skip(string $why): never { throw new SkipTest($why); }

    // ---------- ฐานข้อมูล ----------
    public function q(string $sql, array $p = []): array { $st = $this->env->pdo->prepare($sql); $st->execute($p); return $st->fetchAll(); }
    public function one(string $sql, array $p = []): ?array { return $this->q($sql, $p)[0] ?? null; }
    public function val(string $sql, array $p = []) { $r = $this->one($sql, $p); return $r ? array_values($r)[0] : null; }
    public function exec(string $sql, array $p = []): int { $st = $this->env->pdo->prepare($sql); $st->execute($p); return $st->rowCount(); }

    /** ล้างข้อมูลทดสอบทั้งหมดกลับเป็นสถานะเริ่มต้น (คงสาขาและผู้ดูแล) */
    public function reset(): void
    {
        $p = $this->env->pdo;
        $p->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach (['status_history', 'payments', 'reportins', 'applications', 'users', 'exam_sessions', 'email_log', 'audit_log', 'fee_revisions', 'settings'] as $t) $p->exec("TRUNCATE $t");
        $p->exec('SET FOREIGN_KEY_CHECKS=1');
        // คืนค่าสาขาเริ่มต้น (ชื่อ/ระดับ/คณะ/ชื่ออังกฤษ) และลบสาขาที่เทสต์เพิ่มไว้ — เทสต์บางกลุ่มแก้ไข/เพิ่มสาขา
        $p->exec('DELETE FROM programs WHERE id>8');
        $seed = [[1, 'พระพุทธศาสนา', 'ปริญญาตรี', 'คณะพุทธศาสตร์', 'Buddhism', 'Faculty of Buddhism'], [2, 'สังคมศึกษา', 'ปริญญาตรี', 'คณะครุศาสตร์', 'Social Studies Education', 'Faculty of Education'], [3, 'การสอนภาษาอังกฤษ', 'ปริญญาตรี', 'คณะครุศาสตร์', 'Teaching English', 'Faculty of Education'],
            [4, 'รัฐศาสตร์', 'ปริญญาตรี', 'คณะสังคมศาสตร์', 'Political Science', 'Faculty of Social Sciences'], [5, 'นิติศาสตร์', 'ปริญญาตรี', 'คณะสังคมศาสตร์', 'Law', 'Faculty of Social Sciences'], [6, 'พระพุทธศาสนา', 'ปริญญาโท', 'คณะพุทธศาสตร์', 'Buddhism', 'Graduate School'],
            [7, 'รัฐศาสตร์', 'ปริญญาโท', 'คณะสังคมศาสตร์', 'Political Science', 'Graduate School'], [8, 'พระพุทธศาสนา', 'ปริญญาเอก', 'คณะพุทธศาสตร์', 'Buddhism', 'Graduate School']];
        $up = $p->prepare('UPDATE programs SET name=?, level=?, faculty=?, name_en=?, faculty_en=?, sort_order=? WHERE id=?'); foreach ($seed as [$pid, $nm, $lv, $fc, $ne, $fe]) $up->execute(['สาขาวิชา' . $nm, $lv, $fc, $ne, $fe, $pid, $pid]);
        $p->exec("UPDATE programs SET results_published_at=NULL, report_open=NULL, report_close=NULL, report_note=NULL, seats=NULL, active=1, name=IF(id=1,'สาขาวิชาพระพุทธศาสนา',name)");
        $p->exec("DELETE FROM admin_users WHERE username<>'staff'"); $p->exec('UPDATE admin_users SET failed_logins=0, locked_until=NULL');
        $this->env->resetConfig();
        $this->rmtree($this->env->storage('uploads')); @mkdir($this->env->storage('uploads'), 0750, true);
        $this->rmtree($this->env->tmp . '/backups'); @mkdir($this->env->tmp . '/backups', 0777, true);
        @unlink($this->env->storage('mail.log'));
    }
    public function rmtree(string $d): void
    {
        if (!is_dir($d)) return;
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        @rmdir($d);
    }
    public function setConfig(array $patch): void { $this->env->setConfig($patch); }

    // ---------- HTTP ----------
    public function client(): Http { return new Http($this->env->base); }
    public function admin(string $user = 'staff', string $pass = 'Test1234pw'): Http
    {
        $c = $this->client();
        $r = $c->submit('/admin/login.php', ['username' => $user, 'password' => $pass]);
        if ($r->status !== 302) throw new RuntimeException('เข้าสู่ระบบผู้ดูแลไม่สำเร็จ (' . $r->status . ')');
        return $c;
    }

    // ---------- อีเมล ----------
    public function clearMail(): void { @unlink($this->env->storage('mail.log')); }
    /** @return array<int,array{to:string,subject:string,text:string,html:string}> */
    public function mails(): array
    {
        $f = $this->env->storage('mail.log');
        if (!is_file($f)) return [];
        $log = str_replace("\r\n", "\n", (string)file_get_contents($f));
        preg_match_all('/=== [^\n]* TO (\S+)\n(.*?)(?=\n=== |\z)/s', $log, $ms, PREG_SET_ORDER);
        $out = [];
        foreach ($ms as $m) {
            [$head, $body] = explode("\n\n", $m[2], 2) + ['', ''];
            $head = preg_replace('/\n[ \t]+/', ' ', $head);
            $subject = preg_match('/^Subject: (.*)$/mi', $head, $sm) ? preg_replace_callback('/=\?UTF-8\?B\?([^?]+)\?=\s*/i', fn($m) => base64_decode($m[1]), $sm[1]) : '';   // RFC 2047: ช่องว่างระหว่าง encoded-word ถูกละ
            $boundary = preg_match('/boundary="([^"]+)"/', $head, $bm) ? $bm[1] : '';
            $text = $html = '';
            foreach (explode('--' . $boundary, $body) as $part) {
                if (!str_contains($part, 'Content-Type')) continue;
                [$ph, $pb] = explode("\n\n", ltrim($part), 2) + ['', ''];
                $dec = base64_decode(preg_replace('/\s+/', '', $pb), true) ?: '';
                if (stripos($ph, 'text/plain') !== false) $text = $dec; elseif (stripos($ph, 'text/html') !== false) $html = $dec;
            }
            $out[] = ['to' => $m[1], 'subject' => $subject, 'text' => $text, 'html' => $html];
        }
        return $out;
    }
    public function mailsTo(string $addr): array { return array_values(array_filter($this->mails(), fn($m) => $m['to'] === $addr)); }
    public function mailsWith(string $needle, ?string $to = null): array { return array_values(array_filter($this->mails(), fn($m) => str_contains($m['subject'], $needle) && ($to === null || $m['to'] === $to))); }
    /** ดึงลิงก์ (path+query) จากข้อความอีเมลที่มี $needle */
    public function mailLink(array $mail, string $needle): ?string
    {
        if (!preg_match('#https?://[^/\s]+(/[^\s"<]*' . preg_quote($needle, '#') . '[^\s"<]*)#', $mail['text'], $m)) return null;
        return $m[1];
    }

    // ---------- ข้อมูลตัวอย่าง ----------
    /** เลขบัตรประชาชนที่ checksum ถูกต้อง */
    public function nid(int $n): string
    {
        $d = array_map('intval', str_split('1234' . str_pad((string)$n, 8, '0', STR_PAD_LEFT)));
        $s = 0; foreach ($d as $i => $x) $s += $x * (13 - $i);
        return implode('', $d) . ((11 - $s % 11) % 10);
    }
    public function png(): string { return base64_decode(self::PNG_B64); }
    /** PDF 1 หน้าที่ถูกต้องตามมาตรฐาน (มีตาราง xref) — เปิดด้วย PDF.js ได้จริง */
    public function pdf(): string
    {
        $objs = ['<</Type/Catalog/Pages 2 0 R>>', '<</Type/Pages/Kids[3 0 R]/Count 1>>', '<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 200]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>',
                null, '<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>'];
        $stream = "BT /F1 24 Tf 40 100 Td (TEST PDF) Tj ET"; $objs[3] = '<</Length ' . strlen($stream) . ">>\nstream\n$stream\nendstream";
        $out = "%PDF-1.4\n"; $off = [];
        foreach ($objs as $i => $o) { $off[] = strlen($out); $out .= ($i + 1) . " 0 obj\n$o\nendobj\n"; }
        $x = strlen($out); $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) $out .= sprintf("%010d 00000 n \n", $o);
        return $out . "trailer\n<</Size " . (count($objs) + 1) . "/Root 1 0 R>>\nstartxref\n$x\n%%EOF";
    }
    /** ไฟล์เอกสาร 5 รายการที่จำเป็นเสมอ (+ $extra) */
    public function docs(array $extra = []): array
    {
        return array_merge(['idcard' => ['i.png', $this->png(), 'image/png'], 'housereg' => ['h.pdf', $this->pdf(), 'application/pdf'], 'qualification' => ['q.pdf', $this->pdf(), 'application/pdf'],
                'transcript' => ['t.pdf', $this->pdf(), 'application/pdf'], 'photo' => ['p.png', $this->png(), 'image/png']], $extra);   // $extra ทับค่าเริ่มต้นได้
    }
    public function appForm(int $i, array $over = []): array
    {
        return $over + ['action' => 'submit', 'prefix' => 'นางสาว', 'first_name' => 'สมหญิง', 'last_name' => 'ทดสอบ', 'national_id' => $this->nid($i), 'birth_date' => '2005-01-02',
            'name_en_first' => 'Somying', 'name_en_last' => 'Tadsorb', 'gender' => 'หญิง', 'nationality' => 'ไทย', 'ethnicity' => 'ไทย', 'religion' => 'พุทธ',
            'blood_type' => 'O', 'chronic_disease' => 'ไม่มี', 'prev_edu_level_t' => 'High school', 'grad_year_t' => '2566', 'monk_name' => 'ฉายาทดสอบ', 'monk_temple' => 'วัดทดสอบ', 'monk_vassa' => '5', 'monk_ordain_date' => '2021-05-01', 'monk_preceptor' => 'พระครูทดสอบ วัดตัวอย่าง', 'lay_first_name' => 'สมชาย', 'lay_last_name' => 'ทดสอบ', 'monk_temple_province' => 'แพร่', 'monk_temple_addr' => '1 วัดทดสอบ ต.ในเวียง', 'naktham' => '', 'parian' => '', 'nikaya' => '', 'phone' => '0812345678', 'line_id' => '', 'father_name' => 'นายสมชาย ทดสอบ', 'mother_name' => 'นางสมบัติ ทดสอบ', 'contact_name' => 'นางสมบัติ ทดสอบ', 'contact_relation' => 'มารดา', 'contact_phone' => '0898765432', 'contact_email' => '',
            'reg_line' => '111 หมู่ 5', 'reg_province' => 'แพร่', 'reg_district' => 'เมืองแพร่', 'reg_subdistrict' => 'ในเวียง', 'reg_zip' => '54000', 'cur_same' => '1', 'school' => 'โรงเรียนทดสอบ', 'gpa' => '3.00', 'program_id' => '1', 'consent' => '1', 'chk1' => '1', 'chk2' => '1', 'chk3' => '1', 'chk4' => '1'];
    }


    /** สร้างผู้สมัคร (ผู้ใช้ที่ยืนยันอีเมลแล้ว + ใบสมัคร) ลงฐานข้อมูลโดยตรง เพื่อสร้างข้อมูลปริมาณมากอย่างรวดเร็ว → คืน application id */
    public function seedApp(array $o = []): int
    {
        static $hash = null, $n = 0; $hash ??= password_hash('Passw0rdX', PASSWORD_DEFAULT); $n++;
        $o += ['email' => "seed$n@example.com", 'status' => 'pending', 'prefix' => 'นางสาว', 'first' => "สมศรี$n", 'last' => "ทดสอบ$n", 'program' => 1, 'birth' => '2005-03-04', 'gpa' => 3.0, 'school' => 'โรงเรียนทดสอบ',
               'submitted' => date('Y-m-d H:i:s'), 'result' => null, 'rank' => null, 'exam' => null, 'seat' => null, 'docs' => true, 'nid' => 500000 + $n];
        $p = $this->env->pdo;
        $p->prepare('INSERT INTO users (email, full_name, password_hash, email_verified_at, created_at) VALUES (?,?,?,?,?)')->execute([$o['email'], $o['first'] . ' ' . $o['last'], $hash, $o['submitted'], $o['submitted']]);
        $uid = (int)$p->lastInsertId();
        $draft = $o['status'] === 'draft';
        $p->prepare('INSERT INTO applications (user_id, app_no, status, prefix, first_name, last_name, national_id_enc, national_id_hash, birth_date, phone, address, school, gpa, program_id,
                     doc_photo, doc_idcard, doc_housereg, doc_qualification, doc_transcript, consent_at, submitted_at, exam_session_id, exam_seat, result, result_rank, created_at, updated_at)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
            $uid, null, $o['status'], $o['prefix'], $o['first'], $o['last'], enc_value($this->nid($o['nid'])), hash_value($this->nid($o['nid'])), $o['birth'], '08' . str_pad((string)$o['nid'], 8, '0', STR_PAD_LEFT), 'แพร่', $o['school'], $o['gpa'], $o['program'],
            $o['docs'] ? 'photo_x.png' : null, $o['docs'] ? 'idcard_x.png' : null, $o['docs'] ? 'housereg_x.pdf' : null, $o['docs'] ? 'qualification_x.pdf' : null, $o['docs'] ? 'transcript_x.pdf' : null,
            $draft ? null : $o['submitted'], $draft ? null : $o['submitted'], $o['exam'], $o['seat'], $o['result'], $o['rank'], $o['submitted'], $o['submitted']]);
        $aid = (int)$p->lastInsertId();
        if (!$draft) $p->prepare('UPDATE applications SET app_no=? WHERE id=?')->execute([sprintf('MCUPR70-%05d', $aid), $aid]);
        return $aid;
    }
    /** เขียนไฟล์ตัวอย่างลง uploads ของใบสมัคร (ให้ file.php อ่านได้) */
    public function putUpload(int $appId, string $name, ?string $bytes = null): void
    {
        $d = $this->env->storage("uploads/$appId"); @mkdir($d, 0750, true); file_put_contents("$d/$name", $bytes ?? $this->png());
    }

    /** สมัครสมาชิก + ยืนยันอีเมลตามขั้นตอนจริง (อ่านลิงก์จากอีเมล) + เข้าสู่ระบบ → คืน client ที่ล็อกอินแล้ว */
    public function registerUser(string $email, string $name = 'ผู้ทดสอบ', string $pass = 'Passw0rdX', string $lang = 'th'): Http
    {
        $c = $this->client();
        if ($lang === 'en') $c->get('/register.php?lang=en');   // ตั้งคุกกี้ภาษา → อีเมลยืนยันเป็นภาษาอังกฤษ
        $r = $c->submit('/register.php', ['full_name' => $name, 'email' => $email, 'password' => $pass, 'password2' => $pass]);
        if ($r->status !== 302) throw new RuntimeException("สมัครสมาชิกไม่สำเร็จ: {$r->status} " . $r->text());
        $m = $this->mailsWith($lang === 'en' ? 'verify your e-mail address' : 'ยืนยันที่อยู่อีเมล', $email); $mail = end($m);
        $link = $mail ? $this->mailLink($mail, 'verify.php?t=') : null;
        if (!$link) throw new RuntimeException("ไม่พบลิงก์ยืนยันอีเมลของ $email");
        $c->get($link);
        $r = $c->submit('/login.php', ['email' => $email, 'password' => $pass]);
        if ($r->status !== 302 || !str_contains((string)$r->location(), 'dashboard')) throw new RuntimeException("เข้าสู่ระบบไม่สำเร็จหลังยืนยัน ($email): {$r->status}");
        return $c;
    }
    /** ฟอร์มใบสมัครของผู้สมัครต่างชาติ (ค่าที่ถูกต้องครบ) */
    public function appFormForeign(int $i, array $over = []): array
    {
        return $over + ['action' => 'submit', 'applicant_type' => 'foreign', 'prefix_f' => 'Mr.', 'f_given' => 'JOHN', 'f_family' => 'SMITH', 'gender' => 'ชาย', 'birth_date' => '2000-03-04', 'birth_country' => 'Myanmar', 'birth_place' => 'Yangon',
            'nationality_f' => 'Myanmar', 'religion' => 'Buddhism', 'blood_type' => 'AB', 'chronic_disease' => 'None', 'passport_no' => 'MM' . str_pad((string)$i, 6, '0', STR_PAD_LEFT), 'passport_expiry' => date('Y-m-d', strtotime('+3 years')), 'in_thailand' => '0',
            'phone' => '+95 91 234 5678', 'line_id' => 'john.smith', 'home_line' => '12 Main Street', 'home_city' => 'Yangon', 'home_postal' => '11181', 'home_country' => 'Myanmar',
            'father_name' => 'U Aung', 'mother_name' => 'Daw Mya', 'contact_name' => 'U Aung', 'contact_relation' => 'Father', 'contact_phone' => '+95 91 234 5679', 'contact_email' => 'father@example.com',
            'prev_edu_level' => 'Bachelor', 'school_f' => 'University of Yangon', 'prev_country' => 'Myanmar', 'grad_year' => '2024', 'grade_text' => '3.2 / 4.0', 'english_test' => 'IELTS', 'english_score' => '6.0', 'thai_level' => 'Basic', 'funding' => 'Family', 'sponsor_name' => '',
            'program_id' => '6', 'monk_name' => '', 'monk_temple' => '', 'monk_vassa' => '', 'monk_ordain_date' => '', 'monk_preceptor' => '', 'lay_first_name' => '', 'lay_last_name' => '', 'monk_temple_province' => '', 'monk_temple_addr' => '', 'naktham' => '', 'parian' => '', 'nikaya' => '', 'consent' => '1', 'chk1' => '1', 'chk2' => '1', 'chk3' => '1', 'chk4' => '1'];
    }
    /** เอกสารของผู้สมัครต่างชาติ (5 รายการที่จำเป็นเสมอ + $extra) */
    public function docsForeign(array $extra = []): array
    {
        return array_merge(['passport' => ['p.png', $this->png(), 'image/png'], 'photo' => ['ph.png', $this->png(), 'image/png'], 'qualification' => ['q.pdf', $this->pdf(), 'application/pdf'],
            'transcript' => ['t.pdf', $this->pdf(), 'application/pdf'], 'financial' => ['f.pdf', $this->pdf(), 'application/pdf']], $extra);
    }
    /** สร้างผู้สมัครต่างชาติที่ส่งใบสมัครแล้ว (ใช้ภาษาอังกฤษ) → [client, application id] */
    public function makeForeign(int $i, array $over = [], ?array $files = null): array
    {
        $c = $this->registerUser("f$i@example.com", "John Smith $i", 'Passw0rdX', 'en');
        $r = $c->submit('/apply.php', $this->appFormForeign($i, $over), $files ?? $this->docsForeign());
        if ($r->status !== 302) throw new RuntimeException("ส่งใบสมัครต่างชาติไม่สำเร็จ ($i): " . $r->flashText() . ' ' . mb_substr($r->text(), 0, 300));
        return [$c, (int)$this->val('SELECT a.id FROM applications a JOIN users u ON u.id=a.user_id WHERE u.email=?', ["f$i@example.com"])];
    }
    public function submitApp(Http $c, int $i, array $over = [], ?array $files = null): Resp
    {
        return $c->submit('/apply.php', $this->appForm($i, $over), $files ?? $this->docs());
    }
    /** สร้างผู้สมัครที่ส่งใบสมัครแล้ว → [client, application id] */
    public function makeApplicant(int $i, int $program = 1, array $over = [], ?array $files = null): array
    {
        $c = $this->registerUser("t$i@example.com", "ผู้สมัคร $i");
        $r = $this->submitApp($c, $i, ['program_id' => (string)$program] + $over, $files);
        if ($r->status !== 302) throw new RuntimeException("ส่งใบสมัครไม่สำเร็จ ($i): " . $r->flashText() . ' ' . mb_substr($r->text(), 0, 200));
        return [$c, (int)$this->val('SELECT a.id FROM applications a JOIN users u ON u.id=a.user_id WHERE u.email=?', ["t$i@example.com"])];
    }
    /** รันสคริปต์ใน bin/ ด้วย config ทดสอบ → [รหัสออก, ผลลัพธ์] เช่น cli('backup.php verify all') */
    public function cli(string $args): array
    {
        $cmd = 'ADMISSION_CONFIG=' . escapeshellarg($this->env->configPath) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($this->env->root . '/bin/' . explode(' ', $args)[0]) . ' ' . substr($args, strlen(explode(' ', $args)[0])) . ' 2>&1';
        exec($cmd, $out, $rc);
        return [$rc, implode("\n", $out)];
    }
    /** ฐานข้อมูลเสริมสำหรับทดสอบกู้คืน (ว่าง = ใช้ไม่ได้) */
    public function auxPdo(): ?PDO
    {
        try {
            $name = getenv('TEST_DB_AUX') ?: $this->env->dbConf['name'] . '_aux'; $c = $this->env->dbConf;
            $p = new PrefixedPDO("mysql:host={$c['host']};port={$c['port']};dbname=$name;charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
            $p->pfx = (string)($c['prefix'] ?? ''); return $p;
        } catch (Throwable $e) { return null; }
    }
    public function auxName(): string { return getenv('TEST_DB_AUX') ?: $this->env->dbConf['name'] . '_aux'; }

    /** ตามรีไดเรกต์ของคำตอบ (หลัง POST) แล้วคืนข้อความ flash/ข้อความในหน้านั้น — ใช้ตรวจแจ้งเตือนที่แสดงหลังบันทึก */
    public function followFlash(Http $c, Resp $r): string
    {
        $p = $r->location() ? $c->get($r->location(), ['follow' => true]) : $r;
        return $p->flashText() . ' ' . $p->text();
    }
    public function setStatus(Http $admin, int $appId, string $status, string $note = '', bool $notify = false): Resp
    {
        return $admin->submit("/admin/view.php?id=$appId", ['id' => $appId, 'status' => $status, 'note' => $note] + ($notify ? ['notify' => '1'] : []), [], '/admin/view.php');
    }
    public function approve(Http $admin, int $appId): void { $this->setStatus($admin, $appId, 'approved'); }
    /** ยืนยันการชำระเงินค่าสมัครของใบสมัครนี้ (ส่งสลิปเป็นผู้สมัคร แล้วเจ้าหน้าที่ยืนยัน) */
    public function payAndVerify(Http $user, Http $admin, int $appId, string $kind = 'application'): int
    {
        $amount = $kind === 'enrollment' ? '150' : '200';
        $user->submit('/pay.php?kind=' . $kind, ['kind' => $kind, 'amount' => $amount, 'paid_date' => date('Y-m-d'), 'paid_time' => '09:00', 'bank' => 'กสิกร'], ['slip' => ['s.png', $this->png(), 'image/png']], '/pay.php');
        $pid = (int)$this->val('SELECT id FROM payments WHERE application_id=? AND kind=? ORDER BY id DESC LIMIT 1', [$appId, $kind]);
        $admin->submit('/admin/payments.php', ['id' => $pid, 'act' => 'verify'], [], '/admin/payments.php');
        return $pid;
    }
}

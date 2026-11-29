<?php
declare(strict_types=1);

/** ผลตอบกลับ HTTP */
final class Resp
{
    public function __construct(public int $status, public array $headers, public string $body, public string $url, public int $redirects = 0) {}
    public function header(string $name): ?string { return $this->headers[strtolower($name)][0] ?? null; }
    public function location(): ?string { return $this->header('location'); }
    /** ข้อความหลัง strip tag (สำหรับ assert ข้อความที่แสดง) */
    public function text(): string { return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($this->body), ENT_QUOTES, 'UTF-8'))); }
    public function csrf(): ?string { return preg_match('/name="_csrf" value="([0-9a-f]+)"/', $this->body, $m) ? $m[1] : null; }
    /** ข้อความ flash (SweetAlert) ที่ฝังอยู่ในหน้า: คืนรายการ [type,title,msg] */
    public function flashes(): array
    {
        if (!preg_match('/var flashes=(\[.*?\]);\n/s', $this->body, $m)) return [];
        return array_map(fn($f) => [$f['type'], $f['title'], $f['msg']], json_decode($m[1], true) ?: []);
    }
    public function flashText(): string { return implode(' | ', array_map(fn($f) => $f[2], $this->flashes())); }
}

/** HTTP client (curl) พร้อม cookie jar แยกตามผู้ใช้ */
final class Http
{
    public string $jar;
    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'tcj');
    }
    public function __destruct() { @unlink($this->jar); }

    private static function flat(array $d, string $prefix = ''): array
    {
        $out = [];
        foreach ($d as $k => $v) {
            $key = $prefix === '' ? (string)$k : $prefix . '[' . $k . ']';
            if (is_array($v)) $out += self::flat($v, $key); else $out[$key] = $v;
        }
        return $out;
    }

    /** @param array{data?:array,files?:array<string,array{0:string,1:string,2:string}>,follow?:bool,headers?:string[],raw?:bool} $o */
    public function request(string $method, string $path, array $o = []): Resp
    {
        $redirects = 0;
        $url = str_starts_with($path, 'http') ? $path : $this->base . $path;
        while (true) {
            $ch = curl_init($url);
            $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
                     CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 180, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $o['headers'] ?? []];
            if ($method === 'POST') {
                $data = self::flat($o['data'] ?? []);
                foreach ($o['files'] ?? [] as $field => [$name, $bytes, $mime]) $data[$field] = new CURLStringFile($bytes, $name, $mime);
                $opts[CURLOPT_POSTFIELDS] = ($o['files'] ?? null) ? $data : http_build_query($data);
            }
            curl_setopt_array($ch, $opts);
            $raw = curl_exec($ch);
            if ($raw === false) throw new RuntimeException('curl: ' . curl_error($ch) . " ($url)");
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            curl_close($ch);
            $head = substr($raw, 0, $hs); $body = substr($raw, $hs);
            $headers = [];
            foreach (explode("\r\n", $head) as $line) if (str_contains($line, ':')) { [$k, $v] = explode(':', $line, 2); $headers[strtolower(trim($k))][] = trim($v); }
            $resp = new Resp($status, $headers, $body, $url, $redirects);
            if (!empty($o['follow']) && $status >= 300 && $status < 400 && isset($headers['location']) && $redirects < 8) {
                $loc = $headers['location'][0];
                $url = str_starts_with($loc, 'http') ? $loc : (preg_match('#^(https?://[^/]+)#', $url, $m) ? $m[1] : '') . $loc;
                $method = 'GET'; $o = ['follow' => true]; $redirects++;
                continue;
            }
            return $resp;
        }
    }
    public function get(string $path, array $o = []): Resp { return $this->request('GET', $path, $o); }
    public function post(string $path, array $data = [], array $files = [], array $o = []): Resp { return $this->request('POST', $path, $o + ['data' => $data, 'files' => $files]); }

    /** เปิดหน้าฟอร์ม ดึง CSRF แล้ว POST (ไปที่ $postTo หรือหน้าเดิม) */
    public function submit(string $formPath, array $data, array $files = [], ?string $postTo = null, array $o = []): Resp
    {
        $page = $this->get($formPath, ['follow' => true]);
        $tok = $page->csrf();
        if ($tok === null) throw new RuntimeException("ไม่พบ CSRF token ในหน้า $formPath (status {$page->status})");
        return $this->post($postTo ?? $formPath, ['_csrf' => $tok] + $data, $files, $o);
    }
    public function sessionCookie(): ?string
    {
        foreach (file($this->jar, FILE_IGNORE_NEW_LINES) ?: [] as $l) { $p = explode("\t", ltrim($l, '#HttpOnly_')); if (count($p) >= 7 && $p[5] === 'mcupr_adm') return $p[6]; }
        return null;
    }
}

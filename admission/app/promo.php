<?php
// ภาพประชาสัมพันธ์หน้าแรก (โปสเตอร์): อัปโหลด → ตรวจ → ย่อขนาด → แปลงเป็น WebP (ถ้าเซิร์ฟเวอร์ไม่รองรับ WebP ใช้ JPEG แทน)
// เก็บไฟล์ใน storage_dir('promo') และเสิร์ฟผ่าน promo.php เท่านั้น (ไม่เปิดโฟลเดอร์ storage ตรง ๆ) · ค่าตั้งเก็บในตาราง settings คีย์ promo

const PROMO_MAX_WIDTH = 1600;            // กว้างสูงสุดหลังย่อ (px) — ไม่ขยายภาพที่เล็กกว่า
const PROMO_MAX_BYTES = 12 * 1024 * 1024; // ไฟล์ต้นฉบับใหญ่สุด
const PROMO_MAX_PIXELS = 24000000;        // กัน “ระเบิดหน่วยความจำ” ตอนถอดรหัสภาพ (24 ล้านพิกเซล)

/** GD พร้อมใช้งานหรือไม่ และรองรับ WebP หรือไม่ */
function promo_support(): array
{
    $gd = extension_loaded('gd');
    return ['gd' => $gd, 'webp' => $gd && function_exists('imagewebp') && function_exists('imagecreatefromwebp')];
}

/**
 * ตรวจ + ย่อ + แปลงไฟล์ภาพที่อัปโหลด
 * @return array{data:string,mime:string,ext:string,w:int,h:int,ow:int,oh:int,obytes:int}|null  null = ไม่ผ่าน ($err บอกสาเหตุ)
 */
function promo_process(string $path, ?string &$err, int $maxPixels = PROMO_MAX_PIXELS, int $maxWidth = PROMO_MAX_WIDTH): ?array
{
    $err = null; $sup = promo_support();
    if (!$sup['gd']) { $err = 'เซิร์ฟเวอร์ยังไม่เปิดส่วนขยาย GD จึงย่อ/แปลงภาพไม่ได้ (ขอให้ผู้ดูแลโฮสต์เปิด php-gd)'; return null; }
    $obytes = (int)@filesize($path);
    if ($obytes <= 0 || $obytes > PROMO_MAX_BYTES) { $err = 'ไฟล์ต้องมีขนาดไม่เกิน ' . (PROMO_MAX_BYTES / 1048576) . ' MB'; return null; }
    $info = @getimagesize($path);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    $types = ['image/jpeg' => 'imagecreatefromjpeg', 'image/png' => 'imagecreatefrompng'] + ($sup['webp'] ? ['image/webp' => 'imagecreatefromwebp'] : []);
    if (!$info || !isset($types[$mime]) || ($info['mime'] ?? '') !== $mime) { $err = 'ชนิดไฟล์ไม่ถูกต้อง (รับเฉพาะภาพ JPG, PNG, WebP)'; return null; }
    [$ow, $oh] = $info;
    if ($ow < 1 || $oh < 1 || $ow * $oh > $maxPixels) { $err = 'ภาพมีขนาดพิกเซลใหญ่เกินไป (ไม่เกิน ' . number_format($maxPixels / 1000000, 0) . ' ล้านพิกเซล) กรุณาย่อภาพก่อนอัปโหลด'; return null; }
    @ini_set('memory_limit', '384M');
    $src = @($types[$mime])($path);
    if (!$src) { $err = 'อ่านไฟล์ภาพไม่ได้ (ไฟล์อาจเสียหาย)'; return null; }
    // หมุนตามข้อมูล EXIF ของภาพถ่ายจากมือถือ
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $ex = @exif_read_data($path); $o = (int)($ex['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot && ($r = imagerotate($src, $rot, 0))) { $src = $r; [$ow, $oh] = [imagesx($src), imagesy($src)]; }
    }
    $w = $ow; $h = $oh;
    if ($ow > $maxWidth) { $w = $maxWidth; $h = max(1, (int)round($oh * $maxWidth / $ow)); }
    $dst = imagecreatetruecolor($w, $h);
    imagealphablending($dst, false); imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, imagesx($src), imagesy($src));
    ob_start();
    if ($sup['webp']) { imagewebp($dst, null, 82); $mimeOut = 'image/webp'; $ext = 'webp'; }
    else { $flat = imagecreatetruecolor($w, $h); imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255)); imagecopy($flat, $dst, 0, 0, 0, 0, $w, $h); imagejpeg($flat, null, 85); $mimeOut = 'image/jpeg'; $ext = 'jpg'; }
    $data = (string)ob_get_clean();
    if ($data === '') { $err = 'แปลงไฟล์ภาพไม่สำเร็จ'; return null; }
    return ['data' => $data, 'mime' => $mimeOut, 'ext' => $ext, 'w' => $w, 'h' => $h, 'ow' => $ow, 'oh' => $oh, 'obytes' => $obytes];
}

/** ค่าตั้งของภาพโปรโมต ([] = ยังไม่ตั้ง) */
function promo_get(): array
{
    try { $r = row('SELECT v FROM settings WHERE k=?', ['promo']); $d = $r ? json_decode((string)$r['v'], true) : null; } catch (Throwable $e) { return []; }
    return is_array($d) && !empty($d['file']) ? $d : [];
}
function promo_path(array $p): string { return storage_dir('promo') . '/' . basename((string)($p['file'] ?? '')); }
function promo_save(array $p): void
{
    q('REPLACE INTO settings (k, v, admin_id, updated_at) VALUES (?,?,?,NOW())', ['promo', json_encode($p, JSON_UNESCAPED_UNICODE), current_admin()['id'] ?? null]);
}
/** บันทึกไฟล์ที่ประมวลผลแล้ว คืนชื่อไฟล์ (null = เขียนไม่ได้) */
function promo_store(array $img): ?string
{
    $dir = storage_dir('promo');
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) return null;
    $name = 'promo_' . bin2hex(random_bytes(8)) . '.' . $img['ext'];
    return @file_put_contents("$dir/$name", $img['data'], LOCK_EX) === false ? null : $name;
}
/** ตรวจลิงก์ที่ผู้ดูแลกรอก: คืนค่าที่ปลอดภัย ('' = ไม่มีลิงก์, null = ไม่ถูกต้อง) */
function promo_clean_link(string $u): ?string
{
    $u = trim($u);
    if ($u === '') return '';
    if (preg_match('~^https?://[^\s<>"\']+$~i', $u) && filter_var($u, FILTER_VALIDATE_URL)) return $u;
    if (preg_match('~^/[A-Za-z0-9_\-./?=&#%]*$~', $u) && !str_starts_with($u, '//')) return $u;
    return null;
}
/** แท็ก <img> ของโปสเตอร์สำหรับหน้าแรก ('' = ไม่แสดง) */
function promo_img_html(): string
{
    $p = promo_get();
    if (!$p || empty($p['enabled']) || !is_file(promo_path($p))) return '';
    $alt = is_en() ? ((string)($p['alt_en'] ?? '') ?: 'Admission announcement poster') : (string)($p['alt'] ?? '');
    $img = '<img src="' . e(href('promo.php')) . '?v=' . (int)($p['v'] ?? 0) . '" width="' . (int)$p['w'] . '" height="' . (int)$p['h'] . '" alt="' . e($alt) . '" class="w-full h-auto rounded-xl" decoding="async">';
    $link = (string)($p['link'] ?? '');
    return $link !== '' ? '<a href="' . e($link) . '" class="block rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-maroon"' . (preg_match('~^https?://~i', $link) ? ' rel="noopener"' : '') . '>' . $img . '</a>' : $img;
}

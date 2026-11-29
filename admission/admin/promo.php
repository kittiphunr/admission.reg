<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

$sup = promo_support(); $p = promo_get();
if (is_post()) {
    csrf_check();
    $act = post('act', 'save');
    if ($act === 'delete') {
        if ($p) { @unlink(promo_path($p)); q('DELETE FROM settings WHERE k=?', ['promo']); audit('promo_delete'); flash('success', 'ลบภาพโปรโมตแล้ว'); }
        redirect('admin/promo.php');
    }
    $alt = mb_substr(post('alt'), 0, 300); $altEn = mb_substr(post('alt_en'), 0, 300);
    $link = promo_clean_link(post('link')); $enabled = post('enabled') === '1';
    $fi = $_FILES['image'] ?? null; $hasFile = $fi && ($fi['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $errs = [];
    if ($link === null) $errs[] = 'ลิงก์ต้องขึ้นต้นด้วย http:// หรือ https:// (หรือเป็นพาธในเว็บนี้ เช่น /admission/register.php)';
    if (!$hasFile && !$p) $errs[] = 'กรุณาเลือกไฟล์ภาพ';
    if (($enabled || $hasFile) && $alt === '') $errs[] = 'กรุณากรอกคำอธิบายภาพ (alt) เพื่อผู้ใช้โปรแกรมอ่านหน้าจอ — ควรสรุปข้อความสำคัญในโปสเตอร์';
    $img = null;
    if (!$errs && $hasFile) {
        if (($fi['error'] ?? 0) !== UPLOAD_ERR_OK) $errs[] = 'อัปโหลดไม่สำเร็จ (ไฟล์อาจใหญ่เกินที่เซิร์ฟเวอร์กำหนด)';
        else { $img = promo_process($fi['tmp_name'], $perr); if (!$img) $errs[] = $perr; }
    }
    if ($errs) flash('error', implode("\n", $errs));
    else {
        $new = ['alt' => $alt, 'alt_en' => $altEn, 'link' => (string)$link, 'enabled' => $enabled] + $p;
        if ($img) {
            $name = promo_store($img);
            if (!$name) { flash('error', 'บันทึกไฟล์ไม่ได้ — โฟลเดอร์เก็บไฟล์ (storage/promo) ต้องให้ PHP เขียนได้'); redirect('admin/promo.php'); }
            if ($p) @unlink(promo_path($p));
            $new = ['file' => $name, 'mime' => $img['mime'], 'w' => $img['w'], 'h' => $img['h'], 'ow' => $img['ow'], 'oh' => $img['oh'], 'obytes' => $img['obytes'], 'bytes' => strlen($img['data']), 'v' => time()] + $new;
        }
        $new['alt'] = $alt; $new['alt_en'] = $altEn; $new['link'] = (string)$link; $new['enabled'] = $enabled;
        promo_save($new); audit('promo_save', ($img ? 'upload ' . $img['mime'] . " {$img['w']}x{$img['h']}" : 'settings') . ($enabled ? ' on' : ' off'));
        flash('success', $img ? 'บันทึกภาพแล้ว (ย่อเหลือ ' . $img['w'] . '×' . $img['h'] . ' px · ' . strtoupper($img['ext']) . ' ' . number_format(strlen($img['data']) / 1024) . ' KB จากไฟล์เดิม ' . number_format($img['obytes'] / 1024) . ' KB)' : 'บันทึกการตั้งค่าแล้ว');
    }
    redirect('admin/promo.php');
}

$pageTitle = 'ภาพโปรโมตหน้าแรก';
require dirname(__DIR__) . '/partials/header.php';
$has = $p && is_file(promo_path($p));
?>
<div class="max-w-4xl mx-auto px-4 py-8 space-y-5">
  <h2 class="text-2xl font-bold text-maroon">ภาพโปรโมตหน้าแรก</h2>
  <p class="text-muted">อัปโหลดโปสเตอร์ประชาสัมพันธ์ ระบบจะ <b>ย่อให้กว้างไม่เกิน <?= PROMO_MAX_WIDTH ?> px และแปลงเป็น <?= $sup['webp'] ? 'WebP' : 'JPEG (เซิร์ฟเวอร์นี้ไม่รองรับ WebP)' ?></b> ให้อัตโนมัติ เพื่อให้หน้าเว็บโหลดเร็ว · รับไฟล์ JPG, PNG, WebP ไม่เกิน <?= PROMO_MAX_BYTES / 1048576 ?> MB · ภาพจะแสดงเหนือขั้นตอนการสมัครในหน้าแรก</p>
  <?php if (!$sup['gd']): ?><div class="rounded-xl border-l-8 border-red-600 bg-red-50 p-4">เซิร์ฟเวอร์ยังไม่เปิดส่วนขยาย <b>GD</b> จึงอัปโหลดภาพไม่ได้ — ขอให้ผู้ดูแลโฮสต์เปิด php-gd</div><?php endif; ?>

  <?php if ($has): ?>
    <div class="<?= CARD_CLS ?> space-y-2">
      <h3 class="font-bold text-maroon">ภาพปัจจุบัน <span class="text-sm font-normal text-muted"><?= empty($p['enabled']) ? '· ซ่อนอยู่' : '· แสดงในหน้าแรก' ?></span></h3>
      <img src="<?= e(href('promo.php')) ?>?v=<?= (int)$p['v'] ?>" width="<?= (int)$p['w'] ?>" height="<?= (int)$p['h'] ?>" alt="<?= e($p['alt']) ?>" class="w-full h-auto rounded-xl border border-line">
      <p class="text-sm text-muted">เก็บแล้ว <?= (int)$p['w'] ?>×<?= (int)$p['h'] ?> px · <?= number_format(($p['bytes'] ?? 0) / 1024) ?> KB (ไฟล์เดิม <?= (int)($p['ow'] ?? 0) ?>×<?= (int)($p['oh'] ?? 0) ?> px · <?= number_format(($p['obytes'] ?? 0) / 1024) ?> KB)</p>
    </div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?><input type="hidden" name="act" value="save">
    <div><label class="block text-sm font-semibold mb-1" for="pm-image"><?= $has ? 'เปลี่ยนภาพ (ไม่เลือก = ใช้ภาพเดิม)' : 'ไฟล์ภาพ' ?></label>
      <input id="pm-image" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="<?= INPUT_CLS ?>"></div>
    <div><label class="block text-sm font-semibold mb-1" for="pm-alt">คำอธิบายภาพ (alt) ภาษาไทย <span class="text-red-600">*</span></label>
      <textarea id="pm-alt" name="alt" rows="3" maxlength="300" class="<?= INPUT_CLS ?>" placeholder="เช่น โปสเตอร์รับสมัครนิสิต ปีการศึกษา ๒๕๗๐ รอบที่ ๑ ๑ ก.ย.–๒๒ พ.ย. ๒๕๖๙ สอบถาม ๐๕๔-๖๔๖-๕๘๕"><?= e($p['alt'] ?? '') ?></textarea>
      <p class="text-xs text-muted mt-1">ผู้ใช้โปรแกรมอ่านหน้าจอจะได้ยินข้อความนี้แทนภาพ — ควรสรุปข้อมูลสำคัญที่อยู่ในโปสเตอร์</p></div>
    <div><label class="block text-sm font-semibold mb-1" for="pm-alt-en">Alt text (English) — ไม่บังคับ</label>
      <textarea id="pm-alt-en" name="alt_en" rows="2" maxlength="300" class="<?= INPUT_CLS ?>" placeholder="e.g. Admission poster 2027 — Round 1: 1 Sep – 22 Nov 2026"><?= e($p['alt_en'] ?? '') ?></textarea></div>
    <div><label class="block text-sm font-semibold mb-1" for="pm-link">ลิงก์เมื่อกดที่ภาพ — ไม่บังคับ</label>
      <input id="pm-link" name="link" maxlength="300" inputmode="url" autocomplete="off" class="<?= INPUT_CLS ?>" value="<?= e($p['link'] ?? '') ?>" placeholder="https://… หรือ /admission/register.php"></div>
    <label class="flex gap-2 items-center"><input type="checkbox" name="enabled" value="1" <?= !$p || !empty($p['enabled']) ? 'checked' : '' ?> class="h-5 w-5 accent-[#B0006A]"> แสดงภาพในหน้าแรก</label>
    <div class="flex flex-wrap gap-3 items-center"><button class="<?= BTN_CLS ?> inline-flex items-center min-h-[44px]" <?= $sup['gd'] ? '' : 'disabled' ?>>บันทึก</button>
      <?php if ($has): ?><button form="promoDelete" class="text-sm font-semibold text-red-700 hover:underline px-3 min-h-[44px]" data-confirm="ลบภาพโปรโมตออกจากระบบ?">ลบภาพ</button><?php endif; ?></div>
  </form>
  <form method="post" id="promoDelete" data-lock><?= csrf_field() ?><input type="hidden" name="act" value="delete"></form>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

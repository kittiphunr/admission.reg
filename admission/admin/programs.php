<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    $f = ['name' => post('name'), 'level' => post('level') ?: 'ปริญญาตรี', 'faculty' => post('faculty'), 'name_en' => mb_substr(post('name_en'), 0, 190), 'faculty_en' => mb_substr(post('faculty_en'), 0, 190), 'seats' => post('seats'), 'report_open' => post('report_open'), 'report_close' => post('report_close'), 'report_note' => post('report_note')];
    $err = null;
    if ($f['name'] === '') $err = 'กรุณากรอกชื่อสาขา';
    elseif ($f['seats'] !== '' && !ctype_digit($f['seats'])) $err = 'จำนวนรับต้องเป็นตัวเลข';
    foreach (['report_open', 'report_close'] as $k) if ($f[$k] !== '' && !strtotime($f[$k])) $err = 'วันที่ไม่ถูกต้อง';
    if (!$err && $f['report_open'] !== '' && $f['report_close'] !== '' && $f['report_close'] < $f['report_open']) $err = 'วันปิดรายงานตัวต้องไม่ก่อนวันเปิด';
    if ($err) flash('error', $err);
    else {
        $par = [$f['name'], mb_substr($f['level'], 0, 60), $f['faculty'], $f['name_en'], $f['faculty_en'], $f['seats'] !== '' ? (int)$f['seats'] : null, $f['report_open'] ?: null, $f['report_close'] ?: null, $f['report_note'] ?: null, !empty($_POST['active']) ? 1 : 0];
        if ($id) { q('UPDATE programs SET name=?, level=?, faculty=?, name_en=?, faculty_en=?, seats=?, report_open=?, report_close=?, report_note=?, active=? WHERE id=?', array_merge($par, [$id])); flash('success', 'บันทึกสาขาแล้ว'); }
        else { q('INSERT INTO programs (name, level, faculty, name_en, faculty_en, seats, report_open, report_close, report_note, active, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)', array_merge($par, [(int)row('SELECT COALESCE(MAX(sort_order),0)+1 n FROM programs')['n']])); flash('success', 'เพิ่มสาขาแล้ว'); }
        audit('program_save', ($id ?: 'new') . ' ' . $f['name']);
    }
    redirect('admin/programs.php');
}
$programs = rows('SELECT p.*, (SELECT COUNT(*) FROM applications a WHERE a.program_id=p.id AND a.status<>"draft") AS napps FROM programs p ORDER BY sort_order, id');
$programs[] = ['id' => 0, 'name' => '', 'level' => 'ปริญญาตรี', 'faculty' => '', 'name_en' => '', 'faculty_en' => '', 'seats' => '', 'report_open' => '', 'report_close' => '', 'report_note' => '', 'active' => 1, 'napps' => 0];
$pageTitle = 'สาขาวิชาและกำหนดรายงานตัว';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-5xl mx-auto px-4 py-8 space-y-5">
  <h2 class="text-2xl font-bold text-maroon">สาขาวิชา และกำหนดการรายงานตัว</h2>
  <p class="text-muted">กำหนดจำนวนรับ ช่วงวันรายงานตัว และประกาศถึงผู้ผ่านการคัดเลือกของแต่ละสาขา (สาขาที่ปิดใช้งานจะไม่แสดงให้ผู้สมัครใหม่เลือก)</p>
  <?php foreach ($programs as $p): ?>
    <form method="post" class="<?= CARD_CLS ?> space-y-3" data-lock>
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
      <h3 class="font-bold text-maroon"><?= $p['id'] ? e($p['name']) . ' <span class="text-sm font-normal text-muted">· ผู้สมัคร ' . (int)$p['napps'] . ' คน</span>' : '＋ เพิ่มสาขาใหม่' ?></h3>
      <div class="grid sm:grid-cols-4 gap-3">
        <div class="sm:col-span-2"><label class="text-sm font-semibold">ชื่อสาขา *</label><input class="<?= INPUT_CLS ?>" aria-label="ชื่อสาขา" name="name" value="<?= e($p['name']) ?>"></div>
        <div><label class="text-sm font-semibold">ระดับ</label><input class="<?= INPUT_CLS ?>" aria-label="ระดับ" name="level" value="<?= e($p['level']) ?>"></div>
        <div><label class="text-sm font-semibold">จำนวนรับ</label><input class="<?= INPUT_CLS ?>" aria-label="จำนวนรับ" name="seats" inputmode="numeric" value="<?= e($p['seats']) ?>"></div>
        <div class="sm:col-span-2"><label class="text-sm font-semibold">คณะ</label><input class="<?= INPUT_CLS ?>" aria-label="คณะ" name="faculty" value="<?= e($p['faculty']) ?>"></div>
        <div class="sm:col-span-2"><label class="text-sm font-semibold">ชื่อสาขา (English)</label><input class="<?= INPUT_CLS ?>" name="name_en" value="<?= e($p['name_en'] ?? '') ?>" placeholder="เช่น Buddhism — แสดงในเว็บภาษาอังกฤษ"></div>
        <div class="sm:col-span-2"><label class="text-sm font-semibold">คณะ (English)</label><input class="<?= INPUT_CLS ?>" name="faculty_en" value="<?= e($p['faculty_en'] ?? '') ?>" placeholder="เช่น Faculty of Buddhism"></div>
        <div><label class="text-sm font-semibold">เปิดรายงานตัว</label><input class="<?= INPUT_CLS ?>" type="date" aria-label="เริ่มรายงานตัว" name="report_open" value="<?= e($p['report_open']) ?>"></div>
        <div><label class="text-sm font-semibold">ปิดรายงานตัว</label><input class="<?= INPUT_CLS ?>" type="date" aria-label="สิ้นสุดรายงานตัว" name="report_close" value="<?= e($p['report_close']) ?>"></div>
        <div class="sm:col-span-4"><label class="text-sm font-semibold">ประกาศถึงผู้รายงานตัว (แสดงในหน้ารายงานตัวและอีเมลเตือน)</label>
          <textarea class="<?= INPUT_CLS ?>" rows="2" name="report_note" placeholder="เช่น นำเอกสารตัวจริงมาแสดงที่งานทะเบียนในวันปฐมนิเทศ"><?= e($p['report_note']) ?></textarea></div>
      </div>
      <div class="flex items-center gap-4"><label class="flex gap-2 items-center"><input type="checkbox" name="active" value="1" <?= $p['active'] ? 'checked' : '' ?> class="h-5 w-5 accent-[#B0006A]"> เปิดรับสมัคร</label>
        <button class="<?= BTN_CLS ?> !py-2 ml-auto"><?= $p['id'] ? 'บันทึก' : 'เพิ่มสาขา' ?></button></div>
    </form>
  <?php endforeach; ?>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

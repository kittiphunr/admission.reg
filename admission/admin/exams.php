<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

$programs = rows('SELECT id, name FROM programs ORDER BY sort_order, id');
$err = [];

if (is_post()) {
    csrf_check();
    $act = post('act');
    if ($act === 'delete') {
        $id = (int)post('id');
        q('UPDATE applications SET exam_session_id=NULL, exam_seat=NULL, exam_notified_at=NULL WHERE exam_session_id=?', [$id]);
        q('DELETE FROM exam_sessions WHERE id=?', [$id]);
        audit('exam_delete', "session $id");
        flash('success', 'ลบรอบสอบแล้ว (ผู้สมัครที่ถูกจัดไว้จะกลับเป็นยังไม่ได้จัดรอบ)');
        redirect('admin/exams.php');
    }
    if ($act === 'save') {
        $id = (int)post('id');
        $f = ['title' => post('title'), 'kind' => post('kind'), 'exam_date' => post('exam_date'), 'start_time' => post('start_time'), 'end_time' => post('end_time'),
              'venue' => post('venue'), 'room' => post('room'), 'program_id' => post('program_id'), 'capacity' => post('capacity'), 'note' => post('note')];
        if ($f['title'] === '') $err['title'] = 'กรุณากรอกชื่อรอบสอบ';
        if (!isset(EXAM_KINDS[$f['kind']])) $err['kind'] = 'เลือกประเภท';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['exam_date']) || !strtotime($f['exam_date'])) $err['exam_date'] = 'วันที่ไม่ถูกต้อง';
        if (!preg_match('/^\d{2}:\d{2}$/', $f['start_time'])) $err['start_time'] = 'เวลาเริ่มไม่ถูกต้อง';
        if ($f['end_time'] !== '' && (!preg_match('/^\d{2}:\d{2}$/', $f['end_time']) || $f['end_time'] <= $f['start_time'])) $err['end_time'] = 'เวลาสิ้นสุดต้องหลังเวลาเริ่ม';
        if ($f['venue'] === '') $err['venue'] = 'กรุณากรอกสถานที่';
        if ($f['capacity'] !== '' && (!ctype_digit($f['capacity']) || (int)$f['capacity'] < 1)) $err['capacity'] = 'จำนวนที่นั่งต้องเป็นจำนวนเต็มบวก';
        if ($f['program_id'] !== '' && !in_array((int)$f['program_id'], array_column($programs, 'id'), true)) $err['program_id'] = 'สาขาไม่ถูกต้อง';
        if (!$err) {
            $par = [$f['title'], $f['kind'], $f['exam_date'], $f['start_time'], $f['end_time'] ?: null, $f['venue'], $f['room'], $f['program_id'] !== '' ? (int)$f['program_id'] : null,
                    $f['capacity'] !== '' ? (int)$f['capacity'] : null, $f['note'] ?: null];
            if ($id) {
                q('UPDATE exam_sessions SET title=?, kind=?, exam_date=?, start_time=?, end_time=?, venue=?, room=?, program_id=?, capacity=?, note=? WHERE id=?', array_merge($par, [$id]));
                flash('success', 'บันทึกรอบสอบแล้ว หากแก้วัน/เวลา/สถานที่ ให้ไปที่ “จัดผู้เข้าสอบ” แล้วกด “แจ้งผู้สมัครอีกครั้งทั้งหมด”', 'บันทึกแล้ว');
            } else {
                q('INSERT INTO exam_sessions (title, kind, exam_date, start_time, end_time, venue, room, program_id, capacity, note, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)', array_merge($par, [now()]));
                $id = (int)db()->lastInsertId();
                flash('success', 'สร้างรอบสอบแล้ว ต่อไปให้จัดผู้สมัครเข้ารอบ', 'สร้างรอบสอบแล้ว');
            }
            audit('exam_save', "session $id");
            redirect('admin/exams.php');
        }
        $_GET['edit'] = $id ?: 'new';
        $form = $f + ['id' => $id];
        flash('error', 'กรุณาตรวจสอบข้อมูลที่ขึ้นข้อความสีแดง', 'ข้อมูลยังไม่ถูกต้อง');
    }
}

$edit = $_GET['edit'] ?? null;
if (!isset($form) && $edit) {
    $form = $edit === 'new' ? ['id' => 0, 'title' => '', 'kind' => 'both', 'exam_date' => '', 'start_time' => '09:00', 'end_time' => '', 'venue' => '', 'room' => '', 'program_id' => '', 'capacity' => '', 'note' => '']
        : (row('SELECT * FROM exam_sessions WHERE id=?', [(int)$edit]) ?: null);
    if ($form && $edit !== 'new') { $form['start_time'] = hm($form['start_time']); $form['end_time'] = hm($form['end_time']); $form['program_id'] = (string)$form['program_id']; $form['capacity'] = (string)$form['capacity']; }
}
$sessions = rows('SELECT s.*, p.name AS pname, (SELECT COUNT(*) FROM applications a WHERE a.exam_session_id=s.id) AS assigned
                  FROM exam_sessions s LEFT JOIN programs p ON p.id=s.program_id ORDER BY s.exam_date, s.start_time');

$pageTitle = 'กำหนดการสอบ';
require dirname(__DIR__) . '/partials/header.php';
$fe = fn($k) => field_err($err, $k);
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
  <div class="flex flex-wrap items-center gap-3">
    <h2 class="text-2xl font-bold text-maroon">กำหนดการสอบ / สัมภาษณ์</h2>
    <a class="<?= BTN_CLS ?> ml-auto !py-2.5" href="<?= e(href('admin/exams.php?edit=new')) ?>">＋ เพิ่มรอบสอบ</a>
  </div>

  <?php if (!empty($form)): ?>
  <form method="post" class="<?= CARD_CLS ?> space-y-4" data-lock>
    <?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
    <h3 class="font-bold text-maroon"><?= $form['id'] ? 'แก้ไขรอบสอบ' : 'เพิ่มรอบสอบใหม่' ?></h3>
    <div class="grid sm:grid-cols-3 gap-4">
      <div class="sm:col-span-2"><label class="font-semibold">ชื่อรอบสอบ *</label><input class="<?= INPUT_CLS ?>" name="title" value="<?= e($form['title']) ?>" placeholder="เช่น สอบข้อเขียนรอบที่ 1"><?= $fe('title') ?></div>
      <div><label class="font-semibold">ประเภท *</label><select class="<?= INPUT_CLS ?>" name="kind"><?php foreach (EXAM_KINDS as $k => $l): ?><option value="<?= $k ?>" <?= $form['kind'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select><?= $fe('kind') ?></div>
      <div><label class="font-semibold">วันที่ *</label><input class="<?= INPUT_CLS ?>" type="date" name="exam_date" value="<?= e($form['exam_date']) ?>"><?= $fe('exam_date') ?></div>
      <div><label class="font-semibold">เวลาเริ่ม *</label><input class="<?= INPUT_CLS ?>" type="time" name="start_time" value="<?= e($form['start_time']) ?>"><?= $fe('start_time') ?></div>
      <div><label class="font-semibold">เวลาสิ้นสุด</label><input class="<?= INPUT_CLS ?>" type="time" name="end_time" value="<?= e($form['end_time']) ?>"><?= $fe('end_time') ?></div>
      <div class="sm:col-span-2"><label class="font-semibold">สถานที่ *</label><input class="<?= INPUT_CLS ?>" name="venue" value="<?= e($form['venue']) ?>" placeholder="เช่น อาคารเรียนรวม มจร.วิทยาเขตแพร่"><?= $fe('venue') ?></div>
      <div><label class="font-semibold">ห้อง</label><input class="<?= INPUT_CLS ?>" name="room" value="<?= e($form['room']) ?>" placeholder="เช่น ห้อง 301"></div>
      <div><label class="font-semibold">สาขาที่ใช้รอบนี้</label><select class="<?= INPUT_CLS ?>" name="program_id"><option value="">ทุกสาขา</option><?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>" <?= (string)$form['program_id'] === (string)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select><?= $fe('program_id') ?></div>
      <div><label class="font-semibold">จำนวนที่นั่ง (ว่าง = ไม่จำกัด)</label><input class="<?= INPUT_CLS ?>" inputmode="numeric" name="capacity" value="<?= e($form['capacity']) ?>"><?= $fe('capacity') ?></div>
      <div class="sm:col-span-3"><label class="font-semibold">หมายเหตุถึงผู้สมัคร</label><textarea class="<?= INPUT_CLS ?>" rows="2" name="note" placeholder="เช่น ให้นำปากกาดำมาเอง"><?= e($form['note']) ?></textarea></div>
    </div>
    <div class="flex gap-3"><button class="<?= BTN_CLS ?>">บันทึก</button><a class="<?= BTN2_CLS ?>" href="<?= e(href('admin/exams.php')) ?>">ยกเลิก</a></div>
  </form>
  <?php endif; ?>

  <div class="overflow-x-auto bg-white border border-line rounded-2xl">
    <table class="w-full min-w-[820px] text-left">
      <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-3">วัน-เวลา</th><th class="p-3">รอบสอบ</th><th class="p-3">สถานที่</th><th class="p-3">สาขา</th><th class="p-3">จัดแล้ว/ที่นั่ง</th><th class="p-3"></th></tr></thead>
      <tbody>
      <?php foreach ($sessions as $s): ?>
        <tr class="border-t border-line align-top">
          <td class="p-3 whitespace-nowrap"><b><?= e(thai_date($s['exam_date'])) ?></b><div class="text-sm text-muted"><?= e(exam_time_range($s)) ?></div></td>
          <td class="p-3"><b><?= e($s['title']) ?></b><div class="text-sm text-muted"><?= e(EXAM_KINDS[$s['kind']]) ?></div></td>
          <td class="p-3 text-sm"><?= e($s['venue'] . ($s['room'] !== '' ? ' · ' . $s['room'] : '')) ?></td>
          <td class="p-3 text-sm"><?= e($s['pname'] ?? 'ทุกสาขา') ?></td>
          <td class="p-3 whitespace-nowrap"><b><?= (int)$s['assigned'] ?></b> / <?= $s['capacity'] ? (int)$s['capacity'] : '∞' ?></td>
          <td class="p-3 whitespace-nowrap space-x-1">
            <a class="<?= BTN_CLS ?> !py-1.5 !px-3 text-sm" href="<?= e(href('admin/exam_assign.php?id=' . $s['id'])) ?>">จัดผู้เข้าสอบ</a>
            <a class="<?= BTN2_CLS ?> !py-1.5 !px-3 text-sm" href="<?= e(href('admin/exams.php?edit=' . $s['id'])) ?>">แก้ไข</a>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>">
              <button class="rounded-lg border border-red-300 text-red-700 px-3 py-1.5 text-sm font-bold hover:bg-red-50" data-confirm="ลบรอบสอบนี้?" data-confirm-text="ผู้สมัครที่ถูกจัดไว้ <?= (int)$s['assigned'] ?> คนจะกลับเป็นยังไม่ได้จัดรอบ" data-confirm-icon="warning" data-confirm-yes="ลบรอบสอบ">ลบ</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$sessions): ?><tr><td colspan="6" class="p-8 text-center text-muted">ยังไม่มีรอบสอบ กด “เพิ่มรอบสอบ” เพื่อเริ่มต้น</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

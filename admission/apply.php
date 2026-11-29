<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$app = row('SELECT * FROM applications WHERE user_id=?', [$user['id']]);
if (!$app) {
    q('INSERT INTO applications (user_id, created_at, updated_at) VALUES (?,?,?)', [$user['id'], now(), now()]);
    $app = row('SELECT * FROM applications WHERE user_id=?', [$user['id']]);
}
if (!in_array($app['status'], ['draft', 'revision'], true)) {
    flash('info', 'ใบสมัครของท่านถูกส่งแล้ว ไม่สามารถแก้ไขได้ หากต้องการแก้ไขโปรดติดต่อเจ้าหน้าที่');
    redirect('dashboard.php');
}

$programs = rows('SELECT * FROM programs WHERE active=1 ORDER BY sort_order, id');
$docs = [];
foreach (application_docs() as $d) if ($d['col']) $docs[$d['key']] = $d;   // เอกสาร 8 รายการตามประกาศ (รายการที่ 1 ระบบสร้างให้)
$maxBytes = (int)cfg('upload.max_mb', 5) * 1024 * 1024;
$prefixes = ['นาย', 'นางสาว', 'นาง', 'พระ', 'สามเณร', 'อื่น ๆ'];

$errors = [];
$nameChanged = (bool)$app['name_changed'];
$f = [
    'prefix' => $app['prefix'], 'first_name' => $app['first_name'], 'last_name' => $app['last_name'],
    'national_id' => dec_value($app['national_id_enc']), 'birth_date' => (string)$app['birth_date'],
    'phone' => $app['phone'], 'address' => (string)$app['address'], 'school' => $app['school'],
    'gpa' => $app['gpa'] !== null ? (string)$app['gpa'] : '', 'program_id' => (string)$app['program_id'],
];

if (is_post()) {
    csrf_check();
    $submit = post('action') === 'submit';
    foreach ($f as $k => $_) $f[$k] = post($k);
    $f['national_id'] = preg_replace('/\D/', '', $f['national_id']);
    $f['phone'] = preg_replace('/[^\d+\-\s]/', '', $f['phone']);
    $nameChanged = !empty($_POST['name_changed']);

    // ---- ตรวจรูปแบบ (ทั้งบันทึกร่างและส่ง) ----
    if ($f['prefix'] !== '' && !in_array($f['prefix'], $prefixes, true)) $errors['prefix'] = 'ตัวเลือกไม่ถูกต้อง';
    if ($f['national_id'] !== '' && !valid_thai_nid($f['national_id'])) $errors['national_id'] = 'เลขบัตรประชาชนไม่ถูกต้อง (ต้องมี 13 หลัก)';
    if ($f['birth_date'] !== '' && (!($t = strtotime($f['birth_date'])) || $t > time() || $t < strtotime('1930-01-01'))) $errors['birth_date'] = 'วันเกิดไม่ถูกต้อง';
    if ($f['gpa'] !== '' && (!is_numeric($f['gpa']) || (float)$f['gpa'] < 0 || (float)$f['gpa'] > 4)) $errors['gpa'] = 'เกรดเฉลี่ยต้องอยู่ระหว่าง 0.00 – 4.00';
    if ($f['program_id'] !== '' && !in_array((int)$f['program_id'], array_column($programs, 'id'), true)) $errors['program_id'] = 'กรุณาเลือกสาขา';
    if ($f['phone'] !== '' && strlen(preg_replace('/\D/', '', $f['phone'])) < 9) $errors['phone'] = 'เบอร์โทรศัพท์ไม่ถูกต้อง';

    // ---- ตรวจไฟล์ที่อัปโหลดใหม่ ----
    $newFiles = [];
    foreach ($docs as $key => $d) {
        $fi = $_FILES[$key] ?? null;
        if (!$fi || $fi['error'] === UPLOAD_ERR_NO_FILE) continue;
        if ($fi['error'] !== UPLOAD_ERR_OK) { $errors[$key] = 'อัปโหลดไม่สำเร็จ (ไฟล์อาจใหญ่เกินไป)'; continue; }
        if ($fi['size'] > $maxBytes) { $errors[$key] = 'ไฟล์ต้องมีขนาดไม่เกิน ' . cfg('upload.max_mb', 5) . ' MB'; continue; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fi['tmp_name']);
        if (!isset($d['mimes'][$mime])) { $errors[$key] = 'ชนิดไฟล์ไม่ถูกต้อง (รับเฉพาะ ' . $d['hint'] . ')'; continue; }
        $newFiles[$key] = [$fi['tmp_name'], $d['mimes'][$mime]];
    }

    // ---- เงื่อนไขเพิ่มเติมตอนกด "ส่งใบสมัคร" ----
    if ($submit) {
        if (!cycle_open()) $errors['_'] = 'ขณะนี้ไม่อยู่ในช่วงรับสมัคร (' . thai_date(cfg('cycle.open')) . ' – ' . thai_date(cfg('cycle.close')) . ')';
        foreach (['prefix' => 'คำนำหน้า', 'first_name' => 'ชื่อ', 'last_name' => 'นามสกุล', 'national_id' => 'เลขบัตรประชาชน', 'birth_date' => 'วันเกิด',
                  'phone' => 'เบอร์โทรศัพท์', 'address' => 'ที่อยู่', 'school' => 'สถานศึกษาเดิม', 'gpa' => 'เกรดเฉลี่ย', 'program_id' => 'สาขาวิชา'] as $k => $label) {
            if ($f[$k] === '' && !isset($errors[$k])) $errors[$k] = "กรุณากรอก{$label}";
        }
        foreach ($docs as $key => $d) {
            if (!doc_required($d, $f['prefix'], $nameChanged)) continue;
            if (empty($app[$d['col']]) && !isset($newFiles[$key]) && !isset($errors[$key])) $errors[$key] = 'กรุณาแนบ' . $d['label'];
        }
        foreach (['chk1', 'chk2', 'chk3', 'chk4'] as $c) if (empty($_POST[$c])) { $errors['checklist'] = 'กรุณาตรวจสอบและติ๊กรายการ “ตรวจสอบก่อนยื่นสมัคร” ให้ครบทั้ง 4 ข้อ'; break; }
        if (empty($_POST['consent'])) $errors['consent'] = 'กรุณายอมรับนโยบายข้อมูลส่วนบุคคล';
        // กันเลขบัตรซ้ำกับผู้สมัครคนอื่น
        if ($f['national_id'] !== '' && !isset($errors['national_id'])) {
            $dup = row('SELECT id FROM applications WHERE national_id_hash=? AND id<>? AND status<>"draft"', [hash_value($f['national_id']), $app['id']]);
            if ($dup) $errors['national_id'] = 'เลขบัตรประชาชนนี้ถูกใช้สมัครแล้ว หากเป็นความผิดพลาดโปรดติดต่อเจ้าหน้าที่';
        }
    }

    if (!$errors) {
        // บันทึกไฟล์
        $dir = storage_dir('uploads') . '/' . $app['id'];
        if ($newFiles && !is_dir($dir)) mkdir($dir, 0750, true);
        $set = [];
        $par = [];
        foreach ($newFiles as $key => [$tmp, $ext]) {
            $name = $key . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($tmp, "$dir/$name")) { $errors[$key] = 'บันทึกไฟล์ไม่สำเร็จ'; continue; }
            if (!empty($app[$docs[$key]['col']])) @unlink("$dir/" . basename($app[$docs[$key]['col']]));
            $set[] = $docs[$key]['col'] . '=?';
            $par[] = $name;
        }
    }

    if (!$errors) {
        $set = array_merge($set, ['prefix=?', 'first_name=?', 'last_name=?', 'national_id_enc=?', 'national_id_hash=?', 'birth_date=?', 'phone=?', 'address=?', 'school=?', 'gpa=?', 'program_id=?', 'name_changed=?', 'updated_at=?']);
        $par = array_merge($par, [
            $f['prefix'], $f['first_name'], $f['last_name'],
            $f['national_id'] !== '' ? enc_value($f['national_id']) : null,
            $f['national_id'] !== '' ? hash_value($f['national_id']) : null,
            $f['birth_date'] ?: null, $f['phone'], $f['address'], $f['school'],
            $f['gpa'] !== '' ? number_format((float)$f['gpa'], 2, '.', '') : null,
            $f['program_id'] !== '' ? (int)$f['program_id'] : null, $nameChanged ? 1 : 0, now(),
        ]);
        if ($submit) {
            $set = array_merge($set, ['status=?', 'submitted_at=?', 'consent_at=?', 'applicant_note=NULL']);
            $par = array_merge($par, ['pending', now(), now()]);
        }
        $par[] = $app['id'];
        q('UPDATE applications SET ' . implode(', ', $set) . ' WHERE id=?', $par);

        if ($submit) {
            $appNo = $app['app_no'] ?: sprintf('MCUPR%s-%05d', cfg('cycle.code', '70'), $app['id']);
            q('UPDATE applications SET app_no=? WHERE id=?', [$appNo, $app['id']]);
            q('INSERT INTO status_history (application_id, status, note, created_at) VALUES (?,?,?,?)',
                [$app['id'], 'pending', $app['status'] === 'revision' ? 'ผู้สมัครส่งเอกสารที่แก้ไขแล้ว' : 'ผู้สมัครส่งใบสมัคร', now()]);
            $fresh = row('SELECT * FROM applications WHERE id=?', [$app['id']]);
            $prog = row('SELECT name FROM programs WHERE id=?', [$fresh['program_id']]);
            [$s, $h, $t] = mail_submitted($user, $fresh, $prog['name'] ?? null);
            $sent = send_mail($user['email'], $user['full_name'], $s, $h, $t);
            flash('success', 'ส่งใบสมัครเรียบร้อยแล้ว เลขที่ใบสมัครของท่านคือ ' . $appNo . ($sent ? ' (ส่งอีเมลยืนยันแล้ว)' : ' (ส่งอีเมลยืนยันไม่สำเร็จ แต่ใบสมัครถูกบันทึกแล้ว)'), 'ส่งใบสมัครสำเร็จ');
            redirect('dashboard.php');
        }
        flash('success', 'บันทึกร่างเรียบร้อยแล้ว ท่านกลับมากรอกต่อได้ทุกเมื่อ', 'บันทึกร่างแล้ว');
        redirect('apply.php');
    }
    // มี error → แจ้งผ่าน SweetAlert และแสดงใต้ช่อง
    flash('error', $errors['_'] ?? 'กรุณาตรวจสอบข้อมูลที่ขึ้นข้อความสีแดง แล้วลองอีกครั้ง', 'ข้อมูลยังไม่ถูกต้อง');
}

$pageTitle = 'ใบสมัคร';
require __DIR__ . '/partials/header.php';
$err = fn($k) => field_err($errors, $k);
$req = '<span class="text-[#B3261E]">*</span>';
?>
<div class="max-w-5xl mx-auto px-4 py-8">
  <h2 class="text-2xl font-bold text-maroon">ใบสมัครเข้าศึกษา ปีการศึกษา ๒๕๗๐</h2>
  <p class="text-muted mb-4">บันทึกร่างไว้ก่อนได้ ยังไม่ต้องกรอกให้ครบ เมื่อพร้อมแล้วจึงกด “ส่งใบสมัคร”</p>

  <?php if ($app['status'] === 'revision'): ?>
    <div class="mb-5 rounded-xl border-l-8 border-[#1F5E8C] bg-[#E8F1F8] p-4">
      <b>เจ้าหน้าที่แจ้งให้แก้ไขเอกสาร</b>
      <?php $last = row('SELECT note FROM status_history WHERE application_id=? AND status="revision" ORDER BY id DESC LIMIT 1', [$app['id']]); ?>
      <p class="mt-1 whitespace-pre-line"><?= e($last['note'] ?? '') ?></p>
    </div>
  <?php endif; ?>
  <?php if (!cycle_open()): ?>
    <div class="mb-5 rounded-xl border-l-8 border-saffron bg-[#FFF5DB] p-4">ขณะนี้อยู่นอกช่วงรับสมัคร (<?= e(thai_date(cfg('cycle.open'))) ?> – <?= e(thai_date(cfg('cycle.close'))) ?>) ท่านบันทึกร่างได้ แต่ยังส่งใบสมัครไม่ได้</div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="space-y-6" data-lock novalidate>
    <?= csrf_field() ?>

    <section class="<?= CARD_CLS ?>">
      <h3 class="text-lg font-bold text-maroon mb-4">1. ข้อมูลผู้สมัคร</h3>
      <div class="grid sm:grid-cols-3 gap-4">
        <div>
          <label class="font-semibold" for="prefix">คำนำหน้า <?= $req ?></label>
          <select class="<?= INPUT_CLS ?>" id="prefix" name="prefix">
            <option value="">— เลือก —</option>
            <?php foreach ($prefixes as $p): ?><option <?= $f['prefix'] === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
          </select><?= $err('prefix') ?>
        </div>
        <div><label class="font-semibold" for="first_name">ชื่อ / ฉายา <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" id="first_name" name="first_name" value="<?= e($f['first_name']) ?>"><?= $err('first_name') ?></div>
        <div><label class="font-semibold" for="last_name">นามสกุล <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" id="last_name" name="last_name" value="<?= e($f['last_name']) ?>"><?= $err('last_name') ?></div>
      </div>
      <div class="grid sm:grid-cols-2 gap-4 mt-4">
        <div><label class="font-semibold" for="national_id">เลขบัตรประชาชน 13 หลัก <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" id="national_id" name="national_id" inputmode="numeric" maxlength="17" value="<?= e($f['national_id']) ?>">
          <p class="text-sm text-muted mt-1">ใช้ยืนยันตัวตนเท่านั้น ระบบเข้ารหัสเก็บไว้</p><?= $err('national_id') ?></div>
        <div><label class="font-semibold" for="birth_date">วันเกิด <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" type="date" id="birth_date" name="birth_date" value="<?= e($f['birth_date']) ?>"><?= $err('birth_date') ?></div>
        <div><label class="font-semibold" for="phone">โทรศัพท์มือถือ <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" type="tel" id="phone" name="phone" value="<?= e($f['phone']) ?>" placeholder="0xx-xxx-xxxx"><?= $err('phone') ?></div>
        <div><label class="font-semibold">อีเมล</label>
          <input class="<?= INPUT_CLS ?> bg-[#F6E9EF] font-bold text-maroon" value="<?= e($user['email']) ?>" readonly></div>
      </div>
      <div class="mt-4"><label class="font-semibold" for="address">ที่อยู่ปัจจุบัน <?= $req ?></label>
        <textarea class="<?= INPUT_CLS ?>" rows="3" id="address" name="address"><?= e($f['address']) ?></textarea><?= $err('address') ?></div>
    </section>

    <section class="<?= CARD_CLS ?>">
      <h3 class="text-lg font-bold text-maroon mb-4">2. การศึกษาและสาขาที่สมัคร</h3>
      <div class="grid sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2"><label class="font-semibold" for="school">สถานศึกษาเดิม <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" id="school" name="school" value="<?= e($f['school']) ?>"><?= $err('school') ?></div>
        <div><label class="font-semibold" for="gpa">เกรดเฉลี่ยสะสม <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" id="gpa" name="gpa" inputmode="decimal" value="<?= e($f['gpa']) ?>" placeholder="เช่น 3.25"><?= $err('gpa') ?></div>
      </div>
      <div class="mt-4"><label class="font-semibold" for="program_id">สาขาวิชาที่สมัคร <?= $req ?></label>
        <select class="<?= INPUT_CLS ?>" id="program_id" name="program_id">
          <option value="">— เลือก —</option>
          <?php foreach ($programs as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= $f['program_id'] === (string)$p['id'] ? 'selected' : '' ?>><?= e($p['level'] . ' · ' . $p['name'] . ' (' . $p['faculty'] . ')') ?></option>
          <?php endforeach; ?>
        </select><?= $err('program_id') ?></div>
    </section>

    <section class="<?= CARD_CLS ?>">
      <div class="flex items-center gap-3 mb-1">
        <div class="grid place-items-center w-11 h-11 rounded-xl text-white text-xl" style="background:#8B0057" aria-hidden="true"><?= icon('file-text') ?></div>
        <div><h3 class="text-xl font-extrabold" style="color:#8B0057">3. เอกสารพื้นฐานที่ควรเตรียม</h3>
          <p class="text-sm text-muted">จัดเตรียมเอกสารให้ครบถ้วน อ่านได้ชัดเจน และมีข้อมูลตรงกันทุกฉบับ · ไฟล์ละไม่เกิน <?= (int)cfg('upload.max_mb', 5) ?> MB · หากเคยแนบแล้ว ไม่ต้องแนบซ้ำ เว้นแต่ต้องการเปลี่ยนไฟล์</p></div>
      </div>
      <div class="grid md:grid-cols-2 gap-4 mt-4">
        <?php foreach (application_docs() as $i => $d): $tone = doc_tone($i); $key = $d['key']; $has = $d['col'] && !empty($app[$d['col']]);
              $reqNow = doc_required($d, $f['prefix'], $nameChanged); ?>
          <div class="rounded-2xl border p-4" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>" data-doc="<?= e($key) ?>">
            <div class="flex gap-3">
              <div class="shrink-0 grid place-items-center w-11 h-11 rounded-xl text-white font-extrabold" style="background:<?= $tone['badge'] ?>"><?= (int)$d['n'] ?></div>
              <div class="min-w-0">
                <div class="font-extrabold text-lg leading-snug" style="color:<?= $tone['title'] ?>"><?= e($d['label']) ?></div>
                <div class="text-sm text-[#4a4046]"><?= e($d['desc']) ?></div>
              </div>
            </div>
            <div class="mt-3 pl-14">
              <?php if ($d['req'] === 'auto'): ?>
                <p class="text-sm font-semibold" style="color:<?= $tone['title'] ?>"><?= icon('check') ?> ระบบสร้างให้อัตโนมัติเมื่อส่งใบสมัคร — พิมพ์/บันทึก PDF ได้ที่หน้า “สถานะการสมัครของฉัน”</p>
              <?php else: ?>
                <div class="text-xs font-bold mb-1">
                  <?php if ($d['req'] === 'always'): ?><span class="text-[#B3261E]">จำเป็น</span>
                  <?php else: ?><span class="doc-tag <?= $reqNow ? 'text-[#B3261E]' : 'text-muted' ?>" data-tag="<?= e($d['req']) ?>"><?= $reqNow ? 'จำเป็น' : 'ไม่บังคับ' ?></span> <span class="font-normal text-muted">(<?= e($d['tag']) ?>)</span><?php endif; ?>
                  <span class="font-normal text-muted"> · <?= e($d['hint']) ?></span>
                </div>
                <?php if ($d['req'] === 'namechange'): ?>
                  <label class="flex items-center gap-2 text-sm mb-2"><input type="checkbox" id="name_changed" name="name_changed" value="1" class="h-5 w-5" style="accent-color:<?= $tone['badge'] ?>" <?= $nameChanged ? 'checked' : '' ?>> ข้าพเจ้าเคยเปลี่ยนชื่อหรือนามสกุล</label>
                <?php endif; ?>
                <input class="<?= INPUT_CLS ?> bg-white" type="file" id="<?= e($key) ?>" name="<?= e($key) ?>" accept="<?= e(implode(',', array_keys($d['mimes']))) ?>" aria-label="<?= e($d['label']) ?>">
                <?php if ($has): ?><p class="text-sm text-[#1E7A46] mt-1"><?= icon('check') ?> แนบแล้ว — <a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . $key)) ?>">ดูไฟล์</a></p><?php endif; ?>
                <?= $err($key) ?>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>">
      <div class="flex items-center gap-3 mb-1">
        <div class="grid place-items-center w-11 h-11 rounded-xl text-white text-xl" style="background:#A67F1F" aria-hidden="true"><?= icon('check') ?></div>
        <div><h3 class="text-xl font-extrabold" style="color:#A67F1F">ตรวจสอบก่อนยื่นสมัคร</h3><p class="text-sm text-muted">ตรวจรายการสำคัญอีกครั้งก่อนส่งใบสมัครให้เจ้าหน้าที่ (ติ๊กให้ครบทุกข้อเมื่อกด “ส่งใบสมัคร”)</p></div>
      </div>
      <div class="grid md:grid-cols-2 gap-3 mt-4">
        <?php foreach (['chk1' => 'ชื่อ–นามสกุลและเลขประจำตัวประชาชนถูกต้องตรงกันทุกเอกสาร', 'chk2' => 'เลือกหลักสูตรและระดับการศึกษาตรงตามความประสงค์ของผู้สมัคร',
                        'chk3' => 'เอกสารทุกฉบับอ่านได้ชัดเจน ไม่ขาด ไม่เบลอ และข้อมูลครบถ้วน', 'chk4' => 'หมายเลขโทรศัพท์และช่องทางติดต่อสามารถใช้งานได้จริง'] as $ck => $txt): $tone = doc_tone(array_search($ck, ['chk1', 'chk2', 'chk3', 'chk4'])); ?>
          <label class="flex gap-3 items-start rounded-xl border p-3 cursor-pointer" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>">
            <input type="checkbox" name="<?= $ck ?>" value="1" class="mt-1 h-5 w-5 shrink-0" style="accent-color:<?= $tone['badge'] ?>" <?= !empty($_POST[$ck]) ? 'checked' : '' ?>>
            <span class="font-semibold text-[#3a3036]"><?= e($txt) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= $err('checklist') ?>
    </section>

    <section class="<?= CARD_CLS ?>">
      <label class="flex gap-3 items-start">
        <input type="checkbox" name="consent" value="1" class="mt-1.5 h-5 w-5 accent-[#B0006A]" <?= !empty($_POST['consent']) ? 'checked' : '' ?>>
        <span>ข้าพเจ้ายินยอมให้มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่ เก็บรวบรวม ใช้ และเปิดเผยข้อมูลส่วนบุคคลของข้าพเจ้า เพื่อวัตถุประสงค์ในการรับสมัครและคัดเลือกนิสิต ตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. ๒๕๖๒ และข้าพเจ้ารับรองว่าข้อมูลที่กรอกเป็นความจริงทุกประการ <?= $req ?></span>
      </label>
      <?= $err('consent') ?>
      <div class="mt-5 flex flex-wrap gap-3">
        <button type="submit" name="action" value="save" class="<?= BTN2_CLS ?>"><?= icon('save') ?> บันทึกร่าง</button>
        <button type="submit" name="action" value="submit" class="<?= BTN_CLS ?>"
                data-confirm="ยืนยันการส่งใบสมัคร?" data-confirm-text="โปรดตรวจสอบข้อมูลให้ถูกต้อง หลังส่งแล้วจะแก้ไขเองไม่ได้ (เว้นแต่เจ้าหน้าที่แจ้งให้แก้ไข)" data-confirm-yes="ส่งใบสมัคร"><?= icon('send') ?> ส่งใบสมัคร</button>
      </div>
    </section>
  </form>
</div>
<script>
(function(){
  function tag(kind,on){var t=document.querySelector('.doc-tag[data-tag="'+kind+'"]');if(!t)return;t.textContent=on?'จำเป็น':'ไม่บังคับ';t.className='doc-tag '+(on?'text-[#B3261E]':'text-muted')}
  var p=document.getElementById('prefix'),n=document.getElementById('name_changed');
  function sync(){tag('monk',p&&(p.value==='พระ'||p.value==='สามเณร'));tag('namechange',n&&n.checked)}
  if(p)p.addEventListener('change',sync);if(n)n.addEventListener('change',sync);sync();
})();
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>

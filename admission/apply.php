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
$PLAIN = ['prefix', 'first_name', 'last_name', 'name_en_first', 'name_en_last', 'gender', 'birth_date', 'nationality', 'ethnicity', 'religion', 'monk_name', 'monk_temple', 'monk_vassa',
          'line_id', 'father_name', 'mother_name', 'school'];
$f = [];
foreach ($PLAIN as $k) $f[$k] = $app[$k] === null ? '' : (string)$app[$k];
foreach (['nationality' => 'ไทย', 'ethnicity' => 'ไทย', 'religion' => 'พุทธ'] as $k => $d) if ($f[$k] === '') $f[$k] = $d;   // ค่าเริ่มต้นที่พบบ่อย แก้ไขได้
$f += ['national_id' => dec_value($app['national_id_enc']), 'phone' => (string)$app['phone'], 'parent_phone' => (string)$app['parent_phone'],
       'gpa' => $app['gpa'] !== null ? (string)$app['gpa'] : '', 'program_id' => (string)$app['program_id']];
foreach (['reg', 'cur'] as $pf) foreach (ADDR_PARTS as $pt) $f["{$pf}_$pt"] = (string)$app["{$pf}_$pt"];
$curSame = $app['reg_line'] !== '' && $app['reg_line'] === $app['cur_line'] && $app['reg_zip'] === $app['cur_zip'] && $app['reg_subdistrict'] === $app['cur_subdistrict'];

if (is_post()) {
    csrf_check();
    $submit = post('action') === 'submit';
    foreach ($f as $k => $_) $f[$k] = post($k);
    foreach (['reg', 'cur'] as $pf) foreach (ADDR_PARTS as $pt) $f["{$pf}_$pt"] = post("{$pf}_$pt");
    $f['national_id'] = preg_replace('/\D/', '', $f['national_id']);   // รับทั้ง 1-2345-67890-12-3 และตัวเลขล้วน
    $nameChanged = !empty($_POST['name_changed']);
    $curSame = !empty($_POST['cur_same']);
    if ($curSame) foreach (ADDR_PARTS as $pt) $f["cur_$pt"] = $f["reg_$pt"];   // ใช้ที่อยู่เดียวกับทะเบียนบ้าน
    $isMonk = in_array($f['prefix'], ['พระ', 'สามเณร'], true);
    foreach (['phone' => 'เบอร์โทรศัพท์', 'parent_phone' => 'เบอร์โทรผู้ปกครอง'] as $pk => $pl) {   // จัดรูปแบบเบอร์แบบเดียวกับ Formsmith: 081-234-5678 / +856 20 1234 5678
        [$fmt, $okp] = phone_normalize($f[$pk]);
        if (!$okp) $errors[$pk] = 'รูปแบบ' . $pl . 'ไม่ถูกต้อง (ตัวอย่าง 081-234-5678 หรือ +856 20 1234 5678)'; else $f[$pk] = $fmt;
    }

    // ---- ตรวจรูปแบบ (ทั้งบันทึกร่างและส่ง) ----
    if ($f['prefix'] !== '' && !in_array($f['prefix'], $prefixes, true)) $errors['prefix'] = 'ตัวเลือกไม่ถูกต้อง';
    if ($f['national_id'] !== '' && !valid_thai_nid($f['national_id'])) $errors['national_id'] = 'เลขบัตรประชาชนไม่ถูกต้อง (ต้องมี 13 หลัก)';
    if ($f['birth_date'] !== '' && (!($t = strtotime($f['birth_date'])) || $t > time() || $t < strtotime('1930-01-01'))) $errors['birth_date'] = 'วันเกิดไม่ถูกต้อง';
    if ($f['gpa'] !== '' && (!is_numeric($f['gpa']) || (float)$f['gpa'] < 0 || (float)$f['gpa'] > 4)) $errors['gpa'] = 'เกรดเฉลี่ยต้องอยู่ระหว่าง 0.00 – 4.00';
    if ($f['program_id'] !== '' && !in_array((int)$f['program_id'], array_column($programs, 'id'), true)) $errors['program_id'] = 'กรุณาเลือกสาขา';
    foreach (['name_en_first' => 'ชื่อ (อังกฤษ)', 'name_en_last' => 'นามสกุล (อังกฤษ)'] as $k => $l)
        if ($f[$k] !== '' && !preg_match("/^[A-Za-z][A-Za-z .'-]{0,99}$/", $f[$k])) $errors[$k] = $l . 'ต้องเป็นตัวอักษรภาษาอังกฤษ';
    if ($f['gender'] !== '' && !in_array($f['gender'], ['ชาย', 'หญิง'], true)) $errors['gender'] = 'ตัวเลือกไม่ถูกต้อง';
    foreach (['first_name' => 100, 'last_name' => 100, 'monk_name' => 100, 'monk_temple' => 190, 'nationality' => 60, 'ethnicity' => 60, 'religion' => 60, 'line_id' => 60, 'father_name' => 190, 'mother_name' => 190, 'school' => 190] as $k => $max)
        if (mb_strlen($f[$k]) > $max) $errors[$k] = "ยาวเกินไป (ไม่เกิน $max ตัวอักษร)";
    if ($f['line_id'] !== '' && !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $f['line_id'])) $errors['line_id'] = 'LINE ID ใช้ได้เฉพาะ A-Z 0-9 . _ - @';
    if ($f['monk_vassa'] !== '' && (!ctype_digit($f['monk_vassa']) || (int)$f['monk_vassa'] > 99)) $errors['monk_vassa'] = 'พรรษาต้องเป็นตัวเลข 0–99';
    foreach (['reg', 'cur'] as $pf) {
        $v = []; foreach (ADDR_PARTS as $pt) $v[$pt] = $f["{$pf}_$pt"];
        foreach (address_errors($v, $submit) as $pt => $m) $errors["{$pf}_$pt"] = $m;
    }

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
        $req = ['prefix' => 'คำนำหน้า', 'first_name' => 'ชื่อ', 'last_name' => 'นามสกุล', 'name_en_first' => 'ชื่อภาษาอังกฤษ', 'name_en_last' => 'นามสกุลภาษาอังกฤษ', 'gender' => 'เพศ',
                'national_id' => 'เลขบัตรประชาชน', 'birth_date' => 'วันเกิด', 'nationality' => 'สัญชาติ', 'ethnicity' => 'เชื้อชาติ', 'religion' => 'ศาสนา',
                'phone' => 'เบอร์โทรศัพท์', 'father_name' => 'ชื่อบิดา (ถ้าไม่ทราบ/ถึงแก่กรรม ให้ระบุ “-”)', 'mother_name' => 'ชื่อมารดา (ถ้าไม่ทราบ/ถึงแก่กรรม ให้ระบุ “-”)',
                'school' => 'สถานศึกษาเดิม', 'gpa' => 'เกรดเฉลี่ย', 'program_id' => 'สาขาวิชา'];
        if ($isMonk) $req += ['monk_name' => 'ฉายา', 'monk_temple' => 'วัดที่สังกัด', 'monk_vassa' => 'พรรษา'];
        foreach ($req as $k => $label) {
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
        $curAddr = []; foreach (ADDR_PARTS as $pt) $curAddr[$pt] = $f["cur_$pt"];
        $cols = [];   // ข้อมูลส่วนบุคคลเพิ่มเติม (เก็บตามชื่อคอลัมน์)
        foreach (['name_en_first', 'name_en_last', 'gender', 'nationality', 'ethnicity', 'religion', 'monk_name', 'monk_temple', 'line_id', 'father_name', 'mother_name', 'parent_phone'] as $k) $cols[$k] = $f[$k];
        $cols['monk_vassa'] = $isMonk && $f['monk_vassa'] !== '' ? (int)$f['monk_vassa'] : null;
        if (!$isMonk) { $cols['monk_name'] = ''; $cols['monk_temple'] = ''; }
        foreach (['reg', 'cur'] as $pf) foreach (ADDR_PARTS as $pt) $cols["{$pf}_$pt"] = $f["{$pf}_$pt"];
        foreach ($cols as $c => $v) { $set[] = "$c=?"; $par[] = $v; }
        $set = array_merge($set, ['prefix=?', 'first_name=?', 'last_name=?', 'national_id_enc=?', 'national_id_hash=?', 'birth_date=?', 'phone=?', 'address=?', 'school=?', 'gpa=?', 'program_id=?', 'name_changed=?', 'updated_at=?']);
        $par = array_merge($par, [
            $f['prefix'], $f['first_name'], $f['last_name'],
            $f['national_id'] !== '' ? enc_value($f['national_id']) : null,
            $f['national_id'] !== '' ? hash_value($f['national_id']) : null,
            $f['birth_date'] ?: null, $f['phone'], address_compose($curAddr), $f['school'],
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
      <h3 class="text-lg font-bold text-maroon mb-4">1. ข้อมูลส่วนบุคคล</h3>
      <div class="grid sm:grid-cols-3 gap-4">
        <div>
          <label class="font-semibold" for="prefix">คำนำหน้า <?= $req ?></label>
          <select class="<?= INPUT_CLS ?>" id="prefix" name="prefix">
            <option value="">— เลือก —</option>
            <?php foreach ($prefixes as $p): ?><option <?= $f['prefix'] === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
          </select><?= $err('prefix') ?>
        </div>
        <div><label class="font-semibold" for="first_name">ชื่อ <?= $req ?> <span class="font-normal text-muted">(ภาษาไทย)</span></label>
          <input class="<?= INPUT_CLS ?>" id="first_name" name="first_name" autocomplete="given-name" value="<?= e($f['first_name']) ?>"><?= $err('first_name') ?></div>
        <div><label class="font-semibold" for="last_name">นามสกุล <?= $req ?> <span class="font-normal text-muted">(ภาษาไทย)</span></label>
          <input class="<?= INPUT_CLS ?>" id="last_name" name="last_name" autocomplete="family-name" value="<?= e($f['last_name']) ?>"><?= $err('last_name') ?></div>
        <div class="sm:col-start-2"><label class="font-semibold" for="name_en_first">First name <?= $req ?> <span class="font-normal text-muted">(ภาษาอังกฤษ)</span></label>
          <input class="<?= INPUT_CLS ?>" id="name_en_first" name="name_en_first" autocapitalize="words" spellcheck="false" value="<?= e($f['name_en_first']) ?>" placeholder="Somying"><?= $err('name_en_first') ?></div>
        <div><label class="font-semibold" for="name_en_last">Last name <?= $req ?> <span class="font-normal text-muted">(ภาษาอังกฤษ)</span></label>
          <input class="<?= INPUT_CLS ?>" id="name_en_last" name="name_en_last" autocapitalize="words" spellcheck="false" value="<?= e($f['name_en_last']) ?>" placeholder="Tadsorb"><?= $err('name_en_last') ?></div>
      </div>

      <div id="monkBox" class="mt-4 rounded-xl border border-line bg-cream p-4" <?= in_array($f['prefix'], ['พระ', 'สามเณร'], true) ? '' : 'hidden' ?>>
        <b class="text-maroon">ข้อมูลบรรพชิต</b> <span class="text-sm text-muted">(กรอกเมื่อเลือกคำนำหน้า พระ / สามเณร)</span>
        <div class="grid sm:grid-cols-3 gap-4 mt-3">
          <div><label class="font-semibold" for="monk_name">ฉายา <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="monk_name" name="monk_name" value="<?= e($f['monk_name']) ?>"><?= $err('monk_name') ?></div>
          <div><label class="font-semibold" for="monk_temple">วัดที่สังกัด <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="monk_temple" name="monk_temple" value="<?= e($f['monk_temple']) ?>"><?= $err('monk_temple') ?></div>
          <div><label class="font-semibold" for="monk_vassa">พรรษา <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="monk_vassa" name="monk_vassa" inputmode="numeric" maxlength="2" value="<?= e($f['monk_vassa']) ?>" placeholder="0 – 99"><?= $err('monk_vassa') ?></div>
        </div>
      </div>

      <div class="grid sm:grid-cols-2 gap-4 mt-4">
        <div class="sm:col-span-2"><label class="font-semibold" id="national_id-l" for="national_id">เลขบัตรประชาชน 13 หลัก <?= $req ?></label>
          <?= widget_nid('national_id', $f['national_id']) ?>
          <p class="text-sm text-muted mt-1">รูปแบบ x-xxxx-xxxxx-xx-x · ใช้ยืนยันตัวตนเท่านั้น ระบบเข้ารหัสเก็บไว้ · วางเลขทั้งชุดลงในช่องแรกได้</p><?= $err('national_id') ?></div>
        <div><label class="font-semibold" for="birth_date">วัน/เดือน/ปีเกิด <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" type="date" id="birth_date" name="birth_date" autocomplete="bday" value="<?= e($f['birth_date']) ?>"><?= $err('birth_date') ?></div>
        <div><span class="font-semibold" id="gender-l">เพศ <?= $req ?></span>
          <div class="flex gap-6 mt-2" role="radiogroup" aria-labelledby="gender-l">
            <?php foreach (['ชาย', 'หญิง'] as $g): ?><label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="gender" value="<?= e($g) ?>" class="h-5 w-5" <?= $f['gender'] === $g ? 'checked' : '' ?>> <?= e($g) ?></label><?php endforeach; ?>
          </div><?= $err('gender') ?></div>
      </div>
      <datalist id="dl-nat"><option value="ไทย"><option value="ลาว"><option value="เมียนมา"><option value="กัมพูชา"><option value="เวียดนาม"><option value="จีน"></datalist>
      <datalist id="dl-eth"><option value="ไทย"><option value="ไทใหญ่"><option value="ลาว"><option value="เมียนมา"><option value="จีน"></datalist>
      <datalist id="dl-rel"><option value="พุทธ"><option value="คริสต์"><option value="อิสลาม"><option value="ฮินดู"><option value="ซิกข์"></datalist>
      <div class="grid sm:grid-cols-3 gap-4 mt-4">
        <div><label class="font-semibold" for="nationality">สัญชาติ <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="nationality" name="nationality" list="dl-nat" value="<?= e($f['nationality']) ?>"><?= $err('nationality') ?></div>
        <div><label class="font-semibold" for="ethnicity">เชื้อชาติ <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="ethnicity" name="ethnicity" list="dl-eth" value="<?= e($f['ethnicity']) ?>"><?= $err('ethnicity') ?></div>
        <div><label class="font-semibold" for="religion">ศาสนา <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="religion" name="religion" list="dl-rel" value="<?= e($f['religion']) ?>"><?= $err('religion') ?></div>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>">
      <h3 class="text-lg font-bold text-maroon mb-4">2. ข้อมูลติดต่อ</h3>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="font-semibold" for="phone-num">โทรศัพท์มือถือ <?= $req ?></label>
          <?= widget_phone('phone', $f['phone']) ?><?= $err('phone') ?></div>
        <div><label class="font-semibold">อีเมล</label>
          <input class="<?= INPUT_CLS ?> bg-[#F6E9EF] font-bold text-maroon" value="<?= e($user['email']) ?>" readonly>
          <p class="text-sm text-muted mt-1">อีเมลที่ยืนยันแล้วของบัญชี ใช้รับการแจ้งผล</p></div>
        <div><label class="font-semibold" for="line_id">LINE ID <span class="font-normal text-muted">(ถ้ามี)</span></label>
          <input class="<?= INPUT_CLS ?>" id="line_id" name="line_id" autocomplete="off" autocapitalize="off" spellcheck="false" value="<?= e($f['line_id']) ?>"><?= $err('line_id') ?></div>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>">
      <h3 class="text-lg font-bold text-maroon mb-1">3. ที่อยู่</h3>
      <h4 class="font-bold mt-3 mb-2">ที่อยู่ตามทะเบียนบ้าน <?= $req ?></h4>
      <?= widget_address('reg', array_combine(ADDR_PARTS, array_map(fn($pt) => $f["reg_$pt"], ADDR_PARTS)), $errors) ?>
      <h4 class="font-bold mt-6 mb-2">ที่อยู่ปัจจุบัน (ที่ติดต่อได้) <?= $req ?></h4>
      <?= widget_address('cur', array_combine(ADDR_PARTS, array_map(fn($pt) => $f["cur_$pt"], ADDR_PARTS)), $errors, 'reg', $curSame) ?>
    </section>

    <section class="<?= CARD_CLS ?>">
      <h3 class="text-lg font-bold text-maroon mb-4">4. ข้อมูลครอบครัว</h3>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="font-semibold" for="father_name">ชื่อ-นามสกุลบิดา <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="father_name" name="father_name" value="<?= e($f['father_name']) ?>"><?= $err('father_name') ?></div>
        <div><label class="font-semibold" for="mother_name">ชื่อ-นามสกุลมารดา <?= $req ?></label><input class="<?= INPUT_CLS ?>" id="mother_name" name="mother_name" value="<?= e($f['mother_name']) ?>"><?= $err('mother_name') ?></div>
        <div class="sm:col-span-2"><label class="font-semibold" for="parent_phone-num">โทรศัพท์บิดา/มารดา/ผู้ปกครอง <span class="font-normal text-muted">(ถ้ามี)</span></label>
          <?= widget_phone('parent_phone', $f['parent_phone']) ?><?= $err('parent_phone') ?></div>
      </div>
      <p class="text-sm text-muted mt-2">ถ้าไม่ทราบหรือท่านถึงแก่กรรม ให้ระบุเครื่องหมาย “-” ในช่องชื่อ</p>
    </section>

    <section class="<?= CARD_CLS ?>">
      <h3 class="text-lg font-bold text-maroon mb-4">5. การศึกษาและสาขาที่สมัคร</h3>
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
      <div id="feeBox" class="mt-3 rounded-xl border border-line bg-cream p-4 text-sm" hidden>
        <b class="text-maroon"><?= icon('credit-card') ?> ค่าใช้จ่ายโดยประมาณของสาขานี้ (ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐)</b>
        <?php foreach ($programs as $p): $fl = fee_summary_lines($p); if (!$fl) continue; ?>
          <ul class="list-disc ml-5 mt-1 space-y-0.5" data-fee-for="<?= (int)$p['id'] ?>" hidden><?php foreach ($fl as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
        <?php endforeach; ?>
        <p class="text-muted mt-2">ไม่รวมค่าสมัครสอบและค่าแรกเข้า · <a class="underline text-maroon" target="_blank" href="<?= e(href('fees.php')) ?>">ดูตารางค่าธรรมเนียมทั้งหมด</a></p>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>">
      <div class="flex items-center gap-3 mb-1">
        <div class="grid place-items-center w-11 h-11 rounded-xl text-white text-xl" style="background:#8B0057" aria-hidden="true"><?= icon('file-text') ?></div>
        <div><h3 class="text-xl font-extrabold" style="color:#8B0057">6. เอกสารพื้นฐานที่ควรเตรียม</h3>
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
  var pg=document.getElementById('program_id'),fb=document.getElementById('feeBox');
  function fee(){if(!pg||!fb)return;var any=false;fb.querySelectorAll('[data-fee-for]').forEach(function(u){var on=u.getAttribute('data-fee-for')===pg.value;u.hidden=!on;if(on)any=true});fb.hidden=!any}
  if(pg){pg.addEventListener('change',fee);fee()}
  var mb=document.getElementById('monkBox');
  function sync(){var m=p&&(p.value==='พระ'||p.value==='สามเณร');tag('monk',m);tag('namechange',n&&n.checked);if(mb)mb.hidden=!m}
  if(p)p.addEventListener('change',sync);if(n)n.addEventListener('change',sync);sync();
})();
</script>
<script src="<?= e(href('assets/vendor/flag-icons/flag-icons.js')) ?>"></script>
<script src="<?= e(href('assets/js/fields.js')) ?>" data-addr-src="<?= e(href('assets/data/th-address.json')) ?>"></script>
<?php require __DIR__ . '/partials/footer.php'; ?>

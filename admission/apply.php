<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$app = row('SELECT * FROM applications WHERE user_id=?', [$user['id']]);
if (!$app) {
    q('INSERT INTO applications (user_id, created_at, updated_at) VALUES (?,?,?)', [$user['id'], now(), now()]);
    $app = row('SELECT * FROM applications WHERE user_id=?', [$user['id']]);
}
if (!in_array($app['status'], ['draft', 'revision'], true)) {
    flash('info', t('ใบสมัครของท่านถูกส่งแล้ว ไม่สามารถแก้ไขได้ หากต้องการแก้ไขโปรดติดต่อเจ้าหน้าที่', 'Your application has already been submitted and can no longer be edited. Please contact the staff if you need a change.'));
    redirect('dashboard.php');
}

$programs = rows('SELECT * FROM programs WHERE active=1 ORDER BY sort_order, id');
$maxBytes = (int)cfg('upload.max_mb', 5) * 1024 * 1024;
$thaiPrefixes = array_keys(prefix_options('thai'));
$foreignPrefixes = array_keys(prefix_options('foreign'));

$errors = [];
$nameChanged = (bool)$app['name_changed'];
$type = $app['applicant_type'] === 'foreign' ? 'foreign' : 'thai';
// ค่าของทุกช่อง (ชื่อคอลัมน์ = ชื่อมาตรฐาน; ช่องของผู้สมัครต่างชาติที่ชื่อต่างกันในฟอร์มจะถูกแมปตอนรับค่า)
$PLAIN = ['prefix', 'first_name', 'last_name', 'name_en_first', 'name_en_last', 'gender', 'birth_date', 'nationality', 'ethnicity', 'religion', 'monk_name', 'monk_temple', 'monk_vassa', 'monk_ordain_date', 'monk_preceptor', 'monk_stay', 'monk_stay_note', 'monk_travel', 'monk_consent_name', 'monk_consent_phone', 'monk_rank', 'monk_duty', 'monk_duty_note', 'lay_first_name', 'lay_last_name', 'monk_temple_province', 'monk_temple_addr', 'naktham', 'parian', 'nikaya',
          'line_id', 'blood_type', 'chronic_disease', 'father_name', 'mother_name', 'school', 'contact_name', 'contact_relation', 'contact_email',
          'birth_country', 'birth_place', 'passport_expiry', 'visa_type', 'visa_no', 'visa_expiry', 'home_line', 'home_city', 'home_postal', 'home_country',
          'prev_edu_level', 'prev_country', 'grad_year', 'grade_text', 'english_test', 'english_score', 'thai_level', 'funding', 'sponsor_name', 'special_needs', 'special_needs_note'];
$f = [];
foreach ($PLAIN as $k) $f[$k] = $app[$k] === null ? '' : (string)$app[$k];
if ($app['applicant_type'] !== 'foreign') foreach (['nationality' => 'ไทย', 'ethnicity' => 'ไทย', 'religion' => 'พุทธ'] as $k => $d) if ($f[$k] === '') $f[$k] = $d;   // ค่าเริ่มต้นที่พบบ่อย แก้ไขได้
$f += ['national_id' => dec_value($app['national_id_enc']), 'passport_no' => dec_value($app['passport_no']), 'phone' => (string)$app['phone'], 'contact_phone' => (string)$app['contact_phone'],
       'gpa' => $app['gpa'] !== null ? (string)$app['gpa'] : '', 'program_id' => (string)$app['program_id'], 'in_thailand' => (string)(int)$app['in_thailand']];
foreach (['reg', 'cur'] as $pf) foreach (ADDR_PARTS as $pt) $f["{$pf}_$pt"] = (string)$app["{$pf}_$pt"];
$curSame = $app['reg_line'] !== '' && $app['reg_line'] === $app['cur_line'] && $app['reg_zip'] === $app['cur_zip'] && $app['reg_subdistrict'] === $app['cur_subdistrict'];

if (is_post()) {
    csrf_check();
    $submit = post('action') === 'submit';
    $type = post('applicant_type') === 'foreign' ? 'foreign' : 'thai';
    $fg = $type === 'foreign';
    // ---- รับค่าจากฟอร์ม (ผู้สมัครต่างชาติใช้ชื่อช่องต่างจากคนไทยบางช่อง) ----
    foreach ($f as $k => $_) $f[$k] = post($k);
    foreach (['reg', 'cur'] as $pf) foreach (ADDR_PARTS as $pt) $f["{$pf}_$pt"] = post("{$pf}_$pt");
    $f['national_id'] = preg_replace('/\D/', '', $f['national_id']);   // รับทั้ง 1-2345-67890-12-3 และตัวเลขล้วน
    $nameChanged = !empty($_POST['name_changed']);
    $curSame = !$fg && !empty($_POST['cur_same']);
    if ($fg) {
        $f['prefix'] = post('prefix_f'); $f['first_name'] = post('f_given'); $f['last_name'] = post('f_family');
        $f['name_en_first'] = $f['first_name']; $f['name_en_last'] = $f['last_name'];
        $f['nationality'] = post('nationality_f'); $f['school'] = post('school_f'); $f['ethnicity'] = '';
        $f['passport_no'] = strtoupper(preg_replace('/\s+/', '', post('passport_no')));
        foreach (ADDR_PARTS as $pt) { $f["cur_$pt"] = post("th_$pt"); $f["reg_$pt"] = ''; }
        $f['national_id'] = ''; $f['gpa'] = ''; $nameChanged = false;
        if ($f['in_thailand'] !== '1') { foreach (ADDR_PARTS as $pt) $f["cur_$pt"] = ''; if ($f['in_thailand'] !== '0') $f['in_thailand'] = ''; $f['visa_type'] = $f['visa_no'] = $f['visa_expiry'] = ''; }
    } else {
        if ($curSame) foreach (ADDR_PARTS as $pt) $f["cur_$pt"] = $f["reg_$pt"];   // ใช้ที่อยู่เดียวกับทะเบียนบ้าน
        foreach (['birth_country', 'birth_place', 'passport_expiry', 'visa_type', 'visa_no', 'visa_expiry', 'home_line', 'home_city', 'home_postal', 'home_country', 'prev_country', 'grade_text', 'english_test', 'english_score', 'thai_level', 'funding', 'sponsor_name', 'passport_no'] as $k) $f[$k] = '';
        $f['prev_edu_level'] = post('prev_edu_level_t'); $gyBE = post('grad_year_t'); $f['grad_year'] = '';   // ผู้สมัครไทยกรอกปีที่จบเป็น พ.ศ. เก็บในฐานข้อมูลเป็น ค.ศ.
        if ($gyBE !== '') { if (!preg_match('/^\d{4}$/', $gyBE) || (int)$gyBE < 2493 || (int)$gyBE > (int)date('Y') + 544) $errors['grad_year_t'] = t('ปีที่จบ (พ.ศ.) ไม่ถูกต้อง', 'The graduation year is not valid'); else $f['grad_year'] = (string)((int)$gyBE - 543); }
        if (!option_valid('edu_level', $f['prev_edu_level'])) $errors['prev_edu_level_t'] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
        $f['in_thailand'] = '0';
    }
    // ขั้นที่ 1: สถานภาพ (สมณเพศ) — เลือกก่อน แล้วคำนำหน้าถูกกำหนดตามสถานภาพ · ถ้าไม่ได้ส่งค่ามา (ใบสมัครเดิม) ให้ดูจากคำนำหน้า
    $ord = post('ordination');
    if (!in_array($ord, ['lay', 'novice', 'monk'], true)) $ord = is_novice_prefix($f['prefix']) ? 'novice' : (is_monk_prefix($f['prefix']) ? 'monk' : ($f['prefix'] !== '' ? 'lay' : ''));
    if ($ord === 'monk') $f['prefix'] = $fg ? 'Venerable' : 'พระ';
    elseif ($ord === 'novice') $f['prefix'] = $fg ? 'Novice' : 'สามเณร';
    elseif ($ord === 'lay' && is_monk_prefix($f['prefix'])) $errors[$fg ? 'prefix_f' : 'prefix'] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
    if ($submit && $ord === '') $errors['ordination'] = t('กรุณาเลือกสถานภาพ (คฤหัสถ์ / สามเณร / พระภิกษุ)', 'Please choose your status (layperson / novice / monk)');
    $isMonk = is_monk_prefix($f['prefix']); $isNovice = is_novice_prefix($f['prefix']);
    foreach (['phone' => t('เบอร์โทรศัพท์', 'phone number'), 'contact_phone' => t('เบอร์โทรผู้ติดต่อ', 'contact person phone number'), 'monk_consent_phone' => t('เบอร์โทรผู้ให้ความยินยอม', 'consenting guardian phone number')] as $pk => $pl) {   // จัดรูปแบบเบอร์แบบเดียวกับ Formsmith: 081-234-5678 / +856 20 1234 5678
        [$fmt, $okp] = phone_normalize($f[$pk]);
        if (!$okp) $errors[$pk] = t('รูปแบบ' . $pl . 'ไม่ถูกต้อง (ตัวอย่าง 081-234-5678 หรือ +856 20 1234 5678)', 'The ' . $pl . ' is not valid (e.g. 081-234-5678 or +856 20 1234 5678)'); else $f[$pk] = $fmt;
    }
    $docs = [];
    foreach (application_docs($type) as $d) if ($d['col']) $docs[$d['key']] = $d;   // เอกสารตามประเภทผู้สมัคร (รายการที่ 1 ระบบสร้างให้)
    if ($isMonk) $docs['abbot'] = ['key' => 'abbot', 'col' => 'doc_abbot', 'label' => 'หนังสือรับรอง/อนุญาตจากเจ้าอาวาสหรือเจ้าคณะ', 'label_en' => 'Letter of recommendation / permission from the abbot or Sangha official', 'req' => 'opt', 'hint' => 'JPG/PNG/PDF', 'mimes' => ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png']];   // ไม่บังคับ (ข้อ 7)
    if ($isNovice) $docs['guardian'] = ['key' => 'guardian', 'col' => 'doc_guardian', 'label' => 'หนังสือยินยอมจากผู้ปกครอง (สามเณร)', 'label_en' => 'Guardian\'s consent letter (novice)', 'req' => 'opt', 'hint' => 'JPG/PNG/PDF', 'mimes' => ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png']];

    // ---- ตรวจรูปแบบ (ทั้งบันทึกร่างและส่ง) ----
    $prefixOk = $fg ? $foreignPrefixes : $thaiPrefixes;
    if ($f['prefix'] !== '' && !in_array($f['prefix'], $prefixOk, true)) $errors[$fg ? 'prefix_f' : 'prefix'] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
    if ($f['national_id'] !== '' && !valid_thai_nid($f['national_id'])) $errors['national_id'] = t('เลขบัตรประชาชนไม่ถูกต้อง (ต้องมี 13 หลัก)', 'The national ID number is not valid (13 digits required)');
    if ($f['birth_date'] !== '' && (!($tb = strtotime($f['birth_date'])) || $tb > time() || $tb < strtotime('1930-01-01'))) $errors['birth_date'] = t('วันเกิดไม่ถูกต้อง', 'The date of birth is not valid');
    if ($f['gpa'] !== '' && (!is_numeric($f['gpa']) || (float)$f['gpa'] < 0 || (float)$f['gpa'] > 4)) $errors['gpa'] = t('เกรดเฉลี่ยต้องอยู่ระหว่าง 0.00 – 4.00', 'The GPA must be between 0.00 and 4.00');
    if ($f['program_id'] !== '' && !in_array((int)$f['program_id'], array_column($programs, 'id'), true)) $errors['program_id'] = t('กรุณาเลือกสาขา', 'Please choose a programme');
    $nameRe = "/^[A-Za-z][A-Za-z .'-]{0,99}$/";
    if (!$fg) foreach (['name_en_first' => 'ชื่อ (อังกฤษ)|First name', 'name_en_last' => 'นามสกุล (อังกฤษ)|Last name'] as $k => $l) {
        [$lth, $len] = explode('|', $l);
        if ($f[$k] !== '' && !preg_match($nameRe, $f[$k])) $errors[$k] = t($lth . 'ต้องเป็นตัวอักษรภาษาอังกฤษ', $len . ' must use English letters only');
    } else foreach (['first_name' => ['f_given', 'Given name'], 'last_name' => ['f_family', 'Family name']] as $k => [$pk, $l])
        if ($f[$k] !== '' && !preg_match($nameRe, $f[$k])) $errors[$pk] = t($l . ' ต้องเป็นตัวอักษรภาษาอังกฤษ (ตามหนังสือเดินทาง)', $l . ' must use English letters only (as in your passport)');
    if (!option_valid('blood', $f['blood_type'])) $errors['blood_type'] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
    if ($f['gender'] !== '' && !in_array($f['gender'], ['ชาย', 'หญิง'], true)) $errors['gender'] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
    foreach (['first_name' => 100, 'last_name' => 100, 'monk_name' => 100, 'monk_temple' => 190, 'monk_preceptor' => 190, 'lay_first_name' => 100, 'lay_last_name' => 100, 'monk_temple_province' => 100, 'monk_temple_addr' => 255, 'monk_stay_note' => 255, 'special_needs_note' => 255, 'monk_rank' => 100, 'monk_duty_note' => 190, 'monk_consent_name' => 190, 'nationality' => 80, 'ethnicity' => 60, 'religion' => 60, 'line_id' => 60, 'chronic_disease' => 255, 'father_name' => 190, 'mother_name' => 190, 'school' => 190, 'contact_name' => 190, 'contact_relation' => 60, 'birth_place' => 100, 'home_line' => 200, 'home_city' => 100, 'home_postal' => 20, 'sponsor_name' => 190, 'english_score' => 30, 'grade_text' => 40] as $k => $max)
        if (mb_strlen($f[$k]) > $max) $errors[$k === 'first_name' && $fg ? 'f_given' : ($k === 'last_name' && $fg ? 'f_family' : ($k === 'school' && $fg ? 'school_f' : ($k === 'nationality' && $fg ? 'nationality_f' : $k)))] = t("ยาวเกินไป (ไม่เกิน $max ตัวอักษร)", "Too long (maximum $max characters)");
    if ($f['line_id'] !== '' && !preg_match('/^[A-Za-z0-9._@+-]{2,60}$/', $f['line_id'])) $errors['line_id'] = t('LINE ID ใช้ได้เฉพาะ A-Z 0-9 . _ - @', 'LINE / WhatsApp ID may only use A-Z 0-9 . _ - @ +');
    foreach (['naktham' => 'naktham', 'parian' => 'parian', 'nikaya' => 'nikaya', 'monk_stay' => 'monk_stay', 'monk_travel' => 'monk_travel', 'special_needs' => 'special', 'monk_duty' => 'monk_duty'] as $og => $grp) if (!option_valid($grp, $f[$og])) $errors[$og] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
    if ($f['monk_ordain_date'] !== '' && (!($to = strtotime($f['monk_ordain_date'])) || $to > time() || $to < strtotime('1930-01-01') || ($f['birth_date'] !== '' && strtotime($f['birth_date']) && $to < strtotime($f['birth_date'])))) $errors['monk_ordain_date'] = t('วันที่บรรพชา/อุปสมบทไม่ถูกต้อง (ต้องไม่อยู่ในอนาคตและไม่ก่อนวันเกิด)', 'The ordination date is not valid (it cannot be in the future or before your date of birth)');
    if ($f['monk_vassa'] !== '' && (!ctype_digit($f['monk_vassa']) || (int)$f['monk_vassa'] > 99)) $errors['monk_vassa'] = t('พรรษาต้องเป็นตัวเลข 0–99', 'Years as a monk (vassa) must be a number from 0 to 99');
    if ($f['contact_email'] !== '' && !filter_var($f['contact_email'], FILTER_VALIDATE_EMAIL)) $errors['contact_email'] = t('รูปแบบอีเมลไม่ถูกต้อง', 'The e-mail address is not valid');
    $addrKeys = $fg ? [['cur', 'th']] : [['reg', 'reg'], ['cur', 'cur']];
    foreach ($addrKeys as [$pf, $pn]) {
        $v = []; foreach (ADDR_PARTS as $pt) $v[$pt] = $f["{$pf}_$pt"];
        $need = $submit && (!$fg || $f['in_thailand'] === '1');   // ต่างชาติ: ที่อยู่ในไทยบังคับเฉพาะผู้ที่พำนักในไทยแล้ว
        foreach (address_errors($v, $need) as $pt => $m) $errors["{$pn}_$pt"] = $m;
    }
    if ($fg) {
        foreach (['birth_country' => 'birth_country', 'nationality' => 'nationality_f', 'home_country' => 'home_country', 'prev_country' => 'prev_country'] as $k => $pk)
            if (!country_valid($f[$k])) $errors[$pk] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
        foreach (['prev_edu_level' => 'edu_level', 'visa_type' => 'visa', 'english_test' => 'english', 'thai_level' => 'thai', 'funding' => 'funding'] as $k => $g) if (!option_valid($g, $f[$k])) $errors[$k] = t('ตัวเลือกไม่ถูกต้อง', 'Invalid choice');
        if ($f['passport_no'] !== '' && !preg_match('/^[A-Z0-9]{6,15}$/', $f['passport_no'])) $errors['passport_no'] = t('เลขหนังสือเดินทางต้องเป็นตัวอักษร/ตัวเลข 6–15 ตัว', 'The passport number must be 6–15 letters or digits');
        foreach (['passport_expiry' => t('วันหมดอายุหนังสือเดินทาง', 'passport expiry date'), 'visa_expiry' => t('วันหมดอายุวีซ่า', 'visa expiry date')] as $k => $l)
            if ($f[$k] !== '' && (!($tx = strtotime($f[$k])) || $tx < strtotime('2000-01-01') || $tx > strtotime('+30 years'))) $errors[$k] = t('รูปแบบ' . $l . 'ไม่ถูกต้อง', 'The ' . $l . ' is not valid');
        if ($f['visa_no'] !== '' && !preg_match('/^[A-Za-z0-9][A-Za-z0-9 \/-]{4,24}$/', $f['visa_no'])) $errors['visa_no'] = t('เลขวีซ่าต้องเป็นตัวอักษร/ตัวเลข 5–25 ตัว', 'The visa number must be 5–25 letters or digits');
        if ($f['grad_year'] !== '' && (!preg_match('/^\d{4}$/', $f['grad_year']) || (int)$f['grad_year'] < 1950 || (int)$f['grad_year'] > (int)date('Y') + 1)) $errors['grad_year'] = t('ปีที่สำเร็จการศึกษา (ค.ศ.) ไม่ถูกต้อง', 'The graduation year is not valid');
    }

    // ---- ตรวจไฟล์ที่อัปโหลดใหม่ ----
    $newFiles = [];
    foreach ($docs as $key => $d) {
        $fi = $_FILES[$key] ?? null;
        if (!$fi || $fi['error'] === UPLOAD_ERR_NO_FILE) continue;
        if ($fi['error'] !== UPLOAD_ERR_OK) { $errors[$key] = t('อัปโหลดไม่สำเร็จ (ไฟล์อาจใหญ่เกินไป)', 'Upload failed (the file may be too large)'); continue; }
        if ($fi['size'] > $maxBytes) { $errors[$key] = t('ไฟล์ต้องมีขนาดไม่เกิน ', 'The file must not exceed ') . cfg('upload.max_mb', 5) . ' MB'; continue; }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fi['tmp_name']);
        if (!isset($d['mimes'][$mime])) { $errors[$key] = t('ชนิดไฟล์ไม่ถูกต้อง (รับเฉพาะ ', 'Invalid file type (accepted: ') . $d['hint'] . ')'; continue; }
        $newFiles[$key] = [$fi['tmp_name'], $d['mimes'][$mime]];
    }

    // ---- เงื่อนไขเพิ่มเติมตอนกด "ส่งใบสมัคร" ----
    if ($submit) {
        if (!cycle_open()) $errors['_'] = t('ขณะนี้ไม่อยู่ในช่วงรับสมัคร (', 'Applications are currently closed (open ') . thai_date(cfg('cycle.open')) . ' – ' . thai_date(cfg('cycle.close')) . ')';
        $need = [
            'prefix' => [t('คำนำหน้า', 'title'), $fg ? 'prefix_f' : 'prefix'], 'gender' => [t('เพศ', 'gender'), 'gender'], 'birth_date' => [t('วันเกิด', 'date of birth'), 'birth_date'], 'religion' => [t('ศาสนา', 'religion'), 'religion'], 'blood_type' => [t('กรุ๊ปเลือด', 'blood group'), 'blood_type'], 'chronic_disease' => [t('โรคประจำตัว (ถ้าไม่มีให้ระบุ “ไม่มี”)', 'chronic illness (enter "None" if you have none)'), 'chronic_disease'],
            'phone' => [t('เบอร์โทรศัพท์', 'phone number'), 'phone'],
            'father_name' => [t('ชื่อบิดา (ถ้าไม่ทราบ/ถึงแก่กรรม ให้ระบุ “-”)', 'father\'s name (enter "-" if unknown or deceased)'), 'father_name'],
            'mother_name' => [t('ชื่อมารดา (ถ้าไม่ทราบ/ถึงแก่กรรม ให้ระบุ “-”)', 'mother\'s name (enter "-" if unknown or deceased)'), 'mother_name'],
            'contact_name' => [t('ชื่อผู้ปกครองหรือบุคคลที่ติดต่อได้', 'name of your guardian / contact person'), 'contact_name'],
            'contact_relation' => [t('ความสัมพันธ์ของผู้ติดต่อ', 'relationship of the contact person'), 'contact_relation'],
            'contact_phone' => [t('เบอร์โทรผู้ติดต่อ', 'phone number of the contact person'), 'contact_phone'],
            'school' => [t('สถานศึกษาเดิม', 'previous school'), $fg ? 'school_f' : 'school'], 'program_id' => [t('สาขาวิชา', 'programme'), 'program_id'],
        ];
        if (!$fg) $need += ['prev_edu_level' => [t('ระดับการศึกษาที่จบ', 'level of education completed'), 'prev_edu_level_t'], 'grad_year' => [t('ปีที่จบการศึกษา (พ.ศ.)', 'graduation year'), 'grad_year_t']];
        if (!$fg) $need += ['first_name' => [t('ชื่อ', 'first name'), 'first_name'], 'last_name' => [t('นามสกุล', 'last name'), 'last_name'], 'name_en_first' => [t('ชื่อภาษาอังกฤษ', 'first name (English)'), 'name_en_first'], 'name_en_last' => [t('นามสกุลภาษาอังกฤษ', 'last name (English)'), 'name_en_last'],
            'national_id' => [t('เลขบัตรประชาชน', 'national ID number'), 'national_id'], 'nationality' => [t('สัญชาติ', 'nationality'), 'nationality'], 'ethnicity' => [t('เชื้อชาติ', 'ethnicity'), 'ethnicity'], 'gpa' => [t('เกรดเฉลี่ย', 'GPA'), 'gpa']];
        else $need += ['first_name' => ['Given name', 'f_given'], 'last_name' => ['Family name', 'f_family'], 'nationality' => ['nationality', 'nationality_f'], 'birth_country' => ['country of birth', 'birth_country'], 'passport_no' => ['passport number', 'passport_no'], 'passport_expiry' => ['passport expiry date', 'passport_expiry'],
            'home_line' => ['home address', 'home_line'], 'home_city' => ['city / state', 'home_city'], 'home_country' => ['home country', 'home_country'], 'prev_edu_level' => ['level of previous education', 'prev_edu_level'], 'prev_country' => ['country of the school', 'prev_country'],
            'grad_year' => ['graduation year', 'grad_year'], 'grade_text' => ['grade / GPA (with scale)', 'grade_text'], 'english_test' => ['English proficiency', 'english_test'], 'thai_level' => ['Thai-language level', 'thai_level'], 'funding' => ['source of funding', 'funding'], 'contact_email' => ['e-mail of the contact person', 'contact_email']];
        if ($isMonk && !$isNovice) $need += ['monk_vassa' => [t('พรรษา', 'years as a monk (vassa)'), 'monk_vassa']];
        if ($isMonk) $need += ['monk_name' => [t('ฉายา', 'monastic name'), 'monk_name'], 'monk_temple' => [t('วัดที่สังกัด', 'temple'), 'monk_temple'],             'lay_first_name' => [t('ชื่อเดิมก่อนบวช', 'lay first name (before ordination)'), 'lay_first_name'], 'lay_last_name' => [t('นามสกุลเดิมก่อนบวช', 'lay surname (before ordination)'), 'lay_last_name'], 'monk_ordain_date' => [t('วันที่บรรพชา/อุปสมบท', 'ordination date'), 'monk_ordain_date'],
            'monk_preceptor' => [t('พระอุปัชฌาย์ (ชื่อและสังกัด)', 'preceptor (name and affiliation)'), 'monk_preceptor'], 'monk_temple_province' => [t('จังหวัดที่ตั้งวัด', 'province / state of the temple'), 'monk_temple_province'], 'monk_temple_addr' => [t('ที่อยู่วัดที่จำพรรษา', 'address of the temple where you stay'), 'monk_temple_addr']];
        if ($isNovice) $need += ['monk_consent_name' => [t('ชื่อผู้ปกครองที่ให้ความยินยอม', 'name of the consenting guardian'), 'monk_consent_name'], 'monk_consent_phone' => [t('เบอร์โทรผู้ปกครอง', 'guardian phone number'), 'monk_consent_phone']];
        if ($fg && $f['in_thailand'] === '') $errors['in_thailand'] = t('กรุณาเลือก', 'Please choose an option');
        if ($fg && $f['in_thailand'] === '1') $need += ['visa_type' => ['visa type', 'visa_type'], 'visa_expiry' => ['visa expiry date', 'visa_expiry']];
        foreach ($need as $k => [$label, $ek]) if ($f[$k] === '' && !isset($errors[$ek])) $errors[$ek] = t("กรุณากรอก{$label}", "Please enter: {$label}");
        if ($fg && $f['passport_expiry'] !== '' && !isset($errors['passport_expiry']) && strtotime($f['passport_expiry']) < strtotime('+6 months')) $errors['passport_expiry'] = 'Your passport must be valid for at least 6 more months';
        foreach ($docs as $key => $d) {
            if (!doc_required($d, $f['prefix'], $nameChanged, $f['in_thailand'] === '1')) continue;
            if (empty($app[$d['col']]) && !isset($newFiles[$key]) && !isset($errors[$key])) $errors[$key] = t('กรุณาแนบ' . $d['label'], 'Please attach: ' . doc_label($d));
        }
        foreach (['chk1', 'chk2', 'chk3', 'chk4'] as $c) if (empty($_POST[$c])) { $errors['checklist'] = t('กรุณาตรวจสอบและติ๊กรายการ “ตรวจสอบก่อนยื่นสมัคร” ให้ครบทั้ง 4 ข้อ', 'Please read and tick all 4 items in the "Check before you apply" list'); break; }
        if (empty($_POST['consent'])) $errors['consent'] = t('กรุณายอมรับนโยบายข้อมูลส่วนบุคคล', 'Please accept the personal data policy');
        // กันเลขบัตร/หนังสือเดินทางซ้ำกับผู้สมัครคนอื่น
        if ($f['national_id'] !== '' && !isset($errors['national_id'])) {
            $dup = row('SELECT id FROM applications WHERE national_id_hash=? AND id<>? AND status<>"draft"', [hash_value($f['national_id']), $app['id']]);
            if ($dup) $errors['national_id'] = t('เลขบัตรประชาชนนี้ถูกใช้สมัครแล้ว หากเป็นความผิดพลาดโปรดติดต่อเจ้าหน้าที่', 'This national ID number has already been used to apply. If this is a mistake, please contact the staff.');
        }
        if ($fg && $f['passport_no'] !== '' && !isset($errors['passport_no'])) {
            $dup = row('SELECT id FROM applications WHERE passport_hash=? AND id<>? AND status<>"draft"', [hash_value('passport|' . $f['passport_no']), $app['id']]);
            if ($dup) $errors['passport_no'] = 'This passport number has already been used to apply. If this is a mistake, please contact the staff.';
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
            if (!move_uploaded_file($tmp, "$dir/$name")) { $errors[$key] = t('บันทึกไฟล์ไม่สำเร็จ', 'Could not save the file'); continue; }
            if (!empty($app[$docs[$key]['col']])) @unlink("$dir/" . basename($app[$docs[$key]['col']]));
            $set[] = $docs[$key]['col'] . '=?';
            $par[] = $name;
        }
    }

    if (!$errors) {
        $curAddr = []; foreach (ADDR_PARTS as $pt) $curAddr[$pt] = $f["cur_$pt"];
        $cols = ['applicant_type' => $type];   // คอลัมน์ที่บันทึก (ชื่อคอลัมน์ => ค่า)
        foreach (['name_en_first', 'name_en_last', 'gender', 'nationality', 'ethnicity', 'religion', 'monk_name', 'monk_temple', 'monk_preceptor', 'lay_first_name', 'lay_last_name', 'monk_temple_province', 'monk_temple_addr', 'monk_stay', 'monk_stay_note', 'monk_travel', 'naktham', 'parian', 'nikaya', 'line_id', 'blood_type', 'chronic_disease', 'father_name', 'mother_name', 'contact_name', 'contact_relation', 'contact_phone', 'contact_email',
                  'birth_country', 'birth_place', 'visa_type', 'visa_no', 'home_line', 'home_city', 'home_postal', 'home_country', 'prev_edu_level', 'prev_country', 'grad_year', 'grade_text', 'english_test', 'english_score', 'thai_level', 'funding', 'sponsor_name', 'special_needs', 'special_needs_note'] as $k) $cols[$k] = $f[$k];
        if ($f['special_needs'] === '' || $f['special_needs'] === 'None') $cols['special_needs_note'] = '';
        $cols['monk_vassa'] = $isMonk && !$isNovice && $f['monk_vassa'] !== '' ? (int)$f['monk_vassa'] : null;
        $cols['monk_ordain_date'] = $isMonk && $f['monk_ordain_date'] !== '' ? $f['monk_ordain_date'] : null;
        foreach (['monk_rank', 'monk_duty', 'monk_duty_note'] as $mk) $cols[$mk] = ($isMonk && !$isNovice) ? $f[$mk] : '';   // สมณศักดิ์/ตำแหน่ง: เฉพาะพระภิกษุ
        if ($cols['monk_duty'] === '') $cols['monk_duty_note'] = '';
        $cols['monk_consent_name'] = $isNovice ? $f['monk_consent_name'] : ''; $cols['monk_consent_phone'] = $isNovice ? $f['monk_consent_phone'] : '';
        if (!$isMonk) foreach (['monk_stay', 'monk_stay_note', 'monk_travel', 'monk_name', 'monk_temple', 'monk_preceptor', 'lay_first_name', 'lay_last_name', 'monk_temple_province', 'monk_temple_addr', 'naktham', 'parian', 'nikaya'] as $mk) $cols[$mk] = '';
        $cols['passport_no'] = $f['passport_no'] !== '' ? enc_value($f['passport_no']) : '';
        $cols['passport_hash'] = $f['passport_no'] !== '' ? hash_value('passport|' . $f['passport_no']) : null;
        $cols['passport_expiry'] = $f['passport_expiry'] ?: null; $cols['visa_expiry'] = $f['visa_expiry'] ?: null;
        $cols['in_thailand'] = $f['in_thailand'] === '1' ? 1 : 0;
        foreach (['reg', 'cur'] as $pf) foreach (ADDR_PARTS as $pt) $cols["{$pf}_$pt"] = $f["{$pf}_$pt"];
        $cols += ['prefix' => $f['prefix'], 'first_name' => $f['first_name'], 'last_name' => $f['last_name'],
            'national_id_enc' => $f['national_id'] !== '' ? enc_value($f['national_id']) : null, 'national_id_hash' => $f['national_id'] !== '' ? hash_value($f['national_id']) : null,
            'birth_date' => $f['birth_date'] ?: null, 'phone' => $f['phone'], 'address' => address_compose($curAddr), 'school' => $f['school'],
            'gpa' => $f['gpa'] !== '' ? number_format((float)$f['gpa'], 2, '.', '') : null, 'program_id' => $f['program_id'] !== '' ? (int)$f['program_id'] : null, 'name_changed' => $nameChanged ? 1 : 0, 'updated_at' => now()];
        foreach ($cols as $c => $v) { $set[] = "$c=?"; $par[] = $v; }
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
            $prog = row('SELECT * FROM programs WHERE id=?', [$fresh['program_id']]);
            [$s, $h, $t] = mail_submitted($user, $fresh, $prog ? lang_scope(user_lang($user), fn() => prog_name($prog)) : null);
            $sent = send_mail($user['email'], $user['full_name'], $s, $h, $t);
            flash('success', t('ส่งใบสมัครเรียบร้อยแล้ว เลขที่ใบสมัครของท่านคือ ', 'Your application has been submitted. Your application number is ') . $appNo . ($sent ? t(' (ส่งอีเมลยืนยันแล้ว)', ' (a confirmation e-mail has been sent)') : t(' (ส่งอีเมลยืนยันไม่สำเร็จ แต่ใบสมัครถูกบันทึกแล้ว)', ' (the confirmation e-mail could not be sent, but your application is saved)')));
            redirect('dashboard.php');
        }
        flash('success', t('บันทึกร่างเรียบร้อยแล้ว ท่านกลับมากรอกต่อได้ทุกเมื่อ', 'Your draft has been saved. You can come back and continue at any time.'), t('บันทึกร่างแล้ว', 'Draft saved'));
        redirect('apply.php');
    }
    // มี error → แจ้งผ่าน SweetAlert และแสดงใต้ช่อง
    flash('error', $errors['_'] ?? t('กรุณาตรวจสอบข้อมูลที่ขึ้นข้อความสีแดง แล้วลองอีกครั้ง', 'Please check the fields marked in red and try again.'), t('ข้อมูลยังไม่ถูกต้อง', 'Some information is not valid'));
}

$pageTitle = t('ใบสมัคร', 'Application');
require __DIR__ . '/partials/header.php';
$err = fn($k) => field_err($errors, $k);
$req = '<span class="text-[#B3261E]">*</span>';
$fg = $type === 'foreign';
$docSets = ['thai' => application_docs('thai'), 'foreign' => application_docs('foreign')];
$labelOf = fn(string $for, string $th, string $en, bool $r = true) => '<label class="font-semibold" for="' . e($for) . '">' . e(t($th, $en)) . ($r ? ' ' . $req : '') . '</label>';
$text = fn(string $id, string $name, string $val, string $extra = '') => '<input class="' . INPUT_CLS . '" id="' . e($id) . '" name="' . e($name) . '" value="' . e($val) . '" ' . $extra . '>';
$gradShow = $fg ? $f['grad_year'] : (isset($gyBE) ? $gyBE : ($f['grad_year'] !== '' ? (string)((int)$f['grad_year'] + 543) : ''));
$isMonkNow = is_monk_prefix($f['prefix']); $isNoviceNow = is_novice_prefix($f['prefix']);
$ordNow = is_post() && isset($ord) ? $ord : ($isNoviceNow ? 'novice' : ($isMonkNow ? 'monk' : ($f['prefix'] !== '' ? 'lay' : '')));
$sec = fn(int $n, string $th, string $en, string $sth = '', string $sen = '') => '<header class="fsec-h"><span class="fsec-no" aria-hidden="true">' . $n . '</span><div><h3>' . e(t("ส่วนที่ $n · $th", "Part $n · $en")) . '</h3>' . ($sth !== '' ? '<p>' . e(t($sth, $sen)) . '</p>' : '') . '</div></header>';
$subh = fn(string $label, string $after = '') => '<h4 class="fsub-h">' . e($label) . $after . '</h4>';
$toc = [[1, t('สถานภาพ', 'Status')], [2, t('ข้อมูลส่วนบุคคล', 'Personal')], [3, t('ติดต่อ', 'Contact')], [4, t('ที่อยู่', 'Address')], [5, t('ครอบครัว', 'Family')], [6, t('การศึกษา', 'Education')], [7, t('เอกสาร', 'Documents')], [8, t('ยืนยัน', 'Confirm')]];
?>
<div class="max-w-5xl mx-auto px-4 py-8">
  <h2 class="text-2xl font-bold text-maroon"><?= e(t('ใบสมัครเข้าศึกษา ปีการศึกษา ๒๕๗๐', 'Application for admission — academic year 2027 (B.E. 2570)')) ?></h2>
  <p class="text-muted mb-3"><?= e(t('บันทึกร่างไว้ก่อนได้ ยังไม่ต้องกรอกให้ครบ เมื่อพร้อมแล้วจึงกด “ส่งใบสมัคร”', 'You can save a draft first without completing everything. When you are ready, press "Submit application".')) ?></p>
  <div class="form-meta">
    <nav class="form-toc" aria-label="<?= e(t('สารบัญแบบฟอร์ม', 'Form sections')) ?>"><?php foreach ($toc as [$tn, $tl]): ?><a href="#sec-<?= $tn ?>" data-toc="<?= $tn ?>"><span><?= $tn ?></span><?= e($tl) ?></a><?php endforeach; ?></nav>
    <p class="req-legend"><b class="text-[#B3261E]" aria-hidden="true">*</b> <?= e(t('= จำเป็นต้องกรอก', '= required')) ?></p>
  </div>

  <?php if ($app['status'] === 'revision'): ?>
    <div class="mb-5 rounded-xl border-l-8 border-[#1F5E8C] bg-[#E8F1F8] p-4">
      <b><?= e(t('เจ้าหน้าที่แจ้งให้แก้ไขเอกสาร', 'The staff have asked you to correct your documents')) ?></b>
      <?php $last = row('SELECT note FROM status_history WHERE application_id=? AND status="revision" ORDER BY id DESC LIMIT 1', [$app['id']]); ?>
      <p class="mt-1 whitespace-pre-line"><?= e($last['note'] ?? '') ?></p>
    </div>
  <?php endif; ?>
  <?php if (!cycle_open()): ?>
    <div class="mb-5 rounded-xl border-l-8 border-saffron bg-[#FFF5DB] p-4"><?= e(t('ขณะนี้อยู่นอกช่วงรับสมัคร (', 'Applications are currently closed (open ')) . e(thai_date(cfg('cycle.open'))) ?> – <?= e(thai_date(cfg('cycle.close'))) ?><?= e(t(') ท่านบันทึกร่างได้ แต่ยังส่งใบสมัครไม่ได้', '). You can save a draft but cannot submit yet.')) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="space-y-6" data-lock novalidate data-fields>
    <?= csrf_field() ?>

    <section class="<?= CARD_CLS ?>" data-anim id="sec-1">
      <?= $sec(1, 'สถานภาพและประเภทผู้สมัคร', 'Status and type of applicant', 'เลือกสถานภาพก่อน แล้วจึงเลือกประเภทผู้สมัคร', 'Choose your status first, then your type of applicant') ?>
      <?= $subh(t('1.1 สถานภาพ (สมณเพศ)', '1.1 Status')) ?>
      <div id="ordination-card">
      <p class="text-sm text-muted mb-3"><?= e(t('เลือกให้ตรงกับสมณเพศของท่าน แบบฟอร์มด้านล่างจะปรับตามที่เลือก (ใช้ได้ทั้งผู้สมัครสัญชาติไทยและต่างชาติ)', 'Choose the one that matches you; the form below adapts to it (for Thai and international applicants).')) ?></p>
      <div class="grid sm:grid-cols-3 gap-3" role="radiogroup" aria-label="<?= e(t('สถานภาพ', 'Status')) ?>">
        <?php foreach ([['lay', t('คฤหัสถ์ (ฆราวาส)', 'Layperson'), t('ผู้ที่ไม่ได้บวช ใช้คำนำหน้า นาย / นาง / นางสาว', 'Not ordained'), 'user'], ['novice', t('สามเณร', 'Novice (Samanera)'), t('ต้องมีผู้ปกครองให้ความยินยอม ไม่ต้องกรอกพรรษา', 'Needs a guardian\'s consent; no years as a monk'), 'heart'], ['monk', t('พระภิกษุ', 'Monk (Bhikkhu)'), t('กรอกฉายา วัดที่สังกัด พรรษา และพระอุปัชฌาย์', 'Monastic name, temple, years (vassa) and preceptor'), 'award']] as [$ov, $ol, $od, $oi]): ?>
        <label class="flex items-start gap-3 rounded-xl border-2 p-4 cursor-pointer has-[:checked]:border-[#B0006A] has-[:checked]:bg-[#FDF6FA] border-line">
          <input type="radio" name="ordination" value="<?= $ov ?>" class="mt-1 h-5 w-5" <?= $ordNow === $ov ? 'checked' : '' ?>>
          <span><b><?= icon($oi) ?> <?= e($ol) ?></b><br><span class="text-sm text-muted"><?= e($od) ?></span></span>
        </label>
        <?php endforeach; ?>
      </div>
      <?= $err('ordination') ?>
      </div>
      <?= $subh(t('1.2 ประเภทผู้สมัคร', '1.2 Type of applicant')) ?>
      <div class="grid sm:grid-cols-2 gap-3" role="radiogroup" aria-label="<?= e(t('ประเภทผู้สมัคร', 'Type of applicant')) ?>">
        <label class="flex items-start gap-3 rounded-xl border-2 p-4 cursor-pointer has-[:checked]:border-[#B0006A] has-[:checked]:bg-[#FDF6FA] border-line">
          <input type="radio" name="applicant_type" value="thai" class="mt-1 h-5 w-5" <?= !$fg ? 'checked' : '' ?>>
          <span><b><?= e(t('ผู้สมัครสัญชาติไทย', 'Thai national')) ?></b><br><span class="text-sm text-muted"><?= e(t('ใช้เลขบัตรประชาชน 13 หลัก และเอกสารตามประกาศ 8 รายการ', 'Uses the 13-digit national ID number and the 8 documents listed in the announcement')) ?></span></span>
        </label>
        <label class="flex items-start gap-3 rounded-xl border-2 p-4 cursor-pointer has-[:checked]:border-[#B0006A] has-[:checked]:bg-[#FDF6FA] border-line">
          <input type="radio" name="applicant_type" value="foreign" class="mt-1 h-5 w-5" <?= $fg ? 'checked' : '' ?>>
          <span><b><?= e(t('ผู้สมัครต่างชาติ (International applicant)', 'International applicant')) ?></b><br><span class="text-sm text-muted"><?= e(t('ใช้หนังสือเดินทาง วีซ่า และเอกสารสำหรับผู้สมัครต่างชาติ — กรอกข้อมูลเป็นภาษาอังกฤษ', 'Uses your passport, visa details and the international applicant documents — please fill in the form in English')) ?></span></span>
        </label>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>" data-anim id="sec-2">
      <?= $sec(2, 'ข้อมูลส่วนบุคคล', 'Personal information', 'กรอกให้ตรงกับบัตรประชาชนหรือหนังสือเดินทาง', 'Enter exactly as on your ID card or passport') ?>
      <?= $subh(t('2.1 ชื่อและข้อมูลระบุตัวตน', '2.1 Name and identity')) ?>

      <div data-for="thai">
        <div class="grid sm:grid-cols-3 gap-4">
          <div data-prefix-wrap>
            <?= $labelOf('prefix', 'คำนำหน้า', 'Title') ?>
            <select class="<?= INPUT_CLS ?>" id="prefix" name="prefix" data-prefix>
              <option value=""><?= e(t('— เลือก —', '— Select —')) ?></option>
              <?php foreach (prefix_options('thai') as $pv => $pl): ?><option value="<?= e($pv) ?>" <?= !$fg && $f['prefix'] === $pv ? 'selected' : '' ?>><?= e($pl) ?></option><?php endforeach; ?>
            </select><?= $err('prefix') ?>
          </div>
          <div><label class="font-semibold" for="first_name"><?= e(t('ชื่อ', 'First name')) ?> <?= $req ?> <span class="font-normal text-muted"><?= e(t('(ภาษาไทย)', '(in Thai)')) ?></span></label>
            <?= $text('first_name', 'first_name', $fg ? '' : $f['first_name'], 'autocomplete="given-name"') ?><?= $err('first_name') ?></div>
          <div><label class="font-semibold" for="last_name"><?= e(t('นามสกุล', 'Last name')) ?> <?= $req ?> <span class="font-normal text-muted"><?= e(t('(ภาษาไทย)', '(in Thai)')) ?></span></label>
            <?= $text('last_name', 'last_name', $fg ? '' : $f['last_name'], 'autocomplete="family-name"') ?><?= $err('last_name') ?></div>
          <div class="sm:col-start-2"><label class="font-semibold" for="name_en_first">First name <?= $req ?> <span class="font-normal text-muted"><?= e(t('(ภาษาอังกฤษ)', '(in English)')) ?></span></label>
            <?= $text('name_en_first', 'name_en_first', $fg ? '' : $f['name_en_first'], 'autocapitalize="words" spellcheck="false" placeholder="Somying"') ?><?= $err('name_en_first') ?></div>
          <div><label class="font-semibold" for="name_en_last">Last name <?= $req ?> <span class="font-normal text-muted"><?= e(t('(ภาษาอังกฤษ)', '(in English)')) ?></span></label>
            <?= $text('name_en_last', 'name_en_last', $fg ? '' : $f['name_en_last'], 'autocapitalize="words" spellcheck="false" placeholder="Tadsorb"') ?><?= $err('name_en_last') ?></div>
        </div>
      </div>

      <div data-for="foreign" hidden>
        <div class="grid sm:grid-cols-3 gap-4">
          <div data-prefix-wrap>
            <?= $labelOf('prefix_f', 'คำนำหน้า', 'Title') ?>
            <select class="<?= INPUT_CLS ?>" id="prefix_f" name="prefix_f" data-prefix>
              <option value=""><?= e(t('— เลือก —', '— Select —')) ?></option>
              <?php foreach (prefix_options('foreign') as $pv => $pl): ?><option value="<?= e($pv) ?>" <?= $fg && $f['prefix'] === $pv ? 'selected' : '' ?>><?= e($pl) ?></option><?php endforeach; ?>
            </select><?= $err('prefix_f') ?>
          </div>
          <div><label class="font-semibold" for="f_given"><?= e(t('ชื่อ (ตามหนังสือเดินทาง)', 'Given name (as in passport)')) ?> <?= $req ?></label>
            <?= $text('f_given', 'f_given', $fg ? $f['first_name'] : '', 'autocomplete="given-name" autocapitalize="characters" spellcheck="false"') ?><?= $err('f_given') ?></div>
          <div><label class="font-semibold" for="f_family"><?= e(t('นามสกุล (ตามหนังสือเดินทาง)', 'Family name (as in passport)')) ?> <?= $req ?></label>
            <?= $text('f_family', 'f_family', $fg ? $f['last_name'] : '', 'autocomplete="family-name" autocapitalize="characters" spellcheck="false"') ?><?= $err('f_family') ?></div>
        </div>
      </div>

      <div id="monkBox" class="mt-4 rounded-xl border border-line bg-cream p-4" <?= $isMonkNow ? '' : 'hidden' ?>>
        <b class="text-maroon"><?= e(t('ข้อมูลบรรพชิต', 'Monastic information')) ?></b> <span class="text-sm text-muted"><?= e(t('(กรอกเมื่อเลือกคำนำหน้า พระ / สามเณร)', '(fill in if your title is Venerable / Novice)')) ?></span>
        <div class="grid sm:grid-cols-3 gap-4 mt-3">
          <div><?= $labelOf('monk_name', 'ฉายา', 'Monastic name') ?><?= $text('monk_name', 'monk_name', $f['monk_name']) ?><?= $err('monk_name') ?></div>
          <div><?= $labelOf('monk_temple', 'วัดที่สังกัด', 'Temple / monastery') ?><?= $text('monk_temple', 'monk_temple', $f['monk_temple']) ?><?= $err('monk_temple') ?></div>
          <div data-monk-only><?= $labelOf('monk_vassa', 'พรรษา', 'Years as a monk (vassa)') ?><?= $text('monk_vassa', 'monk_vassa', $f['monk_vassa'], 'inputmode="numeric" maxlength="2" placeholder="0 – 99"') ?><?= $err('monk_vassa') ?></div>
          <div><?= $labelOf('lay_first_name', 'ชื่อเดิมก่อนบวช', 'Lay first name (before ordination)') ?><?= $text('lay_first_name', 'lay_first_name', $f['lay_first_name'], 'maxlength="100"') ?><?= $err('lay_first_name') ?></div>
          <div><?= $labelOf('lay_last_name', 'นามสกุลเดิมก่อนบวช', 'Lay surname (before ordination)') ?><?= $text('lay_last_name', 'lay_last_name', $f['lay_last_name'], 'maxlength="100"') ?><?= $err('lay_last_name') ?></div>
          <div><?= $labelOf('monk_ordain_date', 'วันที่บรรพชา/อุปสมบท', 'Date of ordination') ?><input class="<?= INPUT_CLS ?>" type="date" id="monk_ordain_date" name="monk_ordain_date" value="<?= e($f['monk_ordain_date']) ?>"><?= $err('monk_ordain_date') ?></div>
          <div data-monk-only class="sm:col-span-3 grid sm:grid-cols-3 gap-4">
            <div><?= $labelOf('monk_rank', 'สมณศักดิ์ (ถ้ามี)', 'Ecclesiastical rank (if any)', false) ?><?= $text('monk_rank', 'monk_rank', $f['monk_rank'], 'maxlength="100" placeholder="' . e(t('เช่น พระครูสมุห์', 'e.g. Phra Khru Samuha')) . '"') ?><?= $err('monk_rank') ?></div>
            <div><?= $labelOf('monk_duty', 'ตำแหน่งทางปกครอง/หน้าที่ในวัด (ถ้ามี)', 'Post / role at the temple (if any)', false) ?><select class="<?= INPUT_CLS ?>" id="monk_duty" name="monk_duty"><?= option_html('monk_duty', $f['monk_duty']) ?></select><?= $err('monk_duty') ?></div>
            <div><?= $labelOf('monk_duty_note', 'ตำแหน่งอื่น/รายละเอียดเพิ่มเติม', 'Other post / details', false) ?><?= $text('monk_duty_note', 'monk_duty_note', $f['monk_duty_note'], 'maxlength="190"') ?><?= $err('monk_duty_note') ?></div>
          </div>
          <div class="sm:col-span-3"><?= $labelOf('monk_preceptor', 'พระอุปัชฌาย์ (ชื่อและสังกัด)', 'Preceptor (name and affiliation)') ?><?= $text('monk_preceptor', 'monk_preceptor', $f['monk_preceptor'], 'maxlength="190"') ?><?= $err('monk_preceptor') ?></div>
          <div class="sm:col-span-2"><?= $labelOf('monk_temple_addr', 'ที่อยู่วัดที่จำพรรษา', 'Address of the temple where you stay') ?><?= $text('monk_temple_addr', 'monk_temple_addr', $f['monk_temple_addr'], 'maxlength="255"') ?><?= $err('monk_temple_addr') ?></div>
          <div><?= $labelOf('monk_temple_province', 'จังหวัดที่ตั้งวัด', 'Province / state of the temple') ?><?= $text('monk_temple_province', 'monk_temple_province', $f['monk_temple_province'], 'maxlength="100"') ?><?= $err('monk_temple_province') ?></div>
        </div>
        <p class="text-sm font-semibold mt-4"><?= e(t('ที่พักและการเดินทาง', 'Accommodation and travel')) ?></p>
        <div class="grid sm:grid-cols-3 gap-4 mt-2">
          <div><?= $labelOf('monk_stay', 'ที่พักระหว่างศึกษา', 'Where you will stay while studying', false) ?><select class="<?= INPUT_CLS ?>" id="monk_stay" name="monk_stay"><?= option_html('monk_stay', $f['monk_stay']) ?></select><?= $err('monk_stay') ?></div>
          <div><?= $labelOf('monk_travel', 'การเดินทางมารายงานตัว/สอบ', 'How you will travel here', false) ?><select class="<?= INPUT_CLS ?>" id="monk_travel" name="monk_travel"><?= option_html('monk_travel', $f['monk_travel']) ?></select><?= $err('monk_travel') ?></div>
          <div><?= $labelOf('monk_stay_note', 'หมายเหตุที่พัก/การเดินทาง', 'Note on accommodation / travel', false) ?><?= $text('monk_stay_note', 'monk_stay_note', $f['monk_stay_note'], 'maxlength="255"') ?><?= $err('monk_stay_note') ?></div>
        </div>
        <div id="noviceBox" class="mt-4 rounded-lg border border-line bg-white p-3" <?= $isNoviceNow ? '' : 'hidden' ?>>
          <p class="font-semibold text-maroon"><?= e(t('ความยินยอมของผู้ปกครอง (สามเณร)', 'Guardian\'s consent (novice)')) ?></p>
          <div class="grid sm:grid-cols-2 gap-4 mt-2">
            <div><?= $labelOf('monk_consent_name', 'ชื่อ-สกุลผู้ปกครองที่ให้ความยินยอม', 'Name of the consenting parent / guardian') ?><?= $text('monk_consent_name', 'monk_consent_name', $f['monk_consent_name'], 'maxlength="190"') ?><?= $err('monk_consent_name') ?></div>
            <div><?= $labelOf('monk_consent_phone', 'เบอร์โทรผู้ปกครอง', 'Guardian phone number') ?><?= $text('monk_consent_phone', 'monk_consent_phone', $f['monk_consent_phone'], 'inputmode="tel" maxlength="30"') ?><?= $err('monk_consent_phone') ?></div>
            <div class="sm:col-span-2"><?= $labelOf('guardian', 'หนังสือยินยอมจากผู้ปกครอง', 'Guardian\'s consent letter', false) ?>
              <input class="<?= INPUT_CLS ?> bg-white" type="file" id="guardian" name="guardian" accept="application/pdf,image/jpeg,image/png">
              <?php if (!empty($app['doc_guardian'])): ?><p class="text-sm text-[#17633A] mt-1"><?= icon('check') ?> <?= e(t('แนบแล้ว — ', 'Attached — ')) ?><a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=guardian')) ?>"><?= e(t('ดูไฟล์', 'view file')) ?></a></p><?php endif; ?><?= $err('guardian') ?></div>
          </div>
        </div>
        <p class="text-sm font-semibold mt-4"><?= e(t('ข้อมูลเพิ่มเติม (ไม่บังคับ)', 'Additional information (optional)')) ?></p>
        <div class="grid sm:grid-cols-3 gap-4 mt-2">
          <div><?= $labelOf('naktham', 'วุฒิทางธรรม (นักธรรม)', 'Naktham (Dhamma study) level', false) ?><select class="<?= INPUT_CLS ?>" id="naktham" name="naktham"><?= option_html('naktham', $f['naktham']) ?></select><?= $err('naktham') ?></div>
          <div><?= $labelOf('parian', 'เปรียญธรรม (บาลี)', 'Parian (Pali) level', false) ?><select class="<?= INPUT_CLS ?>" id="parian" name="parian"><?= option_html('parian', $f['parian']) ?></select><?= $err('parian') ?></div>
          <div><?= $labelOf('nikaya', 'นิกาย', 'Nikaya (order)', false) ?><select class="<?= INPUT_CLS ?>" id="nikaya" name="nikaya"><?= option_html('nikaya', $f['nikaya']) ?></select><?= $err('nikaya') ?></div>
          <div class="sm:col-span-3"><?= $labelOf('abbot', 'หนังสือรับรอง/อนุญาตจากเจ้าอาวาสหรือเจ้าคณะ', 'Letter of recommendation / permission from the abbot or Sangha official', false) ?>
            <input class="<?= INPUT_CLS ?> bg-white" type="file" id="abbot" name="abbot" accept="application/pdf,image/jpeg,image/png">
            <?php if (!empty($app['doc_abbot'])): ?><p class="text-sm text-[#17633A] mt-1"><?= icon('check') ?> <?= e(t('แนบแล้ว — ', 'Attached — ')) ?><a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=abbot')) ?>"><?= e(t('ดูไฟล์', 'view file')) ?></a></p><?php endif; ?><?= $err('abbot') ?></div>
        </div>
      </div>

      <div class="grid sm:grid-cols-2 gap-4 mt-4">
        <div class="sm:col-span-2" data-for="thai"><label class="font-semibold" id="national_id-l"><?= e(t('เลขบัตรประชาชน 13 หลัก', 'National ID number (13 digits)')) ?> <?= $req ?></label>
          <?= widget_nid('national_id', $f['national_id']) ?>
          <p class="text-sm text-muted mt-1"><?= e(t('รูปแบบ x-xxxx-xxxxx-xx-x · ใช้ยืนยันตัวตนเท่านั้น ระบบเข้ารหัสเก็บไว้ · วางเลขทั้งชุดลงในช่องแรกได้', 'Format x-xxxx-xxxxx-xx-x · used for identity verification only and stored encrypted · you can paste the whole number into the first box')) ?></p><?= $err('national_id') ?></div>
        <div><label class="font-semibold" for="birth_date"><?= e(t('วัน/เดือน/ปีเกิด', 'Date of birth')) ?> <?= $req ?></label>
          <input class="<?= INPUT_CLS ?>" type="date" id="birth_date" name="birth_date" autocomplete="bday" value="<?= e($f['birth_date']) ?>"><?= $err('birth_date') ?></div>
        <div><span class="font-semibold" id="gender-l"><?= e(t('เพศ', 'Gender')) ?> <?= $req ?></span>
          <div class="flex gap-6 mt-2" role="radiogroup" aria-labelledby="gender-l">
            <?php foreach (['ชาย' => t('ชาย', 'Male'), 'หญิง' => t('หญิง', 'Female')] as $gv => $gl): ?><label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="gender" value="<?= e($gv) ?>" class="h-5 w-5" <?= $f['gender'] === $gv ? 'checked' : '' ?>> <?= e($gl) ?></label><?php endforeach; ?>
          </div><?= $err('gender') ?></div>
      </div>

      <datalist id="dl-nat"><option value="ไทย"><option value="ลาว"><option value="เมียนมา"><option value="กัมพูชา"><option value="เวียดนาม"><option value="จีน"></datalist>
      <datalist id="dl-eth"><option value="ไทย"><option value="ไทใหญ่"><option value="ลาว"><option value="เมียนมา"><option value="จีน"></datalist>
      <datalist id="dl-rel"><?php foreach ($fg ? ['Buddhism', 'Christianity', 'Islam', 'Hinduism', 'Sikhism', 'Other'] : ['พุทธ', 'คริสต์', 'อิสลาม', 'ฮินดู', 'ซิกข์'] as $rv): ?><option value="<?= e($rv) ?>"><?php endforeach; ?></datalist>
      <div class="grid sm:grid-cols-3 gap-4 mt-4">
        <div data-for="thai"><?= $labelOf('nationality', 'สัญชาติ', 'Nationality') ?><input class="<?= INPUT_CLS ?>" id="nationality" name="nationality" list="dl-nat" value="<?= e($fg ? '' : $f['nationality']) ?>"><?= $err('nationality') ?></div>
        <div data-for="thai"><?= $labelOf('ethnicity', 'เชื้อชาติ', 'Ethnicity') ?><input class="<?= INPUT_CLS ?>" id="ethnicity" name="ethnicity" list="dl-eth" value="<?= e($f['ethnicity']) ?>"><?= $err('ethnicity') ?></div>
        <div data-for="foreign" hidden><?= $labelOf('nationality_f', 'สัญชาติ', 'Nationality (country)') ?><select class="<?= INPUT_CLS ?>" id="nationality_f" name="nationality_f"><?= country_options_html($fg ? $f['nationality'] : '') ?></select><?= $err('nationality_f') ?></div>
        <div data-for="foreign" hidden><?= $labelOf('birth_country', 'ประเทศที่เกิด', 'Country of birth') ?><select class="<?= INPUT_CLS ?>" id="birth_country" name="birth_country"><?= country_options_html($f['birth_country']) ?></select><?= $err('birth_country') ?></div>
        <div data-for="foreign" hidden><?= $labelOf('birth_place', 'เมือง/จังหวัดที่เกิด', 'City / town of birth', false) ?><?= $text('birth_place', 'birth_place', $f['birth_place']) ?><?= $err('birth_place') ?></div>
        <div><?= $labelOf('religion', 'ศาสนา', 'Religion') ?><input class="<?= INPUT_CLS ?>" id="religion" name="religion" list="dl-rel" value="<?= e($f['religion']) ?>"><?= $err('religion') ?></div>
      </div>

      <?= $subh(t('2.2 ข้อมูลสุขภาพและความต้องการพิเศษ', '2.2 Health and special needs')) ?>
      <div class="grid sm:grid-cols-3 gap-4">
        <div><?= $labelOf('blood_type', 'กรุ๊ปเลือด', 'Blood group') ?><select class="<?= INPUT_CLS ?>" id="blood_type" name="blood_type"><?= option_html('blood', $f['blood_type']) ?></select><?= $err('blood_type') ?></div>
        <div><?= $labelOf('special_needs', 'ความต้องการพิเศษ (ถ้ามี)', 'Special needs (if any)', false) ?><select class="<?= INPUT_CLS ?>" id="special_needs" name="special_needs"><?= option_html('special', $f['special_needs']) ?></select><?= $err('special_needs') ?></div>
        <div class="sm:col-span-2"><?= $labelOf('special_needs_note', 'รายละเอียดสิ่งอำนวยความสะดวกที่ต้องการ', 'Support you need (e.g. large-print exam paper, front seat)', false) ?><?= $text('special_needs_note', 'special_needs_note', $f['special_needs_note'], 'maxlength="255"') ?><?= $err('special_needs_note') ?></div>
        <div class="sm:col-span-2"><?= $labelOf('chronic_disease', 'โรคประจำตัว', 'Chronic illness / medical condition') ?><?= $text('chronic_disease', 'chronic_disease', $f['chronic_disease'], 'maxlength="255" placeholder="' . e(t('ถ้าไม่มีให้ระบุ “ไม่มี”', 'Enter "None" if you have none')) . '"') ?><p class="text-sm text-muted mt-1"><?= e(t('ใช้เพื่อการดูแลนิสิตเมื่อเจ็บป่วยหรือกรณีฉุกเฉินเท่านั้น (เป็นข้อมูลสุขภาพ — ระบบเปิดให้เฉพาะเจ้าหน้าที่ที่เกี่ยวข้อง)', 'Used only to look after you if you become ill or in an emergency (health data — visible only to authorised staff).')) ?></p><?= $err('chronic_disease') ?></div>
      </div>

      <div data-for="foreign" hidden class="mt-5 rounded-xl border border-line p-4">
        <b class="text-maroon"><?= e(t('หนังสือเดินทางและวีซ่า', 'Passport and visa')) ?></b>
        <div class="grid sm:grid-cols-2 gap-4 mt-3">
          <div><?= $labelOf('passport_no', 'เลขหนังสือเดินทาง', 'Passport number') ?><?= $text('passport_no', 'passport_no', $f['passport_no'], 'autocapitalize="characters" spellcheck="false" maxlength="15" autocomplete="off"') ?><p class="text-sm text-muted mt-1"><?= e(t('ตัวอักษร/ตัวเลข 6–15 ตัว · ระบบเข้ารหัสเก็บไว้', '6–15 letters or digits · stored encrypted')) ?></p><?= $err('passport_no') ?></div>
          <div><?= $labelOf('passport_expiry', 'วันหมดอายุหนังสือเดินทาง', 'Passport expiry date') ?><input class="<?= INPUT_CLS ?>" type="date" id="passport_expiry" name="passport_expiry" value="<?= e($f['passport_expiry']) ?>"><p class="text-sm text-muted mt-1"><?= e(t('ต้องมีอายุคงเหลืออย่างน้อย 6 เดือน', 'Must be valid for at least 6 more months')) ?></p><?= $err('passport_expiry') ?></div>
          <div class="sm:col-span-2"><span class="font-semibold" id="in_thailand-l"><?= e(t('ขณะนี้ท่านพำนักอยู่ในประเทศไทยหรือไม่', 'Are you currently in Thailand?')) ?> <?= $req ?></span>
            <div class="flex gap-6 mt-2" role="radiogroup" aria-labelledby="in_thailand-l">
              <label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="in_thailand" value="1" class="h-5 w-5" <?= $f['in_thailand'] === '1' && $fg ? 'checked' : '' ?>> <?= e(t('ใช่', 'Yes')) ?></label>
              <label class="inline-flex items-center gap-2 cursor-pointer"><input type="radio" name="in_thailand" value="0" class="h-5 w-5" <?= $fg && $f['in_thailand'] === '0' && ($app['applicant_type'] === 'foreign' || is_post()) ? 'checked' : '' ?>> <?= e(t('ไม่ใช่ (พำนักอยู่ต่างประเทศ)', 'No (I live abroad)')) ?></label>
            </div><?= $err('in_thailand') ?></div>
        </div>
        <div id="visaBox" class="grid sm:grid-cols-3 gap-4 mt-3" hidden>
          <div><?= $labelOf('visa_type', 'ประเภทวีซ่าปัจจุบัน', 'Current visa type') ?><select class="<?= INPUT_CLS ?>" id="visa_type" name="visa_type"><?= option_html('visa', $f['visa_type']) ?></select><?= $err('visa_type') ?></div>
          <div><?= $labelOf('visa_no', 'เลขวีซ่า', 'Visa number', false) ?><?= $text('visa_no', 'visa_no', $f['visa_no'], 'autocapitalize="characters" spellcheck="false"') ?><?= $err('visa_no') ?></div>
          <div><?= $labelOf('visa_expiry', 'วันหมดอายุวีซ่า', 'Visa expiry date') ?><input class="<?= INPUT_CLS ?>" type="date" id="visa_expiry" name="visa_expiry" value="<?= e($f['visa_expiry']) ?>"><?= $err('visa_expiry') ?></div>
        </div>
        <p class="text-sm text-muted mt-3"><?= e(t('ผู้ที่ยังไม่อยู่ในประเทศไทย: หลังผ่านการคัดเลือก มหาวิทยาลัยจะออกหนังสือตอบรับเพื่อใช้ขอวีซ่า Non-Immigrant ED', 'If you are not yet in Thailand: after admission the university issues an acceptance letter that you can use to apply for a Non-Immigrant ED visa.')) ?></p>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>" data-anim id="sec-3">
      <?= $sec(3, 'ข้อมูลติดต่อ', 'Contact details', 'ใช้สำหรับแจ้งผลและติดต่อกลับ', 'Used to send results and contact you') ?>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="font-semibold" for="phone-num"><?= e(t('โทรศัพท์มือถือ', 'Mobile phone')) ?> <?= $req ?></label>
          <?= widget_phone('phone', $f['phone']) ?><?= $err('phone') ?></div>
        <div><label class="font-semibold" for="acct-email"><?= e(t('อีเมล', 'E-mail')) ?></label>
          <input id="acct-email" class="<?= INPUT_CLS ?> bg-[#F6E9EF] font-bold text-maroon" value="<?= e($user['email']) ?>" readonly>
          <p class="text-sm text-muted mt-1"><?= e(t('อีเมลที่ยืนยันแล้วของบัญชี ใช้รับการแจ้งผล', 'The verified e-mail of your account; results are sent here')) ?></p></div>
        <div><label class="font-semibold" for="line_id"><?= e(t('LINE ID', 'LINE / WhatsApp ID')) ?> <span class="font-normal text-muted"><?= e(t('(ถ้ามี)', '(optional)')) ?></span></label>
          <input class="<?= INPUT_CLS ?>" id="line_id" name="line_id" autocomplete="off" autocapitalize="off" spellcheck="false" value="<?= e($f['line_id']) ?>"><?= $err('line_id') ?></div>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>" data-anim id="sec-4">
      <?= $sec(4, 'ที่อยู่', 'Address') ?>
      <div data-for="thai">
        <?= $subh(t('4.1 ที่อยู่ตามทะเบียนบ้าน', '4.1 Registered (house registration) address'), ' ' . $req) ?>
        <?= widget_address('reg', array_combine(ADDR_PARTS, array_map(fn($pt) => $f["reg_$pt"], ADDR_PARTS)), $errors) ?>
        <?= $subh(t('4.2 ที่อยู่ปัจจุบัน (ที่ติดต่อได้)', '4.2 Current address (where we can reach you)'), ' ' . $req) ?>
        <?= widget_address('cur', array_combine(ADDR_PARTS, array_map(fn($pt) => $fg ? '' : $f["cur_$pt"], ADDR_PARTS)), $errors, 'reg', $curSame) ?>
      </div>
      <div data-for="foreign" hidden>
        <h4 class="font-bold mt-3 mb-2"><?= e(t('ที่อยู่ในประเทศบ้านเกิด', 'Address in your home country')) ?> <?= $req ?></h4>
        <div class="grid sm:grid-cols-2 gap-4">
          <div class="sm:col-span-2"><?= $labelOf('home_line', 'บ้านเลขที่ ถนน', 'Street address') ?><?= $text('home_line', 'home_line', $f['home_line'], 'maxlength="200" autocomplete="address-line1"') ?><?= $err('home_line') ?></div>
          <div><?= $labelOf('home_city', 'เมือง/รัฐ/จังหวัด', 'City / state / province') ?><?= $text('home_city', 'home_city', $f['home_city'], 'maxlength="100" autocomplete="address-level2"') ?><?= $err('home_city') ?></div>
          <div><?= $labelOf('home_postal', 'รหัสไปรษณีย์', 'Postal / ZIP code', false) ?><?= $text('home_postal', 'home_postal', $f['home_postal'], 'maxlength="20" autocomplete="postal-code"') ?><?= $err('home_postal') ?></div>
          <div><?= $labelOf('home_country', 'ประเทศ', 'Country') ?><select class="<?= INPUT_CLS ?>" id="home_country" name="home_country" autocomplete="country-name"><?= country_options_html($f['home_country']) ?></select><?= $err('home_country') ?></div>
        </div>
        <div id="thaiAddrBox" class="mt-6" hidden>
          <h4 class="font-bold mb-2"><?= e(t('ที่พักในประเทศไทย', 'Address in Thailand')) ?> <?= $req ?></h4>
          <?= widget_address('th', array_combine(ADDR_PARTS, array_map(fn($pt) => $fg ? $f["cur_$pt"] : '', ADDR_PARTS)), $errors) ?>
        </div>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>" data-anim id="sec-5">
      <?= $sec(5, 'ข้อมูลครอบครัวและผู้ติดต่อ', 'Family and contact person') ?>
      <?= $subh(t('5.1 บิดาและมารดา', '5.1 Parents')) ?>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><?= $labelOf('father_name', 'ชื่อ-นามสกุลบิดา', "Father's full name") ?><?= $text('father_name', 'father_name', $f['father_name']) ?><?= $err('father_name') ?></div>
        <div><?= $labelOf('mother_name', 'ชื่อ-นามสกุลมารดา', "Mother's full name") ?><?= $text('mother_name', 'mother_name', $f['mother_name']) ?><?= $err('mother_name') ?></div>
      </div>
      <p class="text-sm text-muted mt-2"><?= e(t('ถ้าไม่ทราบหรือท่านถึงแก่กรรม ให้ระบุเครื่องหมาย “-” ในช่องชื่อ', 'If unknown or deceased, enter "-" in the name field.')) ?></p>
      <div class="mt-5 rounded-xl border border-line bg-cream p-4">
        <b class="text-maroon"><?= e(t('5.2 ผู้ปกครองหรือบุคคลที่สามารถติดต่อได้', '5.2 Guardian or contact person')) ?></b>
        <p class="text-sm text-muted"><?= e(t('บุคคลที่มหาวิทยาลัยติดต่อได้เมื่อไม่สามารถติดต่อท่านได้ หรือในกรณีฉุกเฉิน (อาจเป็นบิดา มารดา ผู้ปกครอง ญาติ ครู หรือเจ้าอาวาส)', 'Someone the university can reach if we cannot contact you, or in an emergency (a parent, guardian, relative, teacher or abbot).')) ?></p>
        <datalist id="dl-contact"><?php foreach ([t('บิดา', 'Father'), t('มารดา', 'Mother'), t('ผู้ปกครอง', 'Guardian'), t('ญาติ', 'Relative'), t('คู่สมรส', 'Spouse'), t('ครู/อาจารย์', 'Teacher'), t('เจ้าอาวาส/พระอุปัชฌาย์', 'Abbot / preceptor'), t('เพื่อน', 'Friend')] as $cv): ?><option value="<?= e($cv) ?>"><?php endforeach; ?></datalist>
        <div class="grid sm:grid-cols-2 gap-4 mt-3">
          <div><?= $labelOf('contact_name', 'ชื่อ-นามสกุลผู้ติดต่อ', 'Full name') ?><?= $text('contact_name', 'contact_name', $f['contact_name'], 'autocomplete="off"') ?><?= $err('contact_name') ?></div>
          <div><?= $labelOf('contact_relation', 'ความสัมพันธ์กับผู้สมัคร', 'Relationship to you') ?><input class="<?= INPUT_CLS ?>" id="contact_relation" name="contact_relation" list="dl-contact" value="<?= e($f['contact_relation']) ?>" autocomplete="off"><?= $err('contact_relation') ?></div>
          <div><label class="font-semibold" for="contact_phone-num"><?= e(t('โทรศัพท์', 'Phone')) ?> <?= $req ?></label><?= widget_phone('contact_phone', $f['contact_phone']) ?><?= $err('contact_phone') ?></div>
          <div><label class="font-semibold" for="contact_email"><?= e(t('อีเมล', 'E-mail')) ?> <span data-for="foreign" hidden><?= $req ?></span><span data-for="thai" class="font-normal text-muted"><?= e(t('(ถ้ามี)', '(optional)')) ?></span></label>
            <input class="<?= INPUT_CLS ?>" type="email" id="contact_email" name="contact_email" autocomplete="off" value="<?= e($f['contact_email']) ?>"><?= $err('contact_email') ?></div>
        </div>
      </div>
    </section>

    <section class="<?= CARD_CLS ?>" data-anim id="sec-6">
      <?= $sec(6, 'การศึกษาและสาขาที่สมัคร', 'Education and programme') ?>
      <?= $subh(t('6.1 ประวัติการศึกษา', '6.1 Education')) ?>
      <div data-for="thai" class="grid sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2"><?= $labelOf('school', 'สถานศึกษาเดิม', 'Previous school') ?><?= $text('school', 'school', $fg ? '' : $f['school']) ?><?= $err('school') ?></div>
        <div><?= $labelOf('gpa', 'เกรดเฉลี่ยสะสม', 'Cumulative GPA') ?><input class="<?= INPUT_CLS ?>" id="gpa" name="gpa" inputmode="decimal" value="<?= e($f['gpa']) ?>" placeholder="<?= e(t('เช่น 3.25', 'e.g. 3.25')) ?>"><?= $err('gpa') ?></div>
        <div class="sm:col-span-2"><?= $labelOf('prev_edu_level_t', 'ระดับการศึกษาที่จบ (วุฒิ)', 'Level of education completed') ?><select class="<?= INPUT_CLS ?>" id="prev_edu_level_t" name="prev_edu_level_t"><?= option_html('edu_level', $fg ? '' : $f['prev_edu_level']) ?></select><?= $err('prev_edu_level_t') ?></div>
        <div><?= $labelOf('grad_year_t', 'ปีที่จบการศึกษา (พ.ศ.)', 'Graduation year (B.E.)') ?><?= $text('grad_year_t', 'grad_year_t', $fg ? '' : $gradShow, 'inputmode="numeric" maxlength="4" placeholder="' . ((int)date('Y') + 543) . '"') ?><?= $err('grad_year_t') ?></div>
      </div>
      <div data-for="foreign" hidden>
        <div class="grid sm:grid-cols-2 gap-4">
          <div><?= $labelOf('prev_edu_level', 'ระดับการศึกษาที่สำเร็จล่าสุด', 'Highest level completed') ?><select class="<?= INPUT_CLS ?>" id="prev_edu_level" name="prev_edu_level"><?= option_html('edu_level', $f['prev_edu_level']) ?></select><?= $err('prev_edu_level') ?></div>
          <div><?= $labelOf('school_f', 'ชื่อสถานศึกษา', 'Name of school / university') ?><?= $text('school_f', 'school_f', $fg ? $f['school'] : '') ?><?= $err('school_f') ?></div>
          <div><?= $labelOf('prev_country', 'ประเทศของสถานศึกษา', 'Country of the school') ?><select class="<?= INPUT_CLS ?>" id="prev_country" name="prev_country"><?= country_options_html($f['prev_country']) ?></select><?= $err('prev_country') ?></div>
          <div class="grid grid-cols-2 gap-4">
            <div><?= $labelOf('grad_year', 'ปีที่สำเร็จการศึกษา (ค.ศ.)', 'Graduation year') ?><?= $text('grad_year', 'grad_year', $f['grad_year'], 'inputmode="numeric" maxlength="4" placeholder="2025"') ?><?= $err('grad_year') ?></div>
            <div><?= $labelOf('grade_text', 'เกรด/คะแนน (ระบุมาตราส่วน)', 'Grade / GPA (state the scale)') ?><?= $text('grade_text', 'grade_text', $f['grade_text'], 'maxlength="40" placeholder="3.2 / 4.0"') ?><?= $err('grade_text') ?></div>
          </div>
          <div><?= $labelOf('english_test', 'ความสามารถภาษาอังกฤษ', 'English proficiency') ?><select class="<?= INPUT_CLS ?>" id="english_test" name="english_test"><?= option_html('english', $f['english_test']) ?></select><?= $err('english_test') ?></div>
          <div><?= $labelOf('english_score', 'คะแนน (ถ้ามี)', 'Score (if any)', false) ?><?= $text('english_score', 'english_score', $f['english_score'], 'maxlength="30" placeholder="IELTS 6.0"') ?><?= $err('english_score') ?></div>
          <div><?= $labelOf('thai_level', 'ระดับภาษาไทย', 'Thai-language level') ?><select class="<?= INPUT_CLS ?>" id="thai_level" name="thai_level"><?= option_html('thai', $f['thai_level']) ?></select><?= $err('thai_level') ?></div>
          <div><?= $labelOf('funding', 'แหล่งค่าใช้จ่ายการศึกษา', 'Source of funding') ?><select class="<?= INPUT_CLS ?>" id="funding" name="funding"><?= option_html('funding', $f['funding']) ?></select><?= $err('funding') ?></div>
          <div class="sm:col-span-2"><?= $labelOf('sponsor_name', 'ชื่อผู้สนับสนุน/ผู้ให้ทุน', 'Name of sponsor / scholarship provider', false) ?><?= $text('sponsor_name', 'sponsor_name', $f['sponsor_name'], 'maxlength="190"') ?><?= $err('sponsor_name') ?></div>
        </div>
      </div>
      <?= $subh(t('6.2 สาขาวิชาที่สมัคร', '6.2 Programme applied for')) ?>
      <div><label class="font-semibold" for="program_id"><?= e(t('สาขาวิชาที่สมัคร', 'Programme applied for')) ?> <?= $req ?></label>
        <select class="<?= INPUT_CLS ?>" id="program_id" name="program_id">
          <option value=""><?= e(t('— เลือก —', '— Select —')) ?></option>
          <?php foreach ($programs as $p): ?>
            <option value="<?= (int)$p['id'] ?>" <?= $f['program_id'] === (string)$p['id'] ? 'selected' : '' ?>><?= e(level_label($p['level']) . ' · ' . prog_name($p) . ' (' . prog_faculty($p) . ')') ?></option>
          <?php endforeach; ?>
        </select><?= $err('program_id') ?></div>
      <div id="feeBox" class="mt-3 rounded-xl border border-line bg-cream p-4 text-sm" hidden>
        <b class="text-maroon"><?= icon('credit-card') ?> <?= e(t('ค่าใช้จ่ายโดยประมาณของสาขานี้ (ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐)', 'Estimated costs of this programme (tuition fees, academic year 2027 / B.E. 2570)')) ?></b>
        <?php foreach ($programs as $p): $fl = fee_summary_lines($p); if (!$fl) continue; ?>
          <ul class="list-disc ml-5 mt-1 space-y-0.5" data-fee-for="<?= (int)$p['id'] ?>" hidden><?php foreach ($fl as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
        <?php endforeach; ?>
        <p class="text-muted mt-2"><?= e(t('ไม่รวมค่าสมัครสอบและค่าแรกเข้า · ', 'Excludes the application fee and the enrolment fee · ')) ?><a class="underline text-maroon" target="_blank" href="<?= e(href('fees.php')) ?>"><?= e(t('ดูตารางค่าธรรมเนียมทั้งหมด', 'See the full fee tables')) ?></a></p>
      </div>
    </section>

    <?php foreach (['thai', 'foreign'] as $dt): ?>
    <section class="<?= CARD_CLS ?>" data-for="<?= $dt ?>" <?= ($dt === 'foreign') !== $fg ? 'hidden' : '' ?> data-anim id="sec-7-<?= $dt ?>" data-sec="7">
      <?= $sec(7, 'เอกสารพื้นฐานที่ควรเตรียม' . ($dt === 'foreign' ? ' (ผู้สมัครต่างชาติ)' : ''), 'Documents to prepare' . ($dt === 'foreign' ? ' (international applicants)' : ''), 'เอกสารรายการที่ 1–' . ($dt === 'foreign' ? '9' : '8') . ' · จัดเตรียมให้ครบถ้วน อ่านได้ชัดเจน และมีข้อมูลตรงกันทุกฉบับ · ไฟล์ละไม่เกิน ' . cfg('upload.max_mb', 5) . ' MB · หากเคยแนบแล้ว ไม่ต้องแนบซ้ำ เว้นแต่ต้องการเปลี่ยนไฟล์', 'Items 1–' . ($dt === 'foreign' ? '9' : '8') . ' · prepare complete, legible documents that match each other · max ' . cfg('upload.max_mb', 5) . ' MB per file · no need to re-attach files you already uploaded') ?>
      <div class="grid md:grid-cols-2 gap-4 mt-4">
        <?php foreach ($docSets[$dt] as $i => $d): $tone = doc_tone($i); $key = $d['key']; $has = $d['col'] && !empty($app[$d['col']]);
              $reqNow = doc_required($d, $f['prefix'], $nameChanged, $f['in_thailand'] === '1'); $fid = $dt . '-' . $key; ?>
          <div class="rounded-2xl border p-4" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>" data-doc="<?= e($key) ?>">
            <div class="flex gap-3">
              <div class="shrink-0 grid place-items-center w-11 h-11 rounded-xl text-white font-extrabold" style="background:<?= $tone['badge'] ?>"><?= (int)$d['n'] ?></div>
              <div class="min-w-0">
                <div class="font-extrabold text-lg leading-snug" style="color:<?= $tone['title'] ?>"><?= e(doc_label($d)) ?></div>
                <div class="text-sm text-[#4a4046]"><?= e(doc_desc($d)) ?></div>
              </div>
            </div>
            <div class="mt-3 pl-14">
              <?php if ($d['req'] === 'auto'): ?>
                <p class="text-sm font-semibold" style="color:<?= $tone['title'] ?>"><?= icon('check') ?> <?= e(t('ระบบสร้างให้อัตโนมัติเมื่อส่งใบสมัคร — พิมพ์/บันทึก PDF ได้ที่หน้า “สถานะการสมัครของฉัน”', 'Generated automatically when you submit — print / save as PDF from "My application status"')) ?></p>
              <?php else: ?>
                <div class="text-xs font-bold mb-1">
                  <?php if ($d['req'] === 'always'): ?><span class="text-[#B3261E]"><?= e(t('จำเป็น', 'Required')) ?></span>
                  <?php else: ?><span class="doc-tag <?= $reqNow ? 'text-[#B3261E]' : 'text-muted' ?>" data-tag="<?= e($dt . '-' . $d['req']) ?>"><?= e($reqNow ? t('จำเป็น', 'Required') : t('ไม่บังคับ', 'Optional')) ?></span> <?php if (doc_tag($d) !== ''): ?><span class="font-normal text-muted">(<?= e(doc_tag($d)) ?>)</span><?php endif; ?><?php endif; ?>
                  <span class="font-normal text-muted"> · <?= e($d['hint']) ?></span>
                </div>
                <?php if ($d['req'] === 'namechange'): ?>
                  <label class="flex items-center gap-2 text-sm mb-2"><input type="checkbox" id="name_changed" name="name_changed" value="1" class="h-5 w-5" style="accent-color:<?= $tone['badge'] ?>" <?= $nameChanged ? 'checked' : '' ?>> <?= e(t('ข้าพเจ้าเคยเปลี่ยนชื่อหรือนามสกุล', 'My first name or surname has changed')) ?></label>
                <?php endif; ?>
                <input class="<?= INPUT_CLS ?> bg-white" type="file" id="<?= e($fid) ?>" name="<?= e($key) ?>" accept="<?= e(implode(',', array_keys($d['mimes']))) ?>" aria-label="<?= e(doc_label($d)) ?>">
                <?php if ($has): ?><p class="text-sm text-[#17633A] mt-1"><?= icon('check') ?> <?= e(t('แนบแล้ว — ', 'Attached — ')) ?><a class="underline" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . $key)) ?>"><?= e(t('ดูไฟล์', 'view file')) ?></a></p><?php endif; ?>
                <?= $dt === ($fg ? 'foreign' : 'thai') ? $err($key) : '' ?>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endforeach; ?>

    <section class="<?= CARD_CLS ?>" data-anim id="sec-8">
      <?= $sec(8, 'ตรวจสอบก่อนยื่นสมัครและยืนยัน', 'Check before you apply and confirm', 'ตรวจรายการสำคัญอีกครั้งก่อนส่งใบสมัครให้เจ้าหน้าที่ (ติ๊กทุกข้อก่อนกด “ส่งใบสมัคร”)', 'Check the key points once more before sending (tick every box before pressing “Submit”)') ?>
      <?= $subh(t('8.1 รายการตรวจสอบก่อนยื่น', '8.1 Pre-submission checklist')) ?>
      <div class="grid md:grid-cols-2 gap-3 mt-4">
        <?php foreach (['chk1' => [t('ชื่อ–นามสกุลและเลขประจำตัวประชาชนถูกต้องตรงกันทุกเอกสาร', 'My name and national ID number are correct and match every document'), 'My name and passport number are correct and match every document'],
                        'chk2' => [t('เลือกหลักสูตรและระดับการศึกษาตรงตามความประสงค์ของผู้สมัคร', 'I have chosen the programme and level I intend to apply for'), null],
                        'chk3' => [t('เอกสารทุกฉบับอ่านได้ชัดเจน ไม่ขาด ไม่เบลอ และข้อมูลครบถ้วน', 'Every document is legible, complete and not blurred'), null],
                        'chk4' => [t('หมายเลขโทรศัพท์และช่องทางติดต่อสามารถใช้งานได้จริง', 'My phone number and contact details are working'), null]] as $ck => [$txt, $txtFg]):
              $tone = doc_tone((int)substr($ck, 3) - 1); ?>
          <label class="flex gap-3 items-start rounded-xl border p-3 cursor-pointer" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>">
            <input type="checkbox" name="<?= $ck ?>" value="1" class="mt-1 h-5 w-5 shrink-0" style="accent-color:<?= $tone['badge'] ?>" <?= !empty($_POST[$ck]) ? 'checked' : '' ?>>
            <span class="font-semibold text-[#3a3036]"><?php if ($txtFg): ?><span data-for="thai" <?= $fg ? 'hidden' : '' ?>><?= e($txt) ?></span><span data-for="foreign" <?= $fg ? '' : 'hidden' ?>><?= e(t('ชื่อ–นามสกุลและเลขหนังสือเดินทางถูกต้องตรงกันทุกเอกสาร', $txtFg)) ?></span><?php else: ?><?= e($txt) ?><?php endif; ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?= $err('checklist') ?>
      <?= $subh(t('8.2 การยินยอมเกี่ยวกับข้อมูลส่วนบุคคล (PDPA)', '8.2 Personal data consent (PDPA)')) ?>
      <label class="flex gap-3 items-start">
        <input type="checkbox" name="consent" value="1" class="mt-1.5 h-5 w-5 accent-[#B0006A]" <?= !empty($_POST['consent']) ? 'checked' : '' ?>>
        <span><?= e(t('ข้าพเจ้ายินยอมให้มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่ เก็บรวบรวม ใช้ และเปิดเผยข้อมูลส่วนบุคคลของข้าพเจ้าเพื่อการรับสมัครและคัดเลือกนิสิต ตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. ๒๕๖๒ และข้าพเจ้ารับรองว่าข้อมูลที่กรอกเป็นความจริงทุกประการ',
            'I consent to Mahachulalongkornrajavidyalaya University, Phrae Campus collecting, using and disclosing my personal data for admission and selection in accordance with the Personal Data Protection Act B.E. 2562 (2019), and I certify that all the information I have given is true.')) ?></span>
      </label>
      <?= $err('consent') ?>
      <div class="mt-6 pt-5 border-t border-line flex flex-wrap gap-3">
        <button type="submit" name="action" value="save" class="<?= BTN2_CLS ?>"><?= icon('save') ?> <?= e(t('บันทึกร่าง', 'Save draft')) ?></button>
        <button type="submit" name="action" value="submit" class="<?= BTN_CLS ?>"
                data-confirm="<?= e(t('ยืนยันการส่งใบสมัคร?', 'Submit your application?')) ?>" data-confirm-text="<?= e(t('โปรดตรวจสอบข้อมูลให้ถูกต้อง หลังส่งแล้วจะแก้ไขเองไม่ได้ (เว้นแต่เจ้าหน้าที่แจ้งให้แก้ไข)', 'Please make sure everything is correct. After submitting you cannot edit it yourself (unless the staff ask for a correction).')) ?>" data-confirm-yes="<?= e(t('ส่งใบสมัคร', 'Submit application')) ?>"><?= icon('send') ?> <?= e(t('ส่งใบสมัคร', 'Submit application')) ?></button>
      </div>
    </section>
  </form>
</div>
<script>
(function(){
  var EN=document.documentElement.lang==='en', REQ=EN?'Required':'จำเป็น', OPT=EN?'Optional':'ไม่บังคับ';
  var form=document.querySelector('form[data-fields]');
  function tag(kind,on){var t=document.querySelector('.doc-tag[data-tag="'+kind+'"]');if(!t)return;t.textContent=on?REQ:OPT;t.className='doc-tag '+(on?'text-[#B3261E]':'text-muted')}
  var MONK=['พระ','สามเณร','Venerable','Novice'],NOVICE=['สามเณร','Novice'];
  function curType(){var r=form.querySelector('input[name="applicant_type"]:checked');return r&&r.value==='foreign'?'foreign':'thai'}
  function prefixVal(){var s=form.querySelector('[data-for="'+curType()+'"] select[data-prefix]');return s?s.value:''}
  var pg=document.getElementById('program_id'),fb=document.getElementById('feeBox');
  function fee(){if(!pg||!fb)return;var any=false;fb.querySelectorAll('[data-fee-for]').forEach(function(u){var on=u.getAttribute('data-fee-for')===pg.value;u.hidden=!on;if(on)any=true});fb.hidden=!any}
  if(pg){pg.addEventListener('change',fee);fee()}
  var mb=document.getElementById('monkBox'), nc=document.getElementById('name_changed');
  function inThai(){var r=form.querySelector('input[name="in_thailand"]:checked');return r&&r.value==='1'}
  function sync(){
    var ty=curType(), ordR=form.querySelector('input[name="ordination"]:checked'), ord=ordR?ordR.value:'', m=ord?(ord!=='lay'):MONK.indexOf(prefixVal())>=0;
    // แสดงเฉพาะส่วนของประเภทผู้สมัครที่เลือก และปิดช่องของส่วนที่ซ่อน (ไม่ส่งค่าซ้ำชื่อ)
    form.querySelectorAll('[data-for]').forEach(function(b){
      var on=b.getAttribute('data-for')===ty; b.hidden=!on;
      b.querySelectorAll('input,select,textarea').forEach(function(i){i.disabled=!on});
    });
    // คำนำหน้าตามสถานภาพ: คฤหัสถ์เลือกได้เฉพาะ นาย/นาง/นางสาว ฯลฯ · สามเณร/พระ ระบบกำหนดให้และซ่อนช่อง
    [].forEach.call(form.querySelectorAll('select[data-prefix]'),function(s){
      var on=s.closest('[data-for]').getAttribute('data-for')===ty, w=s.closest('[data-prefix-wrap]'), fgn=s.id==='prefix_f';
      [].forEach.call(s.options,function(o){var isM=MONK.indexOf(o.value)>=0;o.hidden=isM;o.disabled=isM});
      if(ord==='lay'&&MONK.indexOf(s.value)>=0)s.value='';
      if(ord==='monk'||ord==='novice'){s.value=ord==='monk'?(fgn?'Venerable':'พระ'):(fgn?'Novice':'สามเณร');if(w)w.hidden=true;s.disabled=true}
      else{if(w)w.hidden=false;s.disabled=!on}
    });
    ['thai','foreign'].forEach(function(t){tag(t+'-monk',m);tag(t+'-namechange',nc&&nc.checked);tag(t+'-visa',ty==='foreign'&&inThai())});
    if(mb){mb.hidden=!m;mb.querySelectorAll('input').forEach(function(i){i.disabled=false});var nv=ord?ord==='novice':NOVICE.indexOf(prefixVal())>=0;mb.querySelectorAll('[data-monk-only]').forEach(function(b){b.hidden=nv;b.querySelectorAll('input').forEach(function(i){i.disabled=nv})});var nb=document.getElementById('noviceBox');if(nb){nb.hidden=!nv;nb.querySelectorAll('input').forEach(function(i){i.disabled=!nv})}}
    var vb=document.getElementById('visaBox'),ta=document.getElementById('thaiAddrBox'),inT=ty==='foreign'&&inThai();
    if(vb){vb.hidden=!inT;vb.querySelectorAll('input,select').forEach(function(i){i.disabled=!inT})}
    if(ta){ta.hidden=!inT;ta.querySelectorAll('input,select').forEach(function(i){i.disabled=!inT})}
    // ค่าเริ่มต้นของศาสนา: คนไทย = พุทธ, ต่างชาติ = ว่าง
    var rel=document.getElementById('religion');if(rel){if(ty==='foreign'&&rel.value==='พุทธ')rel.value='';if(ty==='thai'&&rel.value==='')rel.value='พุทธ'}
    var dl=document.getElementById('dl-rel');if(dl)dl.innerHTML=(ty==='foreign'?['Buddhism','Christianity','Islam','Hinduism','Sikhism','Other']:['พุทธ','คริสต์','อิสลาม','ฮินดู','ซิกข์']).map(function(v){return '<option value="'+v+'">'}).join('');
  }
  form.addEventListener('change',function(e){var t=e.target;if(t.matches('input[name="applicant_type"],input[name="ordination"],select[data-prefix],input[name="in_thailand"],#name_changed'))sync()});
  sync();
})();
</script>
<script src="<?= e(href('assets/vendor/flag-icons/flag-icons.js')) ?>"></script>
<script src="<?= e(href('assets/js/fields.js')) ?>" data-addr-src="<?= e(href('assets/data/th-address.json')) ?>"></script>
<?php require __DIR__ . '/partials/footer.php'; ?>

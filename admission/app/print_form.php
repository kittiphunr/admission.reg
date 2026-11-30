<?php
declare(strict_types=1);

/**
 * ใบสมัครสำหรับพิมพ์ (A4) — แทรกรูปถ่ายที่ผู้สมัครอัปโหลดให้อัตโนมัติ
 * พิมพ์ได้ทันที / บันทึกเป็น PDF / บันทึกเป็นภาพ PNG จากหน้าเว็บ (ฝั่งเบราว์เซอร์)
 *
 * @param array $app  แถว applications + program_name, faculty, level, email
 * @param string $back ลิงก์ปุ่มกลับ
 */
/** โครงหน้าเอกสาร A4 + แถบเครื่องมือ (พิมพ์ / PDF / PNG) */
/** ส่วนท้ายกระดาษ: ข้อความระบบ + QR Code ให้เจ้าหน้าที่สแกนตรวจสอบใบสมัคร (ทุกเอกสารพิมพ์มี QR) */
function print_foot(array $app): string
{
    return '<div class="foot"><div class="ft">' . e(t('พิมพ์จากระบบรับสมัครนิสิตออนไลน์', 'Printed from the Online Student Admission System')) . '<br>' . e(url('')) . '<br>' . e(t('พิมพ์เมื่อ ', 'Printed on ')) . e(thai_date(now(), true)) . '</div>'
        . '<div class="bcbox">' . app_barcode_tag($app) . '<div class="bcn">' . e($app['app_no']) . '</div></div>'
        . '<div class="qrbox"><div>' . (is_en() ? 'For staff:<br>scan to verify the application<br>(Barcode / QR Code)' : 'สำหรับเจ้าหน้าที่:<br>สแกนเพื่อตรวจสอบใบสมัคร<br>(บาร์โค้ด / QR Code)') . '</div>' . app_qr_tag($app, '16mm') . '</div></div>';
}

/** ชื่อแสดงในเอกสาร (ข้อมูลของผู้สมัคร ไม่แปล) */
function pf_name(array $app): string { return full_name((string)$app['prefix'], (string)$app['first_name'], (string)$app['last_name']); }
/** ชื่อภาษาอังกฤษเพิ่มเติม: เฉพาะผู้สมัครต่างชาติ หรือเมื่อเอกสารเป็นภาษาอังกฤษ (และต่างจากชื่อหลัก) */
function pf_name_en(array $app): string
{
    if (!is_en() && ($app['applicant_type'] ?? 'thai') !== 'foreign') return '';
    $n = trim(trim((string)($app['name_en_first'] ?? '')) . ' ' . trim((string)($app['name_en_last'] ?? '')));
    return $n !== '' && $n !== trim(preg_replace('/^[A-Za-z.]+\s+/', '', pf_name($app))) && $n !== pf_name($app) ? $n : '';
}
/** ช่องข้อมูลของใบสมัคร: ป้ายกว้างคงที่ + ค่าที่ขีดเส้นประเต็มคอลัมน์ → ทุกแถวชิดแนวเดียวกัน (2 คอลัมน์; full = กินเต็มแถว) */
function pf_fld(string $label, $value, bool $full = false): string
{
    $has = $value !== null && trim((string)$value) !== '';
    return '<div class="fld' . ($full ? ' full' : '') . '"><span class="lbl">' . e($label) . '</span><span class="val' . ($has ? '' : ' blank') . '">' . ($has ? e($value) : '&nbsp;') . '</span></div>';
}
/** กริดข้อมูล 2 คอลัมน์: $items = [[ป้าย, ค่า, full?], ...] (รายการ full ควรอยู่ต้นแถวคู่) */
function pf_grid(array $items): string
{
    $h = '<div class="g2">';
    foreach ($items as $i) if ($i !== null) $h .= pf_fld((string)$i[0], $i[1] ?? '', !empty($i[2]));
    return $h . '</div>';
}
function pf_gender(string $g): string
{
    $m = ['ชาย' => 'Male', 'หญิง' => 'Female', 'Male' => 'ชาย', 'Female' => 'หญิง'];
    if ($g === 'ชาย' || $g === 'หญิง') return is_en() ? $m[$g] : $g;
    return is_en() ? $g : ($m[$g] ?? $g);
}
function pf_kind(string $k): string
{
    $en = ['written' => 'Written examination', 'interview' => 'Interview', 'both' => 'Written examination and interview'];
    return is_en() ? ($en[$k] ?? 'Examination') : (EXAM_KINDS[$k] ?? 'สอบ');
}
function pf_year(): string { $y = (int)cfg('cycle.year_be', 2570); return (string)(is_en() ? $y - 543 : $y); }
function pf_photo_ph(): string { return is_en() ? 'Attach 1-inch<br>photo' : 'ติดรูปถ่าย<br>ขนาด 1 นิ้ว'; }
function pf_univ(): string { return t('มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่', 'Mahachulalongkornrajavidyalaya University, Phrae Campus'); }

function doc_shell(string $title, string $fileBase, string $sheetInner, string $back, string $extraCss = ''): void
{
    ?><!doctype html>
<html lang="<?= e(lang()) ?>"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<link rel="icon" type="image/png" href="<?= e(href('assets/favicon.png')) ?>">
<script src="<?= e(href('assets/vendor/pdf/html2canvas.min.js')) ?>"></script>
<script src="<?= e(href('assets/vendor/pdf/jspdf.umd.min.js')) ?>"></script>
<script src="<?= e(href('assets/vendor/sweetalert2/sweetalert2.all.min.js')) ?>"></script>
<?= qr_scripts() ?>
<style>
<?= font_face_css() ?>
  :root{--pk:#B0006A;--pk-dk:#7E004B;--gold:#C99D21}
  *{box-sizing:border-box}
  body{margin:0;background:#E9E3E6;font-family:Sarabun,"Noto Sans Thai",sans-serif;color:#111}
  .toolbar{position:sticky;top:0;z-index:10;background:var(--pk-dk);color:#fff;padding:10px 14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;box-shadow:0 2px 8px rgba(0,0,0,.25)}
  .toolbar b{margin-right:auto}
  .toolbar button,.toolbar a{font:inherit;font-weight:600;border:0;border-radius:8px;padding:8px 16px;cursor:pointer;text-decoration:none;background:var(--gold);color:#3b0024}
  .toolbar a.back{background:transparent;color:#fff;border:1.5px solid #fff}
  #stage{padding:18px 0;transform-origin:top center}
  .sheet{position:relative;width:210mm;height:297mm;margin:0 auto;background:#fff;padding:11mm 14mm 10mm;overflow:hidden;box-shadow:0 4px 18px rgba(0,0,0,.25);font-size:12pt;line-height:1.6}
  .wm{position:absolute;left:50%;top:52%;width:150mm;height:150mm;margin:-75mm 0 0 -75mm;opacity:.07;pointer-events:none;mix-blend-mode:multiply}
  .head{display:flex;align-items:center;gap:6mm;border-bottom:2.5px solid var(--pk);padding-bottom:3.5mm;position:relative}
  .head img.seal{width:26mm;height:26mm;flex:none}
  .head .t{flex:1;text-align:center}
  .head .t .u{font-size:13pt;font-weight:700;color:var(--pk-dk)}
  .head .t .f{font-size:19pt;font-weight:700;margin-top:1mm}
  .head .t .y{font-size:12pt;color:#333}
  .photo{width:25mm;height:30mm;border:1.2px dashed #777;display:flex;align-items:center;justify-content:center;text-align:center;font-size:8.5pt;color:#777;flex:none;overflow:hidden;background:#fff}
  .photo.has{border:1.2px solid #222}
  .photo img{width:100%;height:100%;object-fit:cover;display:block}
  .meta{display:flex;justify-content:space-between;margin:3mm 0 1mm;position:relative}
  .no{font-size:13pt;font-weight:700;color:var(--pk-dk)}
  h2{font-size:13pt;margin:2.8mm 0 1.2mm;padding:.6mm 3mm;background:var(--pk);color:#fff;border-radius:2px;position:relative}
  .g2{display:grid;grid-template-columns:1fr 1fr;column-gap:8mm;row-gap:.7mm;margin:1.2mm 0;position:relative}
  .fld{display:flex;align-items:flex-start;min-width:0}
  .fld.full{grid-column:1/-1}
  .fld .lbl{flex:none;width:34mm;margin:0;padding-right:2mm;color:#444;white-space:nowrap}
  .fld .val{flex:1;min-width:0;border-bottom:1px dotted #555;font-weight:600;padding:0 1.5mm;min-height:1.25em;overflow-wrap:anywhere}
  .row{display:flex;gap:6mm;margin:1.5mm 0;position:relative}
  .row>div{flex:1;white-space:nowrap}
  .row>div.w{white-space:normal}
  .lbl{color:#444;margin-right:2mm}
  .val{border-bottom:1px dotted #555;font-weight:600;padding:0 2mm}
  .val.blank{font-weight:400}
  .addr{margin:1.8mm 0;position:relative}
  .addr .val{display:inline}
  .cb{display:inline-block;width:4.2mm;height:4.2mm;border:1.2px solid #222;margin-right:2mm;vertical-align:-0.8mm;text-align:center;line-height:3.6mm;font-weight:700;font-size:10pt}
  .docs{display:flex;gap:8mm;flex-wrap:wrap;margin:2mm 0;position:relative}
  .note{font-size:11pt;color:#333;margin:2.5mm 0 1.5mm;position:relative}
  .sign{display:flex;justify-content:flex-end;margin-top:3mm;position:relative}
  .sign .box{width:78mm;text-align:center}
  .sign .line{border-bottom:1px dotted #333;height:8mm}
  .staff{margin-top:3.5mm;border:1.2px solid #444;padding:3mm 5mm 4mm;position:relative;background:#fff}
  .staff .ttl{font-weight:700;font-size:11pt}
  .staff .cols{display:flex;gap:6mm;margin-top:4mm;align-items:flex-end}
  .staff .cols>div{flex:1;text-align:left}.staff .cols>div:first-child{flex:1.5}
  .foot{position:absolute;left:14mm;right:14mm;bottom:5mm;display:flex;justify-content:space-between;align-items:flex-end;gap:4mm;font-size:8.5pt;line-height:1.45;color:#666;border-top:1px solid #ccc;padding-top:1.5mm}
  .foot .ft{font-size:7.5pt;line-height:1.4;min-width:0}
  .foot .bcbox{text-align:center;flex:none;font-size:8pt;color:#111;line-height:1.1}
  .foot .bcbox canvas.bc{display:block;margin:0 auto 0.6mm;background:#fff}
  .foot .bcbox .bcn{font-weight:700;letter-spacing:.3pt}
  .foot .qrbox{display:flex;align-items:center;gap:2.5mm;text-align:right;flex:none;font-size:7.5pt;line-height:1.4}
  .foot .qrbox b{color:#111;font-size:9pt}
  .foot canvas.qr{display:block;border:.6px solid #999;background:#fff}
  @media print{
    @page{size:A4;margin:0}
    body{background:#fff}
    .toolbar{display:none!important}
    #stage{padding:0;zoom:1!important;transform:none!important}
    .sheet{box-shadow:none;margin:0}
    *{-webkit-print-color-adjust:exact;print-color-adjust:exact}
  }
<?= $extraCss ?>
</style>
</head>
<body>
<div class="toolbar">
  <b><?= e($title) ?></b>
  <button type="button" id="bPrint"><?= icon('printer') ?> <?= e(t('พิมพ์', 'Print')) ?></button>
  <button type="button" id="bPdf"><?= icon('file-text') ?> <?= e(t('บันทึกเป็น PDF', 'Save as PDF')) ?></button>
  <button type="button" id="bPng"><?= icon('image') ?> <?= e(t('บันทึกเป็นภาพ PNG', 'Save as PNG')) ?></button>
  <a class="back" href="<?= e($back) ?>"><?= icon('arrow-left') ?> <?= e(t('กลับ', 'Back')) ?></a>
</div>

<div id="stage">
<div class="sheet" id="sheet"><?= $sheetInner ?></div>
</div>

<script>
(function(){
  var L=<?= json_encode(['png_busy' => t('กำลังสร้างภาพ PNG…', 'Creating PNG image…'), 'pdf_busy' => t('กำลังสร้างไฟล์ PDF…', 'Creating PDF file…'), 'fail' => t('บันทึกไฟล์ไม่สำเร็จ', 'Could not save the file'), 'fail_txt' => t('กรุณาลองใหม่ หรือใช้ปุ่ม “พิมพ์” แล้วเลือก Save as PDF', 'Please try again, or use the “Print” button and choose Save as PDF'), 'png_ok' => t('บันทึกภาพแล้ว', 'Image saved'), 'pdf_ok' => t('บันทึก PDF แล้ว', 'PDF saved')], JSON_UNESCAPED_UNICODE) ?>, FILE=<?= json_encode($fileBase) ?>, stage=document.getElementById('stage'), sheet=document.getElementById('sheet');
  // ย่อหน้าจอให้พอดีกับมือถือ (ไม่กระทบการพิมพ์/บันทึกไฟล์)
  function fit(){var w=sheet.offsetWidth+16,s=Math.min(1,window.innerWidth/w);stage.style.zoom=s}
  fit();addEventListener('resize',fit);
  // ข้อมูลยาวจนล้นกระดาษ: ย่อตัวอักษรเนื้อหาทีละน้อยจนพอดีก่อนส่วนท้าย (ไม่ย่อต่ำกว่า ~8pt) — ใช้ทั้งหน้าจอ พิมพ์ PDF และ PNG
  function shrink(){
    var foot=sheet.querySelector('.foot'); if(!foot)return;
    var px=parseFloat(getComputedStyle(sheet).fontSize),min=11,room=function(){
      var last=0;[].forEach.call(sheet.children,function(c){if(c===foot||c.classList.contains('wm'))return;last=Math.max(last,c.offsetTop+c.offsetHeight)});
      return foot.offsetTop-6-last};
    for(var i=0;i<60&&room()<0&&px>min;i++){px-=0.2;sheet.style.fontSize=px+'px'}
  }
  (document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve()).then(shrink);addEventListener('load',shrink);

  function busy(t){Swal.fire({title:t,allowOutsideClick:false,didOpen:function(){Swal.showLoading()}})}
  function fail(e){console.error(e);Swal.fire({icon:'error',title:L.fail,text:L.fail_txt,confirmButtonColor:'#B0006A'})}
  function render(){
    var fonts=document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve();
    return fonts.then(function(){
      return html2canvas(sheet,{scale:3,useCORS:true,backgroundColor:'#ffffff',logging:false,
        onclone:function(d){var s=d.getElementById('stage');s.style.zoom=1;s.style.padding=0}});
    });
  }
  document.getElementById('bPrint').onclick=function(){window.print()};
  document.getElementById('bPng').onclick=function(){
    busy(L.png_busy);
    render().then(function(c){c.toBlob(function(b){
      var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download=FILE+'.png';document.body.appendChild(a);a.click();a.remove();
      setTimeout(function(){URL.revokeObjectURL(a.href)},2000);
      Swal.fire({icon:'success',title:L.png_ok,timer:1600,showConfirmButton:false});
    },'image/png')}).catch(fail);
  };
  document.getElementById('bPdf').onclick=function(){
    busy(L.pdf_busy);
    render().then(function(c){
      var pdf=new window.jspdf.jsPDF({orientation:'portrait',unit:'mm',format:'a4',compress:true});
      pdf.addImage(c.toDataURL('image/jpeg',0.95),'JPEG',0,0,210,297);
      pdf.save(FILE+'.pdf');
      Swal.fire({icon:'success',title:L.pdf_ok,timer:1600,showConfirmButton:false});
    }).catch(fail);
  };
  if(location.search.indexOf('autoprint=1')>-1){window.addEventListener('load',function(){setTimeout(function(){window.print()},600)})}
})();
</script>
</body></html>
    <?php
}

function render_print_page(array $app, string $back): void
{
    if (($app['applicant_type'] ?? 'thai') === 'foreign') { render_print_page_foreign($app, $back); return; }
    $nid = dec_value($app['national_id_enc']);
    $nidFmt = strlen($nid) === 13 ? nid_format($nid) : '-';
    $age = $app['birth_date'] ? (int)date_diff(date_create($app['birth_date']), date_create('today'))->y : null;
    $name = pf_name($app);
    $nameEn = pf_name_en($app);
    $photo = $app['doc_photo'] ? href('file.php?a=' . $app['id'] . '&t=photo') : '';
    $check = fn(bool $on) => '<span class="cb">' . ($on ? '&#10003;' : '') . '</span>';
    $v = fn($s, $dots = 30) => $s !== null && trim((string)$s) !== '' ? '<span class="val">' . e($s) . '</span>' : '<span class="val blank">' . str_repeat('&nbsp;', $dots) . '</span>';
    $fileBase = 'application_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$app['app_no']);
    $cPhone = trim((string)($app['contact_phone'] ?? '')) !== '' ? $app['contact_phone'] : (trim((string)($app['parent_phone'] ?? '')) !== '' ? $app['parent_phone'] : '');
    $level = $app['level'] ?? (is_en() ? 'ปริญญาตรี' : 'ระดับปริญญาตรี');
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="<?= e(t('ตราสัญลักษณ์มหาวิทยาลัย', 'University seal')) ?>">
    <div class="t">
      <div class="u"><?= e(pf_univ()) ?></div>
      <div class="f"><?= e(t('ใบสมัครเข้าศึกษาต่อ', 'Application for Admission · ')) ?><?= e(level_label((string)$level)) ?></div>
      <div class="y"><?= e(t('ปีการศึกษา ', 'Academic year ')) ?><?= e(pf_year()) ?></div>
    </div>
    <div class="photo <?= $photo ? 'has' : '' ?>">
      <?php if ($photo): ?><img id="photoImg" src="<?= e($photo) ?>" alt="<?= e(t('รูปถ่ายผู้สมัคร', 'Applicant photo')) ?>"><?php else: ?><?= pf_photo_ph() ?><?php endif; ?>
    </div>
  </div>

  <div class="meta">
    <div class="no"><?= e(t('เลขที่ใบสมัคร: ', 'Application No.: ')) ?><?= e($app['app_no']) ?></div>
    <div><?= e(t('วันที่สมัคร: ', 'Date submitted: ')) ?><b><?= e(thai_date($app['submitted_at'])) ?></b></div>
  </div>

  <h2><?= e(t('๑. ข้อมูลผู้สมัคร', '1. Applicant information')) ?></h2>
  <?php $isMonkTh = in_array($app['prefix'], ['พระ', 'สามเณร'], true);
        $mx = array_filter([option_label('naktham', (string)($app['naktham'] ?? '')), option_label('parian', (string)($app['parian'] ?? '')), option_label('nikaya', (string)($app['nikaya'] ?? ''))], fn($x) => $x !== '');
        $showEn = !is_en() || $nameEn !== '';
        echo pf_grid(array_merge(
            [[t('ชื่อ-นามสกุล', 'Full name'), $name, !$showEn]],
            $showEn ? [[t('ชื่อ-สกุล (อังกฤษ)', 'Name (English)'), trim(($app['name_en_first'] ?? '') . ' ' . ($app['name_en_last'] ?? ''))]] : [],
            $isMonkTh ? [
                [t('ฉายา', 'Dharma name'), $app['monk_name'] ?? ''], [t('วัดที่สังกัด', 'Temple'), $app['monk_temple'] ?? ''],
                [t('พรรษา', 'Vassa'), $app['monk_vassa'] ?? ''], [t('บรรพชา/อุปสมบท', 'Ordained'), !empty($app['monk_ordain_date']) ? thai_date($app['monk_ordain_date']) : ''],
                [t('ชื่อเดิมก่อนบวช', 'Lay name'), trim(($app['lay_first_name'] ?? '') . ' ' . ($app['lay_last_name'] ?? ''))], [t('พระอุปัชฌาย์', 'Preceptor'), $app['monk_preceptor'] ?? ''],
                [t('วัดที่จำพรรษา', 'Temple address'), trim(($app['monk_temple_addr'] ?? '') . ' ' . ($app['monk_temple_province'] ?? '')), true],
            ] : [],
            ($isMonkTh && $mx) ? [[t('วุฒิทางธรรม/นิกาย', 'Dhamma / Pali level'), implode(' · ', $mx), true]] : [],
            $isMonkTh ? monk_extra_rows($app) : [],
            [
                [t('เลขบัตรประชาชน', 'National ID No.'), $nidFmt], [t('วัน/เดือน/ปีเกิด', 'Date of birth'), thai_date($app['birth_date']) . ($age !== null ? ' (' . $age . t(' ปี', ' yrs') . ')' : '')],
                [t('เพศ', 'Gender'), pf_gender((string)($app['gender'] ?? ''))], [t('สัญชาติ', 'Nationality'), $app['nationality'] ?? ''],
                [t('เชื้อชาติ', 'Ethnicity'), $app['ethnicity'] ?? ''], [t('ศาสนา', 'Religion'), $app['religion'] ?? ''],
                [t('กรุ๊ปเลือด', 'Blood group'), option_label('blood', (string)($app['blood_type'] ?? ''))], [t('โรคประจำตัว', 'Chronic illness'), $app['chronic_disease'] ?? ''],
                [t('โทรศัพท์มือถือ', 'Mobile phone'), $app['phone']], [t('อีเมล', 'E-mail'), $app['email']],
                !empty($app['line_id']) ? [t('LINE ID', 'LINE ID'), $app['line_id'], true] : null,
                [t('ที่อยู่ตามทะเบียนบ้าน', 'Registered address'), address_compose(['line' => $app['reg_line'] ?? '', 'province' => $app['reg_province'] ?? '', 'district' => $app['reg_district'] ?? '', 'subdistrict' => $app['reg_subdistrict'] ?? '', 'zip' => $app['reg_zip'] ?? '']), true],
                [t('ที่อยู่ปัจจุบัน', 'Current address'), $app['address'], true],
                [t('บิดา', 'Father'), $app['father_name'] ?? ''], [t('มารดา', 'Mother'), $app['mother_name'] ?? ''],
                [t('ผู้ติดต่อ/ผู้ปกครอง', 'Guardian / contact'), $app['contact_name'] ?? ''], [t('ความสัมพันธ์', 'Relationship'), $app['contact_relation'] ?? ''],
                [t('โทรศัพท์ผู้ติดต่อ', 'Contact phone'), $cPhone], [t('อีเมลผู้ติดต่อ', 'Contact e-mail'), $app['contact_email'] ?? ''],
            ])); ?>

  <h2><?= e(t('๒. ประวัติการศึกษา', '2. Education')) ?></h2>
  <?= pf_grid([[t('สถานศึกษาเดิม', 'Previous school'), $app['school']], [t('เกรดเฉลี่ยสะสม', 'GPA'), $app['gpa'] !== null ? number_format((float)$app['gpa'], 2) : ''],
      [t('ระดับการศึกษาที่จบ', 'Level completed'), option_label('edu_level', (string)($app['prev_edu_level'] ?? ''))], [t('ปีที่จบ', 'Year graduated'), ($app['grad_year'] ?? '') !== '' ? (is_en() ? $app['grad_year'] : (string)((int)$app['grad_year'] + 543)) : '']]) ?>
  <?php if ($sn = special_needs_rows($app)) echo pf_grid($sn); ?>

  <h2><?= e(t('๓. สาขาวิชาที่สมัคร', '3. Programme applied for')) ?></h2>
  <?= pf_grid([[t('สาขาวิชา', 'Programme'), prog_name($app)], [t('คณะ', 'Faculty'), prog_faculty($app)]]) ?>

  <h2><?= e(t('๔. เอกสารที่แนบ', '4. Attached documents')) ?></h2>
  <div class="docs" style="gap:2mm 6mm">
    <span><?= $check(true) ?><?= e(t('แบบสมัคร (ระบบออนไลน์)', 'Application form (online)')) ?></span>
    <?php foreach (application_docs() as $d): if (!$d['col']) continue;
          $need = doc_required($d, $app['prefix'], (bool)($app['name_changed'] ?? 0)); $has = !empty($app[$d['col']]);
          if (!$need && !$has) continue; ?>
      <span><?= $check($has) ?><?= e(doc_label($d)) ?></span>
    <?php endforeach; ?>
  </div>

  <p class="note"><?= e(t('ข้าพเจ้าขอรับรองว่า ข้อมูลและเอกสารที่ให้ไว้ข้างต้นเป็นความจริงทุกประการ หากตรวจพบว่าเป็นเท็จ ข้าพเจ้ายินยอมให้มหาวิทยาลัยตัดสิทธิ์การสมัครและการเข้าศึกษา และยินยอมให้มหาวิทยาลัยเก็บรวบรวม ใช้ข้อมูลส่วนบุคคลเพื่อการรับสมัครตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. ๒๕๖๒ (ให้ความยินยอมทางระบบออนไลน์เมื่อ ', 'I certify that the information and documents provided above are true and complete. If any of it is found to be false, I agree that the University may cancel my application and admission, and I consent to the University collecting and using my personal data for admission purposes in accordance with the Personal Data Protection Act B.E. 2562 (2019) (consent given online on ')) ?><?= e(thai_date($app['consent_at'], true)) ?>)</p>

  <div class="sign"><div class="box">
    <div class="line"></div>
    <div>(<?= e($name) ?>)</div>
    <div><?= e(t('ผู้สมัคร', 'Applicant')) ?></div>
    <div><?= e(t('วันที่ ........../........../..............', 'Date ........../........../..............')) ?></div>
  </div></div>

  <div class="staff">
    <div class="ttl"><?= e(t('สำหรับเจ้าหน้าที่', 'For staff use only')) ?></div>
    <div style="margin-top:1mm"><?= $check(false) ?><?= e(t('เอกสารครบถ้วน', 'Documents complete')) ?> &nbsp;&nbsp; <?= $check(false) ?><?= e(t('เอกสารไม่ครบ (ระบุ)', 'Documents incomplete (specify)')) ?> ....................................................................</div>
    <div class="cols">
      <div><?= e(t('ลงชื่อ ......................................... เจ้าหน้าที่ตรวจเอกสาร', 'Signed ......................................... Document checker')) ?></div>
      <div><?= e(t('วันที่ ........../........../..............', 'Date ........../........../..............')) ?></div>
    </div>
  </div>

  <?= print_foot($app) ?>

    <?php
    $sheetInner = ob_get_clean();
    // ใบสมัครมีข้อมูลมาก: ย่อตัวอักษร/ระยะห่างให้พอดี A4 หน้าเดียว
    doc_shell(t('ใบสมัคร ', 'Application ') . $app['app_no'], $fileBase, $sheetInner, $back, '.sheet{font-size:10.5pt;line-height:1.42;padding-top:8mm}.head{padding-bottom:2.5mm}.head img.seal{width:21mm;height:21mm}.head .t .u{font-size:11.5pt}.head .t .f{font-size:16pt;margin-top:0}.head .t .y{font-size:10pt}.photo{width:23mm;height:28mm;font-size:8pt}.meta{margin:2mm 0 0}.no{font-size:11.5pt}h2{font-size:11pt;margin:2mm 0 .8mm;padding:.2mm 3mm}.row{margin:1mm 0;gap:4mm}.addr{margin:1mm 0}.docs{margin:1mm 0;font-size:10pt}.note{font-size:9pt;margin:1.6mm 0 1mm;line-height:1.35}.sign{margin-top:1.5mm}.sign .line{height:5mm}.staff{margin-top:2mm;padding:1.8mm 4.5mm 2.4mm}.staff .cols{margin-top:2.4mm}.cb{width:3.6mm;height:3.6mm;line-height:3mm;font-size:8.5pt;vertical-align:-.6mm}' . (is_en() ? '.row>div{white-space:normal}.lbl{margin-right:1.2mm}' : ''));
}

/** ใบสมัครสำหรับผู้สมัครชาวต่างชาติ (International Applicant) */
function render_print_page_foreign(array $app, string $back): void
{
    $name = trim(trim((string)($app['name_en_first'] ?: $app['first_name'])) . ' ' . trim((string)($app['name_en_last'] ?: $app['last_name'])));
    $photo = $app['doc_photo'] ? href('file.php?a=' . $app['id'] . '&t=photo') : '';
    $check = fn(bool $on) => '<span class="cb">' . ($on ? '&#10003;' : '') . '</span>';
    $v = fn($s, $dots = 12) => $s !== null && trim((string)$s) !== '' ? '<span class="val">' . e($s) . '</span>' : '<span class="val blank">' . str_repeat('&nbsp;', $dots) . '</span>';
    $f = fn(string $label, $val, int $dots = 12) => '<span class="lbl">' . e($label) . '</span>' . $v($val, $dots);
    $R = function (array $cells) {   // [[html, flex?], ...]
        $o = '<div class="row">';
        foreach ($cells as $c) $o .= '<div' . (isset($c[1]) ? ' style="flex:' . $c[1] . '"' : '') . '>' . $c[0] . '</div>';
        return $o . '</div>';
    };
    $fileBase = 'application_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$app['app_no']);
    $inTh = !empty($app['in_thailand']);
    $isMonk = is_monk_prefix((string)$app['prefix']);
    $ymd = fn($d) => $d ? thai_date($d) : '';
    $home = implode(', ', array_filter([trim((string)$app['home_line']), trim(trim((string)$app['home_city']) . ' ' . trim((string)$app['home_postal'])), trim((string)$app['home_country'])], fn($x) => $x !== ''));
    $cPhone = trim((string)($app['contact_phone'] ?? '')) !== '' ? $app['contact_phone'] : (trim((string)($app['parent_phone'] ?? '')) !== '' ? $app['parent_phone'] : '');
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="<?= e(t('ตราสัญลักษณ์มหาวิทยาลัย', 'University seal')) ?>">
    <div class="t">
      <div class="u"><?= e(pf_univ()) ?></div>
      <div class="f">Application for Admission — International Applicant</div>
      <div class="y"><?= e(t('ใบสมัครเข้าศึกษาต่อ สำหรับผู้สมัครชาวต่างชาติ · ปีการศึกษา ', 'Academic year ')) ?><?= e(pf_year()) ?></div>
    </div>
    <div class="photo <?= $photo ? 'has' : '' ?>">
      <?php if ($photo): ?><img id="photoImg" src="<?= e($photo) ?>" alt="<?= e(t('รูปถ่ายผู้สมัคร', 'Applicant photo')) ?>"><?php else: ?><?= pf_photo_ph() ?><?php endif; ?>
    </div>
  </div>
  <div class="meta">
    <div class="no"><?= e(t('เลขที่ใบสมัคร: ', 'Application No.: ')) ?><?= e($app['app_no']) ?></div>
    <div><?= e(t('วันที่สมัคร: ', 'Date submitted: ')) ?><b><?= e(thai_date($app['submitted_at'])) ?></b></div>
  </div>

  <h2><?= e(t('1. ข้อมูลผู้สมัคร (Applicant)', '1. Applicant information')) ?></h2>
  <?php $mx = array_filter([option_label('naktham', (string)($app['naktham'] ?? '')), option_label('parian', (string)($app['parian'] ?? '')), option_label('nikaya', (string)($app['nikaya'] ?? ''))], fn($x) => $x !== '');
        $inThTxt = $inTh ? t('ใช่', 'Yes') . trim(' — ' . trim(($app['visa_type'] ?? '') . ' ' . (($app['visa_no'] ?? '') !== '' ? '#' . $app['visa_no'] : '') . ' ' . (!empty($app['visa_expiry']) ? '(' . t('หมดอายุ ', 'exp. ') . thai_date($app['visa_expiry']) . ')' : ''))) : t('ไม่ใช่ (อยู่ต่างประเทศ)', 'No (living abroad)');
        echo pf_grid(array_merge(
            [[t('คำนำหน้า', 'Title'), $app['prefix']], [t('เพศ', 'Gender'), pf_gender((string)$app['gender'])], [t('ชื่อ (ตามหนังสือเดินทาง)', 'Name (as in passport)'), $name, true]],
            $isMonk ? [
                [t('ฉายา/ชื่อทางศาสนา', 'Monastic name'), $app['monk_name']], [t('วัด', 'Temple'), $app['monk_temple']],
                [t('พรรษา', 'Vassa'), $app['monk_vassa']], [t('บรรพชา/อุปสมบท', 'Ordained'), $ymd($app['monk_ordain_date'] ?? null)],
                [t('ชื่อเดิมก่อนบวช', 'Lay name'), trim(($app['lay_first_name'] ?? '') . ' ' . ($app['lay_last_name'] ?? ''))], [t('พระอุปัชฌาย์', 'Preceptor'), $app['monk_preceptor'] ?? ''],
                [t('วัดที่จำพรรษา', 'Temple address'), trim(($app['monk_temple_addr'] ?? '') . ' ' . ($app['monk_temple_province'] ?? '')), true],
            ] : [],
            ($isMonk && $mx) ? [[t('วุฒิทางธรรม/นิกาย', 'Dhamma / Pali level'), implode(' · ', $mx), true]] : [],
            $isMonk ? monk_extra_rows($app) : [],
            [
                [t('วันเกิด', 'Date of birth'), $ymd($app['birth_date'])], [t('สถานที่เกิด', 'Place of birth'), trim(trim((string)$app['birth_place']) . ' ' . trim((string)$app['birth_country']))],
                [t('สัญชาติ', 'Nationality'), $app['nationality']], [t('ศาสนา', 'Religion'), $app['religion']],
                [t('เลขหนังสือเดินทาง', 'Passport No.'), dec_value($app['passport_no'])], [t('หมดอายุ', 'Passport expiry'), $ymd($app['passport_expiry'])],
                [t('อยู่ในประเทศไทยแล้ว', 'Now in Thailand'), $inThTxt, true],
                [t('กรุ๊ปเลือด', 'Blood group'), option_label('blood', (string)($app['blood_type'] ?? ''))], [t('โรคประจำตัว', 'Chronic illness'), $app['chronic_disease'] ?? ''],
                [t('โทรศัพท์', 'Phone'), $app['phone']], [t('อีเมล', 'E-mail'), $app['email']],
                !empty($app['line_id']) ? [t('LINE / WhatsApp', 'LINE / WhatsApp'), $app['line_id'], true] : null,
                [t('ที่อยู่ประเทศบ้านเกิด', 'Home address'), $home, true],
            ],
            $inTh ? [[t('ที่อยู่ในประเทศไทย', 'Thai address'), $app['address'], true]] : [],
            [
                [t('บิดา', 'Father'), $app['father_name']], [t('มารดา', 'Mother'), $app['mother_name']],
                [t('ผู้ติดต่อ/ผู้ปกครอง', 'Guardian / contact'), $app['contact_name']], [t('ความสัมพันธ์', 'Relationship'), $app['contact_relation']],
                [t('โทรศัพท์ผู้ติดต่อ', 'Contact phone'), $cPhone], [t('อีเมลผู้ติดต่อ', 'Contact e-mail'), $app['contact_email']],
            ])); ?>

  <h2><?= e(t('2. การศึกษาและภาษา', '2. Education, language and funding')) ?></h2>
  <?= pf_grid([
        [t('สถานศึกษาเดิม', 'School / institution'), $app['school'], true],
        [t('ระดับการศึกษาเดิม', 'Previous level'), $app['prev_edu_level']], [t('ประเทศ', 'Country'), $app['prev_country']],
        [t('ปีที่จบ', 'Year graduated'), $app['grad_year']], [t('ผลการเรียน', 'Grade / GPA'), $app['grade_text']],
        [t('ผลสอบภาษาอังกฤษ', 'English test'), trim($app['english_test'] . ' ' . $app['english_score'])], [t('ระดับภาษาไทย', 'Thai level'), $app['thai_level']],
        [t('แหล่งทุน', 'Funding'), $app['funding']], [t('ผู้สนับสนุน/ผู้ให้ทุน', 'Sponsor'), $app['sponsor_name']],
      ]) ?>
  <?php if ($sn = special_needs_rows($app)) echo pf_grid($sn); ?>

  <h2><?= e(t('3. สาขาวิชาที่สมัคร', '3. Programme applied for')) ?></h2>
  <?= pf_grid([[t('ระดับ', 'Level'), level_label((string)($app['level'] ?? ''))], [t('คณะ', 'Faculty'), prog_faculty($app)], [t('สาขาวิชา', 'Programme'), prog_name($app), true]]) ?>

  <h2><?= e(t('4. เอกสารที่แนบ', '4. Attached documents')) ?></h2>
  <div class="docs" style="gap:1mm 5mm">
    <?php foreach (application_docs('foreign') as $d):
          if (!$d['col']) { echo '<span>' . $check(true) . e(doc_label($d)) . '</span>'; continue; }
          $need = doc_required($d, (string)$app['prefix'], false, $inTh); $has = !empty($app[$d['col']]);
          if (!$need && !$has) continue; ?>
      <span><?= $check($has) ?><?= e(doc_label($d)) ?></span>
    <?php endforeach; ?>
  </div>

  <p class="note"><?= e(t('ข้าพเจ้าขอรับรองว่า ข้อมูลและเอกสารที่ให้ไว้ข้างต้นเป็นความจริงทุกประการ หากตรวจพบว่าเป็นเท็จ ข้าพเจ้ายินยอมให้มหาวิทยาลัยตัดสิทธิ์การสมัครและการเข้าศึกษา และยินยอมให้มหาวิทยาลัยเก็บรวบรวม ใช้ข้อมูลส่วนบุคคลเพื่อการรับสมัครตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. ๒๕๖๒ (ให้ความยินยอมทางระบบออนไลน์เมื่อ ', 'I certify that the information and documents provided above are true and complete. If any of it is found to be false, I agree that the University may cancel my application and admission, and I consent to the University collecting and using my personal data for admission purposes in accordance with the Personal Data Protection Act B.E. 2562 (2019) (consent given online on ')) ?><?= e(thai_date($app['consent_at'], true)) ?>)</p>

  <div class="sign"><div class="box">
    <div class="line"></div>
    <div>(<?= e($name) ?>)</div>
    <div><?= e(t('ผู้สมัคร / Applicant', 'Applicant')) ?> &nbsp;·&nbsp; <?= e(t('วันที่ ........../........../..........', 'Date ........../........../..........')) ?></div>
  </div></div>

  <div class="staff">
    <div class="ttl"><?= e(t('สำหรับเจ้าหน้าที่', 'For staff use only')) ?></div>
    <div><?= $check(false) ?><?= e(t('เอกสารครบถ้วน', 'Documents complete')) ?> &nbsp;&nbsp; <?= $check(false) ?><?= e(t('เอกสารไม่ครบ (ระบุ)', 'Documents incomplete (specify)')) ?> ................................................</div>
    <div class="cols">
      <div><?= e(t('ลงชื่อ ......................................... เจ้าหน้าที่ตรวจเอกสาร', 'Signed ......................................... Document checker')) ?></div>
      <div><?= e(t('วันที่ ........../........../..............', 'Date ........../........../..............')) ?></div>
    </div>
  </div>

  <?= print_foot($app) ?>
    <?php
    $sheetInner = ob_get_clean();
    $css = '.sheet{font-size:10pt;line-height:1.4;padding:8mm 13mm 10mm}.head{padding-bottom:2.5mm;gap:4mm}.head img.seal{width:21mm;height:21mm}.head .t .u{font-size:11.5pt}.head .t .f{font-size:15.5pt;margin-top:0}.head .t .y{font-size:10pt}.photo{width:24mm;height:29mm;font-size:8pt}.meta{margin:2mm 0 0}.no{font-size:11.5pt}h2{font-size:11pt;margin:2.2mm 0 .8mm;padding:.2mm 3mm}.row{margin:1.1mm 0;gap:3mm}.row>div{white-space:normal}.lbl{margin-right:1mm}.val{padding:0 1mm}.addr{margin:1.1mm 0}.docs{margin:1mm 0;font-size:10pt}.note{font-size:8.8pt;margin:1.8mm 0 1mm;line-height:1.35}.sign{margin-top:2mm}.sign .box{width:110mm}.sign .line{height:4.5mm}.staff{margin-top:1.4mm;padding:1.2mm 4mm 1.6mm}.staff .ttl{font-size:9.5pt}.staff .cols{margin-top:2mm}.cb{width:3.3mm;height:3.3mm;line-height:2.8mm;font-size:8pt;vertical-align:-.5mm;margin-right:1.2mm}.foot{left:13mm;right:13mm;bottom:5mm}';
    doc_shell(t('ใบสมัคร ', 'Application ') . $app['app_no'], $fileBase, $sheetInner, $back, $css);
}

/** บัตรประจำตัวผู้เข้าสอบ (แทรกรูปถ่ายอัตโนมัติ) */
function render_admit_card(array $app, array $session, string $back): void
{
    $name = pf_name($app); $nameEn = pf_name_en($app);
    $photo = $app['doc_photo'] ? href('file.php?a=' . $app['id'] . '&t=photo') : '';
    $kind = pf_kind((string)$session['kind']);
    $room = trim($session['venue'] . ($session['room'] !== '' ? ' ' . $session['room'] : ''));
    $v = fn($s) => '<span class="val">' . e($s) . '</span>';
    $fileBase = 'admit_card_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$app['app_no']);
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
    <div class="t">
      <div class="u"><?= e(pf_univ()) ?></div>
      <div class="f"><?= e(t('บัตรประจำตัวผู้เข้าสอบ', 'Examination Admit Card')) ?></div>
      <div class="y"><?= e($kind) ?> · <?= e(t('ปีการศึกษา ', 'Academic year ')) ?><?= e(pf_year()) ?></div>
    </div>
    <div class="photo <?= $photo ? 'has' : '' ?>"><?php if ($photo): ?><img src="<?= e($photo) ?>" alt=""><?php else: ?><?= pf_photo_ph() ?><?php endif; ?></div>
  </div>

  <div class="seatbox">
    <div><div class="k"><?= e(t('เลขที่ใบสมัคร', 'Application No.')) ?></div><div class="n"><?= e($app['app_no']) ?></div></div>
    <div style="text-align:right"><div class="k"><?= e(t('เลขที่นั่ง / ลำดับ', 'Seat No.')) ?></div><div class="n big"><?= $app['exam_seat'] ? (int)$app['exam_seat'] : '-' ?></div></div>
  </div>

  <div class="row"><div class="w"><span class="lbl"><?= e(t('ชื่อ-นามสกุล', 'Full name')) ?></span><?= $v($name) ?></div></div>
  <?php if ($nameEn !== ''): ?><div class="row"><div class="w"><span class="lbl"><?= e(t('ชื่อ (อังกฤษ)', 'Name (English)')) ?></span><?= $v($nameEn) ?></div></div><?php endif; ?>
  <div class="row"><div class="w"><span class="lbl"><?= e(t('สาขาวิชาที่สมัคร', 'Programme applied for')) ?></span><?= $v(prog_name($app) ?: '-') ?></div></div>

  <h2><?= e(t('รายละเอียดการสอบ', 'Examination details')) ?></h2>
  <div class="row"><div class="w"><span class="lbl"><?= e(t('รายการ', 'Session')) ?></span><?= $v($session['title']) ?></div></div>
  <div class="row"><div class="w"><span class="lbl"><?= e(t('วันที่', 'Date')) ?></span><?= $v(thai_date_long($session['exam_date'])) ?></div><div class="w"><span class="lbl"><?= e(t('เวลา', 'Time')) ?></span><?= $v(exam_time_range($session)) ?></div></div>
  <div class="row"><div class="w"><span class="lbl"><?= e(t('สถานที่', 'Venue')) ?></span><?= $v($room) ?></div></div>
  <?php if (!empty($session['note'])): ?><div class="row"><div class="w"><span class="lbl"><?= e(t('หมายเหตุ', 'Note')) ?></span><?= $v($session['note']) ?></div></div><?php endif; ?>

  <h2><?= e(t('ข้อปฏิบัติสำหรับผู้เข้าสอบ', 'Instructions for candidates')) ?></h2>
  <ol class="rules">
    <li><?= e(t('นำบัตรนี้และบัตรประจำตัวประชาชนฉบับจริงมาแสดงต่อกรรมการคุมสอบทุกครั้ง', 'Bring this card and your original national ID card (or passport) and show them to the invigilator every time.')) ?></li>
    <li><?= e(t('มาถึงสถานที่สอบก่อนเวลาอย่างน้อย 30 นาที ผู้มาสายเกิน 15 นาทีอาจไม่ได้รับอนุญาตให้เข้าสอบ', 'Arrive at the venue at least 30 minutes early. Candidates more than 15 minutes late may not be allowed to sit the examination.')) ?></li>
    <li><?= e(t('แต่งกายสุภาพเรียบร้อย พระภิกษุสามเณรครองจีวรให้เรียบร้อย', 'Dress neatly and modestly. Monks and novices must wear their robes properly.')) ?></li>
    <li><?= e(t('ห้ามนำโทรศัพท์มือถือ อุปกรณ์สื่อสาร หรืออุปกรณ์อิเล็กทรอนิกส์เข้าห้องสอบ เว้นแต่ได้รับอนุญาต', 'Mobile phones, communication devices and electronic devices are not allowed in the examination room unless permitted.')) ?></li>
    <li><?= e(t('ปฏิบัติตามคำสั่งของกรรมการคุมสอบอย่างเคร่งครัด การทุจริตจะถูกตัดสิทธิ์ทันที', 'Follow the invigilator\'s instructions strictly. Any cheating will result in immediate disqualification.')) ?></li>
  </ol>

  <div class="cut"><?= icon('scissors') ?> - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - <?= e(t('ตัดตามเส้นประ', 'cut along the dotted line')) ?> - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -</div>
  <div class="staff">
    <div class="ttl"><?= e(t('สำหรับกรรมการคุมสอบ (เก็บไว้เป็นหลักฐาน)', 'For invigilator (kept as record)')) ?></div>
    <div class="row" style="margin-top:2mm"><div class="w"><span class="lbl"><?= e(t('เลขที่ใบสมัคร', 'Application No.')) ?></span><?= $v($app['app_no']) ?> &nbsp;<span class="lbl"><?= e(t('ที่นั่ง', 'Seat')) ?></span><?= $v($app['exam_seat'] ?: '-') ?> &nbsp;<span class="lbl"><?= e(t('ชื่อ', 'Name')) ?></span><?= $v($name) ?></div></div>
    <div class="cols"><div><?= e(t('ลายมือชื่อผู้เข้าสอบ', 'Candidate\'s signature')) ?> ...................................................</div><div><?= e(t('กรรมการคุมสอบ', 'Invigilator')) ?> ...................................................</div></div>
  </div>

  <?= print_foot($app) ?>
    <?php
    $css = '.seatbox{display:flex;justify-content:space-between;align-items:center;margin:4mm 0 3mm;padding:3mm 5mm;border:2px solid var(--pk);border-radius:3mm;background:#fff;position:relative}
      .seatbox .k{font-size:10pt;color:#555}.seatbox .n{font-size:17pt;font-weight:700;color:var(--pk-dk)}.seatbox .n.big{font-size:30pt;line-height:1.1}
      .rules{margin:1mm 0 0 6mm;padding:0;font-size:11pt;line-height:1.55;position:relative}.rules li{margin:.8mm 0}
      .cut{margin:8mm 0 4mm;text-align:center;font-size:9pt;color:#777;white-space:nowrap;overflow:hidden;position:relative}';
    doc_shell(t('บัตรประจำตัวผู้เข้าสอบ ', 'Examination Admit Card ') . $app['app_no'], $fileBase, ob_get_clean(), $back, $css);
}

/** หลักฐานการรับชำระเงิน (ใบเสร็จอย่างไม่เป็นทางการของระบบ) */
function render_receipt(array $app, array $pay, string $back): void
{
    $name = pf_name($app); $nameEn = pf_name_en($app);
    $v = fn($s) => '<span class="val">' . e($s) . '</span>';
    $fileBase = 'receipt_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$pay['receipt_no']);
    $kind = pay_kind_label((string)$pay['kind']);
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
    <div class="t">
      <div class="u"><?= e(pf_univ()) ?></div>
      <div class="f"><?= e(t('หลักฐานการรับชำระเงิน', 'Payment Receipt')) ?></div>
      <div class="y"><?= is_en() ? '' : 'Payment Receipt · ' ?><?= e($kind) ?> <?= e(t('ปีการศึกษา ', 'Academic year ')) ?><?= e(pf_year()) ?></div>
    </div>
  </div>
  <div class="meta"><div class="no"><?= e(t('เลขที่: ', 'Receipt No.: ')) ?><?= e($pay['receipt_no']) ?></div><div><?= e(t('วันที่ออกหลักฐาน: ', 'Date issued: ')) ?><b><?= e(thai_date($pay['verified_at'])) ?></b></div></div>

  <h2><?= e(t('ข้อมูลผู้ชำระเงิน', 'Payer information')) ?></h2>
  <div class="row"><div class="w"><span class="lbl"><?= e(t('ได้รับเงินจาก', 'Received from')) ?></span><?= $v($name) ?></div></div>
  <?php if ($nameEn !== ''): ?><div class="row"><div class="w"><span class="lbl"><?= e(t('ชื่อ (อังกฤษ)', 'Name (English)')) ?></span><?= $v($nameEn) ?></div></div><?php endif; ?>
  <div class="row"><div><span class="lbl"><?= e(t('เลขที่ใบสมัคร', 'Application No.')) ?></span><?= $v($app['app_no']) ?></div><div><span class="lbl"><?= e(t('สาขาวิชา', 'Programme')) ?></span><?= $v(prog_name($app) ?: '-') ?></div></div>

  <h2><?= e(t('รายการรับชำระ', 'Payment details')) ?></h2>
  <table class="rt">
    <tr><th style="width:12mm"><?= e(t('ที่', 'No.')) ?></th><th><?= e(t('รายการ', 'Description')) ?></th><th style="width:42mm;text-align:right"><?= e(t('จำนวนเงิน (บาท)', 'Amount (THB)')) ?></th></tr>
    <tr><td>1</td><td><?= e($kind) ?> — <?= e(t('ใบสมัครเลขที่ ', 'Application No. ')) ?><?= e($app['app_no']) ?></td><td style="text-align:right"><?= e(money($pay['amount'])) ?></td></tr>
    <tr class="tot"><td colspan="2" style="text-align:right"><?= e(t('รวมทั้งสิ้น', 'Total')) ?></td><td style="text-align:right"><?= e(money($pay['amount'])) ?></td></tr>
  </table>
  <?php if (!is_en()): ?><div class="row" style="margin-top:3mm"><div class="w"><span class="lbl">จำนวนเงินตัวอักษร</span><?= $v('(' . thai_baht_text($pay['amount']) . ')') ?></div></div><?php endif; ?>
  <div class="row"<?= is_en() ? ' style="margin-top:3mm"' : '' ?>><div><span class="lbl"><?= e(t('วิธีชำระ', 'Payment method')) ?></span><?= $v(is_en() ? 'Bank transfer' . ($pay['bank'] !== '' ? ' — ' . $pay['bank'] : '') : 'โอนเงิน' . ($pay['bank'] !== '' ? ' ธนาคาร' . $pay['bank'] : '')) ?></div><div><span class="lbl"><?= e(t('วัน-เวลาที่โอน', 'Date / time of transfer')) ?></span><?= $v(thai_date($pay['paid_at'], true)) ?></div></div>

  <div class="sign" style="margin-top:16mm"><div class="box">
    <div class="line"></div><div><?= e(t('(เจ้าหน้าที่ผู้ตรวจสอบ)', '(Verifying officer)')) ?></div><div><?= e(t('งานรับสมัครนิสิต', 'Student Admissions')) ?></div></div></div>
  <p class="note" style="margin-top:8mm"><?= e(t('เอกสารนี้ออกโดยระบบรับสมัครนิสิตออนไลน์ เพื่อเป็นหลักฐานว่ามหาวิทยาลัยได้ตรวจสอบและยืนยันการรับชำระเงินแล้ว ไม่ใช่ใบกำกับภาษี', 'This document is issued by the online admission system as evidence that the University has verified and confirmed receipt of the payment. It is not a tax invoice.')) ?></p>
  <?= print_foot($app) ?>
    <?php
    $css = '.rt{width:100%;border-collapse:collapse;position:relative}.rt th,.rt td{border:1px solid #444;padding:2mm 3mm}.rt th{background:#F6E9EF}.rt .tot td{font-weight:700;font-size:13pt;background:#FFF8E6}';
    doc_shell(t('หลักฐานการรับชำระเงิน ', 'Payment Receipt ') . $pay['receipt_no'], $fileBase, ob_get_clean(), $back, $css);
}

/** แบบรายงานตัวนิสิตใหม่ (ใช้เป็นหลักฐาน) */
function render_reportin_form(array $app, array $ri, string $back): void
{
    $name = pf_name($app); $nameEn = pf_name_en($app);
    $photo = $app['doc_photo'] ? href('file.php?a=' . $app['id'] . '&t=photo') : '';
    $v = fn($s, $d = 14) => trim((string)$s) !== '' ? '<span class="val">' . e($s) . '</span>' : '<span class="val blank">' . str_repeat('&nbsp;', $d) . '</span>';
    $check = fn(bool $on) => '<span class="cb">' . ($on ? '&#10003;' : '') . '</span>';
    $fileBase = 'reportin_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$app['app_no']);
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
    <div class="t">
      <div class="u"><?= e(pf_univ()) ?></div>
      <div class="f"><?= e(t('แบบรายงานตัวนิสิตใหม่', 'New Student Report-in Form')) ?></div>
      <div class="y"><?= e(t('ปีการศึกษา ', 'Academic year ')) ?><?= e(pf_year()) ?></div>
    </div>
    <div class="photo <?= $photo ? 'has' : '' ?>"><?php if ($photo): ?><img src="<?= e($photo) ?>" alt=""><?php else: ?><?= pf_photo_ph() ?><?php endif; ?></div>
  </div>
  <div class="meta"><div class="no"><?= e(t('เลขที่ใบสมัคร: ', 'Application No.: ')) ?><?= e($app['app_no']) ?></div><div><?= e(t('รหัสนิสิต: ', 'Student ID: ')) ?><b><?= e($ri['student_no'] ?: '-') ?></b></div></div>

  <h2><?= e(t('๑. ข้อมูลนิสิต', '1. Student information')) ?></h2>
  <div class="row"><div class="w"><span class="lbl"><?= e(t('ชื่อ-นามสกุล', 'Full name')) ?></span><?= $v($name, 30) ?></div></div>
  <?php if ($nameEn !== ''): ?><div class="row"><div class="w"><span class="lbl"><?= e(t('ชื่อ (อังกฤษ)', 'Name (English)')) ?></span><?= $v($nameEn, 30) ?></div></div><?php endif; ?>
  <div class="row"><div><span class="lbl"><?= e(t('สาขาวิชา', 'Programme')) ?></span><?= $v(prog_name($app), 16) ?></div><div><span class="lbl"><?= e(t('คณะ', 'Faculty')) ?></span><?= $v(prog_faculty($app), 12) ?></div></div>
  <div class="row"><div><span class="lbl"><?= e(t('โทรศัพท์', 'Phone')) ?></span><?= $v($app['phone'], 10) ?></div><div><span class="lbl"><?= e(t('อีเมล', 'E-mail')) ?></span><?= $v($app['email'] ?? '', 10) ?></div></div>
  <h2><?= e(t('๒. ผู้ติดต่อกรณีฉุกเฉิน', '2. Emergency contact')) ?></h2>
  <div class="row"><div><span class="lbl"><?= e(t('ชื่อ-นามสกุล', 'Full name')) ?></span><?= $v($ri['emergency_name'], 16) ?></div><div style="flex:.6"><span class="lbl"><?= e(t('ความสัมพันธ์', 'Relationship')) ?></span><?= $v($ri['emergency_relation'], 8) ?></div></div>
  <div class="row"><div><span class="lbl"><?= e(t('โทรศัพท์', 'Phone')) ?></span><?= $v($ri['emergency_phone'], 12) ?></div><div><span class="lbl"><?= e(t('โรคประจำตัว/แพ้ยา', 'Medical conditions / drug allergies')) ?></span><?= $v($ri['health_note'] ?: t('ไม่มี', 'None'), 6) ?></div></div>
  <h2><?= e(t('๓. เอกสารรายงานตัว', '3. Report-in documents')) ?></h2>
  <div class="docs"><span><?= $check((bool)$ri['doc_house_reg']) ?><?= e(t('สำเนาทะเบียนบ้าน', 'Copy of house registration / proof of address')) ?></span><span><?= $check((bool)$ri['doc_grad_proof']) ?><?= e(t('หลักฐานการสำเร็จการศึกษา', 'Proof of graduation')) ?></span>
    <span><?= $check(is_paid((int)$app['id'], 'enrollment') && fee_enabled('enrollment')) ?><?= e(t('ชำระค่าธรรมเนียมแรกเข้า', 'Enrolment fee paid')) ?><?= fee_enabled('enrollment') ? '' : e(t(' (ไม่มี)', ' (none)')) ?></span></div>
  <p class="note"><?= e(t('ข้าพเจ้าขอรับรองว่าข้อมูลและเอกสารที่ส่งเป็นความจริง และยืนยันสิทธิ์เข้าศึกษาในสาขาดังกล่าว ส่งข้อมูลทางระบบออนไลน์เมื่อ ', 'I certify that the information and documents submitted are true, and I confirm my place in the above programme. Submitted online on ')) ?><?= e(thai_date($ri['submitted_at'], true)) ?></p>
  <div class="sign"><div class="box"><div class="line"></div><div>(<?= e($name) ?>)</div><div><?= e(t('นิสิต', 'Student')) ?></div><div><?= e(t('วันที่ ........../........../..............', 'Date ........../........../..............')) ?></div></div></div>
  <div class="staff"><div class="ttl"><?= e(t('สำหรับเจ้าหน้าที่', 'For staff use only')) ?></div>
    <div style="margin-top:1mm"><?= $check($ri['status'] === 'verified') ?><?= e(t('ตรวจเอกสารครบถ้วน', 'Documents verified complete')) ?> &nbsp;&nbsp; <?= $check(false) ?><?= e(t('เอกสารไม่ครบ (ระบุ)', 'Documents incomplete (specify)')) ?> ......................................................</div>
    <div class="cols"><div><?= e(t('ลงชื่อ .......................................... เจ้าหน้าที่ทะเบียน', 'Signed .......................................... Registrar officer')) ?></div><div><?= e(t('วันที่ ........../........../..............', 'Date ........../........../..............')) ?></div></div></div>
  <?= print_foot($app) ?>
    <?php
    doc_shell(t('แบบรายงานตัว ', 'Report-in Form ') . $app['app_no'], $fileBase, ob_get_clean(), $back);
}

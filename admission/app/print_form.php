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
    return '<div class="foot"><div class="ft">พิมพ์จากระบบรับสมัครนิสิตออนไลน์<br>' . e(url('')) . '<br>พิมพ์เมื่อ ' . e(thai_date(now(), true)) . '</div>'
        . '<div class="bcbox">' . app_barcode_tag($app) . '<div class="bcn">' . e($app['app_no']) . '</div></div>'
        . '<div class="qrbox"><div>สำหรับเจ้าหน้าที่:<br>สแกนเพื่อตรวจสอบใบสมัคร<br>(บาร์โค้ด / QR Code)</div>' . app_qr_tag($app, '16mm') . '</div></div>';
}

function doc_shell(string $title, string $fileBase, string $sheetInner, string $back, string $extraCss = ''): void
{
    ?><!doctype html>
<html lang="th"><head>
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
  <button type="button" id="bPrint"><?= icon('printer') ?> พิมพ์</button>
  <button type="button" id="bPdf"><?= icon('file-text') ?> บันทึกเป็น PDF</button>
  <button type="button" id="bPng"><?= icon('image') ?> บันทึกเป็นภาพ PNG</button>
  <a class="back" href="<?= e($back) ?>"><?= icon('arrow-left') ?> กลับ</a>
</div>

<div id="stage">
<div class="sheet" id="sheet"><?= $sheetInner ?></div>
</div>

<script>
(function(){
  var FILE=<?= json_encode($fileBase) ?>, stage=document.getElementById('stage'), sheet=document.getElementById('sheet');
  // ย่อหน้าจอให้พอดีกับมือถือ (ไม่กระทบการพิมพ์/บันทึกไฟล์)
  function fit(){var w=sheet.offsetWidth+16,s=Math.min(1,window.innerWidth/w);stage.style.zoom=s}
  fit();addEventListener('resize',fit);

  function busy(t){Swal.fire({title:t,allowOutsideClick:false,didOpen:function(){Swal.showLoading()}})}
  function fail(e){console.error(e);Swal.fire({icon:'error',title:'บันทึกไฟล์ไม่สำเร็จ',text:'กรุณาลองใหม่ หรือใช้ปุ่ม “พิมพ์” แล้วเลือก Save as PDF',confirmButtonColor:'#B0006A'})}
  function render(){
    var fonts=document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve();
    return fonts.then(function(){
      return html2canvas(sheet,{scale:3,useCORS:true,backgroundColor:'#ffffff',logging:false,
        onclone:function(d){var s=d.getElementById('stage');s.style.zoom=1;s.style.padding=0}});
    });
  }
  document.getElementById('bPrint').onclick=function(){window.print()};
  document.getElementById('bPng').onclick=function(){
    busy('กำลังสร้างภาพ PNG…');
    render().then(function(c){c.toBlob(function(b){
      var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download=FILE+'.png';document.body.appendChild(a);a.click();a.remove();
      setTimeout(function(){URL.revokeObjectURL(a.href)},2000);
      Swal.fire({icon:'success',title:'บันทึกภาพแล้ว',timer:1600,showConfirmButton:false});
    },'image/png')}).catch(fail);
  };
  document.getElementById('bPdf').onclick=function(){
    busy('กำลังสร้างไฟล์ PDF…');
    render().then(function(c){
      var pdf=new window.jspdf.jsPDF({orientation:'portrait',unit:'mm',format:'a4',compress:true});
      pdf.addImage(c.toDataURL('image/jpeg',0.95),'JPEG',0,0,210,297);
      pdf.save(FILE+'.pdf');
      Swal.fire({icon:'success',title:'บันทึก PDF แล้ว',timer:1600,showConfirmButton:false});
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
    $nid = dec_value($app['national_id_enc']);
    $nidFmt = strlen($nid) === 13 ? nid_format($nid) : '-';
    $age = $app['birth_date'] ? (int)date_diff(date_create($app['birth_date']), date_create('today'))->y : null;
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $photo = $app['doc_photo'] ? href('file.php?a=' . $app['id'] . '&t=photo') : '';
    $check = fn(bool $on) => '<span class="cb">' . ($on ? '&#10003;' : '') . '</span>';
    $v = fn($s, $dots = 30) => $s !== null && trim((string)$s) !== '' ? '<span class="val">' . e($s) . '</span>' : '<span class="val blank">' . str_repeat('&nbsp;', $dots) . '</span>';
    $fileBase = 'application_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$app['app_no']);
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="ตราสัญลักษณ์มหาวิทยาลัย">
    <div class="t">
      <div class="u">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่</div>
      <div class="f">ใบสมัครเข้าศึกษาต่อ<?= e($app['level'] ?? 'ระดับปริญญาตรี') ?></div>
      <div class="y">ปีการศึกษา <?= e((string)cfg('cycle.year_be', 2570)) ?></div>
    </div>
    <div class="photo <?= $photo ? 'has' : '' ?>">
      <?php if ($photo): ?><img id="photoImg" src="<?= e($photo) ?>" alt="รูปถ่ายผู้สมัคร"><?php else: ?>ติดรูปถ่าย<br>ขนาด 1 นิ้ว<?php endif; ?>
    </div>
  </div>

  <div class="meta">
    <div class="no">เลขที่ใบสมัคร: <?= e($app['app_no']) ?></div>
    <div>วันที่สมัคร: <b><?= e(thai_date($app['submitted_at'])) ?></b></div>
  </div>

  <h2>๑. ข้อมูลผู้สมัคร</h2>
  <div class="row"><div class="w"><span class="lbl">ชื่อ-นามสกุล</span><?= $v($name, 30) ?> <span class="lbl">(อังกฤษ)</span><?= $v(trim(($app['name_en_first'] ?? '') . ' ' . ($app['name_en_last'] ?? '')), 20) ?></div></div>
  <?php if (in_array($app['prefix'], ['พระ', 'สามเณร'], true)): ?>
  <div class="row"><div><span class="lbl">ฉายา</span><?= $v($app['monk_name'] ?? '', 8) ?></div><div><span class="lbl">วัด</span><?= $v($app['monk_temple'] ?? '', 10) ?></div><div style="flex:.5"><span class="lbl">พรรษา</span><?= $v($app['monk_vassa'] ?? '', 3) ?></div></div>
  <?php endif; ?>
  <div class="row"><div><span class="lbl">เลขบัตรประชาชน</span><?= $v($nidFmt, 6) ?></div>
    <div><span class="lbl">วัน/เดือน/ปีเกิด</span><?= $v(thai_date($app['birth_date']), 6) ?><?= $age !== null ? ' <span class="lbl">อายุ</span>' . $v($age . ' ปี', 2) : '' ?></div></div>
  <div class="row"><div><span class="lbl">เพศ</span><?= $v($app['gender'] ?? '', 4) ?> <span class="lbl">สัญชาติ</span><?= $v($app['nationality'] ?? '', 4) ?></div>
    <div><span class="lbl">เชื้อชาติ</span><?= $v($app['ethnicity'] ?? '', 4) ?> <span class="lbl">ศาสนา</span><?= $v($app['religion'] ?? '', 4) ?></div></div>
  <div class="row"><div><span class="lbl">โทรศัพท์มือถือ</span><?= $v($app['phone'], 10) ?></div>
    <div><span class="lbl">อีเมล</span><?= $v($app['email'], 10) ?><?= !empty($app['line_id']) ? ' <span class="lbl">LINE</span>' . $v($app['line_id'], 4) : '' ?></div></div>
  <div class="addr"><span class="lbl">ที่อยู่ตามทะเบียนบ้าน</span><?= $v(address_compose(['line' => $app['reg_line'] ?? '', 'province' => $app['reg_province'] ?? '', 'district' => $app['reg_district'] ?? '', 'subdistrict' => $app['reg_subdistrict'] ?? '', 'zip' => $app['reg_zip'] ?? '']), 40) ?></div>
  <div class="addr"><span class="lbl">ที่อยู่ปัจจุบัน</span><?= $v($app['address'], 50) ?></div>
  <div class="row"><div><span class="lbl">บิดา</span><?= $v($app['father_name'] ?? '', 14) ?></div><div><span class="lbl">มารดา</span><?= $v($app['mother_name'] ?? '', 14) ?></div></div>
  <?php if (!empty($app['parent_phone'])): ?><div class="row"><div><span class="lbl">โทรศัพท์ผู้ปกครอง</span><?= $v($app['parent_phone'], 10) ?></div></div><?php endif; ?>

  <h2>๒. ประวัติการศึกษา</h2>
  <div class="row"><div><span class="lbl">สถานศึกษาเดิม</span><?= $v($app['school'], 20) ?></div>
    <div style="flex:.45"><span class="lbl">เกรดเฉลี่ยสะสม</span><?= $v($app['gpa'] !== null ? number_format((float)$app['gpa'], 2) : '', 4) ?></div></div>

  <h2>๓. สาขาวิชาที่สมัคร</h2>
  <div class="row"><div><span class="lbl">สาขาวิชา</span><?= $v($app['program_name'], 20) ?></div>
    <div><span class="lbl">คณะ</span><?= $v($app['faculty'], 14) ?></div></div>

  <h2>๔. เอกสารที่แนบ</h2>
  <div class="docs" style="gap:2mm 6mm">
    <span><?= $check(true) ?>แบบสมัคร (ระบบออนไลน์)</span>
    <?php foreach (application_docs() as $d): if (!$d['col']) continue;
          $need = doc_required($d, $app['prefix'], (bool)($app['name_changed'] ?? 0)); $has = !empty($app[$d['col']]);
          if (!$need && !$has) continue; ?>
      <span><?= $check($has) ?><?= e($d['label']) ?></span>
    <?php endforeach; ?>
  </div>

  <p class="note">ข้าพเจ้าขอรับรองว่า ข้อมูลและเอกสารที่ให้ไว้ข้างต้นเป็นความจริงทุกประการ หากตรวจพบว่าเป็นเท็จ ข้าพเจ้ายินยอมให้มหาวิทยาลัยตัดสิทธิ์การสมัครและการเข้าศึกษา และยินยอมให้มหาวิทยาลัยเก็บรวบรวม ใช้ข้อมูลส่วนบุคคลเพื่อการรับสมัครตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. ๒๕๖๒ (ให้ความยินยอมทางระบบออนไลน์เมื่อ <?= e(thai_date($app['consent_at'], true)) ?>)</p>

  <div class="sign"><div class="box">
    <div class="line"></div>
    <div>(<?= e($name) ?>)</div>
    <div>ผู้สมัคร</div>
    <div>วันที่ ........../........../..............</div>
  </div></div>

  <div class="staff">
    <div class="ttl">สำหรับเจ้าหน้าที่</div>
    <div style="margin-top:1mm"><?= $check(false) ?>เอกสารครบถ้วน &nbsp;&nbsp; <?= $check(false) ?>เอกสารไม่ครบ (ระบุ) ....................................................................</div>
    <div class="cols">
      <div>ลงชื่อ ......................................... เจ้าหน้าที่ตรวจเอกสาร</div>
      <div>วันที่ ........../........../..............</div>
    </div>
  </div>

  <?= print_foot($app) ?>

    <?php
    $sheetInner = ob_get_clean();
    // ใบสมัครมีข้อมูลมาก: ย่อตัวอักษร/ระยะห่างให้พอดี A4 หน้าเดียว
    doc_shell('ใบสมัคร ' . $app['app_no'], $fileBase, $sheetInner, $back, '.sheet{font-size:11pt;line-height:1.48;padding-top:9mm}.head img.seal{width:23mm;height:23mm}.head .t .u{font-size:12pt}.head .t .f{font-size:17pt;margin-top:0}.head .t .y{font-size:10.5pt}.photo{width:24mm;height:29mm;font-size:8pt}.meta{margin:2.4mm 0 0}.no{font-size:12pt}h2{font-size:11.5pt;margin:2.4mm 0 1mm;padding:.3mm 3mm}.row{margin:1.2mm 0;gap:4mm}.addr{margin:1.2mm 0}.docs{margin:1.2mm 0;font-size:10.5pt}.note{font-size:9.5pt;margin:2mm 0 1.2mm;line-height:1.4}.sign{margin-top:2mm}.sign .line{height:6mm}.staff{margin-top:2.4mm;padding:2.2mm 4.5mm 3mm}.staff .cols{margin-top:3mm}.cb{width:3.8mm;height:3.8mm;line-height:3.2mm;font-size:9pt;vertical-align:-.7mm}');
}

/** บัตรประจำตัวผู้เข้าสอบ (แทรกรูปถ่ายอัตโนมัติ) */
function render_admit_card(array $app, array $session, string $back): void
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $photo = $app['doc_photo'] ? href('file.php?a=' . $app['id'] . '&t=photo') : '';
    $kind = EXAM_KINDS[$session['kind']] ?? 'สอบ';
    $room = trim($session['venue'] . ($session['room'] !== '' ? ' ' . $session['room'] : ''));
    $v = fn($s) => '<span class="val">' . e($s) . '</span>';
    $fileBase = 'admit_card_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$app['app_no']);
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
    <div class="t">
      <div class="u">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่</div>
      <div class="f">บัตรประจำตัวผู้เข้าสอบ</div>
      <div class="y"><?= e($kind) ?> · ปีการศึกษา <?= e((string)cfg('cycle.year_be', 2570)) ?></div>
    </div>
    <div class="photo <?= $photo ? 'has' : '' ?>"><?php if ($photo): ?><img src="<?= e($photo) ?>" alt=""><?php else: ?>ติดรูปถ่าย<br>ขนาด 1 นิ้ว<?php endif; ?></div>
  </div>

  <div class="seatbox">
    <div><div class="k">เลขที่ใบสมัคร</div><div class="n"><?= e($app['app_no']) ?></div></div>
    <div style="text-align:right"><div class="k">เลขที่นั่ง / ลำดับ</div><div class="n big"><?= $app['exam_seat'] ? (int)$app['exam_seat'] : '-' ?></div></div>
  </div>

  <div class="row"><div class="w"><span class="lbl">ชื่อ-นามสกุล</span><?= $v($name) ?></div></div>
  <div class="row"><div class="w"><span class="lbl">สาขาวิชาที่สมัคร</span><?= $v($app['program_name'] ?? '-') ?></div></div>

  <h2>รายละเอียดการสอบ</h2>
  <div class="row"><div class="w"><span class="lbl">รายการ</span><?= $v($session['title']) ?></div></div>
  <div class="row"><div class="w"><span class="lbl">วันที่</span><?= $v(thai_date_long($session['exam_date'])) ?></div><div class="w"><span class="lbl">เวลา</span><?= $v(exam_time_range($session)) ?></div></div>
  <div class="row"><div class="w"><span class="lbl">สถานที่</span><?= $v($room) ?></div></div>
  <?php if (!empty($session['note'])): ?><div class="row"><div class="w"><span class="lbl">หมายเหตุ</span><?= $v($session['note']) ?></div></div><?php endif; ?>

  <h2>ข้อปฏิบัติสำหรับผู้เข้าสอบ</h2>
  <ol class="rules">
    <li>นำบัตรนี้และบัตรประจำตัวประชาชนฉบับจริงมาแสดงต่อกรรมการคุมสอบทุกครั้ง</li>
    <li>มาถึงสถานที่สอบก่อนเวลาอย่างน้อย 30 นาที ผู้มาสายเกิน 15 นาทีอาจไม่ได้รับอนุญาตให้เข้าสอบ</li>
    <li>แต่งกายสุภาพเรียบร้อย พระภิกษุสามเณรครองจีวรให้เรียบร้อย</li>
    <li>ห้ามนำโทรศัพท์มือถือ อุปกรณ์สื่อสาร หรืออุปกรณ์อิเล็กทรอนิกส์เข้าห้องสอบ เว้นแต่ได้รับอนุญาต</li>
    <li>ปฏิบัติตามคำสั่งของกรรมการคุมสอบอย่างเคร่งครัด การทุจริตจะถูกตัดสิทธิ์ทันที</li>
  </ol>

  <div class="cut"><?= icon('scissors') ?> - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - ตัดตามเส้นประ - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - - -</div>
  <div class="staff">
    <div class="ttl">สำหรับกรรมการคุมสอบ (เก็บไว้เป็นหลักฐาน)</div>
    <div class="row" style="margin-top:2mm"><div class="w"><span class="lbl">เลขที่ใบสมัคร</span><?= $v($app['app_no']) ?> &nbsp;<span class="lbl">ที่นั่ง</span><?= $v($app['exam_seat'] ?: '-') ?> &nbsp;<span class="lbl">ชื่อ</span><?= $v($name) ?></div></div>
    <div class="cols"><div>ลายมือชื่อผู้เข้าสอบ ...................................................</div><div>กรรมการคุมสอบ ...................................................</div></div>
  </div>

  <?= print_foot($app) ?>
    <?php
    $css = '.seatbox{display:flex;justify-content:space-between;align-items:center;margin:4mm 0 3mm;padding:3mm 5mm;border:2px solid var(--pk);border-radius:3mm;background:#fff;position:relative}
      .seatbox .k{font-size:10pt;color:#555}.seatbox .n{font-size:17pt;font-weight:700;color:var(--pk-dk)}.seatbox .n.big{font-size:30pt;line-height:1.1}
      .rules{margin:1mm 0 0 6mm;padding:0;font-size:11pt;line-height:1.55;position:relative}.rules li{margin:.8mm 0}
      .cut{margin:8mm 0 4mm;text-align:center;font-size:9pt;color:#777;white-space:nowrap;overflow:hidden;position:relative}';
    doc_shell('บัตรประจำตัวผู้เข้าสอบ ' . $app['app_no'], $fileBase, ob_get_clean(), $back, $css);
}

/** หลักฐานการรับชำระเงิน (ใบเสร็จอย่างไม่เป็นทางการของระบบ) */
function render_receipt(array $app, array $pay, string $back): void
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $v = fn($s) => '<span class="val">' . e($s) . '</span>';
    $fileBase = 'receipt_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$pay['receipt_no']);
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
    <div class="t">
      <div class="u">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่</div>
      <div class="f">หลักฐานการรับชำระเงิน</div>
      <div class="y">Payment Receipt · <?= e(PAY_KINDS[$pay['kind']]) ?> ปีการศึกษา <?= e((string)cfg('cycle.year_be', 2570)) ?></div>
    </div>
  </div>
  <div class="meta"><div class="no">เลขที่: <?= e($pay['receipt_no']) ?></div><div>วันที่ออกหลักฐาน: <b><?= e(thai_date($pay['verified_at'])) ?></b></div></div>

  <h2>ข้อมูลผู้ชำระเงิน</h2>
  <div class="row"><div class="w"><span class="lbl">ได้รับเงินจาก</span><?= $v($name) ?></div></div>
  <div class="row"><div><span class="lbl">เลขที่ใบสมัคร</span><?= $v($app['app_no']) ?></div><div><span class="lbl">สาขาวิชา</span><?= $v($app['program_name'] ?? '-') ?></div></div>

  <h2>รายการรับชำระ</h2>
  <table class="rt">
    <tr><th style="width:12mm">ที่</th><th>รายการ</th><th style="width:42mm;text-align:right">จำนวนเงิน (บาท)</th></tr>
    <tr><td>1</td><td><?= e(PAY_KINDS[$pay['kind']]) ?> — ใบสมัครเลขที่ <?= e($app['app_no']) ?></td><td style="text-align:right"><?= e(money($pay['amount'])) ?></td></tr>
    <tr class="tot"><td colspan="2" style="text-align:right">รวมทั้งสิ้น</td><td style="text-align:right"><?= e(money($pay['amount'])) ?></td></tr>
  </table>
  <div class="row" style="margin-top:3mm"><div class="w"><span class="lbl">จำนวนเงินตัวอักษร</span><?= $v('(' . thai_baht_text($pay['amount']) . ')') ?></div></div>
  <div class="row"><div><span class="lbl">วิธีชำระ</span><?= $v('โอนเงิน' . ($pay['bank'] !== '' ? ' ธนาคาร' . $pay['bank'] : '')) ?></div><div><span class="lbl">วัน-เวลาที่โอน</span><?= $v(thai_date($pay['paid_at'], true)) ?></div></div>

  <div class="sign" style="margin-top:16mm"><div class="box">
    <div class="line"></div><div>(เจ้าหน้าที่ผู้ตรวจสอบ)</div><div>งานรับสมัครนิสิต</div></div></div>
  <p class="note" style="margin-top:8mm">เอกสารนี้ออกโดยระบบรับสมัครนิสิตออนไลน์ เพื่อเป็นหลักฐานว่ามหาวิทยาลัยได้ตรวจสอบและยืนยันการรับชำระเงินแล้ว ไม่ใช่ใบกำกับภาษี</p>
  <?= print_foot($app) ?>
    <?php
    $css = '.rt{width:100%;border-collapse:collapse;position:relative}.rt th,.rt td{border:1px solid #444;padding:2mm 3mm}.rt th{background:#F6E9EF}.rt .tot td{font-weight:700;font-size:13pt;background:#FFF8E6}';
    doc_shell('หลักฐานการรับชำระเงิน ' . $pay['receipt_no'], $fileBase, ob_get_clean(), $back, $css);
}

/** แบบรายงานตัวนิสิตใหม่ (ใช้เป็นหลักฐาน) */
function render_reportin_form(array $app, array $ri, string $back): void
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $photo = $app['doc_photo'] ? href('file.php?a=' . $app['id'] . '&t=photo') : '';
    $v = fn($s, $d = 14) => trim((string)$s) !== '' ? '<span class="val">' . e($s) . '</span>' : '<span class="val blank">' . str_repeat('&nbsp;', $d) . '</span>';
    $check = fn(bool $on) => '<span class="cb">' . ($on ? '&#10003;' : '') . '</span>';
    $fileBase = 'reportin_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$app['app_no']);
    ob_start(); ?>
  <img class="wm" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
  <div class="head">
    <img class="seal" src="<?= e(href('assets/logo-seal.png')) ?>" alt="">
    <div class="t">
      <div class="u">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่</div>
      <div class="f">แบบรายงานตัวนิสิตใหม่</div>
      <div class="y">ปีการศึกษา <?= e((string)cfg('cycle.year_be', 2570)) ?></div>
    </div>
    <div class="photo <?= $photo ? 'has' : '' ?>"><?php if ($photo): ?><img src="<?= e($photo) ?>" alt=""><?php else: ?>ติดรูปถ่าย<br>ขนาด 1 นิ้ว<?php endif; ?></div>
  </div>
  <div class="meta"><div class="no">เลขที่ใบสมัคร: <?= e($app['app_no']) ?></div><div>รหัสนิสิต: <b><?= e($ri['student_no'] ?: '-') ?></b></div></div>

  <h2>๑. ข้อมูลนิสิต</h2>
  <div class="row"><div class="w"><span class="lbl">ชื่อ-นามสกุล</span><?= $v($name, 30) ?></div></div>
  <div class="row"><div><span class="lbl">สาขาวิชา</span><?= $v($app['program_name'] ?? '', 16) ?></div><div><span class="lbl">คณะ</span><?= $v($app['faculty'] ?? '', 12) ?></div></div>
  <div class="row"><div><span class="lbl">โทรศัพท์</span><?= $v($app['phone'], 10) ?></div><div><span class="lbl">อีเมล</span><?= $v($app['email'] ?? '', 10) ?></div></div>
  <h2>๒. ผู้ติดต่อกรณีฉุกเฉิน</h2>
  <div class="row"><div><span class="lbl">ชื่อ-นามสกุล</span><?= $v($ri['emergency_name'], 16) ?></div><div style="flex:.6"><span class="lbl">ความสัมพันธ์</span><?= $v($ri['emergency_relation'], 8) ?></div></div>
  <div class="row"><div><span class="lbl">โทรศัพท์</span><?= $v($ri['emergency_phone'], 12) ?></div><div><span class="lbl">โรคประจำตัว/แพ้ยา</span><?= $v($ri['health_note'] ?: 'ไม่มี', 6) ?></div></div>
  <h2>๓. เอกสารรายงานตัว</h2>
  <div class="docs"><span><?= $check((bool)$ri['doc_house_reg']) ?>สำเนาทะเบียนบ้าน</span><span><?= $check((bool)$ri['doc_grad_proof']) ?>หลักฐานการสำเร็จการศึกษา</span>
    <span><?= $check(is_paid((int)$app['id'], 'enrollment') && fee_enabled('enrollment')) ?>ชำระค่าธรรมเนียมแรกเข้า<?= fee_enabled('enrollment') ? '' : ' (ไม่มี)' ?></span></div>
  <p class="note">ข้าพเจ้าขอรับรองว่าข้อมูลและเอกสารที่ส่งเป็นความจริง และยืนยันสิทธิ์เข้าศึกษาในสาขาดังกล่าว ส่งข้อมูลทางระบบออนไลน์เมื่อ <?= e(thai_date($ri['submitted_at'], true)) ?></p>
  <div class="sign"><div class="box"><div class="line"></div><div>(<?= e($name) ?>)</div><div>นิสิต</div><div>วันที่ ........../........../..............</div></div></div>
  <div class="staff"><div class="ttl">สำหรับเจ้าหน้าที่</div>
    <div style="margin-top:1mm"><?= $check($ri['status'] === 'verified') ?>ตรวจเอกสารครบถ้วน &nbsp;&nbsp; <?= $check(false) ?>เอกสารไม่ครบ (ระบุ) ......................................................</div>
    <div class="cols"><div>ลงชื่อ .......................................... เจ้าหน้าที่ทะเบียน</div><div>วันที่ ........../........../..............</div></div></div>
  <?= print_foot($app) ?>
    <?php
    doc_shell('แบบรายงานตัว ' . $app['app_no'], $fileBase, ob_get_clean(), $back);
}

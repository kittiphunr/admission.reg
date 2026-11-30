<?php
require __DIR__ . '/app/bootstrap.php';
$u = current_user();
$programs = rows('SELECT * FROM programs WHERE active=1 ORDER BY sort_order, id');
$open = cycle_open();
$pageTitle = t('หน้าหลัก', 'Home');
require __DIR__ . '/partials/header.php';
?>
<section class="bg-gradient-to-br from-maroon to-maroon-dk text-white relative overflow-hidden rounded-[2rem]">
  <div class="absolute -right-20 -top-20 w-[360px] h-[360px] rounded-full border-[48px] border-saffron/15"></div>
  <div class="max-w-6xl mx-auto px-4 py-12 pb-16 relative">
    <span class="inline-block bg-saffron text-ink font-bold rounded-full px-4 py-0.5 text-sm"><?= e($open ? t('เปิดรับสมัครแล้ว', 'Applications are open') : t('ยังไม่อยู่ในช่วงรับสมัคร', 'Applications are not open at the moment')) ?></span>
    <h2 class="text-3xl md:text-4xl font-extrabold leading-[1.5] md:leading-[1.45] mt-4"><?php if (is_en()): ?>Your first step towards<br>an education of wisdom and virtue<?php else: ?>ก้าวแรกสู่การศึกษา<br>ที่สร้างปัญญาและคุณธรรม<?php endif; ?></h2>
    <p class="mt-4 max-w-xl opacity-95 leading-relaxed"><?= e(t('สมัครเรียนออนไลน์ ติดตามสถานะได้ตลอด ๒๔ ชั่วโมง และรับแจ้งผลทางอีเมล โดยไม่ต้องเดินทางมายื่นเอกสาร', 'Apply online, track your status around the clock and receive your results by e-mail, with no need to travel to submit documents.')) ?></p>
    <p class="mt-2 text-sm opacity-90 leading-relaxed"><?= e(t('ช่วงรับสมัคร: ', 'Application period: ')) ?><?= e(thai_date(cfg('cycle.open'))) ?> – <?= e(thai_date(cfg('cycle.close'))) ?></p>
    <div class="mt-6 flex flex-wrap gap-3">
      <?php if ($u): ?>
        <a class="<?= BTN2_CLS ?>" href="<?= e(href('dashboard.php')) ?>"><?= e(t('ตรวจสอบสถานะการสมัคร', 'Check application status')) ?></a>
        <a class="rounded-lg border-2 border-white px-6 py-3 font-bold hover:bg-white/10" href="<?= e(href('apply.php')) ?>"><?= e(t('ใบสมัครของฉัน', 'My application')) ?></a>
      <?php else: ?>
        <a class="<?= BTN2_CLS ?>" href="<?= e(href('register.php')) ?>"><?= e(t('สมัครเรียนออนไลน์', 'Apply online')) ?></a>
        <a class="rounded-lg border-2 border-white px-6 py-3 font-bold hover:bg-white/10" href="<?= e(href('login.php')) ?>"><?= e(t('เข้าสู่ระบบ / ตรวจสอบสถานะ', 'Sign in / Check status')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php
$steps5 = [[t('เลือกหลักสูตร', 'Choose a programme'), t('ตรวจสอบหลักสูตร วันเรียน และคุณสมบัติ', 'Check the programme, class days and eligibility')], [t('เตรียมเอกสาร', 'Prepare documents'), t('จัดเตรียมเอกสารให้ครบและอ่านได้ชัดเจน', 'Gather complete, clearly legible documents')], [t('ยื่นใบสมัคร', 'Submit your application'), t('สมัครผ่านช่องทางและช่วงเวลาที่ประกาศกำหนด', 'Apply through the announced channel and period')], [t('ตรวจสอบข้อมูล', 'Review'), t('เจ้าหน้าที่ตรวจคุณสมบัติและเอกสาร', 'Staff check your eligibility and documents')], [t('ยืนยันสิทธิ์', 'Confirm your place'), t('ดำเนินการตามประกาศภายในเวลาที่กำหนด', 'Follow the announcement within the deadline')]];
$checks4 = [t('ชื่อ–นามสกุลและเลขประจำตัวประชาชนถูกต้องตรงกันทุกเอกสาร', 'Your name and ID / passport number are correct and identical on every document'), t('เลือกหลักสูตรและระดับการศึกษาตรงตามความประสงค์ของผู้สมัคร', 'The programme and level you chose are the ones you intend to apply for'), t('เอกสารทุกฉบับอ่านได้ชัดเจน ไม่ขาด ไม่เบลอ และข้อมูลครบถ้วน', 'Every document is clear and complete, not torn or blurred'), t('หมายเลขโทรศัพท์และช่องทางติดต่อสามารถใช้งานได้จริง', 'Your phone number and contact details are working')];
$head = fn($icon, $color, $title, $sub) => '<div class="flex items-center gap-3 mb-4"><div class="grid place-items-center w-11 h-11 rounded-xl text-white text-xl" style="background:' . $color . '" aria-hidden="true">' . $icon . '</div><div><h3 class="text-xl md:text-2xl font-extrabold" style="color:' . $color . '">' . e($title) . '</h3><p class="text-sm text-muted">' . e($sub) . '</p></div></div>';
?>
<?php
$rounds = admission_rounds(); $nowRound = admission_round_now();
$rTone = [['#3D5FA8', '#F5F8FE', '#D6DFF3'], ['#2F6B3F', '#F5FAF6', '#D3E6D8'], ['#7A5A0C', '#FFFCF0', '#EDE3B8']];
$qual = [
    [t('ผู้จบ ม.6, กศน., ปวช., ปวส. หรือเทียบเท่า', 'Upper-secondary (M.6), non-formal education, vocational certificate / diploma holders or equivalent')],
    [t('ผู้สำเร็จการศึกษาระดับปริญญาตรีทุกสาขา', 'Graduates of a bachelor\'s degree in any field')],
    [t('ผู้สอบได้ ป.ธ.๓ ขึ้นไป', 'Those who have passed Pali Level 3 (Pa.Tho. 3) or higher')],
    [t('รองรับการปรับตำแหน่ง ปรับฐานเงินเดือน และปรับวุฒิ', 'Qualifications support position, salary-base and qualification adjustments')],
    [t('หลักสูตรและวุฒิได้รับการรับรองจากคุรุสภา, สกอ., ก.พ., สภาทนายความ และเนติบัณฑิตยสภา', 'Programmes and degrees are recognised by the Teachers\' Council, the Ministry of Higher Education (OHEC), the Civil Service Commission, the Lawyers Council and the Thai Bar')],
];
$welfare = [t('ห้องสมุดเพื่อการศึกษาค้นคว้า', 'Library for study and research'), t('ห้องเรียนคอมพิวเตอร์', 'Computer classrooms'), t('ห้องเรียนศาลจำลอง', 'Mock-court classroom'), t('ห้องให้คำปรึกษา', 'Counselling room'), t('มีทุนการศึกษา', 'Scholarships available'), t('หอพักนิสิต', 'Student dormitory'), t('ฟรีอาหารกลางวัน (ทุกวันอังคาร)', 'Free lunch (every Tuesday)'), t('รถรับ-ส่งฟรี', 'Free shuttle service'), t('กองทุนกู้ยืมเพื่อการศึกษา (กยศ.) ได้ตลอดหลักสูตร', 'Student loan fund (SLF) available throughout the programme')];
?>
<!-- ลำดับหน้าแรก (เพื่อการประชาสัมพันธ์): โปสเตอร์ , กำหนดการรับสมัคร , สาขา , คุณสมบัติ/สวัสดิการ , ค่าใช้จ่าย , ขั้นตอน , ผู้สมัครต่างชาติ , เอกสาร , สอบ/ประกาศผล , ติดต่อ , คำถามที่พบบ่อย -->
<section class="max-w-6xl mx-auto px-4 -mt-8 relative z-10 space-y-5">
  <?php if ($promoHtml = promo_img_html()): ?><div class="<?= CARD_CLS ?> !p-2 shadow-lg" id="promo"><?= $promoHtml ?></div><?php endif; ?>
  <div data-anim class="<?= CARD_CLS ?>" id="rounds">
    <?= $head(icon('calendar'), '#7A5A0C', t('กำหนดการรับสมัคร', 'Application rounds'), t('สมัครตั้งแต่วันนี้ ถึงสิ้นสุดแต่ละรอบ', 'Apply now — each round closes on the date shown')) ?>
    <div class="grid sm:grid-cols-3 gap-3">
      <?php foreach ($rounds as $i => [$n, $f, $to]): $c = $rTone[$i % 3]; $cur = $nowRound === $i; ?>
        <div class="rounded-2xl border-2 p-4 text-center" style="background:<?= $c[1] ?>;border-color:<?= $cur ? $c[0] : $c[2] ?>"<?= $cur ? ' aria-current="date"' : '' ?>>
          <div class="font-extrabold text-xl" style="color:<?= $c[0] ?>"><?= e(t('รอบที่ ', 'Round ') . $n) ?><?php if ($cur): ?> <span class="align-middle text-xs rounded-full px-2 py-0.5 text-white" style="background:<?= $c[0] ?>"><?= e(t('กำลังรับสมัคร', 'Open now')) ?></span><?php endif; ?></div>
          <div class="mt-1 font-semibold text-[#3a3036]"><?= e(thai_date($f)) ?><br><?= e(t('ถึง', 'to')) ?> <?= e(thai_date($to)) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 py-10">
  <h3 class="text-2xl font-bold text-maroon"><?= e(t('สาขาวิชาที่เปิดรับ', 'Programmes open for admission')) ?></h3>
  <p class="text-muted mb-5"><?= e(t('รายละเอียดจำนวนรับและคุณสมบัติ เป็นไปตามประกาศของมหาวิทยาลัย', 'Intake numbers and eligibility follow the university announcement.')) ?></p>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <?php foreach ($programs as $p): ?>
      <div data-anim class="<?= CARD_CLS ?>">
        <span class="inline-block rounded-full bg-[#E1EDF8] text-[#1F5E8C] text-sm font-bold px-3"><?= e(level_label($p['level'])) ?></span>
        <h4 class="font-bold text-maroon mt-2"><?= e(prog_name($p)) ?></h4>
        <p class="text-muted text-sm"><?= e(prog_faculty($p)) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="grid md:grid-cols-2 gap-4 mt-5" id="programme-groups">
    <?php foreach (fee_data() as $g): $names = []; foreach ($g['rows'] as $r) $names[] = fee_prog($r); ?>
      <div class="<?= CARD_CLS ?> !p-4"><h4 class="font-bold text-maroon"><?= e(fee_title($g)) ?></h4><p class="text-sm text-[#3a3036] mt-1"><?= e(implode(' · ', array_unique($names))) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 pb-10 space-y-5">
  <div class="grid md:grid-cols-2 gap-5">
    <div data-anim class="<?= CARD_CLS ?>" id="qualification">
      <?= $head(icon('check'), '#3D5FA8', t('คุณสมบัติผู้สมัคร', 'Eligibility'), '') ?>
      <ul class="space-y-2"><?php foreach ($qual as [$q]): ?><li class="flex gap-2 items-start"><span class="text-[#3D5FA8] mt-0.5"><?= icon('check') ?></span><span><?= e($q) ?></span></li><?php endforeach; ?></ul>
    </div>
    <div data-anim class="<?= CARD_CLS ?>" id="welfare">
      <?= $head(icon('heart'), '#2F6B3F', t('สวัสดิการและสิ่งอำนวยความสะดวก', 'Welfare and facilities'), '') ?>
      <ul class="grid sm:grid-cols-2 gap-x-4 gap-y-2"><?php foreach ($welfare as $w): ?><li class="flex gap-2 items-start"><span class="text-[#2F6B3F] mt-0.5"><?= icon('check') ?></span><span><?= e($w) ?></span></li><?php endforeach; ?></ul>
    </div>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 pb-10" id="fees">
  <div data-anim class="<?= CARD_CLS ?>">
    <h3 class="text-2xl font-bold text-maroon"><?= icon('credit-card') ?> <?= e(t('ค่าใช้จ่ายตลอดหลักสูตร', 'Tuition and fees')) ?></h3>
    <p class="text-muted mb-4"><?= e(t('ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐ ตามประกาศมหาวิทยาลัย (ไม่รวมค่าสมัครสอบและค่าแรกเข้า)', 'Tuition fees for academic year 2027 (B.E. 2570) as announced by the university (excluding the application fee and enrolment fee).')) ?></p>
    <div class="grid sm:grid-cols-3 gap-4">
      <?php foreach (fee_ranges() as $lv => $r): ?>
        <div class="rounded-xl border border-line bg-cream p-4"><span class="inline-block rounded-full bg-[#E1EDF8] text-[#1F5E8C] text-sm font-bold px-3"><?= e(level_label($lv)) ?></span>
          <div class="mt-2 text-2xl font-extrabold text-maroon tabular-nums"><?= $r['min'] === $r['max'] ? e(number_format($r['min'])) : e(number_format($r['min'])) . ' – ' . e(number_format($r['max'])) ?> <span class="text-base font-semibold"><?= e(t('บาท', 'THB')) ?></span></div>
          <div class="text-sm text-muted"><?= e(t('ตลอดหลักสูตร (แตกต่างตามสาขา/ภาคเรียน)', 'Whole programme (varies by programme / schedule)')) ?></div></div>
      <?php endforeach; ?>
    </div>
    <a class="inline-block mt-4 underline text-maroon font-semibold" href="<?= e(href('fees.php')) ?>"><?= e(t('ดูตารางค่าธรรมเนียมแต่ละสาขา', 'View the fee table for each programme')) ?> <?= icon('arrow-right') ?></a>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 pb-10 space-y-5">
  <div class="<?= CARD_CLS ?> shadow-lg">
    <?= $head('①', '#3D5FA8', t('ขั้นตอนการสมัคร', 'How to apply'), t('ดำเนินการตามลำดับเพื่อให้การสมัครครบถ้วนและลดข้อผิดพลาด', 'Follow the steps in order to keep your application complete and error-free')) ?>
    <ol class="grid gap-3" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
      <?php foreach ($steps5 as $i => [$st, $d]): $tone = doc_tone($i); ?>
        <li class="rounded-2xl border p-4 text-center" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>">
          <div class="mx-auto grid place-items-center w-11 h-11 rounded-full text-white font-extrabold" style="background:<?= $tone['badge'] ?>"><?= $i + 1 ?></div>
          <div class="mt-2 font-extrabold text-lg" style="color:<?= $tone['title'] ?>"><?= e($st) ?></div>
          <div class="text-sm text-[#4a4046]"><?= e($d) ?></div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
  <div data-anim class="<?= CARD_CLS ?>" id="international">
    <?= $head(icon('user'), '#4C8C5A', t('ผู้สมัครต่างชาติ', 'International applicants'), t('รับสมัครนักศึกษาทุกสัญชาติ สมัครออนไลน์ผ่านระบบเดียวกันและกรอกแบบฟอร์มภาษาอังกฤษได้', 'Applicants of all nationalities are welcome. Apply online through the same system and complete the English application form.')) ?>
    <div class="grid md:grid-cols-3 gap-3 text-sm text-[#3a3036]">
      <div class="rounded-xl border p-3" style="background:#F5FAF6;border-color:#D3E6D8"><b class="block text-[#2F6B3F]"><?= e(t('สัญชาติที่รับสมัคร', 'Accepted nationalities')) ?></b><?= e(t('ทุกสัญชาติ', 'All nationalities')) ?></div>
      <div class="rounded-xl border p-3" style="background:#F5FAF6;border-color:#D3E6D8"><b class="block text-[#2F6B3F]"><?= e(t('เอกสารสำคัญ', 'Key documents')) ?></b><?= e(t('หนังสือเดินทาง (อายุคงเหลืออย่างน้อย ๖ เดือน) วุฒิการศึกษาและหลักฐานการเงิน', 'A passport valid for at least 6 more months, your previous education certificates and proof of finances')) ?></div>
      <div class="rounded-xl border p-3" style="background:#F5FAF6;border-color:#D3E6D8"><b class="block text-[#2F6B3F]"><?= e(t('วีซ่า', 'Visa')) ?></b><?= e(t('วีซ่านักเรียน (Non-Immigrant ED) จะดำเนินการหลังได้รับการตอบรับเข้าศึกษา', 'The Non-Immigrant ED (education) visa is arranged after you have been admitted.')) ?></div>
    </div>
    <p class="mt-3 text-sm"><?= e(t('สอบถามเพิ่มเติม: ', 'Questions? Contact ')) ?><a class="underline text-maroon font-semibold" href="mailto:<?= e(cfg('contact.email')) ?>"><?= e(cfg('contact.email')) ?></a>
      <?php if (!$u): ?> · <a class="underline text-maroon font-semibold" href="<?= e(href('register.php')) ?>"><?= e(t('สมัครสมาชิกเพื่อเริ่มสมัครเรียน', 'Register to start your application')) ?> <?= icon('arrow-right') ?></a><?php endif; ?></p>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 pb-10 space-y-5">
  <div data-anim class="<?= CARD_CLS ?>" id="docs">
    <?= $head(icon('file-text'), '#8B0057', t('เอกสารพื้นฐานที่ควรเตรียม', 'Documents to prepare'), t('จัดเตรียมเอกสารให้ครบถ้วน อ่านได้ชัดเจน และมีข้อมูลตรงกันทุกฉบับ', 'Prepare complete, clearly legible documents whose details match across all of them')) ?>
    <div class="grid md:grid-cols-2 gap-3">
      <?php foreach (application_docs('thai') as $i => $d): $tone = doc_tone($i); ?>
        <div class="flex gap-3 rounded-2xl border p-4" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>">
          <div class="shrink-0 grid place-items-center w-11 h-11 rounded-xl text-white font-extrabold" style="background:<?= $tone['badge'] ?>"><?= (int)$d['n'] ?></div>
          <div><div class="font-extrabold text-lg leading-snug" style="color:<?= $tone['title'] ?>"><?= e(doc_label($d)) ?><?php if (doc_tag($d) !== ''): ?> <span class="text-xs font-bold rounded-full px-2 py-0.5 align-middle" style="background:<?= $tone['badge'] ?>;color:#fff"><?= e(doc_tag($d)) ?></span><?php endif; ?></div><div class="text-sm text-[#4a4046]"><?= e(doc_desc($d)) ?></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div data-anim class="<?= CARD_CLS ?>" id="docs-international">
    <?= $head(icon('user'), '#4C8C5A', t('ผู้สมัครต่างชาติ', 'International applicants'), t('ผู้สมัครต่างชาติสมัครและส่งเอกสารออนไลน์ผ่านระบบเดียวกัน โดยกรอกแบบฟอร์มภาษาอังกฤษ', 'International applicants register and apply online with the same system, completing the English application form.')) ?>
    <div class="grid md:grid-cols-2 gap-3">
      <?php foreach (application_docs('foreign') as $i => $d): $tone = doc_tone($i); ?>
        <div class="flex gap-3 rounded-2xl border p-4" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>">
          <div class="shrink-0 grid place-items-center w-11 h-11 rounded-xl text-white font-extrabold" style="background:<?= $tone['badge'] ?>"><?= (int)$d['n'] ?></div>
          <div><div class="font-extrabold text-lg leading-snug" style="color:<?= $tone['title'] ?>"><?= e(doc_label($d)) ?><?php if (doc_tag($d) !== ''): ?> <span class="text-xs font-bold rounded-full px-2 py-0.5 align-middle" style="background:<?= $tone['badge'] ?>;color:#fff"><?= e(doc_tag($d)) ?></span><?php endif; ?></div><div class="text-sm text-[#4a4046]"><?= e(doc_desc($d)) ?></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div data-anim class="<?= CARD_CLS ?>">
    <?= $head(icon('check'), '#A67F1F', t('ตรวจสอบก่อนยื่นสมัคร', 'Check before you apply'), t('ตรวจรายการสำคัญอีกครั้งก่อนส่งใบสมัครให้เจ้าหน้าที่', 'Review the key points once more before submitting your application')) ?>
    <div class="grid md:grid-cols-2 gap-3">
      <?php foreach ($checks4 as $i => $ck): $tone = doc_tone($i); ?>
        <div class="flex gap-3 items-start rounded-xl border p-3" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>"><span class="font-extrabold text-lg" style="color:<?= $tone['badge'] ?>"><?= icon('check') ?></span><span class="font-semibold text-[#3a3036]"><?= e($ck) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $upcoming = rows('SELECT s.*, p.name AS pname, p.name_en AS pname_en FROM exam_sessions s LEFT JOIN programs p ON p.id=s.program_id WHERE s.active=1 AND s.exam_date >= CURDATE() ORDER BY s.exam_date, s.start_time LIMIT 3');
      $anyResults = (int)row('SELECT COUNT(*) c FROM programs WHERE results_published_at IS NOT NULL AND results_published_at <= NOW()')['c']; ?>
<section class="max-w-6xl mx-auto px-4 pb-10">
  <div class="grid md:grid-cols-2 gap-4">
    <div data-anim class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon text-lg"><?= icon('calendar') ?> <?= e(t('กำหนดการสอบ/สัมภาษณ์', 'Examination / interview schedule')) ?></h3>
      <?php foreach ($upcoming as $s): ?><p class="mt-2 text-sm"><b><?= e(thai_date($s['exam_date'])) ?> <?= e(exam_time_range($s)) ?></b><br><?= e($s['title']) ?> · <?= e(isset($s['pname']) ? prog_name(['name' => $s['pname'], 'name_en' => $s['pname_en']]) : t('ทุกสาขา', 'All programmes')) ?></p><?php endforeach; ?>
      <?php if (!$upcoming): ?><p class="mt-2 text-sm text-muted"><?= e(t('ยังไม่มีการประกาศกำหนดการ', 'The schedule has not been announced yet.')) ?></p><?php endif; ?>
      <a class="inline-block mt-3 underline text-maroon font-semibold" href="<?= e(href('schedule.php')) ?>"><?= e(t('ดูกำหนดการทั้งหมด', 'View the full schedule')) ?> <?= icon('arrow-right') ?></a></div>
    <div data-anim class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon text-lg"><?= icon('volume-2') ?> <?= e(t('ประกาศผลการคัดเลือก', 'Selection results')) ?></h3>
      <p class="mt-2 text-sm <?= $anyResults ? '' : 'text-muted' ?>"><?= e($anyResults ? t('ประกาศผลแล้วบางสาขา ผู้สมัครเข้าสู่ระบบเพื่อดูผลของตนเองได้ทันที', 'Results have been announced for some programmes. Applicants can sign in to see their own result right away.') : t('ยังไม่มีการประกาศผล ระบบจะแจ้งทางอีเมลเมื่อประกาศ', 'Results have not been announced yet. We will notify you by e-mail when they are.')) ?></p>
      <a class="inline-block mt-3 underline text-maroon font-semibold" href="<?= e(href('results.php')) ?>"><?= e(t('ดูประกาศผล', 'View results')) ?> <?= icon('arrow-right') ?></a></div>
  </div>
</section>


<section class="max-w-6xl mx-auto px-4 pb-10 space-y-5">
  <div data-anim class="<?= CARD_CLS ?>" id="contact">
    <?= $head(icon('phone'), '#8B0057', t('สอบถามเพิ่มเติม', 'Contact us'), '') ?>
    <div class="grid md:grid-cols-2 gap-3 text-[#3a3036]">
      <div class="space-y-1">
        <p><?= icon('phone') ?> <b><?= e(t('โทร. ', 'Tel. ')) ?></b><?= e(cfg('contact.phone')) ?></p>
        <p><?= icon('mail') ?> <a class="underline text-maroon font-semibold" href="mailto:<?= e(cfg('contact.email')) ?>"><?= e(cfg('contact.email')) ?></a></p>
        <p><b>Facebook:</b> <?= e(is_en() ? cfg('contact.facebook_en', 'MCU Phrae Campus') : cfg('contact.facebook', 'มจร วิทยาเขตแพร่')) ?> · <b>Web:</b> <a class="underline text-maroon font-semibold" href="<?= e(cfg('contact.website', 'https://phrae.mcu.ac.th')) ?>" rel="noopener"><?= e(preg_replace('~^https?://~', '', (string)cfg('contact.website', 'https://phrae.mcu.ac.th'))) ?></a></p>
      </div>
      <p><?= icon('map-pin') ?> <?= e(is_en() ? (cfg('contact.address_en') ?: cfg('contact.address')) : cfg('contact.address')) ?></p>
    </div>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 pb-10" id="faq">
  <div data-anim class="<?= CARD_CLS ?>">
    <?= $head(icon('life-buoy'), '#3D5FA8', t('คำถามที่พบบ่อย', 'Frequently asked questions'), t('คำตอบสั้น ๆ สำหรับเรื่องที่ผู้สมัครถามบ่อย', 'Quick answers to what applicants ask most')) ?>
    <div class="faq-list">
      <details class="faq-i" data-faq>
        <summary><span class="faq-ic" aria-hidden="true"><?= icon('mail', '1.15rem') ?></span><span class="faq-q"><?= e(t('ไม่ได้รับอีเมลยืนยันต้องทำอย่างไร', 'What if I do not receive the verification e-mail?')) ?></span><?= icon('chevron-down', '1.15rem', 'faq-chev') ?></summary>
        <div class="faq-a"><p><?= e(t('ตรวจสอบโฟลเดอร์อีเมลขยะ (Spam) หรือกดขอส่งอีเมลยืนยันอีกครั้งที่หน้าตรวจสอบอีเมล', 'Check your spam folder, or request the verification e-mail again on the e-mail check page.')) ?></p></div>
      </details>
      <details class="faq-i" data-faq>
        <summary><span class="faq-ic" aria-hidden="true"><?= icon('search', '1.15rem') ?></span><span class="faq-q"><?= e(t('กลับมาตรวจสอบสถานะได้อย่างไร', 'How do I come back and check my status?')) ?></span><?= icon('chevron-down', '1.15rem', 'faq-chev') ?></summary>
        <div class="faq-a"><p><?= e(t('เข้าสู่ระบบด้วยอีเมลและรหัสผ่านที่สมัครไว้ ระบบจะแสดงสถานะ ประวัติการดำเนินการ และข้อความจากเจ้าหน้าที่', 'Sign in with the e-mail address and password you registered with. The system shows your status, history and messages from the staff.')) ?></p></div>
      </details>
      <details class="faq-i" data-faq>
        <summary><span class="faq-ic" aria-hidden="true"><?= icon('edit-3', '1.15rem') ?></span><span class="faq-q"><?= e(t('ส่งใบสมัครแล้ว แก้ไขข้อมูลได้หรือไม่', 'Can I edit my information after submitting?')) ?></span><?= icon('chevron-down', '1.15rem', 'faq-chev') ?></summary>
        <div class="faq-a"><p><?= e(t('แก้ไขเองไม่ได้ เว้นแต่เจ้าหน้าที่แจ้งให้แก้ไขเอกสาร หากกรอกผิด โปรดติดต่อเจ้าหน้าที่', 'You cannot edit it yourself unless the staff ask you to correct your documents. If you made a mistake, please contact the staff.')) ?></p></div>
      </details>
    </div>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>

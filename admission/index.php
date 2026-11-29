<?php
require __DIR__ . '/app/bootstrap.php';
$u = current_user();
$programs = rows('SELECT * FROM programs WHERE active=1 ORDER BY sort_order, id');
$open = cycle_open();
$pageTitle = 'หน้าหลัก';
require __DIR__ . '/partials/header.php';
?>
<section class="bg-gradient-to-br from-maroon to-maroon-dk text-white relative overflow-hidden">
  <div class="absolute -right-20 -top-20 w-[360px] h-[360px] rounded-full border-[48px] border-saffron/15"></div>
  <div class="max-w-6xl mx-auto px-4 py-12 pb-16 relative">
    <span class="inline-block bg-saffron text-maroon-dk font-bold rounded-full px-4 py-0.5 text-sm"><?= $open ? 'เปิดรับสมัครแล้ว' : 'ยังไม่อยู่ในช่วงรับสมัคร' ?></span>
    <h2 class="text-3xl md:text-4xl font-extrabold leading-tight mt-4">ก้าวแรกสู่การศึกษา<br>ที่สร้างปัญญาและคุณธรรม</h2>
    <p class="mt-3 max-w-xl opacity-95">สมัครเรียนออนไลน์ ติดตามสถานะได้ตลอด ๒๔ ชั่วโมง และรับแจ้งผลทางอีเมล โดยไม่ต้องเดินทางมายื่นเอกสาร</p>
    <p class="mt-1 text-sm opacity-90">ช่วงรับสมัคร: <?= e(thai_date(cfg('cycle.open'))) ?> – <?= e(thai_date(cfg('cycle.close'))) ?></p>
    <div class="mt-6 flex flex-wrap gap-3">
      <?php if ($u): ?>
        <a class="<?= BTN2_CLS ?>" href="<?= e(href('dashboard.php')) ?>">ตรวจสอบสถานะการสมัคร</a>
        <a class="rounded-lg border-2 border-white px-6 py-3 font-bold hover:bg-white/10" href="<?= e(href('apply.php')) ?>">ใบสมัครของฉัน</a>
      <?php else: ?>
        <a class="<?= BTN2_CLS ?>" href="<?= e(href('register.php')) ?>">สมัครเรียนออนไลน์</a>
        <a class="rounded-lg border-2 border-white px-6 py-3 font-bold hover:bg-white/10" href="<?= e(href('login.php')) ?>">เข้าสู่ระบบ / ตรวจสอบสถานะ</a>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php
$steps5 = [['เลือกหลักสูตร', 'ตรวจสอบหลักสูตร วันเรียน และคุณสมบัติ'], ['เตรียมเอกสาร', 'จัดเตรียมเอกสารให้ครบและอ่านได้ชัดเจน'], ['ยื่นใบสมัคร', 'สมัครผ่านช่องทางและช่วงเวลาที่ประกาศกำหนด'], ['ตรวจสอบข้อมูล', 'เจ้าหน้าที่ตรวจคุณสมบัติและเอกสาร'], ['ยืนยันสิทธิ์', 'ดำเนินการตามประกาศภายในเวลาที่กำหนด']];
$checks4 = ['ชื่อ–นามสกุลและเลขประจำตัวประชาชนถูกต้องตรงกันทุกเอกสาร', 'เลือกหลักสูตรและระดับการศึกษาตรงตามความประสงค์ของผู้สมัคร', 'เอกสารทุกฉบับอ่านได้ชัดเจน ไม่ขาด ไม่เบลอ และข้อมูลครบถ้วน', 'หมายเลขโทรศัพท์และช่องทางติดต่อสามารถใช้งานได้จริง'];
$head = fn($icon, $color, $title, $sub) => '<div class="flex items-center gap-3 mb-4"><div class="grid place-items-center w-11 h-11 rounded-xl text-white text-xl" style="background:' . $color . '" aria-hidden="true">' . $icon . '</div><div><h3 class="text-xl md:text-2xl font-extrabold" style="color:' . $color . '">' . e($title) . '</h3><p class="text-sm text-muted">' . e($sub) . '</p></div></div>';
?>
<section class="max-w-6xl mx-auto px-4 -mt-8 relative z-10 space-y-5">
  <div class="<?= CARD_CLS ?> shadow-lg">
    <?= $head('①', '#3D5FA8', 'ขั้นตอนการสมัคร', 'ดำเนินการตามลำดับเพื่อให้การสมัครครบถ้วนและลดข้อผิดพลาด') ?>
    <ol class="grid gap-3" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">
      <?php foreach ($steps5 as $i => [$t, $d]): $tone = doc_tone($i); ?>
        <li class="rounded-2xl border p-4 text-center" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>">
          <div class="mx-auto grid place-items-center w-11 h-11 rounded-full text-white font-extrabold" style="background:<?= $tone['badge'] ?>"><?= $i + 1 ?></div>
          <div class="mt-2 font-extrabold text-lg" style="color:<?= $tone['title'] ?>"><?= e($t) ?></div>
          <div class="text-sm text-[#4a4046]"><?= e($d) ?></div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
  <div data-anim class="<?= CARD_CLS ?>" id="docs">
    <?= $head(icon('file-text'), '#8B0057', 'เอกสารพื้นฐานที่ควรเตรียม', 'จัดเตรียมเอกสารให้ครบถ้วน อ่านได้ชัดเจน และมีข้อมูลตรงกันทุกฉบับ') ?>
    <div class="grid md:grid-cols-2 gap-3">
      <?php foreach (application_docs() as $i => $d): $tone = doc_tone($i); ?>
        <div class="flex gap-3 rounded-2xl border p-4" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>">
          <div class="shrink-0 grid place-items-center w-11 h-11 rounded-xl text-white font-extrabold" style="background:<?= $tone['badge'] ?>"><?= (int)$d['n'] ?></div>
          <div><div class="font-extrabold text-lg leading-snug" style="color:<?= $tone['title'] ?>"><?= e($d['label']) ?></div><div class="text-sm text-[#4a4046]"><?= e($d['desc']) ?></div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div data-anim class="<?= CARD_CLS ?>">
    <?= $head(icon('check'), '#A67F1F', 'ตรวจสอบก่อนยื่นสมัคร', 'ตรวจรายการสำคัญอีกครั้งก่อนส่งใบสมัครให้เจ้าหน้าที่') ?>
    <div class="grid md:grid-cols-2 gap-3">
      <?php foreach ($checks4 as $i => $t): $tone = doc_tone($i); ?>
        <div class="flex gap-3 items-start rounded-xl border p-3" style="background:<?= $tone['bg'] ?>;border-color:<?= $tone['bd'] ?>"><span class="font-extrabold text-lg" style="color:<?= $tone['badge'] ?>"><?= icon('check') ?></span><span class="font-semibold text-[#3a3036]"><?= e($t) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 py-10">
  <h3 class="text-2xl font-bold text-maroon">สาขาวิชาที่เปิดรับ</h3>
  <p class="text-muted mb-5">รายละเอียดจำนวนรับและคุณสมบัติ เป็นไปตามประกาศของมหาวิทยาลัย</p>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <?php foreach ($programs as $p): ?>
      <div data-anim class="<?= CARD_CLS ?>">
        <span class="inline-block rounded-full bg-[#E1EDF8] text-[#1F5E8C] text-sm font-bold px-3"><?= e($p['level']) ?></span>
        <h4 class="font-bold text-maroon mt-2"><?= e($p['name']) ?></h4>
        <p class="text-muted text-sm"><?= e($p['faculty']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 pb-10" id="fees">
  <div data-anim class="<?= CARD_CLS ?>">
    <h3 class="text-2xl font-bold text-maroon"><?= icon('credit-card') ?> ค่าใช้จ่ายตลอดหลักสูตร</h3>
    <p class="text-muted mb-4">ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐ ตามประกาศมหาวิทยาลัย (ไม่รวมค่าสมัครสอบและค่าแรกเข้า)</p>
    <div class="grid sm:grid-cols-3 gap-4">
      <?php foreach (fee_ranges() as $lv => $r): ?>
        <div class="rounded-xl border border-line bg-cream p-4"><span class="inline-block rounded-full bg-[#E1EDF8] text-[#1F5E8C] text-sm font-bold px-3"><?= e($lv) ?></span>
          <div class="mt-2 text-2xl font-extrabold text-maroon tabular-nums"><?= $r['min'] === $r['max'] ? e(number_format($r['min'])) : e(number_format($r['min'])) . ' – ' . e(number_format($r['max'])) ?> <span class="text-base font-semibold">บาท</span></div>
          <div class="text-sm text-muted">ตลอดหลักสูตร (แตกต่างตามสาขา/ภาคเรียน)</div></div>
      <?php endforeach; ?>
    </div>
    <a class="inline-block mt-4 underline text-maroon font-semibold" href="<?= e(href('fees.php')) ?>">ดูตารางค่าธรรมเนียมแต่ละสาขา <?= icon('arrow-right') ?></a>
  </div>
</section>

<?php $upcoming = rows('SELECT s.*, p.name AS pname FROM exam_sessions s LEFT JOIN programs p ON p.id=s.program_id WHERE s.active=1 AND s.exam_date >= CURDATE() ORDER BY s.exam_date, s.start_time LIMIT 3');
      $anyResults = (int)row('SELECT COUNT(*) c FROM programs WHERE results_published_at IS NOT NULL AND results_published_at <= NOW()')['c']; ?>
<section class="max-w-6xl mx-auto px-4 pb-10">
  <div class="grid md:grid-cols-2 gap-4">
    <div data-anim class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon text-lg"><?= icon('calendar') ?> กำหนดการสอบ/สัมภาษณ์</h3>
      <?php foreach ($upcoming as $s): ?><p class="mt-2 text-sm"><b><?= e(thai_date($s['exam_date'])) ?> <?= e(exam_time_range($s)) ?></b><br><?= e($s['title']) ?> · <?= e($s['pname'] ?? 'ทุกสาขา') ?></p><?php endforeach; ?>
      <?php if (!$upcoming): ?><p class="mt-2 text-sm text-muted">ยังไม่มีการประกาศกำหนดการ</p><?php endif; ?>
      <a class="inline-block mt-3 underline text-maroon font-semibold" href="<?= e(href('schedule.php')) ?>">ดูกำหนดการทั้งหมด <?= icon('arrow-right') ?></a></div>
    <div data-anim class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon text-lg"><?= icon('volume-2') ?> ประกาศผลการคัดเลือก</h3>
      <p class="mt-2 text-sm <?= $anyResults ? '' : 'text-muted' ?>"><?= $anyResults ? 'ประกาศผลแล้วบางสาขา ผู้สมัครเข้าสู่ระบบเพื่อดูผลของตนเองได้ทันที' : 'ยังไม่มีการประกาศผล ระบบจะแจ้งทางอีเมลเมื่อประกาศ' ?></p>
      <a class="inline-block mt-3 underline text-maroon font-semibold" href="<?= e(href('results.php')) ?>">ดูประกาศผล <?= icon('arrow-right') ?></a></div>
  </div>
</section>

<section class="bg-white py-10 border-y border-line">
  <div class="max-w-3xl mx-auto px-4">
    <h3 class="text-2xl font-bold text-maroon mb-4">คำถามที่พบบ่อย</h3>
    <div class="space-y-3">
      <details class="<?= CARD_CLS ?> !p-4"><summary class="font-bold cursor-pointer">ไม่ได้รับอีเมลยืนยันต้องทำอย่างไร</summary><p class="mt-2 text-muted">ตรวจสอบโฟลเดอร์อีเมลขยะ (Spam) หรือกดขอส่งอีเมลยืนยันอีกครั้งที่หน้าตรวจสอบอีเมล</p></details>
      <details class="<?= CARD_CLS ?> !p-4"><summary class="font-bold cursor-pointer">กลับมาตรวจสอบสถานะได้อย่างไร</summary><p class="mt-2 text-muted">เข้าสู่ระบบด้วยอีเมลและรหัสผ่านที่สมัครไว้ ระบบจะแสดงสถานะ ประวัติการดำเนินการ และข้อความจากเจ้าหน้าที่</p></details>
      <details class="<?= CARD_CLS ?> !p-4"><summary class="font-bold cursor-pointer">ส่งใบสมัครแล้ว แก้ไขข้อมูลได้หรือไม่</summary><p class="mt-2 text-muted">แก้ไขเองไม่ได้ เว้นแต่เจ้าหน้าที่แจ้งให้แก้ไขเอกสาร หากกรอกผิด โปรดติดต่อเจ้าหน้าที่</p></details>
    </div>
  </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>

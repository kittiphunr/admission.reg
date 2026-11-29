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

<section class="max-w-6xl mx-auto px-4 -mt-8 relative z-10">
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <?php foreach ([['1', '✉️', 'สร้างบัญชีและยืนยันอีเมล', 'ใช้อีเมลที่เปิดอ่านได้จริง'], ['2', '📝', 'กรอกใบสมัครและแนบเอกสาร', 'บันทึกร่างแล้วกลับมากรอกต่อได้'], ['3', '🔎', 'ติดตามสถานะและรับอีเมลแจ้งผล', 'เข้าสู่ระบบดูสถานะได้ทุกเมื่อ']] as [$n, $ic, $t, $d]): ?>
      <div class="bg-white rounded-2xl p-5 text-center shadow-lg border-b-4 border-saffron">
        <div class="text-3xl"><?= $ic ?></div>
        <div class="font-bold text-maroon mt-1">ขั้นที่ <?= $n ?>: <?= e($t) ?></div>
        <div class="text-sm text-muted"><?= e($d) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 py-10">
  <h3 class="text-2xl font-bold text-maroon">สาขาวิชาที่เปิดรับ</h3>
  <p class="text-muted mb-5">รายละเอียดจำนวนรับและคุณสมบัติ เป็นไปตามประกาศของมหาวิทยาลัย</p>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <?php foreach ($programs as $p): ?>
      <div class="<?= CARD_CLS ?>">
        <span class="inline-block rounded-full bg-[#E1EDF8] text-[#1F5E8C] text-sm font-bold px-3"><?= e($p['level']) ?></span>
        <h4 class="font-bold text-maroon mt-2"><?= e($p['name']) ?></h4>
        <p class="text-muted text-sm"><?= e($p['faculty']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php $upcoming = rows('SELECT s.*, p.name AS pname FROM exam_sessions s LEFT JOIN programs p ON p.id=s.program_id WHERE s.active=1 AND s.exam_date >= CURDATE() ORDER BY s.exam_date, s.start_time LIMIT 3');
      $anyResults = (int)row('SELECT COUNT(*) c FROM programs WHERE results_published_at IS NOT NULL AND results_published_at <= NOW()')['c']; ?>
<section class="max-w-6xl mx-auto px-4 pb-10">
  <div class="grid md:grid-cols-2 gap-4">
    <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon text-lg">📅 กำหนดการสอบ/สัมภาษณ์</h3>
      <?php foreach ($upcoming as $s): ?><p class="mt-2 text-sm"><b><?= e(thai_date($s['exam_date'])) ?> <?= e(exam_time_range($s)) ?></b><br><?= e($s['title']) ?> · <?= e($s['pname'] ?? 'ทุกสาขา') ?></p><?php endforeach; ?>
      <?php if (!$upcoming): ?><p class="mt-2 text-sm text-muted">ยังไม่มีการประกาศกำหนดการ</p><?php endif; ?>
      <a class="inline-block mt-3 underline text-maroon font-semibold" href="<?= e(href('schedule.php')) ?>">ดูกำหนดการทั้งหมด →</a></div>
    <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon text-lg">📢 ประกาศผลการคัดเลือก</h3>
      <p class="mt-2 text-sm <?= $anyResults ? '' : 'text-muted' ?>"><?= $anyResults ? 'ประกาศผลแล้วบางสาขา ผู้สมัครเข้าสู่ระบบเพื่อดูผลของตนเองได้ทันที' : 'ยังไม่มีการประกาศผล ระบบจะแจ้งทางอีเมลเมื่อประกาศ' ?></p>
      <a class="inline-block mt-3 underline text-maroon font-semibold" href="<?= e(href('results.php')) ?>">ดูประกาศผล →</a></div>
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

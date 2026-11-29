<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$app = row('SELECT a.*, p.name AS program_name, p.faculty FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.user_id=?', [$user['id']]);
$status = $app['status'] ?? 'none';
// เริ่มกรอกแล้วหรือยัง: มีข้อมูลหรือเอกสารอย่างน้อยหนึ่งรายการ (ไม่อิงเวลา created/updated ซึ่งอาจเท่ากันเมื่อบันทึกทันที)
$started = $app && ($app['first_name'] !== '' || $app['last_name'] !== '' || $app['phone'] !== '' || $app['school'] !== '' || !empty($app['national_id_enc']) || !empty($app['address']) || $app['program_id'] || !empty($app['doc_idcard']) || !empty($app['doc_photo']));
$exam = ($app && $status === 'approved' && $app['exam_session_id']) ? row('SELECT * FROM exam_sessions WHERE id=? AND active=1', [$app['exam_session_id']]) : null;
$prog = $app && $app['program_id'] ? row('SELECT * FROM programs WHERE id=?', [$app['program_id']]) : null;
$showResult = $app && $status === 'approved' && $app['result'] && results_published($prog);
$history = $app ? rows('SELECT * FROM status_history WHERE application_id=? ORDER BY id DESC', [$app['id']]) : [];

$pageTitle = 'สถานะการสมัครของฉัน';
require __DIR__ . '/partials/header.php';

// แถบขั้นตอน
$feeOn = fee_enabled('application');
$paid = $app ? is_paid((int)$app['id'], 'application') : false;
$payRow = $app && $feeOn ? latest_payment((int)$app['id'], 'application') : null;
$reportRow = $app ? row('SELECT * FROM reportins WHERE application_id=?', [$app['id']]) : null;
$passedPub = $showResult && $app['result'] === 'passed';
$enrollOn = fee_enabled('enrollment');
$enrollRow = $app && $passedPub && $enrollOn ? latest_payment((int)$app['id'], 'enrollment') : null;
$steps = [['draft', 'กรอกใบสมัคร'], ['pending', 'ตรวจเอกสาร'], ['approved', 'ผ่านเอกสาร']];
if ($feeOn) $steps[] = ['pay', 'ชำระค่าสมัคร'];
$steps[] = ['exam', 'สอบ/สัมภาษณ์'];
$steps[] = ['result', 'ประกาศผล'];
if ($passedPub) $steps[] = ['report', 'รายงานตัว'];
$doneMap = [
    'draft' => in_array($status, ['pending', 'approved', 'rejected'], true), 'pending' => $status === 'approved', 'approved' => $status === 'approved',
    'pay' => $status === 'approved' && $paid, 'exam' => (bool)$exam, 'result' => (bool)$showResult,
    'report' => $reportRow && $reportRow['status'] === 'verified' && $reportRow['decision'] === 'confirm',
];
$curKey = null;
if ($status !== 'rejected') foreach ($steps as [$k]) if (empty($doneMap[$k])) { $curKey = $k; break; }
?>
<div class="max-w-4xl mx-auto px-4 py-8 space-y-6">
  <div>
    <h2 class="text-2xl font-bold text-maroon">สถานะการสมัครของฉัน</h2>
    <p class="text-muted">สวัสดี คุณ<?= e($user['full_name']) ?> · <?= e($user['email']) ?> <span class="text-[#1E7A46]"><?= icon('check') ?> ยืนยันอีเมลแล้ว</span></p>
  </div>

  <?php if (!$app || $status === 'draft'): ?>
    <section class="<?= CARD_CLS ?> text-center">
      <div class="text-5xl mb-2"><?= icon('edit-3') ?></div>
      <h3 class="text-xl font-bold text-maroon"><?= $started ? 'ใบสมัครของท่านยังกรอกไม่เสร็จ' : 'ท่านยังไม่ได้เริ่มกรอกใบสมัคร' ?></h3>
      <p class="text-muted mt-1"><?= e(STATUS_HELP['draft']) ?></p>
      <a href="<?= e(href('apply.php')) ?>" class="<?= BTN_CLS ?> mt-5"><?= $started ? 'กรอกใบสมัครต่อ' : 'เริ่มกรอกใบสมัคร' ?></a>
    </section>
  <?php else: ?>
    <section data-anim class="<?= CARD_CLS ?>">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <div class="text-sm text-muted">เลขที่ใบสมัคร</div>
          <div class="text-2xl font-extrabold text-maroon tracking-wide"><?= e($app['app_no']) ?></div>
        </div>
        <div class="text-right">
          <div class="text-sm text-muted mb-1">สถานะปัจจุบัน</div>
          <?= status_badge($status) ?>
        </div>
      </div>

      <ol class="mt-6 grid gap-2 text-center text-sm" style="grid-template-columns:repeat(auto-fit,minmax(105px,1fr))" aria-label="ขั้นตอน">
        <?php foreach ($steps as $i => [$k, $label]):
            $done = !empty($doneMap[$k]); $cur = $k === $curKey;
            $bad = $status === 'rejected' && $k === 'pending'; $fix = $status === 'revision' && $k === 'draft'; ?>
          <li class="rounded-xl py-3 px-2 font-semibold <?= $bad ? 'bg-[#F9DEDC] text-[#B3261E]' : ($fix ? 'bg-[#E1EDF8] text-[#1F5E8C]' : ($done ? 'bg-[#DDF0E4] text-[#1E7A46]' : ($cur ? 'bg-maroon text-white' : 'bg-[#F1E4EB] text-muted'))) ?>">
            <?= $done ? icon('check') . ' ' : ($bad ? icon('x') . ' ' : ($i + 1) . '. ') ?><?= e($bad ? 'ไม่ผ่านคุณสมบัติ' : ($fix ? 'ต้องแก้ไขเอกสาร' : $label)) ?>
          </li>
        <?php endforeach; ?>
      </ol>

      <p class="mt-5"><?php
        $help = STATUS_HELP[$status];
        if ($status === 'approved') {
            if ($passedPub) $help = 'ยินดีด้วย ท่านผ่านการคัดเลือก กรุณาดำเนินการรายงานตัวตามรายละเอียดด้านล่าง';
            elseif ($showResult) $help = 'ผลการคัดเลือกประกาศแล้ว ดูรายละเอียดด้านล่าง';
            elseif ($exam) $help = 'ท่านได้รับการจัดรอบสอบแล้ว กรุณาดูกำหนดการด้านล่างและพิมพ์บัตรประจำตัวผู้เข้าสอบ';
            elseif ($feeOn && !$paid) $help = 'เอกสารของท่านผ่านการตรวจแล้ว กรุณาชำระค่าสมัครสอบและแจ้งหลักฐานการชำระเงิน เพื่อรับการจัดรอบสอบ';
        } ?><?= e($help) ?></p>
      <div class="mt-4"><a href="<?= e(href('print.php')) ?>" target="_blank" class="<?= BTN2_CLS ?>"><?= icon('printer') ?> พิมพ์ใบสมัคร / บันทึก PDF / PNG</a>
        <span class="block text-sm text-muted mt-1">ใบสมัครแทรกรูปถ่ายของท่านให้อัตโนมัติ พร้อมช่องลงนาม</span></div>
      <?php $needQr = true; ?>
      <div class="mt-4 flex items-center gap-4 rounded-lg border border-line bg-cream p-3">
        <?= app_qr_tag($app, '104px', 'qr rounded bg-white') ?>
        <div class="text-sm"><b class="text-maroon">QR Code และบาร์โค้ดประจำใบสมัคร <?= e($app['app_no']) ?></b><div class="my-1.5"><?= app_barcode_tag($app, '190px', '36px', 'bc rounded bg-white border border-line') ?></div>เจ้าหน้าที่ใช้สแกนตรวจสอบใบสมัคร — พิมพ์อยู่ท้ายใบสมัคร บัตรประจำตัวผู้เข้าสอบ หลักฐานการชำระเงิน และแบบรายงานตัวทุกฉบับ<br><span class="text-muted">QR ไม่มีข้อมูลส่วนตัว เปิดดูได้เฉพาะเจ้าหน้าที่ที่ล็อกอิน</span></div>
      </div>
      <?php if ($status === 'revision'): ?>
        <?php $n = array_values(array_filter($history, fn($h) => $h['status'] === 'revision'))[0]['note'] ?? ''; ?>
        <?php if ($n): ?><div class="mt-3 rounded-lg border border-[#F0D9A0] bg-[#FFF8E6] p-4 whitespace-pre-line"><b>ข้อความจากเจ้าหน้าที่:</b><br><?= e($n) ?></div><?php endif; ?>
        <a href="<?= e(href('apply.php')) ?>" class="<?= BTN_CLS ?> mt-4">แก้ไขใบสมัครและส่งอีกครั้ง</a>
      <?php elseif ($status === 'rejected' && !empty($history[0]['note'])): ?>
        <div class="mt-3 rounded-lg border border-[#F0D9A0] bg-[#FFF8E6] p-4 whitespace-pre-line"><b>เหตุผล:</b><br><?= e($history[0]['note']) ?></div>
      <?php endif; ?>
    </section>

    <?php if ($status === 'approved' && $feeOn): ?>
      <section class="<?= CARD_CLS ?> flex flex-wrap items-center gap-3">
        <div><h3 class="text-lg font-bold text-maroon">ค่าสมัครสอบ <?= e(money(fee_amount('application'))) ?> บาท</h3>
          <p class="text-sm text-muted"><?= $paid ? 'ชำระเรียบร้อยแล้ว' : 'ต้องชำระและได้รับการยืนยัน จึงจะถูกจัดรอบสอบ/สัมภาษณ์' ?></p></div>
        <div class="ml-auto flex flex-wrap items-center gap-2">
          <?= $payRow ? pay_badge($payRow['status']) : '<span class="text-sm font-bold text-[#B3261E]">ยังไม่ได้ชำระ</span>' ?>
          <?php if ($paid && $payRow): ?><a class="<?= BTN2_CLS ?> !py-2" target="_blank" href="<?= e(href('print_receipt.php?id=' . $payRow['id'])) ?>"><?= icon('file-text') ?> หลักฐานการชำระเงิน</a>
          <?php elseif (!$payRow || $payRow['status'] === 'rejected'): ?><a class="<?= BTN_CLS ?> !py-2" href="<?= e(href('pay.php')) ?>"><?= icon('credit-card') ?> ชำระเงินและแจ้งหลักฐาน</a>
          <?php else: ?><a class="underline text-maroon" href="<?= e(href('pay.php')) ?>">ดูรายละเอียด</a><?php endif; ?>
        </div>
        <?php if ($payRow && $payRow['status'] === 'rejected'): ?><p class="w-full rounded-lg bg-[#FDECEA] p-3 text-sm"><b>เหตุผล:</b> <?= e($payRow['reject_reason']) ?></p><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($showResult): $r = $app['result']; [$rbg, $rfg] = RESULT_COLORS[$r]; ?>
      <section class="rounded-2xl border-2 p-6 text-center" style="background:<?= $rbg ?>;border-color:<?= $rfg ?>">
        <div class="text-5xl"><?= ['passed' => icon('award'), 'reserve' => icon('clock'), 'failed' => icon('heart')][$r] ?></div>
        <h3 class="text-xl font-extrabold mt-1" style="color:<?= $rfg ?>">ผลการคัดเลือก: <?= e(RESULT_LABELS[$r] . ($r === 'reserve' && $app['result_rank'] ? ' ลำดับที่ ' . $app['result_rank'] : '')) ?></h3>
        <p class="text-ink mt-2">สาขา<?= e($app['program_name']) ?> · ประกาศเมื่อ <?= e(thai_date($prog['results_published_at'], true)) ?></p>
        <p class="mt-2"><?= e(['passed' => 'ขอแสดงความยินดี กรุณาติดตามประกาศขั้นตอนการรายงานตัวและลงทะเบียนเรียนจากมหาวิทยาลัย',
            'reserve' => 'หากมีผู้สละสิทธิ์ มหาวิทยาลัยจะติดต่อท่านตามลำดับ กรุณาติดตามประกาศอย่างต่อเนื่อง',
            'failed' => 'ขอบคุณที่สนใจสมัครเข้าศึกษา ท่านไม่ผ่านการคัดเลือกในรอบนี้ ขอเป็นกำลังใจให้ท่านในโอกาสต่อไป'][$r]) ?></p>
        <?php if ($app['result_note']): ?><p class="mt-3 rounded-lg bg-white/70 p-3 whitespace-pre-line text-left"><b>หมายเหตุ:</b> <?= e($app['result_note']) ?></p><?php endif; ?>
      </section>
    <?php elseif ($status === 'approved' && $prog && !$prog['results_published_at'] && $exam): ?>
      <p class="rounded-xl bg-[#E8F1F8] border-l-8 border-[#1F5E8C] p-4">ผลการคัดเลือกยังไม่ประกาศ ระบบจะแจ้งทางอีเมลเมื่อประกาศผล และแสดงผลในหน้านี้</p>
    <?php endif; ?>

    <?php if ($passedPub): $inWin = in_report_window($prog); ?>
      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-2">รายงานตัวนิสิตใหม่</h3>
        <div class="flex flex-wrap items-center gap-3">
          <div class="text-sm text-muted">ช่วงรายงานตัว: <b><?= $prog['report_open'] ? e(thai_date($prog['report_open'])) : 'เปิดแล้ว' ?> – <?= $prog['report_close'] ? e(thai_date($prog['report_close'])) : 'ตามประกาศ' ?></b></div>
          <div class="ml-auto flex flex-wrap items-center gap-2">
            <?php if ($reportRow && $reportRow['decision'] === 'waive'): ?><?= report_badge('waived', 'สละสิทธิ์แล้ว') ?>
            <?php elseif ($reportRow): ?><?= report_badge($reportRow['status'], REPORT_LABELS[$reportRow['status']]) ?>
              <?php if ($reportRow['student_no']): ?><span class="font-bold text-maroon">รหัสนิสิต <?= e($reportRow['student_no']) ?></span><?php endif; ?>
            <?php else: ?><?= report_badge('none', $inWin ? 'ยังไม่ได้รายงานตัว' : 'อยู่นอกช่วงรายงานตัว') ?><?php endif; ?>
            <?php if ((!$reportRow && $inWin) || ($reportRow && $reportRow['status'] === 'revision')): ?><a class="<?= BTN_CLS ?> !py-2" href="<?= e(href('reportin.php')) ?>"><?= icon('award') ?> <?= $reportRow ? 'แก้ไขข้อมูลรายงานตัว' : 'รายงานตัวออนไลน์' ?></a>
            <?php elseif ($reportRow): ?><a class="underline text-maroon" href="<?= e(href('reportin.php')) ?>">ดูรายละเอียด</a><?php endif; ?>
            <?php if ($reportRow && $reportRow['decision'] === 'confirm'): ?><a class="<?= BTN2_CLS ?> !py-2" target="_blank" href="<?= e(href('print_reportin.php')) ?>"><?= icon('printer') ?> แบบรายงานตัว</a><?php endif; ?>
          </div>
        </div>
        <?php if ($enrollOn): ?><p class="mt-3 text-sm">ค่าธรรมเนียมแรกเข้า <?= e(money(fee_amount('enrollment'))) ?> บาท: <?= $enrollRow ? pay_badge($enrollRow['status']) : '<b class="text-[#B3261E]">ยังไม่ได้ชำระ</b>' ?>
          <?php if (!$enrollRow || $enrollRow['status'] === 'rejected'): ?><a class="underline text-maroon ml-2 font-bold" href="<?= e(href('pay.php?kind=enrollment')) ?>">ชำระเงิน <?= icon('arrow-right') ?></a><?php endif; ?></p><?php endif; ?>
        <?php if ($reportRow && $reportRow['status'] === 'revision'): ?><p class="mt-3 rounded-lg bg-[#E8F1F8] p-3 text-sm"><b>เจ้าหน้าที่ให้แก้ไข:</b> <?= e($reportRow['admin_note']) ?></p><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($status === 'approved'): ?>
      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-3">กำหนดการสอบ / สัมภาษณ์ของท่าน</h3>
        <?php if ($exam): ?>
          <div class="grid sm:grid-cols-[1fr,auto] gap-4 items-center">
            <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-1.5">
              <dt class="text-muted">รายการ</dt><dd class="font-semibold"><?= e($exam['title']) ?> <span class="font-normal text-muted">(<?= e(EXAM_KINDS[$exam['kind']]) ?>)</span></dd>
              <dt class="text-muted">วันที่</dt><dd class="font-semibold"><?= e(thai_date_long($exam['exam_date'])) ?></dd>
              <dt class="text-muted">เวลา</dt><dd class="font-semibold"><?= e(exam_time_range($exam)) ?> <span class="font-normal text-muted">(มาก่อน 30 นาที)</span></dd>
              <dt class="text-muted">สถานที่</dt><dd class="font-semibold"><?= e($exam['venue'] . ($exam['room'] !== '' ? ' ' . $exam['room'] : '')) ?></dd>
              <?php if ($app['exam_seat']): ?><dt class="text-muted">เลขที่นั่ง</dt><dd class="font-extrabold text-maroon text-xl"><?= (int)$app['exam_seat'] ?></dd><?php endif; ?>
              <?php if ($exam['note']): ?><dt class="text-muted">หมายเหตุ</dt><dd class="text-[#9A6200]"><?= e($exam['note']) ?></dd><?php endif; ?>
            </dl>
            <a href="<?= e(href('print_card.php')) ?>" target="_blank" class="<?= BTN2_CLS ?> text-center"><?= icon('user') ?> พิมพ์บัตรประจำตัว<br>ผู้เข้าสอบ</a>
          </div>
        <?php else: ?>
          <p class="text-muted">ท่านผ่านการตรวจเอกสารแล้ว ระบบกำลังจัดรอบสอบ จะแจ้งทางอีเมลเมื่อจัดเสร็จ — ดูภาพรวมได้ที่ <a class="underline text-maroon" href="<?= e(href('schedule.php')) ?>">หน้ากำหนดการสอบ</a></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <div class="grid md:grid-cols-2 gap-6">
      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-3">ข้อมูลที่ท่านส่ง</h3>
        <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2 text-[0.95rem]">
          <dt class="text-muted">ชื่อ-นามสกุล</dt><dd class="font-semibold"><?= e($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']) ?></dd>
          <dt class="text-muted">เลขบัตร ปชช.</dt><dd class="font-semibold"><?= e(mask_nid(dec_value($app['national_id_enc']))) ?></dd>
          <dt class="text-muted">สาขาวิชา</dt><dd class="font-semibold"><?= e($app['program_name']) ?><br><span class="font-normal text-muted"><?= e($app['faculty']) ?></span></dd>
          <dt class="text-muted">สถานศึกษาเดิม</dt><dd class="font-semibold"><?= e($app['school']) ?> (GPA <?= e(number_format((float)$app['gpa'], 2)) ?>)</dd>
          <dt class="text-muted">โทรศัพท์</dt><dd class="font-semibold"><?= e($app['phone']) ?></dd>
          <dt class="text-muted">ส่งเมื่อ</dt><dd class="font-semibold"><?= e(thai_date($app['submitted_at'], true)) ?></dd>
          <dt class="text-muted">เอกสารแนบ</dt>
          <dd class="font-semibold">
            <?php foreach (app_doc_links($app) as [$dl, $dk]): ?>
              <a class="underline text-maroon mr-2 whitespace-nowrap" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . $dk)) ?>"><?= e($dl) ?></a>
            <?php endforeach; ?>
          </dd>
        </dl>
      </section>

      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-3">ประวัติการดำเนินการ</h3>
        <ol class="relative border-l-2 border-line ml-2 space-y-4">
          <?php foreach ($history as $h): ?>
            <li class="ml-5">
              <span class="absolute -left-[7px] mt-1.5 h-3 w-3 rounded-full bg-saffron border-2 border-maroon"></span>
              <div><?= status_badge($h['status']) ?> <span class="text-sm text-muted ml-1"><?= e(thai_date($h['created_at'], true)) ?></span></div>
              <?php if ($h['note']): ?><p class="text-sm mt-1 whitespace-pre-line"><?= e($h['note']) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </section>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

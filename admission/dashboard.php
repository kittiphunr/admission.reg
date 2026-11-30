<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$app = row('SELECT a.*, p.name AS program_name, p.faculty, p.name_en, p.faculty_en FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.user_id=?', [$user['id']]);
$status = $app['status'] ?? 'none';
// เริ่มกรอกแล้วหรือยัง: มีข้อมูลหรือเอกสารอย่างน้อยหนึ่งรายการ (ไม่อิงเวลา created/updated ซึ่งอาจเท่ากันเมื่อบันทึกทันที)
$started = $app && ($app['first_name'] !== '' || $app['last_name'] !== '' || $app['phone'] !== '' || $app['school'] !== '' || !empty($app['national_id_enc']) || !empty($app['address']) || $app['program_id'] || !empty($app['doc_idcard']) || !empty($app['doc_photo']));
$exam = ($app && $status === 'approved' && $app['exam_session_id']) ? row('SELECT * FROM exam_sessions WHERE id=? AND active=1', [$app['exam_session_id']]) : null;
$prog = $app && $app['program_id'] ? row('SELECT * FROM programs WHERE id=?', [$app['program_id']]) : null;
$showResult = $app && $status === 'approved' && $app['result'] && results_published($prog);
$history = $app ? rows('SELECT * FROM status_history WHERE application_id=? ORDER BY id DESC', [$app['id']]) : [];

$pageTitle = t('สถานะการสมัครของฉัน', 'My application status');
require __DIR__ . '/partials/header.php';

// แถบขั้นตอน
$feeOn = fee_enabled('application');
$paid = $app ? is_paid((int)$app['id'], 'application') : false;
$payRow = $app && $feeOn ? latest_payment((int)$app['id'], 'application') : null;
$reportRow = $app ? row('SELECT * FROM reportins WHERE application_id=?', [$app['id']]) : null;
$passedPub = $showResult && $app['result'] === 'passed';
$enrollOn = fee_enabled('enrollment');
$enrollRow = $app && $passedPub && $enrollOn ? latest_payment((int)$app['id'], 'enrollment') : null;
$steps = [['draft', t('กรอกใบสมัคร', 'Fill in application')], ['pending', t('ตรวจเอกสาร', 'Document review')], ['approved', t('ผ่านเอกสาร', 'Documents approved')]];
if ($feeOn) $steps[] = ['pay', t('ชำระค่าสมัคร', 'Pay application fee')];
$steps[] = ['exam', t('สอบ/สัมภาษณ์', 'Exam / interview')];
$steps[] = ['result', t('ประกาศผล', 'Results')];
if ($passedPub) $steps[] = ['report', t('รายงานตัว', 'Report-in')];
$isForeign = $app && ($app['applicant_type'] ?? 'thai') === 'foreign';
$examKindEn = ['written' => 'Written exam', 'interview' => 'Interview', 'both' => 'Written exam and interview'];
$money = fn($n) => e(money($n)) . ' ' . t('บาท', 'THB');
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
    <h2 class="text-2xl font-bold text-maroon"><?= e(t('สถานะการสมัครของฉัน', 'My application status')) ?></h2>
    <p class="text-muted"><?= e(t('สวัสดี คุณ', 'Hello, ')) ?><?= e($user['full_name']) ?> · <?= e($user['email']) ?> <span class="text-[#17633A]"><?= icon('check') ?> <?= e(t('ยืนยันอีเมลแล้ว', 'E-mail verified')) ?></span></p>
  </div>

  <?php if (!$app || $status === 'draft'): ?>
    <section class="<?= CARD_CLS ?> text-center">
      <div class="text-5xl mb-2"><?= icon('edit-3') ?></div>
      <h3 class="text-xl font-bold text-maroon"><?= e($started ? t('ใบสมัครของท่านยังกรอกไม่เสร็จ', 'Your application is not complete yet') : t('ท่านยังไม่ได้เริ่มกรอกใบสมัคร', 'You have not started your application yet')) ?></h3>
      <p class="text-muted mt-1"><?= e(status_help('draft')) ?></p>
      <a href="<?= e(href('apply.php')) ?>" class="<?= BTN_CLS ?> mt-5"><?= e($started ? t('กรอกใบสมัครต่อ', 'Continue application') : t('เริ่มกรอกใบสมัคร', 'Start application')) ?></a>
    </section>
  <?php else: ?>
    <section data-anim class="<?= CARD_CLS ?>">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <div class="text-sm text-muted"><?= e(t('เลขที่ใบสมัคร', 'Application no.')) ?></div>
          <div class="text-2xl font-extrabold text-maroon tracking-wide"><?= e($app['app_no']) ?></div>
        </div>
        <div class="text-right">
          <div class="text-sm text-muted mb-1"><?= e(t('สถานะปัจจุบัน', 'Current status')) ?></div>
          <?= status_badge($status) ?>
        </div>
      </div>

      <ol class="mt-6 grid gap-2 text-center text-sm" style="grid-template-columns:repeat(auto-fit,minmax(105px,1fr))" aria-label="<?= e(t('ขั้นตอน', 'Steps')) ?>">
        <?php foreach ($steps as $i => [$k, $label]):
            $done = !empty($doneMap[$k]); $cur = $k === $curKey;
            $bad = $status === 'rejected' && $k === 'pending'; $fix = $status === 'revision' && $k === 'draft'; ?>
          <li class="rounded-xl py-3 px-2 font-semibold <?= $bad ? 'bg-[#F9DEDC] text-[#B3261E]' : ($fix ? 'bg-[#E1EDF8] text-[#1F5E8C]' : ($done ? 'bg-[#DDF0E4] text-[#17633A]' : ($cur ? 'bg-maroon text-white' : 'bg-[#F1E4EB] text-muted'))) ?>">
            <?= $done ? icon('check') . ' ' : ($bad ? icon('x') . ' ' : ($i + 1) . '. ') ?><?= e($bad ? t('ไม่ผ่านคุณสมบัติ', 'Not eligible') : ($fix ? t('ต้องแก้ไขเอกสาร', 'Revision required') : $label)) ?>
          </li>
        <?php endforeach; ?>
      </ol>

      <p class="mt-5"><?php
        $help = status_help($status);
        if ($status === 'approved') {
            if ($passedPub) $help = t('ยินดีด้วย ท่านผ่านการคัดเลือก กรุณาดำเนินการรายงานตัวตามรายละเอียดด้านล่าง', 'Congratulations, you have been selected. Please complete the report-in as described below.');
            elseif ($showResult) $help = t('ผลการคัดเลือกประกาศแล้ว ดูรายละเอียดด้านล่าง', 'The selection results have been announced. See the details below.');
            elseif ($exam) $help = t('ท่านได้รับการจัดรอบสอบแล้ว กรุณาดูกำหนดการด้านล่างและพิมพ์บัตรประจำตัวผู้เข้าสอบ', 'You have been assigned an exam session. Please check the schedule below and print your exam admission card.');
            elseif ($feeOn && !$paid) $help = t('เอกสารของท่านผ่านการตรวจแล้ว กรุณาชำระค่าสมัครสอบและแจ้งหลักฐานการชำระเงิน เพื่อรับการจัดรอบสอบ', 'Your documents have been approved. Please pay the application fee and submit your payment evidence so that you can be assigned an exam session.');
        } ?><?= e($help) ?></p>
      <div class="mt-4"><a href="<?= e(href('print.php')) ?>" target="_blank" class="<?= BTN2_CLS ?>"><?= icon('printer') ?> <?= e(t('พิมพ์ใบสมัคร / บันทึก PDF / PNG', 'Print application / save as PDF / PNG')) ?></a>
        <span class="block text-sm text-muted mt-1"><?= e(t('ใบสมัครแทรกรูปถ่ายของท่านให้อัตโนมัติ พร้อมช่องลงนาม', 'Your photo is inserted into the form automatically, with a space for your signature.')) ?></span></div>
      <?php $needQr = true; ?>
      <div class="mt-4 flex items-center gap-4 rounded-lg border border-line bg-cream p-3">
        <?= app_qr_tag($app, '104px', 'qr rounded bg-white') ?>
        <div class="text-sm"><b class="text-maroon"><?= e(t('QR Code และบาร์โค้ดประจำใบสมัคร', 'QR code and barcode for application')) ?> <?= e($app['app_no']) ?></b><div class="my-1.5"><?= app_barcode_tag($app, '190px', '36px', 'bc rounded bg-white border border-line') ?></div><?= e(t('เจ้าหน้าที่ใช้สแกนตรวจสอบใบสมัคร — พิมพ์อยู่ท้ายใบสมัคร บัตรประจำตัวผู้เข้าสอบ หลักฐานการชำระเงิน และแบบรายงานตัวทุกฉบับ', 'Staff scan this to verify your application. It is printed at the bottom of the application form, exam admission card, payment receipt and report-in form.')) ?><br><span class="text-muted"><?= e(t('QR ไม่มีข้อมูลส่วนตัว เปิดดูได้เฉพาะเจ้าหน้าที่ที่ล็อกอิน', 'The QR code contains no personal data; only logged-in staff can open it.')) ?></span></div>
      </div>
      <?php if ($status === 'revision'): ?>
        <?php $n = array_values(array_filter($history, fn($h) => $h['status'] === 'revision'))[0]['note'] ?? ''; ?>
        <?php if ($n): ?><div class="mt-3 rounded-lg border border-[#F0D9A0] bg-[#FFF8E6] p-4 whitespace-pre-line"><b><?= e(t('ข้อความจากเจ้าหน้าที่:', 'Message from staff:')) ?></b><br><?= e($n) ?></div><?php endif; ?>
        <a href="<?= e(href('apply.php')) ?>" class="<?= BTN_CLS ?> mt-4"><?= e(t('แก้ไขใบสมัครและส่งอีกครั้ง', 'Edit and resubmit application')) ?></a>
      <?php elseif ($status === 'rejected' && !empty($history[0]['note'])): ?>
        <div class="mt-3 rounded-lg border border-[#F0D9A0] bg-[#FFF8E6] p-4 whitespace-pre-line"><b><?= e(t('เหตุผล:', 'Reason:')) ?></b><br><?= e($history[0]['note']) ?></div>
      <?php endif; ?>
    </section>

    <?php if ($status === 'approved' && $feeOn): ?>
      <section class="<?= CARD_CLS ?> flex flex-wrap items-center gap-3">
        <div><h3 class="text-lg font-bold text-maroon"><?= e(t('ค่าสมัครสอบ', 'Application fee')) ?> <?= $money(fee_amount('application')) ?></h3>
          <p class="text-sm text-muted"><?= e($paid ? t('ชำระเรียบร้อยแล้ว', 'Paid') : t('ต้องชำระและได้รับการยืนยัน จึงจะถูกจัดรอบสอบ/สัมภาษณ์', 'Payment must be made and confirmed before you can be assigned an exam / interview session')) ?></p></div>
        <div class="ml-auto flex flex-wrap items-center gap-2">
          <?= $payRow ? pay_badge($payRow['status']) : '<span class="text-sm font-bold text-[#B3261E]">' . e(t('ยังไม่ได้ชำระ', 'Not paid yet')) . '</span>' ?>
          <?php if ($paid && $payRow): ?><a class="<?= BTN2_CLS ?> !py-2" target="_blank" href="<?= e(href('print_receipt.php?id=' . $payRow['id'])) ?>"><?= icon('file-text') ?> <?= e(t('หลักฐานการชำระเงิน', 'Payment receipt')) ?></a>
          <?php elseif (!$payRow || $payRow['status'] === 'rejected'): ?><a class="<?= BTN_CLS ?> !py-2" href="<?= e(href('pay.php')) ?>"><?= icon('credit-card') ?> <?= e(t('ชำระเงินและแจ้งหลักฐาน', 'Pay and submit evidence')) ?></a>
          <?php else: ?><a class="underline text-maroon" href="<?= e(href('pay.php')) ?>"><?= e(t('ดูรายละเอียด', 'View details')) ?></a><?php endif; ?>
        </div>
        <?php if ($payRow && $payRow['status'] === 'rejected'): ?><p class="w-full rounded-lg bg-[#FDECEA] p-3 text-sm"><b><?= e(t('เหตุผล:', 'Reason:')) ?></b> <?= e($payRow['reject_reason']) ?></p><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($showResult): $r = $app['result']; [$rbg, $rfg] = RESULT_COLORS[$r]; ?>
      <section class="rounded-2xl border-2 p-6 text-center" style="background:<?= $rbg ?>;border-color:<?= $rfg ?>">
        <div class="text-5xl"><?= ['passed' => icon('award'), 'reserve' => icon('clock'), 'failed' => icon('heart')][$r] ?></div>
        <h3 class="text-xl font-extrabold mt-1" style="color:<?= $rfg ?>"><?= e(t('ผลการคัดเลือก: ', 'Selection result: ')) ?><?= e(result_label($r) . ($r === 'reserve' && $app['result_rank'] ? t(' ลำดับที่ ', ' — rank ') . $app['result_rank'] : '')) ?></h3>
        <p class="text-ink mt-2"><?= e(t('สาขา', 'Program: ')) ?><?= e(prog_name($app)) ?> · <?= e(t('ประกาศเมื่อ', 'Announced')) ?> <?= e(thai_date($prog['results_published_at'], true)) ?></p>
        <p class="mt-2"><?= e(['passed' => t('ขอแสดงความยินดี กรุณาติดตามประกาศขั้นตอนการรายงานตัวและลงทะเบียนเรียนจากมหาวิทยาลัย', 'Congratulations! Please follow the university announcements on the report-in and course registration procedures.'),
            'reserve' => t('หากมีผู้สละสิทธิ์ มหาวิทยาลัยจะติดต่อท่านตามลำดับ กรุณาติดตามประกาศอย่างต่อเนื่อง', 'If any selected applicant gives up their place, the university will contact you in order of ranking. Please keep following the announcements.'),
            'failed' => t('ขอบคุณที่สนใจสมัครเข้าศึกษา ท่านไม่ผ่านการคัดเลือกในรอบนี้ ขอเป็นกำลังใจให้ท่านในโอกาสต่อไป', 'Thank you for applying. Unfortunately you were not selected in this round. We wish you every success in the future.')][$r]) ?></p>
        <?php if ($app['result_note']): ?><p class="mt-3 rounded-lg bg-white/70 p-3 whitespace-pre-line text-left"><b><?= e(t('หมายเหตุ:', 'Note:')) ?></b> <?= e($app['result_note']) ?></p><?php endif; ?>
      </section>
    <?php elseif ($status === 'approved' && $prog && !$prog['results_published_at'] && $exam): ?>
      <p class="rounded-xl bg-[#E8F1F8] border-l-8 border-[#1F5E8C] p-4"><?= e(t('ผลการคัดเลือกยังไม่ประกาศ ระบบจะแจ้งทางอีเมลเมื่อประกาศผล และแสดงผลในหน้านี้', 'The selection results have not been announced yet. You will be notified by e-mail when they are published, and the result will appear on this page.')) ?></p>
    <?php endif; ?>

    <?php if ($passedPub): $inWin = in_report_window($prog); ?>
      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-2"><?= e(t('รายงานตัวนิสิตใหม่', 'New student report-in')) ?></h3>
        <div class="flex flex-wrap items-center gap-3">
          <div class="text-sm text-muted"><?= e(t('ช่วงรายงานตัว:', 'Report-in period:')) ?> <b><?= $prog['report_open'] ? e(thai_date($prog['report_open'])) : e(t('เปิดแล้ว', 'Open now')) ?> – <?= $prog['report_close'] ? e(thai_date($prog['report_close'])) : e(t('ตามประกาศ', 'As announced')) ?></b></div>
          <div class="ml-auto flex flex-wrap items-center gap-2">
            <?php if ($reportRow && $reportRow['decision'] === 'waive'): ?><?= report_badge('waived', t('สละสิทธิ์แล้ว', 'Place declined')) ?>
            <?php elseif ($reportRow): ?><?= report_badge($reportRow['status'], report_label($reportRow['status'])) ?>
              <?php if ($reportRow['student_no']): ?><span class="font-bold text-maroon"><?= e(t('รหัสนิสิต', 'Student ID')) ?> <?= e($reportRow['student_no']) ?></span><?php endif; ?>
            <?php else: ?><?= report_badge('none', $inWin ? t('ยังไม่ได้รายงานตัว', 'Not reported in yet') : t('อยู่นอกช่วงรายงานตัว', 'Outside the report-in period')) ?><?php endif; ?>
            <?php if ((!$reportRow && $inWin) || ($reportRow && $reportRow['status'] === 'revision')): ?><a class="<?= BTN_CLS ?> !py-2" href="<?= e(href('reportin.php')) ?>"><?= icon('award') ?> <?= e($reportRow ? t('แก้ไขข้อมูลรายงานตัว', 'Edit report-in information') : t('รายงานตัวออนไลน์', 'Report in online')) ?></a>
            <?php elseif ($reportRow): ?><a class="underline text-maroon" href="<?= e(href('reportin.php')) ?>"><?= e(t('ดูรายละเอียด', 'View details')) ?></a><?php endif; ?>
            <?php if ($reportRow && $reportRow['decision'] === 'confirm'): ?><a class="<?= BTN2_CLS ?> !py-2" target="_blank" href="<?= e(href('print_reportin.php')) ?>"><?= icon('printer') ?> <?= e(t('แบบรายงานตัว', 'Report-in form')) ?></a><?php endif; ?>
          </div>
        </div>
        <?php if ($enrollOn): ?><p class="mt-3 text-sm"><?= e(t('ค่าธรรมเนียมแรกเข้า', 'Enrolment fee')) ?> <?= $money(fee_amount('enrollment')) ?>: <?= $enrollRow ? pay_badge($enrollRow['status']) : '<b class="text-[#B3261E]">' . e(t('ยังไม่ได้ชำระ', 'Not paid yet')) . '</b>' ?>
          <?php if (!$enrollRow || $enrollRow['status'] === 'rejected'): ?><a class="underline text-maroon ml-2 font-bold" href="<?= e(href('pay.php?kind=enrollment')) ?>"><?= e(t('ชำระเงิน', 'Pay now')) ?> <?= icon('arrow-right') ?></a><?php endif; ?></p><?php endif; ?>
        <?php if ($reportRow && $reportRow['status'] === 'revision'): ?><p class="mt-3 rounded-lg bg-[#E8F1F8] p-3 text-sm"><b><?= e(t('เจ้าหน้าที่ให้แก้ไข:', 'Staff requested corrections:')) ?></b> <?= e($reportRow['admin_note']) ?></p><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($status === 'approved'): ?>
      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-3"><?= e(t('กำหนดการสอบ / สัมภาษณ์ของท่าน', 'Your exam / interview schedule')) ?></h3>
        <?php if ($exam): ?>
          <div class="grid sm:grid-cols-[1fr,auto] gap-4 items-center">
            <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-1.5">
              <dt class="text-muted"><?= e(t('รายการ', 'Session')) ?></dt><dd class="font-semibold"><?= e($exam['title']) ?> <span class="font-normal text-muted">(<?= e(is_en() ? $examKindEn[$exam['kind']] : EXAM_KINDS[$exam['kind']]) ?>)</span></dd>
              <dt class="text-muted"><?= e(t('วันที่', 'Date')) ?></dt><dd class="font-semibold"><?= e(thai_date_long($exam['exam_date'])) ?></dd>
              <dt class="text-muted"><?= e(t('เวลา', 'Time')) ?></dt><dd class="font-semibold"><?= e(exam_time_range($exam)) ?> <span class="font-normal text-muted">(<?= e(t('มาก่อน 30 นาที', 'please arrive 30 minutes early')) ?>)</span></dd>
              <dt class="text-muted"><?= e(t('สถานที่', 'Venue')) ?></dt><dd class="font-semibold"><?= e($exam['venue'] . ($exam['room'] !== '' ? ' ' . $exam['room'] : '')) ?></dd>
              <?php if ($app['exam_seat']): ?><dt class="text-muted"><?= e(t('เลขที่นั่ง', 'Seat no.')) ?></dt><dd class="font-extrabold text-maroon text-xl"><?= (int)$app['exam_seat'] ?></dd><?php endif; ?>
              <?php if ($exam['note']): ?><dt class="text-muted"><?= e(t('หมายเหตุ', 'Note')) ?></dt><dd class="text-[#9A6200]"><?= e($exam['note']) ?></dd><?php endif; ?>
            </dl>
            <a href="<?= e(href('print_card.php')) ?>" target="_blank" class="<?= BTN2_CLS ?> text-center"><?= icon('user') ?> <?= is_en() ? 'Print exam<br>admission card' : 'พิมพ์บัตรประจำตัว<br>ผู้เข้าสอบ' ?></a>
          </div>
        <?php else: ?>
          <p class="text-muted"><?= e(t('ท่านผ่านการตรวจเอกสารแล้ว ระบบกำลังจัดรอบสอบ จะแจ้งทางอีเมลเมื่อจัดเสร็จ — ดูภาพรวมได้ที่', 'Your documents have been approved. We are arranging your exam session and will notify you by e-mail once it is done — see the overview on the')) ?> <a class="underline text-maroon" href="<?= e(href('schedule.php')) ?>"><?= e(t('หน้ากำหนดการสอบ', 'exam schedule page')) ?></a></p>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <div class="grid md:grid-cols-2 gap-6">
      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-3"><?= e(t('ข้อมูลที่ท่านส่ง', 'Information you submitted')) ?></h3>
        <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2 text-[0.95rem]">
          <dt class="text-muted"><?= e(t('ชื่อ-นามสกุล', 'Full name')) ?></dt><dd class="font-semibold"><?= e(full_name((string)$app['prefix'], (string)$app['first_name'], (string)$app['last_name'])) ?></dd>
          <?php if ($isForeign): $pp = dec_value($app['passport_no'] ?? ''); ?>
          <dt class="text-muted"><?= e(t('เลขหนังสือเดินทาง', 'Passport no.')) ?></dt><dd class="font-semibold"><?= e($pp === '' ? '-' : str_repeat('*', max(0, strlen($pp) - 3)) . substr($pp, -3)) ?></dd>
          <dt class="text-muted"><?= e(t('สัญชาติ', 'Nationality')) ?></dt><dd class="font-semibold"><?= e($app['nationality'] ?? '') ?></dd>
          <?php if (!empty($app['visa_type'])): ?><dt class="text-muted"><?= e(t('ประเภทวีซ่า', 'Visa type')) ?></dt><dd class="font-semibold"><?= e($app['visa_type']) ?></dd><?php endif; ?>
          <?php else: ?>
          <dt class="text-muted"><?= e(t('เลขบัตร ปชช.', 'National ID no.')) ?></dt><dd class="font-semibold"><?= e(mask_nid(dec_value($app['national_id_enc']))) ?></dd>
          <?php endif; ?>
          <dt class="text-muted"><?= e(t('สาขาวิชา', 'Program')) ?></dt><dd class="font-semibold"><?= e(prog_name($app)) ?><br><span class="font-normal text-muted"><?= e(prog_faculty($app)) ?></span></dd>
          <dt class="text-muted"><?= e(t('สถานศึกษาเดิม', 'Previous school')) ?></dt><dd class="font-semibold"><?= e($app['school']) ?> (<?= ($app['applicant_type'] ?? 'thai') === 'foreign' ? e(t('เกรด', 'Grade') . ' ' . $app['grade_text']) : 'GPA ' . e(number_format((float)$app['gpa'], 2)) ?>)</dd>
          <dt class="text-muted"><?= e(t('โทรศัพท์', 'Phone')) ?></dt><dd class="font-semibold"><?= e($app['phone']) ?></dd>
          <?php if (trim((string)($app['contact_name'] ?? '')) !== ''): ?>
          <dt class="text-muted"><?= e(t('ผู้ติดต่อ', 'Contact person')) ?></dt><dd class="font-semibold"><?= e($app['contact_name'] . (($app['contact_relation'] ?? '') !== '' ? ' (' . $app['contact_relation'] . ')' : '') . (($app['contact_phone'] ?? '') !== '' ? ' · ' . $app['contact_phone'] : '')) ?></dd>
          <?php endif; ?>
          <dt class="text-muted"><?= e(t('ส่งเมื่อ', 'Submitted')) ?></dt><dd class="font-semibold"><?= e(thai_date($app['submitted_at'], true)) ?></dd>
          <dt class="text-muted"><?= e(t('เอกสารแนบ', 'Attached documents')) ?></dt>
          <dd class="font-semibold">
            <?php foreach (app_doc_links($app) as [$dl, $dk]): ?>
              <a class="underline text-maroon mr-2 whitespace-nowrap" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . $dk)) ?>"><?= e($dl) ?></a>
            <?php endforeach; ?>
          </dd>
        </dl>
      </section>

      <section data-anim class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-3"><?= e(t('ประวัติการดำเนินการ', 'Activity history')) ?></h3>
        <ol class="relative border-l-2 border-line ml-2 space-y-4">
          <?php foreach ($history as $h): ?>
            <li class="ml-5">
              <span class="absolute -left-[7px] mt-1.5 h-3 w-3 rounded-full bg-saffron border-2 border-maroon"></span>
              <div><?= status_badge($h['status']) ?> <span class="text-sm text-muted ml-1"><?= e(thai_date($h['created_at'], true)) ?></span></div>
              <?php if ($h['note']): ?><p class="text-sm mt-1 whitespace-pre-line"><?= e(history_note($h['note'])) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      </section>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

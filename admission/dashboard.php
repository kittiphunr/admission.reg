<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_user();

$app = row('SELECT a.*, p.name AS program_name, p.faculty FROM applications a LEFT JOIN programs p ON p.id=a.program_id WHERE a.user_id=?', [$user['id']]);
$status = $app['status'] ?? 'none';
$history = $app ? rows('SELECT * FROM status_history WHERE application_id=? ORDER BY id DESC', [$app['id']]) : [];

$pageTitle = 'สถานะการสมัครของฉัน';
require __DIR__ . '/partials/header.php';

// แถบขั้นตอน
$steps = [['draft', 'กรอกใบสมัคร'], ['pending', 'รอตรวจสอบ'], ['approved', 'ผ่านเอกสาร']];
$idx = ['draft' => 0, 'revision' => 0, 'pending' => 1, 'approved' => 2, 'rejected' => 1][$status] ?? -1;
?>
<div class="max-w-4xl mx-auto px-4 py-8 space-y-6">
  <div>
    <h2 class="text-2xl font-bold text-maroon">สถานะการสมัครของฉัน</h2>
    <p class="text-muted">สวัสดี คุณ<?= e($user['full_name']) ?> · <?= e($user['email']) ?> <span class="text-[#1E7A46]">✔ ยืนยันอีเมลแล้ว</span></p>
  </div>

  <?php if (!$app || $status === 'draft'): ?>
    <section class="<?= CARD_CLS ?> text-center">
      <div class="text-5xl mb-2">📝</div>
      <h3 class="text-xl font-bold text-maroon"><?= $app && $app['updated_at'] !== $app['created_at'] ? 'ใบสมัครของท่านยังกรอกไม่เสร็จ' : 'ท่านยังไม่ได้เริ่มกรอกใบสมัคร' ?></h3>
      <p class="text-muted mt-1"><?= e(STATUS_HELP['draft']) ?></p>
      <a href="<?= e(href('apply.php')) ?>" class="<?= BTN_CLS ?> mt-5"><?= $app && $app['updated_at'] !== $app['created_at'] ? 'กรอกใบสมัครต่อ' : 'เริ่มกรอกใบสมัคร' ?></a>
    </section>
  <?php else: ?>
    <section class="<?= CARD_CLS ?>">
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

      <ol class="mt-6 grid grid-cols-3 gap-2 text-center text-sm" aria-label="ขั้นตอน">
        <?php foreach ($steps as $i => [$k, $label]):
            $done = $i < $idx || ($i === $idx && $status === 'approved'); $cur = $i === $idx;
            $bad = $status === 'rejected' && $i === 1; $fix = $status === 'revision' && $i === 0; ?>
          <li class="rounded-xl py-3 px-2 font-semibold <?= $bad ? 'bg-[#F9DEDC] text-[#B3261E]' : ($fix ? 'bg-[#E1EDF8] text-[#1F5E8C]' : ($done ? 'bg-[#DDF0E4] text-[#1E7A46]' : ($cur ? 'bg-maroon text-white' : 'bg-[#F1E4EB] text-muted'))) ?>">
            <?= $done ? '✔ ' : ($bad ? '✖ ' : ($i + 1) . '. ') ?><?= e($bad ? 'ไม่ผ่านคุณสมบัติ' : ($fix ? 'ต้องแก้ไขเอกสาร' : $label)) ?>
          </li>
        <?php endforeach; ?>
      </ol>

      <p class="mt-5"><?= e(STATUS_HELP[$status]) ?></p>
      <div class="mt-4"><a href="<?= e(href('print.php')) ?>" target="_blank" class="<?= BTN2_CLS ?>">🖨 พิมพ์ใบสมัคร / บันทึก PDF / PNG</a>
        <span class="block text-sm text-muted mt-1">ใบสมัครแทรกรูปถ่ายของท่านให้อัตโนมัติ พร้อมช่องลงนาม</span></div>
      <?php if ($status === 'revision'): ?>
        <?php $n = array_values(array_filter($history, fn($h) => $h['status'] === 'revision'))[0]['note'] ?? ''; ?>
        <?php if ($n): ?><div class="mt-3 rounded-lg border border-[#F0D9A0] bg-[#FFF8E6] p-4 whitespace-pre-line"><b>ข้อความจากเจ้าหน้าที่:</b><br><?= e($n) ?></div><?php endif; ?>
        <a href="<?= e(href('apply.php')) ?>" class="<?= BTN_CLS ?> mt-4">แก้ไขใบสมัครและส่งอีกครั้ง</a>
      <?php elseif ($status === 'rejected' && !empty($history[0]['note'])): ?>
        <div class="mt-3 rounded-lg border border-[#F0D9A0] bg-[#FFF8E6] p-4 whitespace-pre-line"><b>เหตุผล:</b><br><?= e($history[0]['note']) ?></div>
      <?php endif; ?>
    </section>

    <div class="grid md:grid-cols-2 gap-6">
      <section class="<?= CARD_CLS ?>">
        <h3 class="text-lg font-bold text-maroon mb-3">ข้อมูลที่ท่านส่ง</h3>
        <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2 text-[0.95rem]">
          <dt class="text-muted">ชื่อ-นามสกุล</dt><dd class="font-semibold"><?= e($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']) ?></dd>
          <dt class="text-muted">เลขบัตร ปชช.</dt><dd class="font-semibold"><?= e(mask_nid(dec_value($app['national_id_enc']))) ?></dd>
          <dt class="text-muted">สาขาวิชา</dt><dd class="font-semibold"><?= e($app['program_name']) ?><br><span class="font-normal text-muted"><?= e($app['faculty']) ?></span></dd>
          <dt class="text-muted">สถานศึกษาเดิม</dt><dd class="font-semibold"><?= e($app['school']) ?> (GPA <?= e(number_format((float)$app['gpa'], 2)) ?>)</dd>
          <dt class="text-muted">โทรศัพท์</dt><dd class="font-semibold"><?= e($app['phone']) ?></dd>
          <dt class="text-muted">ส่งเมื่อ</dt><dd class="font-semibold"><?= e(thai_date($app['submitted_at'], true)) ?></dd>
          <dt class="text-muted">เอกสารแนบ</dt>
          <dd class="font-semibold space-x-3">
            <?php foreach (['photo' => ['รูปถ่าย', 'doc_photo'], 'idcard' => ['บัตร ปชช.', 'doc_idcard'], 'transcript' => ['ผลการเรียน', 'doc_transcript']] as $t => [$l, $c]): ?>
              <?php if ($app[$c]): ?><a class="underline text-maroon" target="_blank" href="<?= e(href('file.php?a=' . $app['id'] . '&t=' . $t)) ?>"><?= e($l) ?></a><?php endif; ?>
            <?php endforeach; ?>
          </dd>
        </dl>
      </section>

      <section class="<?= CARD_CLS ?>">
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

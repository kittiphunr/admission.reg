<?php
// กำหนดการสอบ/สัมภาษณ์ (สาธารณะ — ไม่แสดงข้อมูลผู้สมัคร)
require __DIR__ . '/app/bootstrap.php';
$rows = rows('SELECT s.*, p.name AS program_name, p.name_en AS program_name_en FROM exam_sessions s LEFT JOIN programs p ON p.id=s.program_id
              WHERE s.active=1 ORDER BY s.exam_date, s.start_time');
$today = date('Y-m-d');
if (!function_exists('exam_kind_label')) {
    function exam_kind_label(string $k): string
    {
        return is_en() ? ['written' => 'Written examination', 'interview' => 'Interview', 'both' => 'Written examination and interview'][$k] ?? $k : EXAM_KINDS[$k] ?? $k;
    }
}
$byDate = [];
foreach ($rows as $r) $byDate[$r['exam_date']][] = $r;

$pageTitle = t('กำหนดการสอบ', 'Examination schedule');
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-4xl mx-auto px-4 py-8">
  <h2 class="text-2xl font-bold text-maroon"><?= e(t('กำหนดการสอบ / สัมภาษณ์', 'Examination / interview schedule')) ?></h2>
  <p class="text-muted mb-6"><?= e(t('ผู้สมัครที่ผ่านการตรวจเอกสารจะได้รับแจ้งรอบสอบของตนทางอีเมล และดูเลขที่นั่ง พร้อมพิมพ์บัตรประจำตัวผู้เข้าสอบได้ที่หน้า “สถานะการสมัครของฉัน”', 'Applicants whose documents have been approved will be notified of their examination session by e-mail, and can view their seat number and print their examination admit card on the “My application status” page.')) ?></p>

  <?php if (!$byDate): ?>
    <div class="<?= CARD_CLS ?> text-center text-muted py-10"><?= e(t('ยังไม่มีการประกาศกำหนดการสอบ กรุณาติดตามประกาศอีกครั้ง', 'The examination schedule has not been announced yet. Please check back later.')) ?></div>
  <?php endif; ?>

  <div class="space-y-6">
    <?php foreach ($byDate as $d => $list): $past = $d < $today; ?>
      <section class="<?= $past ? 'opacity-70' : '' ?>">
        <h3 class="font-bold text-lg text-maroon-dk flex items-center gap-2"><?= icon('calendar') ?> <?= e(thai_date_long($d)) ?>
          <?php if ($d === $today): ?><span class="rounded-full bg-saffron text-maroon-dk text-xs font-bold px-3 py-0.5"><?= e(t('วันนี้', 'Today')) ?></span><?php elseif ($past): ?><span class="text-xs text-muted"><?= e(t('(ผ่านไปแล้ว)', '(past)')) ?></span><?php endif; ?></h3>
        <div class="mt-2 grid gap-3">
          <?php foreach ($list as $s): ?>
            <div class="<?= CARD_CLS ?> !p-4 flex flex-wrap gap-x-6 gap-y-1 items-start">
              <div class="min-w-[120px]"><div class="text-2xl font-extrabold text-maroon"><?= e(hm($s['start_time'])) ?></div><div class="text-sm text-muted"><?= $s['end_time'] ? e(t('ถึง ', 'to ')) . e(hm($s['end_time'])) . e(t(' น.', '')) : e(t('น.', '')) ?></div></div>
              <div class="flex-1 min-w-[220px]">
                <div class="font-bold"><?= e($s['title']) ?> <span class="ml-1 rounded-full bg-[#E1EDF8] text-[#1F5E8C] text-xs font-bold px-2.5 py-0.5"><?= e(exam_kind_label($s['kind'])) ?></span></div>
                <div class="text-sm"><?= icon('map-pin') ?> <?= e($s['venue'] . ($s['room'] !== '' ? ' · ' . $s['room'] : '')) ?></div>
                <div class="text-sm text-muted"><?= e(t('สาขา: ', 'Programme: ')) ?><?= e(isset($s['program_name']) ? prog_name(['name' => $s['program_name'], 'name_en' => $s['program_name_en']]) : t('ทุกสาขา', 'All programmes')) ?></div>
                <?php if ($s['note']): ?><div class="text-sm mt-1 text-[#9A6200]"><?= e(t('หมายเหตุ: ', 'Note: ')) ?><?= e($s['note']) ?></div><?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

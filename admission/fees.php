<?php
require __DIR__ . '/app/bootstrap.php';
$pageTitle = t('ค่าใช้จ่ายตลอดหลักสูตร', 'Tuition and fees');
require __DIR__ . '/partials/header.php';
$data = fee_data();
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
  <div>
    <h2 class="text-2xl font-bold text-maroon"><?= e(t('ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐', 'Tuition fees, academic year 2027 (B.E. 2570)')) ?></h2>
    <p class="text-muted"><?= e(t('แนะนำค่าใช้จ่ายตลอดหลักสูตรของแต่ละสาขาวิชา ตามประกาศของมหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่', 'Estimated total cost of each programme, as announced by Mahachulalongkornrajavidyalaya University, Phrae Campus.')) ?></p>
  </div>

  <div class="rounded-xl border-l-8 border-saffron bg-[#FFF5DB] p-4 text-sm leading-relaxed" data-anim>
    <b><?= e(t('โปรดทราบ', 'Please note')) ?></b>
    <ul class="list-disc ml-5 mt-1 space-y-0.5">
      <?php if (is_en()): ?>
      <li>This table shows the <b>tuition fees</b> as announced. It does not include the <b>application fee</b> or the <b>enrolment fee</b>
        <?php if (fee_enabled('application') || fee_enabled('enrollment')): ?>(currently
          <?= fee_enabled('application') ? 'application fee ' . e(number_format(fee_amount('application'), 2)) . ' THB' : '' ?><?= fee_enabled('application') && fee_enabled('enrollment') ? ' · ' : '' ?><?= fee_enabled('enrollment') ? 'enrolment fee ' . e(number_format(fee_amount('enrollment'), 2)) . ' THB' : '' ?>)
        <?php endif; ?></li>
      <li>A dash “-” means the item does not apply or is not charged in the announced schedule · A whole-programme figure with “/” shows monk / lay rates.</li>
      <li>Rates may change according to university announcements. Please check with the staff before making any payment.
        <?php if (cfg('contact.phone')): ?>· Tel. <?= e(cfg('contact.phone')) ?><?php endif; ?></li>
      <?php else: ?>
      <li>ตารางนี้เป็น <b>ค่าธรรมเนียมการศึกษา</b> ตามประกาศ ไม่รวม<b>ค่าสมัครสอบ</b>และ<b>ค่าธรรมเนียมแรกเข้า</b>
        <?php if (fee_enabled('application') || fee_enabled('enrollment')): ?>(ปัจจุบัน
          <?= fee_enabled('application') ? 'ค่าสมัครสอบ ' . e(number_format(fee_amount('application'), 2)) . ' บาท' : '' ?><?= fee_enabled('application') && fee_enabled('enrollment') ? ' · ' : '' ?><?= fee_enabled('enrollment') ? 'ค่าแรกเข้า ' . e(number_format(fee_amount('enrollment'), 2)) . ' บาท' : '' ?>)
        <?php endif; ?></li>
      <li>เครื่องหมาย “-” หมายถึงไม่มีรายการหรือไม่เก็บตามตารางประกาศ · ตัวเลขตลอดหลักสูตรที่มี “/” คือ บรรพชิต / คฤหัสถ์</li>
      <li>อัตราอาจเปลี่ยนแปลงตามประกาศของมหาวิทยาลัย โปรดสอบถามเจ้าหน้าที่ก่อนชำระเงินจริง
        <?php if (cfg('contact.phone')): ?>· โทร <?= e(cfg('contact.phone')) ?><?php endif; ?></li>
      <?php endif; ?>
    </ul>
  </div>

<?php foreach ($data as $key => $g): ?>
  <section id="<?= e($key) ?>" class="<?= CARD_CLS ?>" data-anim>
    <h3 class="text-xl font-bold text-maroon mb-3"><?= e(fee_title($g)) ?></h3>
    <?= fee_table_html($g) ?>
  </section>
<?php endforeach; ?>

  <div class="text-center">
    <a class="<?= BTN_CLS ?>" href="<?= e(href($u ?? null ? 'apply.php' : 'register.php')) ?>"><?= icon('file-text') ?> <?= e(t('เริ่มสมัครเรียน', 'Start your application')) ?></a>
  </div>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

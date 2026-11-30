<?php
// คำแถลงการเข้าถึงเว็บไซต์ + วิธีใช้เครื่องมือช่วยการมองเห็น (แนวทางเว็บไซต์ภาครัฐของ DGA / WCAG 2.1 AA)
require __DIR__ . '/app/bootstrap.php';
$pageTitle = t('ช่วยเหลือการเข้าถึงเว็บไซต์', 'Website accessibility');
$cp = contact_person(); $mail = $cp['email'] ?? '' ?: (string)cfg('contact.email'); $tel = $cp['phone'] ?? '' ?: (string)cfg('contact.phone');
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-4xl mx-auto px-4 py-8 space-y-5">
  <header><h2 class="text-2xl font-bold text-maroon"><?= e(t('ช่วยเหลือการเข้าถึงเว็บไซต์', 'Website accessibility')) ?></h2>
    <p class="text-muted"><?= e(t('สำหรับผู้สมัครที่มีปัญหาทางสายตาหรือต้องการปรับการแสดงผล', 'For applicants with low vision or who need to adjust how pages are displayed')) ?></p></header>

  <section class="<?= CARD_CLS ?>" aria-labelledby="ac-tools"><h3 id="ac-tools" class="font-bold text-maroon mb-2"><?= e(t('เครื่องมือช่วยการมองเห็น', 'Visual assistance tools')) ?></h3>
    <p class="mb-2"><?= e(t('กดปุ่ม “ช่วยการมองเห็น” ที่แถบบนสุดของทุกหน้า เพื่อเปิดแผงตั้งค่า:', 'Press the “Visual assistance” button in the top bar of every page to open the settings panel:')) ?></p>
    <ul class="list-disc pl-6 space-y-1">
      <li><?= e(t('ขนาดตัวอักษร 100% – 188% (5 ระดับ)', 'Text size from 100% to 188% (5 steps)')) ?></li>
      <li><?= e(t('ความคมชัดสูง 2 แบบ: พื้นดำตัวอักษรเหลือง/ขาว และพื้นขาวตัวอักษรดำ', 'Two high-contrast modes: dark background with yellow/white text, and white background with black text')) ?></li>
      <li><?= e(t('เพิ่มระยะบรรทัดและตัวอักษร · ขีดเส้นใต้ลิงก์ทั้งหมด · ปิดแอนิเมชันและมาสคอต', 'Increased line and letter spacing · underline all links · stop animations and mascot')) ?></li>
      <li><?= e(t('การตั้งค่าจำไว้ในเบราว์เซอร์ของท่านเท่านั้น (ไม่ส่งไปยังเซิร์ฟเวอร์) และล้างได้ด้วยปุ่ม “ล้างการตั้งค่าทั้งหมด”', 'Settings are stored only in your own browser (never sent to the server) and can be cleared with “Reset all”')) ?></li>
    </ul>
  </section>

  <section class="<?= CARD_CLS ?>" aria-labelledby="ac-keys"><h3 id="ac-keys" class="font-bold text-maroon mb-2"><?= e(t('การใช้งานด้วยแป้นพิมพ์และโปรแกรมอ่านหน้าจอ', 'Keyboard and screen reader use')) ?></h3>
    <ul class="list-disc pl-6 space-y-1">
      <li><?= e(t('กด Tab ครั้งแรกในทุกหน้าจะพบลิงก์ “ข้ามไปยังเนื้อหาหลัก”', 'The first Tab press on every page reveals a “Skip to main content” link')) ?></li>
      <li><?= e(t('กด Esc เพื่อปิดแผงช่วยการมองเห็นและกล่องข้อความ', 'Press Esc to close the visual assistance panel and dialogs')) ?></li>
      <li><?= e(t('ช่องกรอกทุกช่องมีป้ายชื่อ ปุ่มและลิงก์มีชื่อที่โปรแกรมอ่านหน้าจออ่านได้ ข้อความแจ้งผลปรากฏในกล่องข้อความที่อ่านออกเสียงได้', 'Every form field has a label, buttons and links have accessible names, and status messages appear in dialogs that screen readers announce')) ?></li>
      <li><?= e(t('ซูมหน้าจอด้วยเบราว์เซอร์ได้ถึง 200% โดยไม่ต้องเลื่อนซ้าย-ขวา (Ctrl และ + หรือ Cmd และ +)', 'You can zoom the browser to 200% without horizontal scrolling (Ctrl and + or Cmd and +)')) ?></li>
    </ul>
  </section>

  <section class="<?= CARD_CLS ?>" aria-labelledby="ac-status"><h3 id="ac-status" class="font-bold text-maroon mb-2"><?= e(t('สถานะการตรวจสอบ (ตามจริง)', 'Conformance status (as it stands)')) ?></h3>
    <p class="mb-2"><?= e(t('ระบบออกแบบให้เป็นไปตามแนวทางเว็บไซต์ภาครัฐ (DGA) ซึ่งอ้างอิง WCAG ระดับ AA ผู้พัฒนาตรวจด้วยเครื่องมืออัตโนมัติ (axe-core) กับหน้าหลัก ฟอร์มสมัคร และหน้าติดตั้ง แต่ยังไม่ได้ผ่านการรับรองจากหน่วยงานภายนอก และยังไม่ได้ทดสอบกับโปรแกรมอ่านหน้าจอทุกชนิดบนอุปกรณ์จริง', 'The system is designed to follow the Thai government website standard (DGA), which refers to WCAG level AA. The developer checks key pages with the automated axe-core tool, but the system has not been certified by an external body and has not yet been tested with every screen reader on real devices.')) ?></p>
    <p class="font-semibold"><?= e(t('ข้อจำกัดที่ทราบ', 'Known limitations')) ?></p>
    <ul class="list-disc pl-6 space-y-1">
      <li><?= e(t('ใบสมัคร บัตรสอบ และใบเสร็จที่บันทึกเป็น PDF/PNG เป็นภาพ โปรแกรมอ่านหน้าจออ่านไม่ได้ — ให้ใช้หน้าเว็บของเอกสารนั้นแทน หรือขอเอกสารจากงานทะเบียน', 'Applications, exam cards and receipts saved as PDF/PNG are images and cannot be read by screen readers. Use the web page version, or ask the registrar for help.')) ?></li>
      <li><?= e(t('QR Code และบาร์โค้ดใช้สำหรับเจ้าหน้าที่ตรวจเอกสาร ไม่จำเป็นต่อการสมัคร', 'QR codes and barcodes are for staff to verify documents and are not required to apply')) ?></li>
      <li><?= e(t('เอกสารที่ผู้สมัครอัปโหลด (รูปถ่าย สำเนา) เป็นไฟล์ภาพ', 'Documents uploaded by applicants (photos, scans) are images')) ?></li>
    </ul>
  </section>

  <section class="<?= CARD_CLS ?>" aria-labelledby="ac-help"><h3 id="ac-help" class="font-bold text-maroon mb-2"><?= e(t('ต้องการความช่วยเหลือในการสมัคร', 'Need help applying')) ?></h3>
    <p class="mb-2"><?= e(t('หากใช้งานเว็บไซต์ไม่ได้ หรือต้องการสมัครด้วยวิธีอื่น กรุณาติดต่องานทะเบียน:', 'If you cannot use this website, or need another way to apply, please contact the registrar:')) ?></p>
    <ul class="space-y-1">
      <?php if ($tel !== ''): ?><li><?= icon('phone') ?> <a class="underline text-maroon font-semibold" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $tel)) ?>"><?= e($tel) ?></a></li><?php endif; ?>
      <?php if ($mail !== ''): ?><li><?= icon('mail') ?> <a class="underline text-maroon font-semibold break-all" href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></li><?php endif; ?>
    </ul>
  </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

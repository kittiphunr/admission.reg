<?php
// ตรวจระบบอีเมล (เจ้าหน้าที่): สรุปการตั้งค่า · ทดสอบเชื่อมต่อ/เข้ารหัส/ล็อกอิน SMTP · ทดสอบพอร์ตขาออก · ตรวจ DNS (SPF/DKIM/DMARC) · ส่งอีเมลทดสอบ
// ไม่แสดงรหัสผ่าน (ปิดเป็น ***) · ประวัติความพยายามส่งเก็บเฉพาะโดเมนปลายทาง
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

$res = null; $ports = null; $dns = null; $trace = [];
if (is_post()) {
    csrf_check();
    $act = post('act');
    mail_trace(null, true);
    $driver = (string)cfg('mail.driver', '');
    if ($act === 'probe') {
        if ($driver !== 'smtp') $res = ['ok' => false, 'msg' => 'วิธีส่งอีเมลปัจจุบันไม่ใช่ smtp จึงไม่มีการเชื่อมต่อให้ทดสอบ'];
        else {
            try { smtp_send((array)cfg('mail'), 'probe@invalid.example', '', true); $res = ['ok' => true, 'msg' => 'เชื่อมต่อ เข้ารหัส และล็อกอิน SMTP สำเร็จ (ยังไม่ได้ส่งอีเมล)']; }
            catch (Throwable $e) { $res = ['ok' => false, 'msg' => mb_substr($e->getMessage(), 0, 250)]; }
        }
        audit('mail_check', 'probe ' . ($res['ok'] ? 'ok' : 'fail'));
    } elseif ($act === 'ports') {
        $h = (string)cfg('mail.host', ''); $targets = [];
        if ($h !== '') foreach ([587, 465, 25] as $pt) $targets[] = ["$h:$pt", $h, $pt];
        $targets[] = ['gmail-smtp-in.l.google.com:25 (ปลายทาง Gmail)', 'gmail-smtp-in.l.google.com', 25];
        $targets[] = ['hotmail-com.olc.protection.outlook.com:25 (ปลายทาง Hotmail)', 'hotmail-com.olc.protection.outlook.com', 25];
        $ports = array_map(fn($t) => [$t[0]] + mail_port_probe($t[1], $t[2]), $targets);
        audit('mail_check', 'ports');
    } elseif ($act === 'dns') {
        @unlink(storage_dir('dns-check.json')); $dns = mail_dns_check(); audit('mail_check', 'dns');
    } elseif ($act === 'send') {
        $to = post('to');
        if (!mail_valid_address($to)) $res = ['ok' => false, 'msg' => 'กรอกอีเมลปลายทางให้ถูกต้อง'];
        else {
            $ok = send_mail($to, 'ผู้ดูแลระบบ', 'ทดสอบการส่งอีเมลจากระบบรับสมัครนิสิต', '<p>หากท่านได้รับอีเมลนี้ แสดงว่าระบบส่งอีเมลทำงานปกติ</p>', 'หากท่านได้รับอีเมลนี้ แสดงว่าระบบส่งอีเมลทำงานปกติ');
            $res = ['ok' => $ok, 'msg' => $ok ? ($driver === 'log' ? 'บันทึกลง storage/mail.log (โหมด log ไม่ได้ส่งออกจริง)' : 'ส่งแล้ว — ตรวจกล่องจดหมายและโฟลเดอร์สแปมของปลายทาง') : (string)($GLOBALS['MAIL_LAST_ERROR'] ?? 'ส่งไม่สำเร็จ')];
            audit('mail_check', 'send ' . ($ok ? 'ok' : 'fail'));
        }
    }
    $trace = mail_trace();
}
$env = mail_env_report(); $log = array_slice(mail_attempt_log(), 0, 15);
$fails = rows('SELECT to_email, subject, error, created_at FROM email_log WHERE ok=0 ORDER BY id DESC LIMIT 10');
$mask = fn(string $a) => (strpos($a, '@') > 0 ? mb_substr($a, 0, 1) . '***' : '***') . '@' . substr((string)strrchr($a, '@'), 1);
$pageTitle = 'ตรวจระบบอีเมล';
require dirname(__DIR__) . '/partials/header.php';
$badge = fn(bool $ok, string $yes, string $no) => $ok ? '<span class="text-[#17633A] font-semibold">' . e($yes) . '</span>' : '<span class="text-red-700 font-semibold">' . e($no) . '</span>';
?>
<div class="max-w-5xl mx-auto px-4 py-8 space-y-5">
  <div><h2 class="text-2xl font-bold text-maroon">ตรวจระบบอีเมล</h2>
    <p class="text-muted text-sm">ใช้ตรวจเมื่ออีเมลยืนยันตัวตน/แจ้งผลส่งไม่ถึงผู้สมัคร · รหัสผ่านไม่ถูกแสดงหรือบันทึก · <a class="underline" href="<?= e(href('admin/stats.php')) ?>">สถิติการส่งอีเมล 7 วัน</a></p></div>

  <?php if ($res): ?>
    <div class="<?= CARD_CLS ?> border-l-8 <?= $res['ok'] ? 'border-[#17633A]' : 'border-red-600' ?>" role="status">
      <b class="<?= $res['ok'] ? 'text-[#17633A]' : 'text-red-700' ?>"><?= $res['ok'] ? 'สำเร็จ' : 'ไม่สำเร็จ' ?></b> · <?= e($res['msg']) ?>
      <?php if (!$res['ok'] && ($tip = mail_advice((string)$res['msg']))): ?><div class="mt-1 text-sm text-[#3a3036]">คำแนะนำ: <?= e($tip) ?></div><?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="grid lg:grid-cols-2 gap-4">
    <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-3">การตั้งค่าที่ระบบใช้อยู่</h3>
      <dl class="grid grid-cols-3 gap-y-2 text-sm">
        <dt class="text-muted">วิธีส่ง</dt><dd class="col-span-2"><b><?= e($env['driver']) ?></b> <?= $env['driver'] === 'log' ? '<span class="text-red-700">ไม่ส่งออกจริง</span>' : '' ?></dd>
        <dt class="text-muted">ผู้ส่งที่ตั้งไว้</dt><dd class="col-span-2 break-all"><?= e($env['from_email']) ?> <?= $env['from_usable'] ? '' : '<span class="text-red-700">ใช้ไม่ได้ (ไม่ใช่โดเมนจริง)</span>' ?></dd>
        <dt class="text-muted">ผู้ส่งที่ใช้จริง</dt><dd class="col-span-2 break-all"><?= e($env['effective_from']) ?></dd>
        <dt class="text-muted">URL ระบบ</dt><dd class="col-span-2 break-all"><?= e($env['base_url'] ?: '-') ?> <span class="text-muted">(โดเมน: <?= e($env['site_domain'] ?: '-') ?>)</span></dd>
        <?php if ($env['driver'] === 'smtp'): ?>
          <dt class="text-muted">SMTP</dt><dd class="col-span-2"><?= e($env['smtp']['host'] ?: '-') ?>:<?= (int)$env['smtp']['port'] ?> · <?= e($env['smtp']['enc'] ?: 'none') ?> · ผู้ใช้ <?= e($env['smtp']['user'] ?: '-') ?> · รหัสผ่าน <?= $env['smtp']['has_pass'] ? 'ตั้งแล้ว' : 'ไม่ได้ตั้ง' ?> · ตรวจใบรับรอง <?= $env['smtp']['verify_peer'] ? 'เปิด' : '<span class="text-red-700">ปิด (ทดสอบเท่านั้น)</span>' ?></dd>
        <?php else: ?>
          <dt class="text-muted">ฟังก์ชัน mail()</dt><dd class="col-span-2"><?= $badge($env['mail_fn'], 'ใช้ได้', 'ถูกปิดโดยโฮสต์') ?> · -f ผู้ส่ง: <?= $env['envelope_sender'] ? 'เปิด' : 'ปิด (ค่าเริ่มต้น)' ?></dd>
        <?php endif; ?>
      </dl></div>
    <div class="<?= CARD_CLS ?> space-y-3"><h3 class="font-bold text-maroon">ทดสอบ</h3>
      <form method="post" class="flex flex-wrap gap-2" data-lock><?= csrf_field() ?>
        <button name="act" value="probe" class="<?= BTN2_CLS ?> inline-flex items-center min-h-[44px] !py-2 disabled:opacity-50 disabled:cursor-not-allowed" <?= $env['driver'] === 'smtp' ? '' : 'disabled' ?>>ทดสอบเชื่อมต่อ SMTP</button>
        <button name="act" value="ports" class="rounded-lg border-2 border-line px-4 font-bold min-h-[44px] hover:bg-[#F6E9EF]">ทดสอบพอร์ตขาออก</button>
        <button name="act" value="dns" class="rounded-lg border-2 border-line px-4 font-bold min-h-[44px] hover:bg-[#F6E9EF]">ตรวจ DNS (SPF/DKIM/DMARC)</button>
      </form>
      <form method="post" class="flex flex-wrap items-end gap-2" data-lock><?= csrf_field() ?><input type="hidden" name="act" value="send">
        <div class="grow min-w-[14rem]"><label class="block text-sm font-semibold mb-1" for="mc-to">ส่งอีเมลทดสอบไปที่</label><input id="mc-to" type="email" name="to" autocomplete="email" class="<?= INPUT_CLS ?>" placeholder="you@gmail.com" required></div>
        <button class="<?= BTN_CLS ?> inline-flex items-center min-h-[44px] !py-2">ส่งทดสอบ</button>
      </form>
    </div>
  </div>

  <?php if ($ports): ?>
    <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-2">ผลทดสอบพอร์ตขาออก</h3>
      <div class="overflow-x-auto relative" tabindex="0" role="region" aria-label="ผลทดสอบพอร์ต (เลื่อนซ้าย-ขวาได้)"><table class="w-full text-sm min-w-[28rem]"><thead class="bg-[#F6E9EF] text-maroon-dk"><tr><th class="p-2 text-left">ปลายทาง</th><th class="p-2 text-left">ผล</th><th class="p-2 text-left">เวลา</th></tr></thead><tbody>
        <?php foreach ($ports as $p): ?><tr class="border-t border-line"><td class="p-2"><?= e($p[0]) ?></td><td class="p-2"><?= $p['ok'] ? '<span class="text-[#17633A] font-semibold">เชื่อมต่อได้</span>' : '<span class="text-red-700 font-semibold">' . e($p['err']) . '</span>' ?></td><td class="p-2 tabular-nums"><?= (int)$p['ms'] ?> ms</td></tr><?php endforeach; ?>
      </tbody></table></div>
      <p class="mt-2 text-xs text-muted">ถ้าเชื่อมต่อพอร์ต 25 ของ Gmail/Hotmail ไม่ได้ แต่พอร์ต 587/465 ของ SMTP ที่ตั้งไว้ได้ — ใช้โหมด smtp ตามปกติ (ไม่ต้องใช้พอร์ต 25) · ถ้าพอร์ตของ SMTP เชื่อมต่อไม่ได้ ให้ผู้ดูแลเครือข่ายเปิดพอร์ตขาออก</p></div>
  <?php endif; ?>

  <?php if ($dns): ?>
    <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-2">ผลตรวจ DNS ของโดเมนผู้ส่ง (<?= e(mail_from_domain()) ?>)</h3>
      <ul class="text-sm space-y-1"><?php foreach (['spf' => 'SPF', 'dkim' => 'DKIM', 'dmarc' => 'DMARC'] as $k => $lb): ?>
        <li><b><?= $lb ?></b>: <?= $badge($dns[$k]['ok'], 'พบ', 'ไม่พบ') ?> <?= $dns[$k]['detail'] ? '<span class="text-muted break-all">· ' . e($dns[$k]['detail']) . '</span>' : '' ?></li><?php endforeach; ?></ul>
      <p class="mt-2 text-xs text-muted">ไม่พบ ≠ ใช้ไม่ได้เสมอไป (DKIM อาจใช้ selector อื่นที่ตรวจไม่พบ) แต่ถ้าอีเมลเข้าสแปมหรือถูกปฏิเสธ ให้ผู้ดูแลโดเมนเพิ่มรายการเหล่านี้</p></div>
  <?php endif; ?>

  <?php if ($trace): ?>
    <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-2">บทสนทนากับเซิร์ฟเวอร์อีเมล <span class="text-sm font-normal text-muted">(C = ระบบส่ง · S = เซิร์ฟเวอร์ · รหัสผ่านปิดเป็น ***)</span></h3>
      <pre class="text-xs bg-[#FDF6F9] border border-line rounded-lg p-3 overflow-x-auto whitespace-pre-wrap break-all"><?= e(implode("\n", $trace)) ?></pre></div>
  <?php endif; ?>

  <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-2">ประวัติความพยายามส่งล่าสุด</h3>
    <?php if (!$log): ?><p class="text-sm text-muted">ยังไม่มีประวัติ</p><?php else: ?>
      <div class="overflow-x-auto relative" tabindex="0" role="region" aria-label="ประวัติการส่งอีเมล (เลื่อนซ้าย-ขวาได้)"><table class="w-full text-sm min-w-[40rem]"><thead class="bg-[#F6E9EF] text-maroon-dk"><tr><th class="p-2 text-left">เวลา</th><th class="p-2 text-left">วิธี</th><th class="p-2 text-left">ผู้ส่ง</th><th class="p-2 text-left">ปลายทาง</th><th class="p-2 text-left">ผล</th></tr></thead><tbody>
        <?php foreach ($log as $l): ?><tr class="border-t border-line align-top"><td class="p-2 whitespace-nowrap"><?= e(date('Y-m-d H:i:s', (int)$l['t'])) ?></td><td class="p-2"><?= e($l['driver']) ?></td><td class="p-2 break-all"><?= e($l['from']) ?></td><td class="p-2">*<?= e($l['to']) ?></td><td class="p-2"><?= $l['ok'] ? '<span class="text-[#17633A] font-semibold">สำเร็จ</span>' : '<span class="text-red-700 font-semibold">ล้มเหลว</span> <span class="text-muted">' . e($l['r']) . '</span>' ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif; ?></div>

  <div class="<?= CARD_CLS ?>"><h3 class="font-bold text-maroon mb-2">อีเมลที่ส่งไม่สำเร็จล่าสุด (จากบันทึกการส่งของระบบ)</h3>
    <?php if (!$fails): ?><p class="text-sm text-muted">ไม่มีรายการส่งไม่สำเร็จ</p><?php else: ?>
      <ul class="text-sm space-y-2"><?php foreach ($fails as $f): ?><li class="border-b border-line pb-2"><span class="tabular-nums text-muted"><?= e($f['created_at']) ?></span> · <?= e($mask((string)$f['to_email'])) ?> · <?= e($f['subject']) ?><br><span class="text-red-700"><?= e($f['error']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?></div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

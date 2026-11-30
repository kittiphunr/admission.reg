<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

if (is_post()) {
    csrf_check();
    $act = post('act');
    if ($act === 'run' || $act === 'run_db') {
        $r = bk_run(['files' => $act === 'run' && (bool)bk_cfg('include_files', true), 'source' => 'admin']);
        audit('backup_run', $r['ok'] ? ($r['id'] ?? '') : 'FAIL ' . $r['msg']);
        flash($r['ok'] ? (!empty($r['warnings']) ? 'warning' : 'success') : 'error', $r['msg'] . ($r['steps'] ? ' — ' . implode(' · ', $r['steps']) : ''), $r['ok'] ? 'สำรองข้อมูลแล้ว' : 'สำรองข้อมูลไม่สำเร็จ');
    } elseif ($act === 'verify') {
        $ids = post('id') === 'all' ? array_column(bk_list(), 'id') : [post('id')];
        $bad = []; $partial = false; $n = 0;
        foreach ($ids as $id) {
            if (!bk_valid_id($id)) continue;
            [$ok, $msgs] = bk_verify($id); $n++;
            if (!$ok) $bad[] = $id . ': ' . implode('; ', array_filter($msgs, fn($m) => !str_contains($m, 'sha256 ตรง') && !str_contains($m, 'อ่านครบ') && !str_contains($m, 'HMAC ผ่าน')));
            if (array_filter($msgs, fn($m) => str_contains($m, 'ไม่ได้ตั้งรหัสผ่าน'))) $partial = true;
        }
        audit('backup_verify', post('id') . ($bad ? ' FAIL' : ' ok'));
        if ($bad) flash('error', implode("\n", $bad), 'พบชุดสำรองที่เสียหาย');
        elseif ($n === 0) flash('info', 'ไม่มีชุดสำรองให้ตรวจ');
        else flash($partial ? 'warning' : 'success', "ตรวจสอบ $n ชุด: ไฟล์สมบูรณ์ ตรงกับ manifest" . ($partial ? ' (ชุดที่เข้ารหัสตรวจได้เฉพาะ sha256 เพราะไม่ได้ตั้งรหัสผ่านใน config)' : ' และอ่านข้อมูลได้ครบ'), 'ตรวจสอบผ่าน');
    } elseif ($act === 'delete') {
        $id = post('id');
        if (bk_valid_id($id) && is_dir(bk_dir() . '/' . $id)) { bk_rmtree(bk_dir() . '/' . $id); audit('backup_delete', $id); bk_log("ผู้ดูแลลบชุด $id"); flash('success', 'ลบชุดสำรองแล้ว'); }
    } elseif ($act === 'prune') {
        $p = bk_prune(); audit('backup_prune', 'deleted ' . count($p['delete']));
        flash('success', 'เก็บไว้ ' . count($p['keep']) . ' ชุด · ลบตามนโยบาย ' . count($p['delete']) . ' ชุด');
    }
    redirect('admin/backups.php');
}

$list = bk_list();
$st = bk_status();
$age = bk_age_hours();
$stale = bk_is_stale();
$dir = bk_dir();
$free = @disk_free_space($dir);
$under = str_starts_with(realpath($dir) ?: $dir, realpath(APP_ROOT) ?: APP_ROOT);
$token = (string)cfg('backup.cron_token', '');
$cliCmd = '/usr/bin/php ' . APP_ROOT . '/bin/backup.php --quiet';
$urlCmd = 'curl -fsS "' . url('backup_cron.php?token=' . $token) . '"';
$pass = bk_passphrase() !== '';
$ftpOn = !empty(bk_cfg('ftp.enabled')); $copyDir = (string)bk_cfg('copy_dir', '');
$checks = [
    ['โฟลเดอร์สำรองเขียนได้', is_writable($dir), $dir],
    ['ส่วนขยาย zlib (บีบอัด)', function_exists('gzopen'), 'ถ้าไม่มี ไฟล์จะไม่ถูกบีบอัด'],
    ['เข้ารหัสชุดสำรอง', $pass, $pass ? 'AES-256-CBC + HMAC' : 'ยังไม่ได้ตั้ง backup.passphrase — ชุดสำรองมีข้อมูลส่วนบุคคล แนะนำให้เข้ารหัสโดยเฉพาะเมื่อคัดลอกออกนอกเซิร์ฟเวอร์'],
    ['เก็บนอก public_html', !$under, $under ? 'ตอนนี้อยู่ใต้โฟลเดอร์ระบบ (มี .htaccess กันไว้ แต่ควรย้ายไปนอก public_html แล้วตั้ง backup.dir เป็นพาธเต็ม)' : 'ปลอดภัย'],
    ['สำเนาไปอีกที่ (โฟลเดอร์/FTP)', $copyDir !== '' || $ftpOn, ($copyDir !== '' ? "โฟลเดอร์ $copyDir " : '') . ($ftpOn ? 'FTP ' . bk_cfg('ftp.host') : '') ?: 'ยังไม่ได้ตั้ง — ถ้าเซิร์ฟเวอร์เสียหายทั้งเครื่อง ชุดสำรองในเครื่องเดียวกันจะหายไปด้วย'],
    ['ตั้งอีเมลแจ้งเตือนเมื่อล้มเหลว', (string)bk_cfg('notify_email', '') !== '', (string)bk_cfg('notify_email', '') ?: 'ตั้ง backup.notify_email'],
];
$pageTitle = 'สำรองข้อมูล';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
  <div class="flex flex-wrap items-center gap-3">
    <h2 class="text-2xl font-bold text-maroon">สำรองข้อมูล (ฐานข้อมูล + ไฟล์แนบ)</h2>
    <div class="ml-auto flex flex-wrap gap-2">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="run">
        <button class="<?= BTN_CLS ?> !py-2.5" data-confirm="สำรองข้อมูลตอนนี้?" data-confirm-text="จะสำรองฐานข้อมูลและไฟล์แนบทั้งหมด อาจใช้เวลาสักครู่ โปรดอย่าปิดหน้านี้" data-confirm-yes="สำรองเลย"><?= icon('save') ?> สำรองข้อมูลตอนนี้</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="verify"><input type="hidden" name="id" value="all">
        <button class="<?= BTN2_CLS ?> !py-2.5" <?= $list ? '' : 'disabled style="opacity:.5"' ?>><?= icon('search') ?> ตรวจสอบทุกชุด</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="prune">
        <button class="rounded-lg border-2 border-line px-4 py-2.5 font-bold" data-confirm="ลบชุดเก่าตามนโยบาย?" data-confirm-text="เก็บล่าสุด <?= (int)bk_cfg('keep_last', 7) ?> ชุด + รายสัปดาห์ <?= (int)bk_cfg('keep_weekly', 4) ?> + รายเดือน <?= (int)bk_cfg('keep_monthly', 6) ?>" data-confirm-icon="warning" data-confirm-yes="ลบชุดเก่า"><?= icon('trash-2') ?> ล้างชุดเก่า</button></form>
    </div>
  </div>

  <?php if (!bk_enabled()): ?><div class="rounded-xl border-l-8 border-saffron bg-[#FFF5DB] p-4">การสำรองข้อมูลถูกปิดไว้ (<code>backup.enabled = false</code>)</div><?php endif; ?>

  <div class="grid md:grid-cols-3 gap-4">
    <section class="<?= CARD_CLS ?> <?= $stale ? 'border-[#B3261E] border-2' : '' ?>">
      <div class="text-sm text-muted">สำรองสำเร็จล่าสุด</div>
      <?php if (!empty($st['last_success'])): ?>
        <div class="text-2xl font-extrabold <?= $stale ? 'text-[#B3261E]' : 'text-[#17633A]' ?>"><?= e(thai_date($st['last_success']['at'], true)) ?></div>
        <div class="text-sm"><?= $age < 1 ? 'เมื่อ ' . max(1, (int)($age * 60)) . ' นาทีที่แล้ว' : 'เมื่อ ' . round($age, 1) . ' ชั่วโมงที่แล้ว' ?> · <?= e(bk_fmt_size($st['last_success']['size'])) ?> · <?= e((string)$st['last_success']['duration']) ?> วินาที · ที่มา: <?= e($st['last_success']['source']) ?></div>
      <?php else: ?><div class="text-2xl font-extrabold text-[#B3261E]">ยังไม่เคยสำรอง</div><?php endif; ?>
      <?php if ($stale): ?><div class="text-sm text-[#B3261E] mt-1">เกินเกณฑ์เตือน <?= (int)bk_cfg('warn_hours', 48) ?> ชั่วโมง — ตรวจสอบ cron หรือกดสำรองด้วยตนเอง</div><?php endif; ?>
    </section>
    <section class="<?= CARD_CLS ?>">
      <div class="text-sm text-muted">การสำรองครั้งล่าสุด (รวมที่ล้มเหลว)</div>
      <?php if (!empty($st['last_attempt']['at'])): ?>
        <div class="text-lg font-bold <?= $st['last_attempt']['ok'] ? 'text-[#17633A]' : 'text-[#B3261E]' ?>"><?= $st['last_attempt']['ok'] ? icon('check') . ' สำเร็จ' : icon('x') . ' ล้มเหลว' ?> · <?= e(thai_date($st['last_attempt']['at'], true)) ?></div>
        <?php if (!$st['last_attempt']['ok']): ?><div class="text-sm text-[#B3261E] break-words"><?= e($st['last_attempt']['error']) ?></div><?php endif; ?>
      <?php else: ?><div class="text-muted">—</div><?php endif; ?>
      <?php if (!empty($st['last_warning'])): ?><div class="text-sm text-[#9A6200] mt-1"><?= icon('alert-triangle') ?> คำเตือนล่าสุด: <?= e($st['last_warning']['msg']) ?></div><?php endif; ?>
    </section>
    <section class="<?= CARD_CLS ?>">
      <div class="text-sm text-muted">ชุดที่เก็บไว้ / พื้นที่ว่าง</div>
      <div class="text-2xl font-extrabold text-maroon"><?= count($list) ?> ชุด · <?= e(bk_fmt_size(array_sum(array_column($list, 'total_size')))) ?></div>
      <div class="text-sm text-muted">ดิสก์ว่าง <?= $free !== false ? e(bk_fmt_size($free)) : '—' ?> · นโยบาย: ล่าสุด <?= (int)bk_cfg('keep_last', 7) ?> + รายสัปดาห์ <?= (int)bk_cfg('keep_weekly', 4) ?> + รายเดือน <?= (int)bk_cfg('keep_monthly', 6) ?></div>
    </section>
  </div>

  <section class="<?= CARD_CLS ?>">
    <h3 class="font-bold text-maroon mb-3">ตรวจความพร้อม</h3>
    <ul class="grid md:grid-cols-2 gap-x-6 gap-y-2"><?php foreach ($checks as [$l, $okc, $d]): ?>
      <li class="flex gap-2"><span class="<?= $okc ? 'text-[#17633A]' : 'text-[#9A6200]' ?>"><?= $okc ? icon('check') : icon('alert-triangle') ?></span><span><b><?= e($l) ?></b><br><span class="text-sm text-muted"><?= e($d) ?></span></span></li><?php endforeach; ?></ul>
    <p class="mt-4 rounded-lg border-l-8 border-saffron bg-[#FFF5DB] p-3 text-sm"><b>สำคัญ:</b> ชุดสำรองนี้<u>ไม่รวม</u>ไฟล์ <code>config/config.php</code> (มีรหัสผ่านฐานข้อมูล/อีเมล) — ต้องเก็บสำเนาไฟล์นี้ไว้ที่ปลอดภัยแยกต่างหากด้วย โดยเฉพาะค่า <code>app_key</code> ซึ่งใช้ถอดรหัสเลขบัตรประชาชน <b>ถ้าไม่มีคีย์นี้ ข้อมูลเลขบัตรในชุดสำรองจะอ่านไม่ได้</b> (รวมถึงรหัสผ่านเข้ารหัสไฟล์สำรอง <code>backup.passphrase</code>)</p>
  </section>

  <div class="overflow-x-auto bg-white border border-line rounded-2xl">
    <table class="w-full min-w-[900px] text-left">
      <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-3">ชุดสำรอง</th><th class="p-3">เนื้อหา</th><th class="p-3">ขนาด</th><th class="p-3">ที่มา</th><th class="p-3">ดาวน์โหลด</th><th class="p-3">จัดการ</th></tr></thead>
      <tbody>
      <?php foreach ($list as $b): ?>
        <tr class="border-t border-line align-top">
          <td class="p-3 whitespace-nowrap"><b><?= e(thai_date($b['created_at'], true)) ?></b><div class="text-xs text-muted font-mono"><?= e($b['id']) ?></div></td>
          <td class="p-3 text-sm"><?= count($b['tables']) ?> ตาราง · <?= number_format(array_sum($b['tables'])) ?> แถว<br><?= $b['files']['included'] ? number_format($b['files']['count']) . ' ไฟล์แนบ' : '<span class="text-muted">ไม่รวมไฟล์แนบ</span>' ?>
            <?= !empty($b['encrypted']) ? '<span class="ml-1 rounded-full bg-[#E1EDF8] text-[#1F5E8C] text-xs font-bold px-2 py-0.5">' . icon('lock') . ' เข้ารหัส</span>' : '' ?></td>
          <td class="p-3 text-sm whitespace-nowrap"><?= e(bk_fmt_size($b['total_size'])) ?><div class="text-xs text-muted"><?= e((string)$b['duration_sec']) ?> วินาที</div></td>
          <td class="p-3 text-sm"><?= e($b['source']) ?></td>
          <td class="p-3 text-sm space-y-1"><?php foreach (array_keys($b['artifacts']) as $n): ?>
            <div><a class="underline text-maroon" href="<?= e(href('admin/backup_download.php?b=' . $b['id'] . '&f=' . rawurlencode($n))) ?>"><?= icon('download') ?> <?= e($n) ?></a> <span class="text-xs text-muted"><?= e(bk_fmt_size($b['artifacts'][$n]['size'])) ?></span></div><?php endforeach; ?>
            <div><a class="underline text-muted" href="<?= e(href('admin/backup_download.php?b=' . $b['id'] . '&f=manifest.json')) ?>">manifest.json</a></div></td>
          <td class="p-3 whitespace-nowrap space-y-1">
            <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="verify"><input type="hidden" name="id" value="<?= e($b['id']) ?>"><button class="<?= BTN2_CLS ?> !py-1 !px-3 text-sm">ตรวจสอบ</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= e($b['id']) ?>">
              <button class="text-red-700 underline text-sm" data-confirm="ลบชุดสำรองนี้?" data-confirm-text="<?= e(thai_date($b['created_at'], true)) ?> — ลบแล้วกู้คืนไม่ได้" data-confirm-icon="warning" data-confirm-yes="ลบ">ลบ</button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="6" class="p-8 text-center text-muted">ยังไม่มีชุดสำรอง กด “สำรองข้อมูลตอนนี้” เพื่อเริ่มต้น</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <section class="<?= CARD_CLS ?> space-y-3">
    <h3 class="font-bold text-maroon">ตั้งเวลาสำรองอัตโนมัติ (ทำครั้งเดียว)</h3>
    <p class="text-sm text-muted">เลือกวิธีใดวิธีหนึ่ง แนะนำวันละครั้งช่วงที่คนใช้น้อย เช่น ตี 2 — ใน cPanel: <b>Cron Jobs</b> › Add New Cron Job</p>
    <div><b>วิธีที่ 1 — คำสั่ง PHP (แนะนำ)</b><pre class="mt-1 rounded-lg bg-[#2A2024] text-[#F5DDB0] p-3 text-sm overflow-x-auto select-all">0 2 * * *  <?= e($cliCmd) ?></pre>
      <p class="text-xs text-muted">ปรับ <code>/usr/bin/php</code> ให้ตรงกับโฮสต์ (cPanel มักเป็น <code>/usr/local/bin/php</code> หรือ <code>/opt/cpanel/ea-php82/root/usr/bin/php</code>)</p></div>
    <div><b>วิธีที่ 2 — เรียก URL</b> (โฮสต์ที่ตั้ง cron ได้แต่ wget/curl)
      <pre class="mt-1 rounded-lg bg-[#2A2024] text-[#F5DDB0] p-3 text-sm overflow-x-auto select-all" id="urlCmd">0 2 * * *  <?= e(preg_replace('/token=[^"]+/', 'token=••••••••••••', $urlCmd)) ?></pre>
      <button type="button" class="underline text-maroon text-sm" onclick="document.getElementById('urlCmd').textContent='0 2 * * *  '+<?= e(json_encode($urlCmd)) ?>;this.remove()">แสดงโทเคนเต็ม</button>
      <span class="text-xs text-muted ml-2">โทเคนเป็นความลับ อย่าเผยแพร่</span></div>
    <div><b>วิธีที่ 3 — ไม่มี cron</b>: ตั้ง <code>backup.auto_on_admin_visit = true</code> ระบบจะสำรองให้เมื่อผู้ดูแลเปิดหลังบ้านและชุดล่าสุดเก่ากว่า 24 ชั่วโมง</div>
  </section>

  <section class="<?= CARD_CLS ?> space-y-2">
    <h3 class="font-bold text-maroon">การกู้คืน (กรณีฉุกเฉิน)</h3>
    <p class="text-sm">ทำผ่าน SSH/Terminal เท่านั้น (เพื่อป้องกันการเขียนทับข้อมูลโดยไม่ตั้งใจ) — ควร<b>ทดลองกู้ลงฐานข้อมูลอื่นก่อน</b>เพื่อตรวจว่าชุดสำรองใช้ได้จริง</p>
    <pre class="rounded-lg bg-[#2A2024] text-[#F5DDB0] p-3 text-sm overflow-x-auto select-all">php bin/restore.php <?= e($list[0]['id'] ?? '20271201_020000') ?> --into-db=ชื่อฐานข้อมูลทดสอบ --files-to=/tmp/restore_test --yes   # ทดลองกู้
php bin/restore.php <?= e($list[0]['id'] ?? '20271201_020000') ?> --yes                                                      # กู้จริง (เขียนทับ)</pre>
    <p class="text-xs text-muted">ชุดที่เข้ารหัสต้องใช้รหัสผ่านเดิม (<code>--passphrase=…</code> หรือ <code>backup.passphrase</code> ใน config) · ไฟล์ <code>files.tar.gz</code> แตกด้วย <code>tar xzf</code> ได้ · รายละเอียดใน README</p>
  </section>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

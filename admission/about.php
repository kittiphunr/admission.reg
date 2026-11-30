<?php
// เกี่ยวกับระบบ: เวอร์ชัน/หมายเลขบิลด์ · ผู้พัฒนาระบบ · เทคโนโลยีและเครดิตไลบรารี (แนวทางจากระบบเงินเดือน — เกณฑ์เวอร์ชันดู VERSIONING.md)
require __DIR__ . '/app/bootstrap.php';
$v = app_version(); $dev = app_developer(); $en = is_en();
$pageTitle = t('เกี่ยวกับระบบ', 'About this system');
// รายการเครดิต: หน้าอังกฤษไม่แสดงข้อความภาษาไทยในรายการ (ตัดวงเล็บ/ส่วนท้ายที่เป็นไทย, สัญญาอนุญาตของโค้ดเราแปลเป็นอังกฤษ)
$credits = array_map(function ($c) use ($en) {
    if (!$en) return $c;
    $c['name'] = trim((string)preg_replace('/\s*\([^)]*\p{Thai}[^)]*\)/u', '', (string)$c['name']));
    $c['name'] = trim((string)preg_replace('/\s*\p{Thai}.*$/u', '', $c['name']));
    $c['license'] = preg_match('/\p{Thai}/u', $c['license']) ? 'Project code' : $c['license'];
    return $c;
}, credits_list());
$db = '';
try { $dv = (string)(row('SELECT VERSION() v')['v'] ?? ''); $db = ($dv !== '' ? (stripos($dv, 'mariadb') !== false ? 'MariaDB ' : 'MySQL ') . implode('.', array_slice(explode('.', preg_replace('/[^0-9.].*$/', '', $dv)), 0, 2)) : ''); } catch (Throwable $e) { }
$stack = array_filter(['PHP ' . implode('.', array_slice(explode('.', PHP_VERSION), 0, 2)), $db, 'JavaScript · HTML5 · CSS3', 'Tailwind CSS', 'SweetAlert2', 'AES-256-GCM']);
$name = $en ? ($dev['name_en'] ?? '') : (($dev['name_th'] ?? '') . (empty($dev['name_en']) ? '' : ' (' . $dev['name_en'] . ')'));
$ini = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string)($dev['name_en'] ?? 'KR'))) ?: ['K'], 0, 2))));
$photoRel = (string)($dev['photo'] ?? ''); $photoFile = __DIR__ . '/' . $photoRel;
$hasPhoto = $photoRel !== '' && is_file($photoFile) && filesize($photoFile) > 0 && filesize($photoFile) < 400000;
require __DIR__ . '/partials/header.php';
$li = fn(string $label, string $href, string $text) => $text === '' ? '' : '<li><span class="text-muted">' . e($label) . ':</span> <a class="underline text-maroon font-semibold break-all" href="' . e($href) . '"' . (str_starts_with($href, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . e($text) . '</a></li>';
?>
<div class="max-w-4xl mx-auto px-4 py-8 space-y-5">
  <header><h2 class="text-2xl font-bold text-maroon"><?= e(t('เกี่ยวกับระบบ', 'About this system')) ?></h2>
    <p class="text-muted"><?= e(t('ระบบรับสมัครนิสิตออนไลน์ ปีการศึกษา ๒๕๗๐ · มจร.วิทยาเขตแพร่', 'Online student admission system, academic year 2027 · MCU Phrae Campus')) ?></p></header>

  <section class="<?= CARD_CLS ?>" aria-labelledby="ab-ver"><h3 id="ab-ver" class="font-bold text-maroon mb-2"><?= e(t('เวอร์ชันและหมายเลขบิลด์', 'Version and build number')) ?></h3>
    <dl class="grid grid-cols-[auto,1fr] gap-x-5 gap-y-1 text-sm">
      <dt class="text-muted"><?= e(t('เวอร์ชัน', 'Version')) ?></dt><dd class="font-bold tabular-nums"><?= e($v['version']) ?></dd>
      <dt class="text-muted"><?= e(t('หมายเลขบิลด์', 'Build number')) ?></dt><dd class="tabular-nums"><?= $v['build'] !== null ? e((string)$v['build']) : e(t('— (ไม่ได้ติดตั้งจากชุดที่สร้างด้วย deploy/build.sh)', '— (not installed from a deploy/build.sh package)')) ?></dd>
      <?php if ($v['commit'] !== null): ?><dt class="text-muted"><?= e(t('รหัสคอมมิต', 'Commit')) ?></dt><dd class="font-mono"><?= e($v['commit']) ?></dd><?php endif; ?>
      <?php if ($v['built_at'] !== null): ?><dt class="text-muted"><?= e(t('วันที่สร้างชุดติดตั้ง', 'Package built')) ?></dt><dd class="tabular-nums"><?= e(thai_date($v['built_at'])) ?></dd><?php endif; ?>
    </dl>
    <p class="mt-2 text-xs text-muted"><?= e(t('เลขเวอร์ชัน = MAJOR.MINOR.PATCH ขึ้นทีละระดับ · หมายเลขบิลด์ = จำนวนคอมมิตสะสม สร้างอัตโนมัติ', 'Version = MAJOR.MINOR.PATCH, bumped one level at a time · build number = cumulative commit count, generated automatically')) ?></p>
  </section>

  <?php if ($dev): ?>
  <section class="<?= CARD_CLS ?>" aria-labelledby="ab-dev"><h3 id="ab-dev" class="font-bold text-maroon mb-3"><?= e(t('ผู้พัฒนาระบบ', 'Developer')) ?></h3>
    <div class="flex gap-4 items-start">
      <?php if ($hasPhoto): ?><img src="<?= e(href($photoRel)) ?>" alt="" width="88" height="88" class="rounded-full object-cover w-22 h-22 shrink-0" style="width:88px;height:88px">
      <?php else: ?><span class="grid place-items-center rounded-full bg-maroon text-white font-extrabold text-2xl shrink-0" style="width:88px;height:88px" aria-hidden="true"><?= e($ini) ?></span><?php endif; ?>
      <div class="space-y-1 min-w-0">
        <p class="text-lg font-bold"><?= e($name) ?></p>
        <p><?= e($en ? ($dev['role_en'] ?? '') : ($dev['role'] ?? '')) ?></p>
        <p class="text-sm text-muted"><?= e($en ? ($dev['org_en'] ?? '') : ($dev['org'] ?? '')) ?></p>
        <?php if (!empty($dev['tag'])): ?><p class="text-sm"><?= e($dev['tag']) ?></p><?php endif; ?>
        <ul class="text-sm space-y-1 pt-1">
          <?= $li(t('อีเมล', 'E-mail'), 'mailto:' . ($dev['email'] ?? ''), (string)($dev['email'] ?? '')) ?>
          <?= $li(t('โทรศัพท์', 'Phone'), 'tel:' . preg_replace('/\D/', '', (string)($dev['tel'] ?? '')), (string)($dev['tel'] ?? '')) ?>
          <?= $li('GitHub', (string)($dev['github'] ?? ''), (string)($dev['github'] ?? '')) ?>
          <?= $li('Web', (string)($dev['web'] ?? ''), (string)($dev['web'] ?? '')) ?>
        </ul>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="<?= CARD_CLS ?>" aria-labelledby="ab-tech"><h3 id="ab-tech" class="font-bold text-maroon mb-2"><?= e(t('เทคโนโลยีที่ใช้', 'Technology')) ?></h3>
    <ul class="flex flex-wrap gap-2"><?php foreach (array_values(array_unique($stack)) as $s): ?><li class="rounded-full border border-line bg-cream px-3 py-1 text-sm"><?= e($s) ?></li><?php endforeach; ?></ul>
  </section>

  <section class="<?= CARD_CLS ?>" aria-labelledby="ab-credit"><h3 id="ab-credit" class="font-bold text-maroon mb-2"><?= e(t('เครดิตและสัญญาอนุญาต', 'Credits and licences')) ?></h3>
    <p class="text-sm text-muted mb-2"><?= e(t('ไลบรารี ฟอนต์ และข้อมูลต่อไปนี้เป็นสิทธิ์ของเจ้าของแต่ละราย นำมาใช้ตามสัญญาอนุญาตที่ระบุ', 'The libraries, fonts and data below belong to their respective authors and are used under the licences listed.')) ?></p>
    <ul class="space-y-1 text-sm"><?php foreach ($credits as $c): ?>
      <li><?= $c['url'] !== '' ? '<a class="underline text-maroon font-semibold" href="' . e($c['url']) . '" target="_blank" rel="noopener noreferrer">' . e($c['name']) . '</a>' : '<span class="font-semibold">' . e($c['name']) . '</span>' ?> — <?= e($c['license']) ?><?php if (!$en): ?> · <span class="text-muted"><?= e($c['use']) ?></span><?php endif; ?></li>
    <?php endforeach; ?></ul>
  </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>

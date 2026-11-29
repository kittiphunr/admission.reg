<?php
/** รายงานสถิติสำหรับผู้บริหาร — ข้อมูลสรุปรวม ไม่แสดงข้อมูลส่วนบุคคลของผู้สมัคร */
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

// ---------- ตัวกรอง ----------
$programs = rows('SELECT id, name, seats FROM programs ORDER BY sort_order, id');
$fProg = (int)($_GET['program'] ?? 0);
if ($fProg && !in_array($fProg, array_column($programs, 'id'), true)) $fProg = 0;
$valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d) && strtotime((string)$d) ? (string)$d : '';
$from = $valid($_GET['from'] ?? '');
$to = $valid($_GET['to'] ?? '');

// เงื่อนไขของตาราง applications (alias a): ส่งแล้ว + ช่วงวันที่ส่ง + สาขา
$aw = ['a.status<>"draft"']; $ap = [];
if ($from) { $aw[] = 'a.submitted_at >= ?'; $ap[] = $from . ' 00:00:00'; }
if ($to) { $aw[] = 'a.submitted_at <= ?'; $ap[] = $to . ' 23:59:59'; }
if ($fProg) { $aw[] = 'a.program_id = ?'; $ap[] = $fProg; }
$AW = implode(' AND ', $aw);
$pct = fn($x, $y) => $y > 0 ? round($x * 100 / $y, 1) : 0.0;

// ---------- ตารางรายสาขา ----------
$pw = $fProg ? 'WHERE p.id=' . (int)$fProg : '';
$joinCond = 'a.program_id=p.id AND a.status<>"draft"' . ($from ? ' AND a.submitted_at >= ?' : '') . ($to ? ' AND a.submitted_at <= ?' : '');
$jp = array_merge($from ? [$from . ' 00:00:00'] : [], $to ? [$to . ' 23:59:59'] : []);
$paidSql = sql_paid('a');
$progRows = rows("SELECT p.id, p.name, p.seats, p.results_published_at,
    COUNT(a.id) AS submitted,
    COALESCE(SUM(a.status='pending'),0) AS pending, COALESCE(SUM(a.status='revision'),0) AS revision,
    COALESCE(SUM(a.status='rejected'),0) AS rejected, COALESCE(SUM(a.status='approved'),0) AS approved,
    COALESCE(SUM(a.status='approved' AND $paidSql),0) AS paid,
    COALESCE(SUM(a.status='approved' AND a.exam_session_id IS NOT NULL),0) AS exam,
    COALESCE(SUM(a.status='approved' AND a.result='passed' AND p.results_published_at <= NOW()),0) AS passed,
    COALESCE(SUM(a.status='approved' AND a.result='reserve' AND p.results_published_at <= NOW()),0) AS reserve,
    COALESCE(SUM(a.status='approved' AND a.result='failed' AND p.results_published_at <= NOW()),0) AS failed,
    COALESCE(SUM(ri.decision='confirm' AND ri.status='verified'),0) AS reported,
    COALESCE(SUM(ri.decision='waive'),0) AS waived
  FROM programs p LEFT JOIN applications a ON $joinCond LEFT JOIN reportins ri ON ri.application_id=a.id
  $pw GROUP BY p.id ORDER BY p.sort_order, p.id", $jp);
$T = array_fill_keys(['submitted', 'pending', 'revision', 'rejected', 'approved', 'paid', 'exam', 'passed', 'reserve', 'failed', 'reported', 'waived', 'seats'], 0);
foreach ($progRows as $r) foreach ($T as $k => $_) $T[$k] += (int)($r[$k] ?? 0);

// ---------- บัญชีผู้ใช้ (ไม่กรองสาขา) ----------
$uw = ['1=1']; $up = [];
if ($from) { $uw[] = 'created_at >= ?'; $up[] = $from . ' 00:00:00'; }
if ($to) { $uw[] = 'created_at <= ?'; $up[] = $to . ' 23:59:59'; }
$U = row('SELECT COUNT(*) total, COALESCE(SUM(email_verified_at IS NOT NULL),0) verified FROM users WHERE ' . implode(' AND ', $uw), $up);
$feeOn = fee_enabled('application');

// ---------- ฟันเนล ----------
$funnel = [['ลงทะเบียนบัญชี', (int)$U['total']], ['ยืนยันอีเมล', (int)$U['verified']], ['ส่งใบสมัคร', $T['submitted']], ['ผ่านการตรวจเอกสาร', $T['approved']]];
if ($feeOn) $funnel[] = ['ชำระค่าสมัครแล้ว', $T['paid']];
$funnel[] = ['ได้รับรอบสอบ', $T['exam']];
$funnel[] = ['ผ่านการคัดเลือก (ประกาศแล้ว)', $T['passed']];
$funnel[] = ['รายงานตัวเรียบร้อย', $T['reported']];

// ---------- รายวัน/รายสัปดาห์ ----------
$minmax = row("SELECT DATE(MIN(a.submitted_at)) mn, DATE(MAX(a.submitted_at)) mx FROM applications a WHERE $AW", $ap);
$series = ['labels' => [], 'daily' => [], 'cum' => []];
if ($minmax && $minmax['mn']) {
    $days = (int)((strtotime($minmax['mx']) - strtotime($minmax['mn'])) / 86400) + 1;
    $weekly = $days > 120;
    $grp = $weekly ? 'DATE_SUB(DATE(a.submitted_at), INTERVAL WEEKDAY(a.submitted_at) DAY)' : 'DATE(a.submitted_at)';
    $m = array_column(rows("SELECT $grp d, COUNT(*) c FROM applications a WHERE $AW GROUP BY d ORDER BY d", $ap), 'c', 'd');
    $cur = strtotime($weekly ? date('Y-m-d', strtotime('monday this week', strtotime($minmax['mn']))) : $minmax['mn']);
    $end = strtotime($minmax['mx']); $cum = 0;
    for (; $cur <= $end; $cur = strtotime('+' . ($weekly ? 7 : 1) . ' day', $cur)) {
        $d = date('Y-m-d', $cur); $c = (int)($m[$d] ?? 0); $cum += $c;
        $series['labels'][] = thai_date($d); $series['daily'][] = $c; $series['cum'][] = $cum;
    }
}

// ---------- ประชากรศาสตร์ ----------
$gender = ['ชาย' => 0, 'หญิง' => 0, 'บรรพชิต (พระ/สามเณร)' => 0, 'อื่น ๆ' => 0];
foreach (rows("SELECT a.prefix, COUNT(*) c FROM applications a WHERE $AW GROUP BY a.prefix", $ap) as $r) {
    $k = $r['prefix'] === 'นาย' ? 'ชาย' : (in_array($r['prefix'], ['นางสาว', 'นาง'], true) ? 'หญิง' : (in_array($r['prefix'], ['พระ', 'สามเณร'], true) ? 'บรรพชิต (พระ/สามเณร)' : 'อื่น ๆ'));
    $gender[$k] += (int)$r['c'];
}
$ageRow = row("SELECT COALESCE(SUM(age<18),0) b0, COALESCE(SUM(age BETWEEN 18 AND 20),0) b1, COALESCE(SUM(age BETWEEN 21 AND 25),0) b2, COALESCE(SUM(age BETWEEN 26 AND 35),0) b3,
    COALESCE(SUM(age BETWEEN 36 AND 50),0) b4, COALESCE(SUM(age>50),0) b5, AVG(age) avg_age
  FROM (SELECT TIMESTAMPDIFF(YEAR, a.birth_date, CURDATE()) age FROM applications a WHERE $AW AND a.birth_date IS NOT NULL) t", $ap);
$ages = ['ต่ำกว่า 18' => (int)$ageRow['b0'], '18–20' => (int)$ageRow['b1'], '21–25' => (int)$ageRow['b2'], '26–35' => (int)$ageRow['b3'], '36–50' => (int)$ageRow['b4'], 'มากกว่า 50' => (int)$ageRow['b5']];
$g = row("SELECT COALESCE(SUM(gpa<2),0) g0, COALESCE(SUM(gpa>=2 AND gpa<2.5),0) g1, COALESCE(SUM(gpa>=2.5 AND gpa<3),0) g2, COALESCE(SUM(gpa>=3 AND gpa<3.5),0) g3, COALESCE(SUM(gpa>=3.5),0) g4, AVG(gpa) avg_gpa
  FROM applications a WHERE $AW AND a.gpa IS NOT NULL", $ap);
$gpas = ['ต่ำกว่า 2.00' => (int)$g['g0'], '2.00–2.49' => (int)$g['g1'], '2.50–2.99' => (int)$g['g2'], '3.00–3.49' => (int)$g['g3'], '3.50 ขึ้นไป' => (int)$g['g4']];
$schools = rows("SELECT TRIM(a.school) s, COUNT(*) c FROM applications a WHERE $AW AND TRIM(a.school)<>'' GROUP BY s ORDER BY c DESC, s LIMIT 8", $ap);

// ---------- เงิน ----------
$money = array_column(rows('SELECT kind, status, COUNT(*) n, COALESCE(SUM(amount),0) s FROM payments GROUP BY kind, status'), null, null);
$mx = ['application' => ['verified' => [0, 0], 'pending' => [0, 0]], 'enrollment' => ['verified' => [0, 0], 'pending' => [0, 0]]];
foreach ($money as $r) if (isset($mx[$r['kind']][$r['status']])) $mx[$r['kind']][$r['status']] = [(int)$r['n'], (float)$r['s']];
$revenue = $mx['application']['verified'][1] + $mx['enrollment']['verified'][1];

// ---------- งานค้างและความเร็ว ----------
$backlog = [
    'ใบสมัครรอตรวจเอกสาร' => [(int)row('SELECT COUNT(*) c FROM applications WHERE status="pending"')['c'], row('SELECT TIMESTAMPDIFF(HOUR, MIN(submitted_at), NOW()) h FROM applications WHERE status="pending"')['h']],
    'สลิปรอตรวจสอบ' => [(int)row('SELECT COUNT(*) c FROM payments WHERE status="pending"')['c'], row('SELECT TIMESTAMPDIFF(HOUR, MIN(created_at), NOW()) h FROM payments WHERE status="pending"')['h']],
    'เอกสารรายงานตัวรอตรวจ' => [(int)row('SELECT COUNT(*) c FROM reportins WHERE status="submitted" AND decision="confirm"')['c'], row('SELECT TIMESTAMPDIFF(HOUR, MIN(submitted_at), NOW()) h FROM reportins WHERE status="submitted" AND decision="confirm"')['h']],
];
$avgReview = row('SELECT AVG(TIMESTAMPDIFF(MINUTE, a.submitted_at, h.first_at)) m FROM applications a JOIN (SELECT application_id, MIN(created_at) first_at FROM status_history WHERE admin_id IS NOT NULL GROUP BY application_id) h ON h.application_id=a.id WHERE a.submitted_at IS NOT NULL AND h.first_at >= a.submitted_at')['m'];
$avgPay = row('SELECT AVG(TIMESTAMPDIFF(MINUTE, created_at, verified_at)) m FROM payments WHERE verified_at IS NOT NULL')['m'];
$mail = row('SELECT COALESCE(SUM(ok=1),0) ok, COALESCE(SUM(ok=0),0) bad FROM email_log WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)');
$fmtDur = function ($min) { if ($min === null) return '—'; $min = (float)$min; return $min < 90 ? round($min) . ' นาที' : ($min < 2880 ? round($min / 60, 1) . ' ชั่วโมง' : round($min / 1440, 1) . ' วัน'); };
$fmtAge = fn($h) => $h === null ? '' : ($h < 48 ? 'ค้างนานสุด ' . (int)$h . ' ชม.' : 'ค้างนานสุด ' . round($h / 24, 1) . ' วัน');

// ---------- ข้อสรุปสำหรับผู้บริหาร ----------
$top = null; foreach ($progRows as $r) if (!$top || $r['submitted'] > $top['submitted']) $top = $r;
$sum = [];
$scope = $fProg ? 'สาขา' . $progRows[0]['name'] : 'ทุกสาขา';
$sum[] = "ใบสมัครที่ส่งแล้ว {$T['submitted']} ฉบับ ($scope)" . ($from || $to ? ' ในช่วงที่เลือก' : '') . ' จากบัญชีที่ลงทะเบียน ' . $U['total'] . ' บัญชี (ยืนยันอีเมลแล้ว ' . $U['verified'] . ' บัญชี, ' . $pct($U['verified'], $U['total']) . '%) — ผู้ยืนยันอีเมลส่งใบสมัครสำเร็จ ' . $pct($T['submitted'], (int)$U['verified']) . '%';
if (!$fProg && $top && $top['submitted'] > 0) $sum[] = 'สาขาที่มีผู้สมัครมากที่สุดคือ ' . $top['name'] . ' (' . $top['submitted'] . ' ฉบับ, ' . $pct($top['submitted'], $T['submitted']) . '% ของทั้งหมด)';
if ($T['submitted'] > 0) $sum[] = 'ผ่านการตรวจเอกสาร ' . $T['approved'] . ' ฉบับ (' . $pct($T['approved'], $T['submitted']) . '%) · ต้องแก้ไข ' . $T['revision'] . ' · ไม่ผ่านคุณสมบัติ ' . $T['rejected'] . ' · รอตรวจ ' . $T['pending'];
if ($T['passed'] + $T['reserve'] + $T['failed'] > 0) $sum[] = 'ประกาศผลแล้ว: ผ่านการคัดเลือก ' . $T['passed'] . ' คน, สำรอง ' . $T['reserve'] . ', ไม่ผ่าน ' . $T['failed'];
$seatsTotal = array_sum(array_map(fn($r) => (int)$r['seats'], $progRows));
if ($seatsTotal > 0) $sum[] = "รายงานตัวเรียบร้อย {$T['reported']} คน จากจำนวนรับ $seatsTotal คน (" . $pct($T['reported'], $seatsTotal) . '%)' . ($T['waived'] ? " · สละสิทธิ์ {$T['waived']} คน" : '');
elseif ($T['reported'] || $T['waived']) $sum[] = "รายงานตัวเรียบร้อย {$T['reported']} คน · สละสิทธิ์ {$T['waived']} คน";
if ($revenue > 0) $sum[] = 'รายรับที่ยืนยันแล้ว ' . money($revenue) . ' บาท (ค่าสมัคร ' . money($mx['application']['verified'][1]) . ' · ค่าแรกเข้า ' . money($mx['enrollment']['verified'][1]) . ')';

// ---------- CSV ----------
if (($_GET['export'] ?? '') === 'csv') {
    audit('export_stats', "program=$fProg from=$from to=$to");
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="stats_' . date('Ymd_His') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['สถิติการรับสมัคร', 'สร้างเมื่อ ' . thai_date(now(), true), $from ? "ตั้งแต่ $from" : '', $to ? "ถึง $to" : '']);
    fputcsv($o, []); fputcsv($o, ['สาขา', 'จำนวนรับ', 'ส่งใบสมัคร', 'รอตรวจ', 'ต้องแก้ไข', 'ไม่ผ่านคุณสมบัติ', 'ผ่านเอกสาร', 'ชำระแล้ว', 'ได้รับรอบสอบ', 'ผ่านคัดเลือก', 'สำรอง', 'ไม่ผ่านคัดเลือก', 'รายงานตัว', 'สละสิทธิ์']);
    foreach ($progRows as $r) fputcsv($o, [$r['name'], $r['seats'], $r['submitted'], $r['pending'], $r['revision'], $r['rejected'], $r['approved'], $r['paid'], $r['exam'], $r['passed'], $r['reserve'], $r['failed'], $r['reported'], $r['waived']]);
    fputcsv($o, ['รวม', $seatsTotal ?: '', $T['submitted'], $T['pending'], $T['revision'], $T['rejected'], $T['approved'], $T['paid'], $T['exam'], $T['passed'], $T['reserve'], $T['failed'], $T['reported'], $T['waived']]);
    fputcsv($o, []); fputcsv($o, ['ขั้นตอน', 'จำนวน']);
    foreach ($funnel as [$l, $n]) fputcsv($o, [$l, $n]);
    fputcsv($o, []); fputcsv($o, ['วันที่', 'ใบสมัครใหม่', 'สะสม']);
    foreach ($series['labels'] as $i => $l) fputcsv($o, [$l, $series['daily'][$i], $series['cum'][$i]]);
    exit;
}

$statusDist = ['รอตรวจ' => $T['pending'], 'ต้องแก้ไข' => $T['revision'], 'ไม่ผ่านคุณสมบัติ' => $T['rejected'], 'ผ่านเอกสาร' => $T['approved']];
$chart = [
    'funnel' => ['labels' => array_column($funnel, 0), 'data' => array_column($funnel, 1)],
    'series' => $series,
    'program' => ['labels' => array_column($progRows, 'name'), 'submitted' => array_map('intval', array_column($progRows, 'submitted')), 'approved' => array_map('intval', array_column($progRows, 'approved')),
                  'passed' => array_map('intval', array_column($progRows, 'passed')), 'reported' => array_map('intval', array_column($progRows, 'reported')), 'seats' => array_map(fn($r) => $r['seats'] !== null ? (int)$r['seats'] : null, $progRows)],
    'status' => ['labels' => array_keys($statusDist), 'data' => array_values($statusDist)],
    'gender' => ['labels' => array_keys($gender), 'data' => array_values($gender)],
    'age' => ['labels' => array_keys($ages), 'data' => array_values($ages)],
    'gpa' => ['labels' => array_keys($gpas), 'data' => array_values($gpas)],
];

$pageTitle = 'รายงานสถิติ';
require dirname(__DIR__) . '/partials/header.php';
$qs = fn(array $o = []) => '?' . http_build_query(array_filter(array_merge(['program' => $fProg ?: '', 'from' => $from, 'to' => $to], $o), fn($v) => $v !== '' && $v !== null));
$kpi = fn($label, $val, $sub = '', $color = 'text-maroon') => '<div class="' . CARD_CLS . ' !p-4"><div class="text-sm text-muted">' . e($label) . '</div><div class="text-3xl font-extrabold ' . $color . '">' . e($val) . '</div>' . ($sub ? '<div class="text-xs text-muted">' . e($sub) . '</div>' : '') . '</div>';
?>
<style>
  @media print{.util,header,nav,footer,.no-print{display:none!important}body{background:#fff}.card-break{break-inside:avoid}main{padding:0}}
  .chartbox{position:relative;height:280px}
</style>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
  <div class="no-print space-y-4">
    <div><h2 class="text-2xl font-bold text-maroon">รายงานสถิติการรับสมัคร</h2><p class="text-muted text-sm">ปีการศึกษา <?= e((string)cfg('cycle.year_be', 2570)) ?> · ข้อมูล ณ <?= e(thai_date(now(), true)) ?> · ไม่แสดงข้อมูลส่วนบุคคล</p></div>
    <form method="get" class="<?= CARD_CLS ?> !p-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] items-end">
      <div><label class="block mb-1 text-sm font-semibold" for="st-prog">สาขา</label><select id="st-prog" name="program" class="<?= INPUT_CLS ?> h-12"><option value="">ทุกสาขา</option><?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>" <?= $fProg === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
      <div><label class="block mb-1 text-sm font-semibold" for="st-from">ส่งใบสมัครตั้งแต่</label><input id="st-from" type="date" name="from" value="<?= e($from) ?>" class="<?= INPUT_CLS ?> h-12"></div>
      <div><label class="block mb-1 text-sm font-semibold" for="st-to">ถึง</label><input id="st-to" type="date" name="to" value="<?= e($to) ?>" class="<?= INPUT_CLS ?> h-12"></div>
      <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
        <button class="<?= BTN_CLS ?> inline-flex items-center justify-center min-h-[44px] !py-2 grow lg:grow-0">แสดงผล</button>
        <a class="inline-flex items-center justify-center min-h-[44px] rounded-lg border-2 border-line px-4 font-bold hover:bg-[#F6E9EF]" href="<?= e(href('admin/stats.php')) ?>">ล้าง</a>
      </div>
    </form>
    <div class="flex flex-wrap gap-2">
      <button type="button" class="<?= BTN2_CLS ?> inline-flex items-center gap-2 min-h-[44px] !py-2" onclick="window.print()"><?= icon('printer') ?> พิมพ์ / บันทึกเป็น PDF</button>
      <a class="inline-flex items-center gap-2 min-h-[44px] rounded-lg border-2 border-line px-4 font-bold hover:bg-[#F6E9EF]" href="<?= e(href('admin/stats.php') . $qs(['export' => 'csv'])) ?>"><?= icon('download') ?> ส่งออก CSV</a>
    </div>
  </div>

  <div class="hidden print:block text-center"><b class="text-xl">รายงานสถิติการรับสมัครนิสิต มจร.วิทยาเขตแพร่ ปีการศึกษา <?= e((string)cfg('cycle.year_be', 2570)) ?></b><br><?= e($scope) ?> · ข้อมูล ณ <?= e(thai_date(now(), true)) ?></div>

  <section class="<?= CARD_CLS ?> card-break border-l-8 border-saffron">
    <h3 class="font-bold text-maroon mb-2">ข้อสรุปสำหรับผู้บริหาร</h3>
    <ul class="list-disc pl-5 space-y-1"><?php foreach ($sum as $l): ?><li><?= e($l) ?></li><?php endforeach; ?></ul>
  </section>

  <div class="grid grid-cols-2 md:grid-cols-4 gap-3 card-break">
    <?= $kpi('ใบสมัครที่ส่งแล้ว', number_format($T['submitted']), $scope) ?>
    <?= $kpi('ผ่านการตรวจเอกสาร', number_format($T['approved']), $pct($T['approved'], $T['submitted']) . '% ของที่ส่ง', 'text-[#1E7A46]') ?>
    <?= $kpi('ผ่านการคัดเลือก', number_format($T['passed']), 'สำรอง ' . $T['reserve'] . ' · ไม่ผ่าน ' . $T['failed']) ?>
    <?= $kpi('รายงานตัวเรียบร้อย', number_format($T['reported']), $seatsTotal ? $pct($T['reported'], $seatsTotal) . '% ของจำนวนรับ ' . $seatsTotal : 'สละสิทธิ์ ' . $T['waived'], 'text-[#1E7A46]') ?>
    <?= $kpi('บัญชีที่ลงทะเบียน', number_format((int)$U['total']), 'ยืนยันอีเมล ' . $pct($U['verified'], $U['total']) . '%') ?>
    <?= $kpi('รายรับที่ยืนยันแล้ว (บาท)', money($revenue), 'รอตรวจ ' . money($mx['application']['pending'][1] + $mx['enrollment']['pending'][1]) . ' บาท', 'text-[#1E7A46]') ?>
    <?= $kpi('เวลาตรวจเอกสารเฉลี่ย', $fmtDur($avgReview), 'นับจากส่งใบสมัครถึงการตรวจครั้งแรก') ?>
    <?= $kpi('เวลายืนยันสลิปเฉลี่ย', $fmtDur($avgPay), 'อีเมลส่ง 7 วันล่าสุด ' . (int)$mail['ok'] . ' ฉบับ' . ((int)$mail['bad'] ? ' (ล้มเหลว ' . (int)$mail['bad'] . ')' : '')) ?>
  </div>

  <div class="grid md:grid-cols-3 gap-3 card-break">
    <?php foreach ($backlog as $label => [$n, $h]): ?>
      <div class="<?= CARD_CLS ?> !p-4 flex items-center gap-3"><div class="text-3xl font-extrabold <?= $n ? 'text-[#9A6200]' : 'text-[#1E7A46]' ?>"><?= $n ?></div><div><div class="font-semibold">งานค้าง: <?= e($label) ?></div><div class="text-xs text-muted"><?= $n ? e($fmtAge($h)) : 'ไม่มีงานค้าง' ?></div></div></div>
    <?php endforeach; ?>
  </div>

  <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-2">เส้นทางผู้สมัคร (Funnel)</h3><div class="chartbox"><canvas id="cFunnel" aria-label="แผนภูมิเส้นทางผู้สมัคร"></canvas></div></section>
  <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-2">ใบสมัครใหม่ต่อ<?= count($series['labels']) && ($weekly ?? false) ? 'สัปดาห์' : 'วัน' ?>และยอดสะสม</h3>
    <div class="chartbox"><canvas id="cSeries" aria-label="แผนภูมิใบสมัครรายวัน"></canvas></div><?php if (!$series['labels']): ?><p class="text-center text-muted">ยังไม่มีข้อมูล</p><?php endif; ?></section>

  <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-2">รายสาขา</h3>
    <div class="chartbox"><canvas id="cProgram" aria-label="แผนภูมิรายสาขา"></canvas></div>
    <div class="overflow-x-auto mt-4" tabindex="0" role="region" aria-label="ตารางรายสาขา (เลื่อนซ้าย-ขวาได้)"><table class="w-full min-w-[900px] text-sm text-left">
      <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-2">สาขา</th><th class="p-2 text-right">รับ</th><th class="p-2 text-right">ส่งใบสมัคร</th><th class="p-2 text-right">รอตรวจ</th><th class="p-2 text-right">แก้ไข</th><th class="p-2 text-right">ไม่ผ่าน</th><th class="p-2 text-right">ผ่านเอกสาร</th><?php if ($feeOn): ?><th class="p-2 text-right">ชำระแล้ว</th><?php endif; ?><th class="p-2 text-right">ได้รอบสอบ</th><th class="p-2 text-right">ผ่านคัดเลือก</th><th class="p-2 text-right">สำรอง</th><th class="p-2 text-right">รายงานตัว</th><th class="p-2 text-right">สละสิทธิ์</th><th class="p-2 text-right">เติมเต็ม</th></tr></thead>
      <tbody>
      <?php foreach ($progRows as $r): ?>
        <tr class="border-t border-line"><td class="p-2 font-semibold"><?= e($r['name']) ?></td><td class="p-2 text-right"><?= $r['seats'] !== null ? (int)$r['seats'] : '—' ?></td><td class="p-2 text-right font-bold"><?= (int)$r['submitted'] ?></td><td class="p-2 text-right"><?= (int)$r['pending'] ?></td><td class="p-2 text-right"><?= (int)$r['revision'] ?></td><td class="p-2 text-right"><?= (int)$r['rejected'] ?></td><td class="p-2 text-right"><?= (int)$r['approved'] ?></td><?php if ($feeOn): ?><td class="p-2 text-right"><?= (int)$r['paid'] ?></td><?php endif; ?><td class="p-2 text-right"><?= (int)$r['exam'] ?></td><td class="p-2 text-right"><?= (int)$r['passed'] ?></td><td class="p-2 text-right"><?= (int)$r['reserve'] ?></td><td class="p-2 text-right"><?= (int)$r['reported'] ?></td><td class="p-2 text-right"><?= (int)$r['waived'] ?></td>
          <td class="p-2 text-right"><?= $r['seats'] ? $pct((int)$r['reported'], (int)$r['seats']) . '%' : '—' ?></td></tr>
      <?php endforeach; ?>
        <tr class="border-t-2 border-maroon font-bold bg-cream"><td class="p-2">รวม</td><td class="p-2 text-right"><?= $seatsTotal ?: '—' ?></td><td class="p-2 text-right"><?= $T['submitted'] ?></td><td class="p-2 text-right"><?= $T['pending'] ?></td><td class="p-2 text-right"><?= $T['revision'] ?></td><td class="p-2 text-right"><?= $T['rejected'] ?></td><td class="p-2 text-right"><?= $T['approved'] ?></td><?php if ($feeOn): ?><td class="p-2 text-right"><?= $T['paid'] ?></td><?php endif; ?><td class="p-2 text-right"><?= $T['exam'] ?></td><td class="p-2 text-right"><?= $T['passed'] ?></td><td class="p-2 text-right"><?= $T['reserve'] ?></td><td class="p-2 text-right"><?= $T['reported'] ?></td><td class="p-2 text-right"><?= $T['waived'] ?></td><td class="p-2 text-right"><?= $seatsTotal ? $pct($T['reported'], $seatsTotal) . '%' : '—' ?></td></tr>
      </tbody></table></div>
    <p class="text-xs text-muted mt-2">ผลคัดเลือกนับเฉพาะสาขาที่ประกาศผลแล้ว · เติมเต็ม = รายงานตัวเรียบร้อย ÷ จำนวนรับ</p>
  </section>

  <div class="grid md:grid-cols-2 gap-6">
    <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-2">สถานะใบสมัครปัจจุบัน</h3><div class="chartbox"><canvas id="cStatus"></canvas></div></section>
    <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-2">เพศ/สถานภาพผู้สมัคร</h3><div class="chartbox"><canvas id="cGender"></canvas></div></section>
    <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-1">ช่วงอายุผู้สมัคร</h3><p class="text-sm text-muted mb-2">อายุเฉลี่ย <?= $ageRow['avg_age'] !== null ? round((float)$ageRow['avg_age'], 1) . ' ปี' : '—' ?></p><div class="chartbox"><canvas id="cAge"></canvas></div></section>
    <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-1">เกรดเฉลี่ยสะสมของผู้สมัคร</h3><p class="text-sm text-muted mb-2">เฉลี่ย <?= $g['avg_gpa'] !== null ? number_format((float)$g['avg_gpa'], 2) : '—' ?></p><div class="chartbox"><canvas id="cGpa"></canvas></div></section>
  </div>

  <div class="grid md:grid-cols-2 gap-6">
    <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-2">สถานศึกษาเดิมที่มีผู้สมัครมากที่สุด</h3>
      <ol class="space-y-1.5"><?php foreach ($schools as $i => $s): ?><li class="flex gap-2"><span class="w-6 text-muted"><?= $i + 1 ?>.</span><span class="flex-1"><?= e($s['s']) ?></span><b><?= (int)$s['c'] ?></b></li><?php endforeach; ?>
        <?php if (!$schools): ?><li class="text-muted">ยังไม่มีข้อมูล</li><?php endif; ?></ol></section>
    <section class="<?= CARD_CLS ?> card-break"><h3 class="font-bold text-maroon mb-2">การเงิน</h3>
      <?php if (!fee_enabled('application') && !fee_enabled('enrollment')): ?><p class="text-muted">ไม่ได้เปิดเก็บค่าใช้จ่าย</p><?php else: ?>
        <table class="w-full text-sm"><thead class="text-muted text-left"><tr><th class="py-1">รายการ</th><th class="text-right">ยืนยันแล้ว (ราย)</th><th class="text-right">ยอด (บาท)</th><th class="text-right">รอตรวจ (บาท)</th></tr></thead><tbody>
          <?php foreach (PAY_KINDS as $k => $l): if (!fee_enabled($k) && !$mx[$k]['verified'][0] && !$mx[$k]['pending'][0]) continue; ?>
            <tr class="border-t border-line"><td class="py-1.5"><?= e($l) ?></td><td class="text-right"><?= $mx[$k]['verified'][0] ?></td><td class="text-right font-bold"><?= e(money($mx[$k]['verified'][1])) ?></td><td class="text-right text-[#9A6200]"><?= e(money($mx[$k]['pending'][1])) ?></td></tr>
          <?php endforeach; ?>
          <tr class="border-t-2 border-maroon font-bold"><td class="py-1.5">รวม</td><td></td><td class="text-right"><?= e(money($revenue)) ?></td><td></td></tr></tbody></table><?php endif; ?></section>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function(){
  var D=<?= json_encode($chart, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  var PINK='#B0006A',GOLD='#C99D21',BLUE='#1F5E8C',GREEN='#1E7A46',RED='#B3261E',GRAY='#8a7f82',PALE='#E7B5CF';
  Chart.defaults.font.family='Sarabun, system-ui, sans-serif';Chart.defaults.font.size=13;Chart.defaults.color='#2A2024';
  // แสดงตัวเลขบนแท่งกราฟ
  var valueLabels={id:'valueLabels',afterDatasetsDraw:function(c){var ctx=c.ctx;ctx.save();ctx.font='600 12px Sarabun, sans-serif';ctx.fillStyle='#2A2024';
    c.data.datasets.forEach(function(ds,i){if(ds.noLabel)return;var m=c.getDatasetMeta(i);if(m.hidden)return;m.data.forEach(function(b,j){var v=ds.data[j];if(v===null||v===undefined)return;
      if(c.options.indexAxis==='y'){ctx.textAlign='left';ctx.textBaseline='middle';ctx.fillText(v.toLocaleString(),b.x+6,b.y)}else{ctx.textAlign='center';ctx.textBaseline='bottom';ctx.fillText(v.toLocaleString(),b.x,b.y-3)}})});ctx.restore()}};
  function mk(id,cfg){var el=document.getElementById(id);if(el)return new Chart(el,Object.assign({plugins:[valueLabels]},cfg))}
  var common={responsive:true,maintainAspectRatio:false};
  mk('cFunnel',{type:'bar',data:{labels:D.funnel.labels,datasets:[{data:D.funnel.data,backgroundColor:D.funnel.labels.map(function(_,i){return i%2?PINK:'#D35A9F'}),borderRadius:6}]},
    options:Object.assign({},common,{indexAxis:'y',layout:{padding:{right:40}},plugins:{legend:{display:false}},scales:{x:{beginAtZero:true,grid:{color:'#EBDCE3'}},y:{grid:{display:false}}}})});
  mk('cSeries',{type:'bar',data:{labels:D.series.labels,datasets:[{type:'bar',label:'ใบสมัครใหม่',data:D.series.daily,backgroundColor:PALE,borderRadius:3,yAxisID:'y',noLabel:true},
      {type:'line',label:'สะสม',data:D.series.cum,borderColor:PINK,backgroundColor:PINK,tension:.25,pointRadius:2,yAxisID:'y1',noLabel:true}]},
    options:Object.assign({},common,{interaction:{mode:'index',intersect:false},scales:{x:{ticks:{maxTicksLimit:10,maxRotation:0},grid:{display:false}},y:{beginAtZero:true,title:{display:true,text:'ต่อช่วง'},grid:{color:'#EBDCE3'},ticks:{precision:0}},y1:{beginAtZero:true,position:'right',title:{display:true,text:'สะสม'},grid:{display:false},ticks:{precision:0}}}})});
  mk('cProgram',{type:'bar',data:{labels:D.program.labels,datasets:[{label:'ส่งใบสมัคร',data:D.program.submitted,backgroundColor:PALE},{label:'ผ่านเอกสาร',data:D.program.approved,backgroundColor:GOLD},{label:'ผ่านคัดเลือก',data:D.program.passed,backgroundColor:PINK},{label:'รายงานตัว',data:D.program.reported,backgroundColor:GREEN},
      {label:'จำนวนรับ',data:D.program.seats,type:'line',borderColor:GRAY,backgroundColor:GRAY,borderDash:[6,4],pointStyle:'rectRot',pointRadius:6,showLine:false,noLabel:true}]},
    options:Object.assign({},common,{plugins:{legend:{position:'bottom',labels:{usePointStyle:true}}},scales:{y:{beginAtZero:true,grid:{color:'#EBDCE3'},ticks:{precision:0}},x:{grid:{display:false}}}})});
  function donut(id,d,colors){var tot=d.data.reduce(function(a,b){return a+b},0);mk(id,{type:'doughnut',data:{labels:d.labels.map(function(l,i){return l+' ('+d.data[i]+(tot?', '+(d.data[i]*100/tot).toFixed(1)+'%':'')+')'}),datasets:[{data:d.data,backgroundColor:colors,borderWidth:2,borderColor:'#fff',noLabel:true}]},
    options:Object.assign({},common,{plugins:{legend:{position:'right'}},cutout:'58%'})})}
  donut('cStatus',D.status,[GOLD,BLUE,RED,GREEN]);
  donut('cGender',D.gender,[BLUE,PINK,GOLD,GRAY]);
  function bar(id,d,color){mk(id,{type:'bar',data:{labels:d.labels,datasets:[{data:d.data,backgroundColor:color,borderRadius:6}]},options:Object.assign({},common,{layout:{padding:{top:18}},plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,grid:{color:'#EBDCE3'},ticks:{precision:0}},x:{grid:{display:false}}}})})}
  bar('cAge',D.age,PINK);bar('cGpa',D.gpa,GOLD);
  window.addEventListener('beforeprint',function(){Object.values(Chart.instances).forEach(function(c){c.resize()})});
})();
</script>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

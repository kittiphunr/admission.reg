<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

$programs = rows('SELECT * FROM programs ORDER BY sort_order, id');
$pid = (int)($_GET['program'] ?? $_POST['program'] ?? ($programs[0]['id'] ?? 0));
$prog = null;
foreach ($programs as $p) if ((int)$p['id'] === $pid) $prog = $p;
if (!$prog) { flash('error', 'ไม่พบสาขา'); redirect('admin/index.php'); }
$self = 'admin/results.php?program=' . $pid;

// ---------- CSV ----------
if (($_GET['export'] ?? '') === 'csv') {
    audit('export_results', "program $pid");
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="results_' . $pid . '_' . date('Ymd_His') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['เลขที่ใบสมัคร', 'ชื่อ-นามสกุล', 'ผล', 'ลำดับสำรอง', 'คะแนน', 'หมายเหตุ']);
    foreach (rows('SELECT * FROM applications WHERE program_id=? AND status="approved" ORDER BY result="passed" DESC, COALESCE(result_rank,999999), app_no', [$pid]) as $r) {
        $safe = fn($s) => preg_match('/^[=+\-@\t\r]/', (string)$s) ? "'" . $s : $s;
        fputcsv($o, array_map($safe, [$r['app_no'], trim($r['prefix'] . $r['first_name'] . ' ' . $r['last_name']), $r['result'] ? RESULT_LABELS[$r['result']] : '', $r['result_rank'], $r['result_score'], $r['result_note']]));
    }
    exit;
}

if (is_post()) {
    csrf_check();
    $act = post('act');
    if ($act === 'save') {
        $n = 0;
        foreach (rows('SELECT id, result, result_rank FROM applications WHERE program_id=? AND status="approved"', [$pid]) as $a) {
            $i = $a['id'];
            $res = $_POST['res'][$i] ?? '';
            $res = isset(RESULT_LABELS[$res]) ? $res : null;
            $score = trim((string)($_POST['score'][$i] ?? ''));
            $score = $score !== '' && is_numeric($score) ? number_format((float)$score, 2, '.', '') : null;
            $rank = trim((string)($_POST['rank'][$i] ?? ''));
            $rank = $res === 'reserve' && ctype_digit($rank) && (int)$rank > 0 ? (int)$rank : null;
            $note = mb_substr(trim((string)($_POST['note'][$i] ?? '')), 0, 250) ?: null;
            $changed = $res !== $a['result'] || $rank !== ($a['result_rank'] !== null ? (int)$a['result_rank'] : null);
            q('UPDATE applications SET result=?, result_score=?, result_rank=?, result_note=?, updated_at=?' . ($changed ? ', result_notified_at=NULL' : '') . ' WHERE id=?',
                [$res, $score, $rank, $note, now(), $i]);
            $n++;
        }
        audit('results_save', "program $pid rows=$n");
        flash('success', 'บันทึกผลการคัดเลือกแล้ว' . (results_published($prog) ? ' (ประกาศไปแล้ว — รายการที่เปลี่ยนผลจะถูกเตรียมแจ้งอีเมลใหม่ กด “ส่งอีเมลที่ค้าง”)' : ' ผลยังไม่แสดงต่อผู้สมัครจนกว่าจะกด “ประกาศผล”'), 'บันทึกแล้ว');
    } elseif ($act === 'publish') {
        $has = (int)row('SELECT COUNT(*) c FROM applications WHERE program_id=? AND status="approved" AND result IS NOT NULL', [$pid])['c'];
        if (!$has) flash('warning', 'ยังไม่ได้บันทึกผลของผู้สมัครคนใดเลย');
        else {
            q('UPDATE programs SET results_published_at=COALESCE(results_published_at, ?) WHERE id=?', [now(), $pid]);
            audit('results_publish', "program $pid");
            [$ok, $bad, $left] = send_result_notices($pid, 100);
            flash($bad ? 'warning' : 'success', "ประกาศผลสาขา {$prog['name']} แล้ว · ส่งอีเมลแจ้งผล $ok ฉบับ" . ($bad ? " (ล้มเหลว $bad)" : '') . ($left ? " · เหลืออีก $left คน กด “ส่งอีเมลที่ค้าง” ต่อ" : ''), 'ประกาศผลแล้ว');
        }
    } elseif ($act === 'unpublish') {
        q('UPDATE programs SET results_published_at=NULL WHERE id=?', [$pid]);
        audit('results_unpublish', "program $pid");
        flash('success', 'ถอนประกาศแล้ว ผู้สมัครจะไม่เห็นผลอีก (อีเมลที่ส่งไปแล้วไม่สามารถเรียกคืนได้)');
    } elseif ($act === 'notify') {
        [$ok, $bad, $left] = send_result_notices($pid, 100);
        flash($bad ? 'warning' : 'success', "ส่งอีเมลแจ้งผล $ok ฉบับ" . ($bad ? " (ล้มเหลว $bad)" : '') . ($left ? " · เหลืออีก $left คน" : ' · ครบแล้ว'));
    }
    redirect($self);
}

$apps = rows('SELECT a.*, s.title AS exam_title FROM applications a LEFT JOIN exam_sessions s ON s.id=a.exam_session_id
              WHERE a.program_id=? AND a.status="approved" ORDER BY a.result="passed" DESC, COALESCE(a.result_rank,999999), a.app_no', [$pid]);
$cnt = array_count_values(array_map(fn($a) => $a['result'] ?? 'none', $apps));
$pending = (int)row('SELECT COUNT(*) c FROM applications WHERE program_id=? AND status="approved" AND result IS NOT NULL AND result_notified_at IS NULL', [$pid])['c'];
$pub = results_published($prog);

$pageTitle = 'ผลการคัดเลือก';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-6xl mx-auto px-4 py-8 space-y-5">
  <div class="flex flex-wrap items-center gap-3">
    <h2 class="text-2xl font-bold text-maroon">ผลการคัดเลือก</h2>
    <form method="get" class="ml-auto"><select name="program" aria-label="เลือกสาขา" class="<?= INPUT_CLS ?> !w-auto" onchange="this.form.submit()"><?php foreach ($programs as $p): ?><option value="<?= $p['id'] ?>" <?= (int)$p['id'] === $pid ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></form>
  </div>

  <section class="<?= CARD_CLS ?> flex flex-wrap items-center gap-4">
    <div><div class="text-sm text-muted">สถานะการประกาศ</div>
      <?= $pub ? '<span class="inline-block rounded-full bg-[#DDF0E4] text-[#17633A] font-bold px-3 py-0.5">ประกาศแล้ว ' . e(thai_date($prog['results_published_at'], true)) . '</span>' : '<span class="inline-block rounded-full bg-[#FFF1CC] text-[#9A6200] font-bold px-3 py-0.5">ยังไม่ประกาศ (ผู้สมัครยังไม่เห็นผล)</span>' ?></div>
    <div class="text-sm">ผ่าน <b><?= (int)($cnt['passed'] ?? 0) ?></b> · สำรอง <b><?= (int)($cnt['reserve'] ?? 0) ?></b> · ไม่ผ่าน <b><?= (int)($cnt['failed'] ?? 0) ?></b> · ยังไม่บันทึกผล <b><?= (int)($cnt['none'] ?? 0) ?></b></div>
    <div class="ml-auto flex flex-wrap gap-2">
      <?php if (!$pub): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="program" value="<?= $pid ?>"><input type="hidden" name="act" value="publish">
          <button class="<?= BTN_CLS ?> !py-2.5" data-confirm="ประกาศผลสาขา <?= e($prog['name']) ?>?" data-confirm-text="ผู้สมัครที่มีผลจะเห็นผลทันที และระบบจะส่งอีเมลแจ้งผล (<?= $pending ?> ฉบับ)" data-confirm-yes="ประกาศผล"><?= icon('volume-2') ?> ประกาศผล</button></form>
      <?php else: ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="program" value="<?= $pid ?>"><input type="hidden" name="act" value="notify">
          <button class="<?= BTN2_CLS ?> !py-2.5" <?= $pending ? '' : 'disabled style="opacity:.5"' ?>><?= icon('mail') ?> ส่งอีเมลที่ค้าง (<?= $pending ?>)</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="program" value="<?= $pid ?>"><input type="hidden" name="act" value="unpublish">
          <button class="rounded-lg border-2 border-red-300 text-red-700 px-4 py-2 font-bold" data-confirm="ถอนประกาศผล?" data-confirm-text="ผู้สมัครจะไม่เห็นผลในระบบอีก แต่อีเมลที่ส่งไปแล้วเรียกคืนไม่ได้" data-confirm-icon="warning" data-confirm-yes="ถอนประกาศ">ถอนประกาศ</button></form>
      <?php endif; ?>
      <a class="rounded-lg border-2 border-line px-4 py-2 font-bold" href="<?= e(href($self . '&export=csv')) ?>"><?= icon('download') ?> CSV</a>
    </div>
  </section>

  <form method="post" data-lock>
    <?= csrf_field() ?><input type="hidden" name="program" value="<?= $pid ?>"><input type="hidden" name="act" value="save">
    <div class="overflow-x-auto bg-white border border-line rounded-2xl">
      <table class="w-full min-w-[900px] text-left">
        <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-3">เลขที่ใบสมัคร</th><th class="p-3">ชื่อ-นามสกุล</th><th class="p-3">รอบสอบ</th><th class="p-3">ผล</th><th class="p-3 w-24">ลำดับสำรอง</th><th class="p-3 w-24">คะแนน</th><th class="p-3">หมายเหตุถึงผู้สมัคร</th></tr></thead>
        <tbody>
        <?php foreach ($apps as $a): $i = $a['id']; ?>
          <tr class="border-t border-line align-top">
            <td class="p-2 font-bold whitespace-nowrap"><?= e($a['app_no']) ?><?= $a['result'] && !$a['result_notified_at'] && $pub ? '<div class="text-xs font-normal text-[#9A6200]">ยังไม่ได้แจ้งอีเมล</div>' : '' ?></td>
            <td class="p-2"><?= e($a['prefix'] . $a['first_name'] . ' ' . $a['last_name']) ?></td>
            <td class="p-2 text-sm"><?= e($a['exam_title'] ?? '—') ?></td>
            <td class="p-2"><select name="res[<?= $i ?>]" aria-label="ผลการคัดเลือก" class="<?= INPUT_CLS ?> !py-1.5"><option value="">— ยังไม่ระบุ —</option>
              <?php foreach (RESULT_LABELS as $k => $l): ?><option value="<?= $k ?>" <?= $a['result'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
            <td class="p-2"><input name="rank[<?= $i ?>]" aria-label="อันดับ" inputmode="numeric" value="<?= e($a['result_rank']) ?>" class="<?= INPUT_CLS ?> !py-1.5"></td>
            <td class="p-2"><input name="score[<?= $i ?>]" aria-label="คะแนน" inputmode="decimal" value="<?= e($a['result_score']) ?>" class="<?= INPUT_CLS ?> !py-1.5"></td>
            <td class="p-2"><input name="note[<?= $i ?>]" aria-label="หมายเหตุ" maxlength="250" value="<?= e($a['result_note']) ?>" class="<?= INPUT_CLS ?> !py-1.5"></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$apps): ?><tr><td colspan="7" class="p-8 text-center text-muted">ยังไม่มีผู้สมัครสาขานี้ที่ผ่านการตรวจเอกสาร</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($apps): ?><div class="mt-4"><button class="<?= BTN_CLS ?>"><?= icon('save') ?> บันทึกผลทั้งหมด</button>
      <span class="text-sm text-muted ml-3">ผลจะยังไม่แสดงต่อผู้สมัครจนกว่าจะกด “ประกาศผล”</span></div><?php endif; ?>
  </form>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

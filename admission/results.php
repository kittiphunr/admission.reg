<?php
// ประกาศผลการคัดเลือก (สาธารณะ) — แสดงเลขที่ใบสมัครและชื่อแบบปกปิดนามสกุล เฉพาะผู้ผ่านและสำรอง
require __DIR__ . '/app/bootstrap.php';
$published = rows('SELECT * FROM programs WHERE active=1 AND results_published_at IS NOT NULL AND results_published_at <= NOW() ORDER BY sort_order, id');
$pid = (int)($_GET['program'] ?? ($published[0]['id'] ?? 0));
$prog = null;
foreach ($published as $p) if ((int)$p['id'] === $pid) $prog = $p;

$list = [];
if ($prog && cfg('results.public_list', true)) {
    $list = rows('SELECT app_no, prefix, first_name, last_name, result, result_rank FROM applications
                  WHERE program_id=? AND result IN ("passed","reserve") AND status="approved"
                  ORDER BY result="passed" DESC, COALESCE(result_rank, 999999), app_no', [$prog['id']]);
}
$pageTitle = t('ประกาศผลการคัดเลือก', 'Selection results');
require __DIR__ . '/partials/header.php';
?>
<div class="max-w-4xl mx-auto px-4 py-8">
  <h2 class="text-2xl font-bold text-maroon"><?= e(t('ประกาศผลการคัดเลือกเข้าศึกษา ปีการศึกษา ๒๕๗๐', 'Admission results, academic year 2027 (B.E. 2570)')) ?></h2>
  <p class="text-muted mb-5"><?= e(t('ผู้สมัครทุกคนสามารถเข้าสู่ระบบเพื่อดูผลของตนเองได้ที่หน้า “สถานะการสมัครของฉัน” (รวมถึงผู้ที่ไม่ผ่านการคัดเลือก)', 'All applicants can sign in to see their own result on the “My application status” page (including those who were not selected).')) ?></p>

  <?php if (!$published): ?>
    <div class="<?= CARD_CLS ?> text-center text-muted py-10"><?= e(t('ยังไม่มีการประกาศผล กรุณาติดตามประกาศอีกครั้ง', 'Results have not been announced yet. Please check back later.')) ?></div>
  <?php else: ?>
    <form method="get" class="flex flex-wrap items-center gap-3 mb-4">
      <label class="font-semibold" for="program"><?= e(t('สาขาวิชา', 'Programme')) ?></label>
      <select id="program" name="program" class="<?= INPUT_CLS ?> !w-auto" onchange="this.form.submit()">
        <?php foreach ($published as $p): ?><option value="<?= $p['id'] ?>" <?= $prog && (int)$p['id'] === (int)$prog['id'] ? 'selected' : '' ?>><?= e(level_label($p['level']) . ' · ' . prog_name($p)) ?></option><?php endforeach; ?>
      </select>
      <input id="q" class="<?= INPUT_CLS ?> !w-64" type="search" placeholder="<?= e(t('ค้นหาเลขที่ใบสมัคร/ชื่อ', 'Search by application no. / name')) ?>" style="margin-left:auto">
    </form>
    <?php if ($prog): ?>
      <p class="text-sm text-muted mb-2"><?= e(t('ประกาศเมื่อ ', 'Announced on ')) ?><?= e(thai_date($prog['results_published_at'], true)) ?> · <?= e(level_label($prog['level']) . ' · ' . prog_name($prog)) ?></p>
      <div class="overflow-x-auto bg-white border border-line rounded-2xl" id="rt">
        <table class="w-full min-w-[520px] text-left">
          <thead class="bg-[#F6E9EF] text-maroon"><tr><th class="p-3 w-16"><?= e(t('ที่', 'No.')) ?></th><th class="p-3"><?= e(t('เลขที่ใบสมัคร', 'Application no.')) ?></th><th class="p-3"><?= e(t('ชื่อ-สกุล', 'Name')) ?></th><th class="p-3"><?= e(t('ผล', 'Result')) ?></th></tr></thead>
          <tbody>
            <?php foreach ($list as $i => $r): ?>
              <tr class="border-t border-line"><td class="p-3"><?= $i + 1 ?></td><td class="p-3 font-bold"><?= e($r['app_no']) ?></td>
                <td class="p-3"><?= e(mask_name($r['prefix'] . (preg_match('/^[A-Za-z]/', $r['prefix']) ? ' ' : ''), $r['first_name'], $r['last_name'])) ?></td><td class="p-3"><?= result_badge($r['result'], $r['result_rank'] ? (int)$r['result_rank'] : null) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$list): ?><tr><td colspan="4" class="p-8 text-center text-muted"><?= e(t('ไม่มีรายชื่อแสดงสาธารณะ — โปรดเข้าสู่ระบบเพื่อดูผลของท่าน', 'No names are shown publicly — please sign in to see your result.')) ?></td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <p class="mt-4 text-sm text-muted"><?= e(t('ข้อมูลในประกาศนี้เผยแพร่เท่าที่จำเป็น ชื่อสกุลถูกปกปิดบางส่วนเพื่อคุ้มครองข้อมูลส่วนบุคคล', 'Only the necessary information is published here. Surnames are partly masked to protect personal data.')) ?></p>
    <?php endif; ?>
  <?php endif; ?>
</div>
<script>
document.getElementById('q')&&document.getElementById('q').addEventListener('input',function(e){
  var q=e.target.value.trim().toLowerCase();document.querySelectorAll('#rt tbody tr').forEach(function(tr){tr.style.display=tr.textContent.toLowerCase().indexOf(q)>-1?'':'none'})});
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>

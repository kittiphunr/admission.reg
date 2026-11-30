<?php
require dirname(__DIR__) . '/app/bootstrap.php';
$admin = require_admin();
$adminArea = true;

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$app = row('SELECT a.*, u.email, u.full_name AS acct_name, p.name AS program_name, p.faculty
            FROM applications a JOIN users u ON u.id=a.user_id LEFT JOIN programs p ON p.id=a.program_id WHERE a.id=? AND a.status<>"draft"', [$id]);
if (!$app) { flash('error', 'ไม่พบใบสมัคร'); redirect('admin/index.php'); }

if (is_post()) {
    csrf_check();
    $new = post('status');
    $note = mb_substr(post('note'), 0, 2000);
    if (!in_array($new, ['pending', 'approved', 'revision', 'rejected'], true)) {
        flash('error', 'สถานะไม่ถูกต้อง');
    } elseif (in_array($new, ['revision', 'rejected'], true) && $note === '') {
        flash('warning', 'กรุณาระบุข้อความถึงผู้สมัคร (เหตุผล/สิ่งที่ต้องแก้ไข) สำหรับสถานะนี้');
    } elseif ($new === $app['status'] && $note === '') {
        flash('info', 'สถานะไม่เปลี่ยนแปลง');
    } else {
        q('UPDATE applications SET status=?, updated_at=? WHERE id=?', [$new, now(), $app['id']]);
        if ($new !== 'approved' && $app['exam_session_id']) q('UPDATE applications SET exam_session_id=NULL, exam_seat=NULL, exam_notified_at=NULL WHERE id=?', [$app['id']]);   // เปลี่ยนสถานะออกจาก “ผ่าน” → ถอนรอบสอบ
        q('INSERT INTO status_history (application_id, status, note, admin_id, created_at) VALUES (?,?,?,?,?)', [$app['id'], $new, $note ?: null, $admin['id'], now()]);
        audit('set_status', "app {$app['id']} {$app['status']}→$new");
        $fresh = row('SELECT * FROM applications WHERE id=?', [$app['id']]);
        [$s, $h, $t] = mail_status($fresh, $new, $note);
        $sent = !empty($_POST['notify']) ? send_mail($app['email'], $app['acct_name'], $s, $h, $t) : null;
        flash($sent === false ? 'warning' : 'success',
            'บันทึกสถานะ “' . STATUS_LABELS[$new] . '” แล้ว' . ($sent === null ? ' (ไม่ได้ส่งอีเมลแจ้งผู้สมัคร)' : ($sent ? ' และส่งอีเมลแจ้งผู้สมัครแล้ว' : ' แต่ส่งอีเมลไม่สำเร็จ โปรดตรวจสอบการตั้งค่าอีเมล')));
    }
    redirect('admin/view.php?id=' . $app['id']);
}

audit('view_app', 'app ' . $app['id']);
$nid = dec_value($app['national_id_enc']);
$history = rows('SELECT h.*, a.name AS admin_name FROM status_history h LEFT JOIN admin_users a ON a.id=h.admin_id WHERE h.application_id=? ORDER BY h.id DESC', [$app['id']]);

$pageTitle = 'ตรวจใบสมัคร ' . $app['app_no'];
require dirname(__DIR__) . '/partials/header.php';
$row = fn($k, $v) => '<dt class="text-muted">' . e($k) . '</dt><dd class="font-semibold">' . $v . '</dd>';
?>
<div class="max-w-5xl mx-auto px-4 py-8 space-y-5">
  <a href="<?= e(href('admin/index.php')) ?>" class="text-maroon underline"><?= icon('arrow-left') ?> กลับรายการ</a>
  <div class="flex flex-wrap items-center gap-3">
    <h2 class="text-2xl font-bold text-maroon"><?= e($app['app_no']) ?></h2><?= status_badge($app['status']) ?>
    <?php $needQr = true; ?><span class="ml-auto flex items-center gap-3"><?= app_barcode_tag($app, '150px', '30px', 'bc rounded border border-line') ?><?= app_qr_tag($app, '72px', 'qr rounded border border-line') ?></span>
  </div>

  <div class="grid md:grid-cols-2 gap-5">
    <section class="<?= CARD_CLS ?>">
      <h3 class="font-bold text-maroon mb-3">ข้อมูลผู้สมัคร</h3>
      <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2">
        <?= $row('ชื่อ-นามสกุล', e($app['prefix'] . $app['first_name'] . ' ' . $app['last_name'])) ?>
        <?php $fgn = ($app['applicant_type'] ?? 'thai') === 'foreign'; ?>
        <?= $row('ประเภทผู้สมัคร', $fgn ? '<span class="rounded-full bg-[#E1EDF8] text-[#1F5E8C] px-3 py-0.5 text-sm font-bold">ผู้สมัครต่างชาติ (International)</span>' : 'ผู้สมัครสัญชาติไทย') ?>
        <?php if ($fgn): ?>
          <?= $row('หนังสือเดินทาง', e(dec_value($app['passport_no'] ?? '')) . ' · หมดอายุ ' . e(thai_date($app['passport_expiry'] ?? null))) ?>
          <?= $row('ประเทศที่เกิด', e(trim(($app['birth_place'] ?? '') . ' ' . ($app['birth_country'] ?? '')))) ?>
          <?= $row('พำนักในไทย', !empty($app['in_thailand']) ? 'ใช่ · วีซ่า ' . e(($app['visa_type'] ?? '') . ' ' . ($app['visa_no'] ?? '') . ' (หมดอายุ ' . thai_date($app['visa_expiry'] ?? null) . ')') : 'ไม่ (อยู่ต่างประเทศ)') ?>
          <?= $row('ที่อยู่ประเทศบ้านเกิด', e(trim(($app['home_line'] ?? '') . ', ' . ($app['home_city'] ?? '') . ' ' . ($app['home_postal'] ?? '') . ', ' . ($app['home_country'] ?? ''), ' ,'))) ?>
          <?= $row('การศึกษาเดิม', e(trim(($app['prev_edu_level'] ?? '') . ' · ' . ($app['school'] ?? '') . ', ' . ($app['prev_country'] ?? '') . ' · ' . ($app['grad_year'] ?? '') . ' · ' . ($app['grade_text'] ?? '')))) ?>
          <?= $row('ภาษา', e('อังกฤษ: ' . ($app['english_test'] ?? '') . ' ' . ($app['english_score'] ?? '') . ' · ไทย: ' . ($app['thai_level'] ?? ''))) ?>
          <?= $row('แหล่งทุน', e(trim(($app['funding'] ?? '') . ' ' . ($app['sponsor_name'] ?? '')))) ?>
        <?php else: ?>
          <?= $row('เลขบัตร ปชช.', e(nid_format($nid))) ?>
        <?php endif; ?>
        <?= $row('วันเกิด', e(thai_date($app['birth_date']))) ?>
        <?= $row('โทรศัพท์', e($app['phone'])) ?>
        <?= $row('อีเมล', e($app['email'])) ?>
        <?= $row('ชื่อ (อังกฤษ)', e(trim(($app['name_en_first'] ?? '') . ' ' . ($app['name_en_last'] ?? '')))) ?>
        <?= $row('เพศ / สัญชาติ', e(($app['gender'] ?? '') . ' · ' . ($app['nationality'] ?? '') . ' · เชื้อชาติ' . ($app['ethnicity'] ?? '') . ' · ศาสนา' . ($app['religion'] ?? ''))) ?>
        <?php if (is_monk_prefix($app['prefix'])): ?><?= $row('ชื่อเดิม / บวชเมื่อ', e(trim(($app['lay_first_name'] ?? '') . ' ' . ($app['lay_last_name'] ?? '')) . ' · ' . thai_date($app['monk_ordain_date'] ?? null))) ?><?= $row('พระอุปัชฌาย์', e($app['monk_preceptor'] ?? '')) ?><?= $row('วัดที่จำพรรษา', e(trim(($app['monk_temple_addr'] ?? '') . ' ' . ($app['monk_temple_province'] ?? '')))) ?><?php $mxa = array_filter([option_label('naktham', (string)($app['naktham'] ?? '')), option_label('parian', (string)($app['parian'] ?? '')), option_label('nikaya', (string)($app['nikaya'] ?? ''))]); if ($mxa): ?><?= $row('วุฒิทางธรรม/นิกาย', e(implode(' · ', $mxa))) ?><?php endif; ?><?= $row('บรรพชิต', e('ฉายา ' . ($app['monk_name'] ?? '') . ' · วัด' . ($app['monk_temple'] ?? '') . ' · พรรษา ' . ($app['monk_vassa'] ?? '-'))) ?><?php foreach (monk_extra_rows($app) as $mr): ?><?= $row($mr[0], e($mr[1])) ?><?php endforeach; ?><?php endif; ?>
        <?= $row('กรุ๊ปเลือด / โรคประจำตัว', e(option_label('blood', (string)($app['blood_type'] ?? '')) . ' / ' . ($app['chronic_disease'] ?? ''))) ?>
        <?php if (!empty($app['line_id'])): ?><?= $row('LINE ID', e($app['line_id'])) ?><?php endif; ?>
        <?php if (!$fgn): ?><?= $row('ที่อยู่ตามทะเบียนบ้าน', e(address_compose(['line' => $app['reg_line'] ?? '', 'province' => $app['reg_province'] ?? '', 'district' => $app['reg_district'] ?? '', 'subdistrict' => $app['reg_subdistrict'] ?? '', 'zip' => $app['reg_zip'] ?? '']))) ?><?php endif; ?>
        <?= $row($fgn ? 'ที่พักในประเทศไทย' : 'ที่อยู่ปัจจุบัน', nl2br(e(($app['address'] ?? '') !== '' ? $app['address'] : '-'))) ?>
        <?php if (!empty($app['contact_name'])): ?><?= $row('ผู้ปกครอง/ผู้ติดต่อ', e($app['contact_name'] . ' (' . $app['contact_relation'] . ') · ' . $app['contact_phone'] . ($app['contact_email'] !== '' ? ' · ' . $app['contact_email'] : ''))) ?><?php endif; ?>
        <?= $row('บิดา / มารดา', e(($app['father_name'] ?? '') . ' / ' . ($app['mother_name'] ?? '') . (!empty($app['parent_phone']) ? ' · โทร ' . $app['parent_phone'] : ''))) ?>
        <?= $row('สถานศึกษา', e($app['school'])) ?>
        <?php if (!$fgn): ?><?= $row('GPA', e(number_format((float)$app['gpa'], 2))) ?><?= $row('วุฒิที่จบ / ปีที่จบ (พ.ศ.)', e(option_label('edu_level', (string)($app['prev_edu_level'] ?? '')) . ' · ' . (($app['grad_year'] ?? '') !== '' ? (int)$app['grad_year'] + 543 : '-'))) ?><?php endif; ?>
        <?php foreach (special_needs_rows($app) as $sr): ?><?= $row($sr[0], e($sr[1])) ?><?php endforeach; ?>
        <?= $row('เคยเปลี่ยนชื่อ/นามสกุล', $app['name_changed'] ? 'ใช่' : '<span class="text-muted font-normal">ไม่</span>') ?>
        <?= $row('สาขา', e($app['program_name'] . ' (' . $app['faculty'] . ')')) ?>
        <?= $row('ส่งเมื่อ', e(thai_date($app['submitted_at'], true))) ?>
        <?= $row('ยอมรับ PDPA', e(thai_date($app['consent_at'], true))) ?>
        <?= $row('รอบสอบ', $app['exam_session_id'] ? e((row('SELECT title FROM exam_sessions WHERE id=?', [$app['exam_session_id']])['title'] ?? '-') . ' · ที่นั่ง ' . $app['exam_seat']) : '<span class="text-muted font-normal">ยังไม่จัด</span>') ?>
        <?php if (fee_enabled('application')): $pr = latest_payment((int)$app['id'], 'application'); ?><?= $row('ค่าสมัคร', $pr ? pay_badge($pr['status']) : '<span class="text-muted font-normal">ยังไม่ชำระ</span>') ?><?php endif; ?>
        <?= $row('ผลคัดเลือก', $app['result'] ? result_badge($app['result'], $app['result_rank'] ? (int)$app['result_rank'] : null) : '<span class="text-muted font-normal">ยังไม่บันทึก</span>') ?>
      </dl>
    </section>

    <section class="<?= CARD_CLS ?>">
      <h3 class="font-bold text-maroon mb-3">เอกสารแนบ</h3>
      <div class="flex flex-wrap gap-2 mb-5">
        <a target="_blank" class="<?= BTN_CLS ?> !py-2 !px-4 text-sm" href="<?= e(href('admin/print.php?id=' . $app['id'])) ?>"><?= icon('printer') ?> พิมพ์ใบสมัคร</a>
        <?php foreach (app_doc_links($app) as [$dl, $dk]): $fu = href('file.php?a=' . $app['id'] . '&t=' . $dk); ?><span class="inline-flex"><a target="_blank" class="<?= BTN2_CLS ?> !py-2 !px-4 text-sm !rounded-r-none" href="<?= e($fu) ?>"><?= icon('file-text') ?> <?= e($dl) ?></a><button type="button" class="<?= BTN2_CLS ?> !py-2 !px-3 text-sm !rounded-l-none !border-l-0" data-preview="<?= e($fu) ?>" data-title="<?= e($dl) ?>" title="ดูตัวอย่างในหน้านี้" aria-label="ดูตัวอย่าง <?= e($dl) ?>"><?= icon('search') ?></button></span><?php endforeach; ?>
      </div>

      <?php $missing = []; foreach (application_docs(($app['applicant_type'] ?? 'thai') === 'foreign' ? 'foreign' : 'thai') as $d) if ($d['col'] && doc_required($d, $app['prefix'], (bool)$app['name_changed'], !empty($app['in_thailand'])) && empty($app[$d['col']])) $missing[] = $d['label']; ?>
      <?php if ($missing): ?><p class="mb-4 rounded-lg border-l-8 border-saffron bg-[#FFF5DB] p-3 text-sm"><b>เอกสารที่ยังไม่ได้แนบ:</b> <?= e(implode(' · ', $missing)) ?> <span class="text-muted">(ใบสมัครที่ส่งก่อนเพิ่มรายการเอกสารใหม่อาจยังไม่มี — ส่งกลับให้แก้ไขได้)</span></p><?php endif; ?>
      <h3 class="font-bold text-maroon mb-2">เปลี่ยนสถานะ / แจ้งผู้สมัคร</h3>
      <form method="post" class="space-y-3" data-lock>
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $app['id'] ?>">
        <select name="status" aria-label="สถานะใบสมัคร" class="<?= INPUT_CLS ?>">
          <?php foreach (['pending', 'approved', 'revision', 'rejected'] as $s): ?>
            <option value="<?= $s ?>" <?= $app['status'] === $s ? 'selected' : '' ?>><?= e(STATUS_LABELS[$s]) ?></option><?php endforeach; ?>
        </select>
        <textarea name="note" rows="4" class="<?= INPUT_CLS ?>" placeholder="ข้อความถึงผู้สมัคร (บังคับเมื่อเลือก ‘ต้องแก้ไขเอกสาร’ หรือ ‘ไม่ผ่านคุณสมบัติ’)"></textarea>
        <label class="flex gap-2 items-center"><input type="checkbox" name="notify" value="1" checked class="h-5 w-5 accent-[#B0006A]"> ส่งอีเมลแจ้งผู้สมัคร</label>
        <button type="submit" class="<?= BTN_CLS ?>" data-confirm="บันทึกสถานะและแจ้งผู้สมัคร?" data-confirm-text="หากติ๊ก ‘ส่งอีเมล’ ผู้สมัครจะได้รับอีเมลทันที" data-confirm-yes="บันทึก">บันทึก</button>
      </form>
    </section>
  </div>

  <section class="<?= CARD_CLS ?>">
    <h3 class="font-bold text-maroon mb-3">ประวัติ</h3>
    <ul class="space-y-3">
      <?php foreach ($history as $h): ?>
        <li><?= status_badge($h['status']) ?> <span class="text-sm text-muted"><?= e(thai_date($h['created_at'], true)) ?> · <?= e($h['admin_name'] ?? 'ผู้สมัคร') ?></span>
          <?php if ($h['note']): ?><p class="text-sm whitespace-pre-line mt-1"><?= e($h['note']) ?></p><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
<script src="<?= e(href('assets/js/doc-preview.js')) ?>" data-pdfjs="<?= e(href('assets/vendor/pdfjs/pdf.min.js')) ?>" data-worker="<?= e(href('assets/vendor/pdfjs/pdf.worker.min.js')) ?>"></script>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

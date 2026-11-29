<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
$adminArea = true;

/** อ่านตัวเลขบาทจากช่องกรอก: ว่าง/“-” = null (ไม่เก็บ), ผิดรูป = false */
function fees_num(string $s)
{
    $s = trim(str_replace([',', ' '], '', $s));
    if ($s === '' || $s === '-') return null;
    return ctype_digit($s) && strlen($s) <= 8 ? (int)$s : false;
}
/** เก็บฉบับใหม่ลงฐานข้อมูล (ฉบับเก่าคงอยู่เป็นประวัติ) */
function fees_store(array $data, string $note): int
{
    q('INSERT INTO fee_revisions (data, note, admin_id, created_at) VALUES (?,?,?,NOW())', [json_encode($data, JSON_UNESCAPED_UNICODE), mb_substr($note, 0, 190), current_admin()['id'] ?? null]);
    return (int)db()->lastInsertId();
}

$feeNow = fee_data();
if (is_post()) {
    csrf_check();
    $act = post('act', 'save');
    if ($act === 'pay_save' || $act === 'pay_reset') {
        if ($act === 'pay_reset') { q('DELETE FROM settings WHERE k=?', ['payment']); audit('payment_reset'); flash('success', 'ใช้ค่าการชำระเงินจากไฟล์ config.php แล้ว'); redirect('admin/fees.php#payment'); }
        $v = []; $errs = [];
        foreach (['application_fee' => 'ค่าสมัครสอบ', 'enrollment_fee' => 'ค่าธรรมเนียมแรกเข้า'] as $k => $lb) {
            $x = str_replace([',', ' '], '', post($k));
            if ($x === '') $x = '0';
            if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $x)) $errs[] = "$lb ต้องเป็นตัวเลขบาท (ทศนิยมไม่เกิน 2 ตำแหน่ง, 0 = ไม่เก็บ)"; else $v[$k] = (float)$x;
        }
        foreach (['bank_name' => 190, 'account_name' => 190, 'account_no' => 40, 'note' => 500, 'note_en' => 500] as $k => $max) $v[$k] = mb_substr(post($k), 0, $max);
        $pp = preg_replace('/\D/', '', post('promptpay_id'));
        if ($pp !== '' && !in_array(strlen($pp), [10, 13], true)) $errs[] = 'พร้อมเพย์ต้องเป็นเบอร์โทร 10 หลัก หรือเลข 13 หลัก (เว้นว่าง = ไม่แสดง QR)'; else $v['promptpay_id'] = $pp;
        if (($v['application_fee'] ?? 0) > 0 || ($v['enrollment_fee'] ?? 0) > 0) { if ($v['account_no'] === '' && $v['promptpay_id'] === '') $errs[] = 'เมื่อเก็บค่าใช้จ่าย ต้องมีเลขที่บัญชีหรือพร้อมเพย์อย่างน้อยหนึ่งอย่าง'; }
        if ($errs) flash('error', implode("\n", $errs));
        else {
            q('REPLACE INTO settings (k, v, admin_id, updated_at) VALUES (?,?,?,NOW())', ['payment', json_encode($v, JSON_UNESCAPED_UNICODE), current_admin()['id'] ?? null]);
            audit('payment_save', 'app=' . $v['application_fee'] . ' enroll=' . $v['enrollment_fee']); flash('success', 'บันทึกค่าสมัครสอบและบัญชีรับชำระแล้ว · มีผลทันที');
        }
        redirect('admin/fees.php#payment');
    }
    if ($act === 'reset') {
        $id = fees_store(fee_defaults(), 'คืนค่าเริ่มต้น');
        audit('fees_reset', "rev #$id"); flash('success', 'คืนค่าธรรมเนียมเป็นค่าเริ่มต้นแล้ว');
    } elseif ($act === 'restore') {
        $r = row('SELECT id, data FROM fee_revisions WHERE id=?', [(int)post('id')]);
        $d = $r ? json_decode($r['data'], true) : null;
        if (!is_array($d) || fee_validate($d)) flash('error', 'ไม่พบฉบับที่ต้องการ หรือข้อมูลของฉบับนั้นไม่ถูกต้อง');
        else { $id = fees_store($d, 'คืนค่าจากฉบับ #' . $r['id']); audit('fees_restore', "rev #$id from #" . $r['id']); flash('success', 'คืนค่าจากฉบับ #' . $r['id'] . ' แล้ว'); }
    } else {
        $new = $feeNow; $errs = []; $warn = [];
        foreach ($feeNow as $k => $g) {
            $in = $_POST['g'][$k] ?? [];
            $rows = [];
            foreach (is_array($in) ? $in : [] as $x) {
                if (!is_array($x)) continue;
                $s = fn(string $f) => mb_substr(trim((string)($x[$f] ?? '')), 0, 190);
                if ($s('program') === '' && $s('faculty') === '' && $s('program_en') === '') continue;   // แถวว่าง ข้าม
                $r = ['faculty' => $s('faculty'), 'faculty_en' => $s('faculty_en') ?: $s('faculty'), 'program' => $s('program'), 'program_en' => $s('program_en') ?: $s('program'),
                      'match' => [$g['level'], $s('match') ?: preg_replace('/^สาขาวิชา/u', '', $s('program'))]];
                $lbl = $g['title'] . ' · ' . ($r['program'] ?: 'แถวที่ ' . (count($rows) + 1));
                $n = function (string $f, bool $req = false) use ($x, &$errs, $lbl) {
                    $v = fees_num((string)($x[$f] ?? ''));
                    if ($v === false) { $errs[] = "$lbl: ช่อง “$f” ต้องเป็นจำนวนเต็มบาท (ไม่เกิน 8 หลัก)"; return null; }
                    if ($v === null && $req) { $errs[] = "$lbl: ต้องกรอกช่อง “$f”"; }
                    return $v;
                };
                if ($g['kind'] === 'bachelor') {
                    foreach (['term', 'summer', 'total'] as $f) $r[$f] = [$n($f . '_m'), $n($f . '_l')];
                    if (!empty($x['single'])) $r['single'] = true;
                } else {
                    $r['terms'] = $n('terms', true); $r['per_term'] = $n('per_term', true);
                    if ($g['kind'] === 'doctor') $r['thesis'] = $n('thesis');
                    $r['total'] = $n('total', true);
                    if ($r['terms'] !== null && $r['per_term'] !== null && $r['total'] !== null && $r['terms'] * $r['per_term'] + (int)($r['thesis'] ?? 0) !== $r['total'])
                        $warn[] = "$lbl: ยอดรวม " . number_format($r['total']) . ' ไม่เท่ากับ ภาคการศึกษา × ละ' . (isset($r['thesis']) ? ' + วิทยานิพนธ์' : '') . ' = ' . number_format($r['terms'] * $r['per_term'] + (int)($r['thesis'] ?? 0));
                }
                $rows[] = $r;
            }
            if (!$rows) $errs[] = $g['title'] . ': ต้องมีอย่างน้อย 1 แถว';
            $new[$k]['rows'] = $rows;
        }
        if (!$errs) $errs = fee_validate($new);
        if ($errs) flash('error', implode("\n", array_slice($errs, 0, 6)));
        elseif (json_encode($new) === json_encode($feeNow)) flash('info', 'ไม่มีการเปลี่ยนแปลง');
        else {
            $id = fees_store($new, post('note'));
            audit('fees_save', "rev #$id"); flash('success', 'บันทึกค่าธรรมเนียมแล้ว (ฉบับ #' . $id . ') · หน้าค่าธรรมเนียมสำหรับผู้สมัครอัปเดตทันที');
            foreach ($warn as $w) flash('warning', $w);
        }
    }
    redirect('admin/fees.php');
}

$revs = rows('SELECT r.id, r.note, r.created_at, a.name AS admin_name FROM fee_revisions r LEFT JOIN admin_users a ON a.id=r.admin_id ORDER BY r.id DESC LIMIT 15');
$now = fee_current_revision(); $payOverride = cfg_payment_override() !== [];
$pageTitle = 'แก้ไขค่าธรรมเนียม';
require dirname(__DIR__) . '/partials/header.php';

$num = fn($v) => $v === null ? '' : (string)$v;
$in = fn(string $name, $val, string $cls = '', string $ph = '', string $label = '') => '<input class="' . INPUT_CLS . ' ' . $cls . '" name="' . e($name) . '" value="' . e((string)$val) . '"' . ($ph !== '' ? ' placeholder="' . e($ph) . '"' : '') . ($label !== '' ? ' aria-label="' . e($label) . '"' : '') . '>';
$numIn = fn(string $name, $val, string $label) => '<input class="' . INPUT_CLS . ' text-right tabular-nums !px-2" inputmode="numeric" autocomplete="off" name="' . e($name) . '" value="' . e($val === null ? '' : number_format((int)$val, 0, '', '')) . '" placeholder="-" aria-label="' . e($label) . '">';
/** แถวแก้ไขหนึ่งแถว ($i = ดัชนี หรือ "__I__" สำหรับแม่แบบแถวใหม่) */
$rowHtml = function (string $k, array $g, array $r, $i) use ($in, $numIn): string {
    $p = "g[$k][$i]";
    $h = '<div class="fee-row rounded-xl border border-line p-3 space-y-3 bg-[#FFFBFD]"><div class="grid sm:grid-cols-4 gap-2">'
        . '<div>' . $in("{$p}[faculty]", $r['faculty'] ?? '', '', 'คณะ', 'คณะ') . '</div><div>' . $in("{$p}[faculty_en]", $r['faculty_en'] ?? '', '', 'Faculty', 'Faculty') . '</div>'
        . '<div>' . $in("{$p}[program]", $r['program'] ?? '', 'font-semibold', 'สาขาวิชา', 'สาขาวิชา') . '</div><div>' . $in("{$p}[program_en]", $r['program_en'] ?? '', '', 'Programme', 'Programme') . '</div>'
        . '<div class="sm:col-span-2"><label class="text-xs text-muted">ชื่อสาขาในระบบที่จับคู่ (ไม่รวมคำว่า “สาขาวิชา”) · เว้นว่าง = ใช้ชื่อสาขาข้างบน</label>' . $in("{$p}[match]", $r['match'][1] ?? '', '', '', 'ชื่อสาขาที่จับคู่') . '</div></div>';
    if ($g['kind'] === 'bachelor') {
        $h .= '<div class="grid grid-cols-2 sm:grid-cols-6 gap-2 text-xs text-muted">';
        foreach ([['term', 'ภาคละ'], ['summer', 'ภาคฤดูร้อน'], ['total', 'รวมตลอดหลักสูตร']] as [$f, $lb])
            foreach ([0 => 'บรรพชิต', 1 => 'คฤหัสถ์'] as $j => $who)
                $h .= '<div><label>' . $lb . ' · ' . $who . '</label>' . $numIn("{$p}[{$f}_" . ($j ? 'l' : 'm') . ']', $r[$f][$j] ?? null, "$lb $who") . '</div>';
        $h .= '</div><label class="flex gap-2 items-center text-sm"><input type="checkbox" name="' . $p . '[single]" value="1" ' . (!empty($r['single']) ? 'checked' : '') . ' class="h-5 w-5 accent-[#B0006A]"> แสดงอัตราเดียว (ไม่แยกบรรพชิต/คฤหัสถ์)</label>';
    } else {
        $h .= '<div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs text-muted">'
            . '<div><label>จำนวนภาคการศึกษา</label>' . $numIn("{$p}[terms]", $r['terms'] ?? null, 'จำนวนภาคการศึกษา') . '</div>'
            . '<div><label>ภาคการศึกษาละ (บาท)</label>' . $numIn("{$p}[per_term]", $r['per_term'] ?? null, 'ภาคการศึกษาละ') . '</div>'
            . ($g['kind'] === 'doctor' ? '<div><label>วิทยานิพนธ์ (บาท)</label>' . $numIn("{$p}[thesis]", $r['thesis'] ?? null, 'วิทยานิพนธ์') . '</div>' : '')
            . '<div><label>รวมตลอดหลักสูตร (บาท)</label>' . $numIn("{$p}[total]", $r['total'] ?? null, 'รวมตลอดหลักสูตร') . '</div></div>';
    }
    return $h . '<div class="text-right"><button type="button" class="fee-del text-sm font-semibold text-red-700 hover:underline px-3 min-h-[44px]">' . icon('trash-2') . ' ลบแถวนี้</button></div></div>';
};
?>
<div class="max-w-5xl mx-auto px-4 py-8 space-y-5">
  <h2 class="text-2xl font-bold text-maroon">ค่าธรรมเนียมการศึกษา</h2>
  <p class="text-muted">แก้ตัวเลข เพิ่ม/ลบแถว และชื่อสาขา/คณะ (ไทย–อังกฤษ; คณะเว้นว่างได้ = ต่อจากแถวบน) ของตารางที่แสดงในหน้า “ค่าธรรมเนียม” หน้าแรก และกล่องค่าใช้จ่ายในฟอร์มสมัคร · ช่องว่างหรือ “-” = ไม่เก็บ/ไม่มีรายการ · ทุกครั้งที่บันทึกจะเก็บเป็นฉบับใหม่ ย้อนกลับได้ด้านล่าง ·
    <?= $now ? 'ฉบับที่ใช้อยู่: <b>#' . (int)$now['id'] . '</b> (' . e($now['created_at']) . ')' : 'ขณะนี้ใช้ <b>ค่าเริ่มต้น</b> จากประกาศมหาวิทยาลัย' ?></p>
  <form method="post" class="space-y-5" data-lock>
    <?= csrf_field() ?><input type="hidden" name="act" value="save">
    <?php foreach ($feeNow as $k => $g): ?>
      <section class="<?= CARD_CLS ?> space-y-3" data-group="<?= e($k) ?>">
        <h3 class="font-bold text-maroon"><?= e($g['title']) ?></h3>
        <div class="fee-rows space-y-3">
          <?php foreach (array_values($g['rows']) as $i => $r) echo $rowHtml($k, $g, $r, $i); ?>
        </div>
        <template class="fee-tpl"><?= $rowHtml($k, $g, [], '__I__') ?></template>
        <button type="button" class="fee-add <?= BTN_CLS ?> !py-2 !bg-white !text-maroon border border-maroon hover:!bg-[#F6E9EF]"><?= icon('plus') ?> เพิ่มแถว</button>
      </section>
    <?php endforeach; ?>
    <div class="<?= CARD_CLS ?> flex flex-wrap gap-3 items-end">
      <div class="grow min-w-[16rem]"><label class="text-sm font-semibold" for="fee-note">บันทึกการแก้ไข (ไม่บังคับ)</label><input id="fee-note" class="<?= INPUT_CLS ?>" name="note" maxlength="190" placeholder="เช่น ปรับตามประกาศฉบับที่ ๒"></div>
      <button class="<?= BTN_CLS ?>">บันทึกค่าธรรมเนียม</button>
    </div>
  </form>

  <form method="post" id="payment" class="<?= CARD_CLS ?> space-y-4 scroll-mt-4" data-lock>
    <?= csrf_field() ?><input type="hidden" name="act" value="pay_save">
    <h3 class="font-bold text-maroon">ค่าสมัครสอบ ค่าแรกเข้า และบัญชีรับชำระ</h3>
    <p class="text-sm text-muted">ใส่ 0 = ไม่เก็บค่านั้น (ถ้าเก็บค่าสมัครสอบ ผู้สมัครต้องชำระก่อนจึงจะถูกจัดรอบสอบ) · มีผลทันทีกับหน้าชำระเงิน อีเมล และใบสมัครที่พิมพ์ · ค่าที่แก้ที่นี่ใช้แทนค่าใน <code>config/config.php</code><?= $payOverride ? '' : ' (ขณะนี้ยังใช้ค่าจากไฟล์นั้น)' ?></p>
    <div class="grid sm:grid-cols-2 gap-3">
      <div><label class="text-sm font-semibold" for="p-app">ค่าสมัครสอบ (บาท)</label><input id="p-app" class="<?= INPUT_CLS ?> text-right tabular-nums" name="application_fee" inputmode="decimal" autocomplete="off" value="<?= e((string)(float)cfg('payment.application_fee', 0)) ?>"></div>
      <div><label class="text-sm font-semibold" for="p-enr">ค่าธรรมเนียมแรกเข้า/ลงทะเบียน ตอนรายงานตัว (บาท)</label><input id="p-enr" class="<?= INPUT_CLS ?> text-right tabular-nums" name="enrollment_fee" inputmode="decimal" autocomplete="off" value="<?= e((string)(float)cfg('payment.enrollment_fee', 0)) ?>"></div>
      <div><label class="text-sm font-semibold" for="p-bank">ธนาคาร</label><input id="p-bank" class="<?= INPUT_CLS ?>" name="bank_name" maxlength="190" value="<?= e((string)cfg('payment.bank_name', '')) ?>"></div>
      <div><label class="text-sm font-semibold" for="p-acn">เลขที่บัญชี</label><input id="p-acn" class="<?= INPUT_CLS ?>" name="account_no" maxlength="40" inputmode="numeric" autocomplete="off" value="<?= e((string)cfg('payment.account_no', '')) ?>"></div>
      <div class="sm:col-span-2"><label class="text-sm font-semibold" for="p-acname">ชื่อบัญชี</label><input id="p-acname" class="<?= INPUT_CLS ?>" name="account_name" maxlength="190" value="<?= e((string)cfg('payment.account_name', '')) ?>"></div>
      <div class="sm:col-span-2"><label class="text-sm font-semibold" for="p-pp">พร้อมเพย์ (เบอร์โทร 10 หลัก / เลข 13 หลัก · เว้นว่าง = ไม่แสดง QR)</label><input id="p-pp" class="<?= INPUT_CLS ?>" name="promptpay_id" maxlength="20" inputmode="numeric" autocomplete="off" value="<?= e((string)cfg('payment.promptpay_id', '')) ?>"></div>
      <div><label class="text-sm font-semibold" for="p-note">ข้อความเพิ่มเติมในหน้าชำระเงิน</label><textarea id="p-note" class="<?= INPUT_CLS ?>" rows="2" name="note" maxlength="500"><?= e((string)cfg('payment.note', '')) ?></textarea></div>
      <div><label class="text-sm font-semibold" for="p-note-en">ข้อความเดียวกันเป็นภาษาอังกฤษ (ไม่บังคับ)</label><textarea id="p-note-en" class="<?= INPUT_CLS ?>" rows="2" name="note_en" maxlength="500"><?= e((string)cfg('payment.note_en', '')) ?></textarea></div>
    </div>
    <div class="flex flex-wrap gap-3 items-center"><button class="<?= BTN_CLS ?>">บันทึกการชำระเงิน</button>
      <?php if ($payOverride): ?><button form="payReset" class="text-sm font-semibold text-red-700 hover:underline px-3 min-h-[44px]" data-confirm="ยกเลิกค่าที่แก้ในหลังบ้าน แล้วกลับไปใช้ค่าใน config.php?">กลับไปใช้ค่าใน config.php</button><?php endif; ?></div>
  </form>
  <form method="post" id="payReset" data-lock><?= csrf_field() ?><input type="hidden" name="act" value="pay_reset"></form>

  <div class="<?= CARD_CLS ?> space-y-3">
    <h3 class="font-bold text-maroon">ประวัติการแก้ไข</h3>
    <?php if (!$revs): ?><p class="text-muted">ยังไม่เคยแก้ไข (ใช้ค่าเริ่มต้น)</p><?php endif; ?>
    <?php foreach ($revs as $r): ?>
      <form method="post" class="flex flex-wrap items-center gap-3 border-b border-line pb-2 last:border-0" data-lock>
        <?= csrf_field() ?><input type="hidden" name="act" value="restore"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <span class="font-semibold">#<?= (int)$r['id'] ?><?= $now && (int)$now['id'] === (int)$r['id'] ? ' <span class="text-xs rounded bg-[#F6E9EF] text-maroon px-2 py-0.5">ใช้อยู่</span>' : '' ?></span>
        <span class="text-sm text-muted"><?= e($r['created_at']) ?> · <?= e($r['admin_name'] ?? '-') ?><?= $r['note'] ? ' · ' . e($r['note']) : '' ?></span>
        <?php if (!$now || (int)$now['id'] !== (int)$r['id']): ?><button class="ml-auto text-sm font-semibold text-maroon hover:underline px-3 min-h-[44px]" data-confirm="คืนค่าจากฉบับ #<?= (int)$r['id'] ?> (จะบันทึกเป็นฉบับใหม่)?">คืนค่าจากฉบับนี้</button><?php endif; ?>
      </form>
    <?php endforeach; ?>
    <form method="post" data-lock><?= csrf_field() ?><input type="hidden" name="act" value="reset">
      <button class="text-sm font-semibold text-red-700 hover:underline px-3 min-h-[44px]" data-confirm="คืนค่าธรรมเนียมทั้งหมดเป็นค่าเริ่มต้นตามประกาศ? (ฉบับปัจจุบันยังเก็บในประวัติ)">คืนเป็นค่าเริ่มต้นตามประกาศ</button></form>
  </div>
</div>
<script>
(function(){
  var n=1000;
  document.querySelectorAll('[data-group]').forEach(function(sec){
    var rows=sec.querySelector('.fee-rows'), tpl=sec.querySelector('.fee-tpl');
    sec.querySelector('.fee-add').addEventListener('click',function(){
      var d=document.createElement('div'); d.innerHTML=tpl.innerHTML.replace(/__I__/g,String(n++));
      var r=d.firstElementChild; rows.appendChild(r); var f=r.querySelector('input'); if(f) f.focus();
    });
    sec.addEventListener('click',function(e){
      var b=e.target.closest('.fee-del'); if(!b) return;
      var r=b.closest('.fee-row'); if(rows.children.length<=1){ if(window.Swal) Swal.fire({icon:'warning',text:'ต้องมีอย่างน้อย 1 แถวในแต่ละตาราง'}); return; }
      r.remove();
    });
  });
})();
</script>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

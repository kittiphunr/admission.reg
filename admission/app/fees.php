<?php
// ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐ — ตามประกาศมหาวิทยาลัย (ตารางอัตราค่าธรรมเนียมการศึกษา)
// ค่าเริ่มต้นอยู่ในไฟล์นี้ (fee_defaults) · ผู้ดูแลแก้ไขได้ที่ admin/fees.php (เก็บในตาราง fee_revisions) · ใช้ที่: หน้า fees.php, ส่วนสรุปในหน้าแรก และกล่องค่าใช้จ่ายในฟอร์มสมัครอ่านจากข้อมูลชุดนี้
// หมายเหตุ: เป็นค่าธรรมเนียมการศึกษา "ไม่รวม" ค่าสมัครสอบ/ค่าแรกเข้า (ตั้งที่ payment.* ใน config และแจ้งในหน้าชำระเงิน)
//   null = “-” (ไม่มีรายการ/ไม่เก็บ ตามตารางประกาศ)

/**
 * ระดับปริญญาตรี: แต่ละแถว = [คณะ, สาขาวิชา, ภาคการศึกษาละ (บรรพชิต, คฤหัสถ์), ภาคฤดูร้อน (บรรพชิต, คฤหัสถ์), ตลอดหลักสูตร (บรรพชิต, คฤหัสถ์ — ถ้าตารางประกาศตัวเลขเดียวใส่ไว้ที่ lay และ monk = null, 'single' => true)]
 * 'match' = [ระดับในตาราง programs, ชื่อสาขาไม่รวมคำว่า “สาขาวิชา”] ใช้จับคู่กับสาขาที่เปิดรับสมัคร
 */
function fee_defaults(): array
{
    return [
        'bachelor_weekday' => [
            'title' => 'ระดับปริญญาตรี — ภาคปกติ (จันทร์–ศุกร์)', 'title_en' => "Bachelor's degree — Regular programme (Monday–Friday)", 'level' => 'ปริญญาตรี', 'kind' => 'bachelor',
            'rows' => [
                ['faculty' => 'พุทธศาสตร์', 'faculty_en' => 'Faculty of Buddhism', 'program' => 'พระพุทธศาสนา', 'program_en' => 'Buddhism', 'match' => ['ปริญญาตรี', 'พระพุทธศาสนา'], 'term' => [null, 1500], 'summer' => [null, null], 'total' => [null, 12000], 'single' => true],
                ['faculty' => 'สังคมศาสตร์', 'faculty_en' => 'Faculty of Social Sciences', 'program' => 'รัฐศาสตร์', 'program_en' => 'Political Science', 'match' => ['ปริญญาตรี', 'รัฐศาสตร์'], 'term' => [4500, 6000], 'summer' => [3000, 4000], 'total' => [33000, 44000]],
                ['faculty' => 'ครุศาสตร์', 'faculty_en' => 'Faculty of Education', 'program' => 'สังคมศึกษา', 'program_en' => 'Social Studies Education', 'match' => ['ปริญญาตรี', 'สังคมศึกษา'], 'term' => [4500, 6000], 'summer' => [3000, 4000], 'total' => [34500, 46000]],
                ['faculty' => 'ครุศาสตร์', 'faculty_en' => 'Faculty of Education', 'program' => 'การสอนภาษาอังกฤษ', 'program_en' => 'Teaching English', 'match' => ['ปริญญาตรี', 'การสอนภาษาอังกฤษ'], 'term' => [4500, 6000], 'summer' => [null, null], 'total' => [31500, 42000]],
            ],
        ],
        'bachelor_weekend' => [
            'title' => 'ระดับปริญญาตรี — ภาคพิเศษ (เสาร์–อาทิตย์)', 'title_en' => "Bachelor's degree — Special programme (Saturday–Sunday)", 'level' => 'ปริญญาตรี', 'kind' => 'bachelor',
            'rows' => [
                ['faculty' => 'สังคมศาสตร์', 'faculty_en' => 'Faculty of Social Sciences', 'program' => 'นิติศาสตร์ (4 ปี)', 'program_en' => 'Law (4-year programme)', 'match' => ['ปริญญาตรี', 'นิติศาสตร์'], 'term' => [6000, 6500], 'summer' => [6000, 6500], 'total' => [null, 65000], 'single' => true],
                ['faculty' => '', 'faculty_en' => '', 'program' => 'นิติศาสตร์ (เทียบโอน)', 'program_en' => 'Law (transfer students)', 'match' => ['ปริญญาตรี', 'นิติศาสตร์'], 'term' => [8000, 10000], 'summer' => [8000, 10000], 'total' => [null, 70000], 'single' => true],
                ['faculty' => '', 'faculty_en' => '', 'program' => 'รัฐศาสตร์ (4 ปี)', 'program_en' => 'Political Science (4-year programme)', 'match' => ['ปริญญาตรี', 'รัฐศาสตร์'], 'term' => [6500, 6500], 'summer' => [6500, 6500], 'total' => [null, 65000], 'single' => true],
                ['faculty' => '', 'faculty_en' => '', 'program' => 'รัฐศาสตร์ (เทียบโอน)', 'program_en' => 'Political Science (transfer students)', 'match' => ['ปริญญาตรี', 'รัฐศาสตร์'], 'term' => [7500, 7500], 'summer' => [7500, 7500], 'total' => [null, 52500], 'single' => true],
            ],
        ],
        'master' => [
            'title' => 'ระดับปริญญาโท', 'title_en' => "Master's degree", 'level' => 'ปริญญาโท', 'kind' => 'master',
            'rows' => [
                ['faculty' => 'บัณฑิตวิทยาลัย', 'faculty_en' => 'Graduate School', 'program' => 'พระพุทธมหาบัณฑิต', 'program_en' => 'Master of Arts in Buddhist Studies', 'match' => ['ปริญญาโท', 'พระพุทธศาสนา'], 'terms' => 4, 'per_term' => 10000, 'total' => 40000],
                ['faculty' => '', 'faculty_en' => '', 'program' => 'รัฐศาสตรมหาบัณฑิต', 'program_en' => 'Master of Political Science', 'match' => ['ปริญญาโท', 'รัฐศาสตร์'], 'terms' => 5, 'per_term' => 16000, 'total' => 80000],
            ],
        ],
        'doctor' => [
            'title' => 'ระดับปริญญาเอก', 'title_en' => "Doctoral degree", 'level' => 'ปริญญาเอก', 'kind' => 'doctor',
            'rows' => [
                ['faculty' => 'บัณฑิตวิทยาลัย', 'faculty_en' => 'Graduate School', 'program' => 'พระพุทธศาสตรดุษฎีบัณฑิต', 'program_en' => 'Doctor of Philosophy in Buddhist Studies', 'match' => ['ปริญญาเอก', 'พระพุทธศาสนา'], 'terms' => 6, 'per_term' => 28000, 'thesis' => 54000, 'total' => 222000],
            ],
        ],
    ];
}
/** ตรวจโครงสร้างข้อมูลค่าธรรมเนียม: คืนรายการข้อผิดพลาด (ว่าง = ใช้ได้) */
function fee_validate(array $d): array
{
    $err = []; $keys = ['bachelor_weekday', 'bachelor_weekend', 'master', 'doctor'];
    foreach ($keys as $k) {
        $g = $d[$k] ?? null;
        if (!is_array($g) || !isset($g['rows']) || !is_array($g['rows'])) { $err[] = "ไม่พบกลุ่ม $k"; continue; }
        foreach ($g['rows'] as $i => $r) {
            $n = $i + 1; $lbl = $g['title'] . " แถว $n";
            if (trim((string)($r['program'] ?? '')) === '') $err[] = "$lbl: ต้องระบุชื่อสาขาวิชา";
            $nums = $g['kind'] === 'bachelor' ? array_merge($r['term'] ?? [], $r['summer'] ?? [], $r['total'] ?? [])
                : [$r['terms'] ?? 0, $r['per_term'] ?? 0, $r['total'] ?? 0, $r['thesis'] ?? null];
            foreach ($nums as $v) if ($v !== null && (!is_int($v) || $v < 0 || $v > 10000000)) { $err[] = "$lbl: ตัวเลขต้องเป็นจำนวนเต็มบาท 0–10,000,000"; break; }
        }
    }
    return $err;
}
/** ข้อมูลค่าธรรมเนียมที่ใช้งานจริง = ฉบับแก้ไขล่าสุดในฐานข้อมูล (ถ้าไม่มี/ผิดรูป ใช้ค่าเริ่มต้น) */
function fee_data(): array
{
    static $cache = null;
    if ($cache !== null) return $cache;
    $cache = fee_defaults();
    try {
        $r = row('SELECT data FROM fee_revisions ORDER BY id DESC LIMIT 1');
        $d = $r ? json_decode((string)$r['data'], true) : null;
        if (is_array($d) && !fee_validate($d)) $cache = $d;
    } catch (Throwable $e) { /* ยังไม่มีตาราง: ใช้ค่าเริ่มต้น */ }
    return $cache;
}
/** ฉบับที่ใช้อยู่ (id, note, created_at) หรือ null เมื่อใช้ค่าเริ่มต้น */
function fee_current_revision(): ?array
{
    try { return row('SELECT r.id, r.note, r.created_at, a.name AS admin_name FROM fee_revisions r LEFT JOIN admin_users a ON a.id=r.admin_id ORDER BY r.id DESC LIMIT 1') ?: null; }
    catch (Throwable $e) { return null; }
}
function fee_baht($n): string { return $n === null ? '-' : number_format((float)$n); }
/** ชื่อกลุ่ม/สาขา/คณะ ตามภาษา (ข้อมูลภาษาอังกฤษอยู่ในคีย์ title_en / program_en / faculty_en) */
function fee_title(array $g): string { return t($g['title'], $g['title_en'] ?? $g['title']); }
function fee_prog(array $r): string { return t($r['program'], $r['program_en'] ?? $r['program']); }
function fee_faculty(array $r): string { return t($r['faculty'], $r['faculty_en'] ?? $r['faculty']); }
/** ตัวเลขตลอดหลักสูตรของแถวระดับปริญญาตรี เช่น “33,000 / 44,000” หรือ “12,000” */
function fee_total_text(array $r): string
{
    return !empty($r['single']) ? fee_baht($r['total'][1]) : fee_baht($r['total'][0]) . ' / ' . fee_baht($r['total'][1]);
}
/** แถวค่าธรรมเนียมที่ตรงกับสาขาที่เปิดรับ (ตาราง programs: level + name) คืน [[กลุ่ม, แถว], ...] */
function fee_rows_for_program(array $prog): array
{
    $name = trim(preg_replace('/^สาขาวิชา/u', '', (string)$prog['name'])); $out = [];
    foreach (fee_data() as $g) foreach ($g['rows'] as $r) if ($r['match'][0] === $prog['level'] && $r['match'][1] === $name) $out[] = [$g, $r];
    return $out;
}
/** ข้อความสรุปค่าใช้จ่ายของสาขา (บรรทัดต่อรายการ) สำหรับกล่องในฟอร์มสมัคร/ผู้สมัครอ่านเร็ว */
function fee_summary_lines(array $prog): array
{
    $lines = [];
    foreach (fee_rows_for_program($prog) as [$g, $r]) {
        $thb = t(' บาท', ' THB'); $per = t('ภาคการศึกษาละ ', 'Per semester: '); $all = t('ตลอดหลักสูตร ', 'Whole programme: '); $mk = t(' (บรรพชิต) / ', ' (monk) / '); $ly = t(' (คฤหัสถ์)', ' (lay)');
        if ($g['kind'] === 'bachelor') {
            $sched = str_contains($g['title'], 'เสาร์') ? t('ภาคพิเศษ (เสาร์–อาทิตย์)', 'Special programme (Saturday–Sunday)') : t('ภาคปกติ (จันทร์–ศุกร์)', 'Regular programme (Monday–Friday)');
            $pv = is_en() ? ($r['program_en'] ?? $r['program']) : $r['program'];
            $var = preg_match('/\(([^)]+)\)$/u', $pv, $m) ? ' · ' . $m[1] : '';
            $tm = $r['term']; $term = $tm[0] === null ? $per . fee_baht($tm[1]) . $thb : $per . fee_baht($tm[0]) . $thb . $mk . fee_baht($tm[1]) . $thb . $ly;
            $tot = !empty($r['single']) ? $all . fee_baht($r['total'][1]) . $thb : $all . fee_baht($r['total'][0]) . $thb . $mk . fee_baht($r['total'][1]) . $thb . $ly;
            $lines[] = $sched . $var . ': ' . $term . ' · ' . $tot;
        } elseif ($g['kind'] === 'master') {
            $lines[] = fee_prog($r) . ': ' . $r['terms'] . t(' ภาคการศึกษา ภาคการศึกษาละ ', ' semesters, per semester: ') . fee_baht($r['per_term']) . $thb . t(' · ตลอดหลักสูตร ', ' · whole programme: ') . fee_baht($r['total']) . $thb;
        } else {
            $lines[] = fee_prog($r) . ': ' . $r['terms'] . t(' ภาคการศึกษา ภาคการศึกษาละ ', ' semesters, per semester: ') . fee_baht($r['per_term']) . $thb . t(' + ค่าดุษฎีนิพนธ์ ', ' + dissertation fee ') . fee_baht($r['thesis']) . $thb . t(' · ตลอดหลักสูตร ', ' · whole programme: ') . fee_baht($r['total']) . $thb;
        }
    }
    return $lines;
}
/** ตารางค่าธรรมเนียมของกลุ่มหนึ่ง (HTML พร้อม Tailwind) */
function fee_table_html(array $g): string
{
    $th = 'border border-line px-3 py-2 text-center font-bold bg-[#F6E9EF] text-maroon-dk'; $td = 'border border-line px-3 py-2'; $n = $td . ' text-right tabular-nums';
    $cFac = t('คณะ', 'Faculty'); $cProg = t('สาขาวิชา', 'Programme'); $cTerm = t('ภาคการศึกษาละ (บาท)', 'Per semester (THB)'); $cSum = t('ภาคฤดูร้อน (บาท)', 'Summer semester (THB)'); $cAll = t('ตลอดหลักสูตร (บาท)', 'Whole programme (THB)');
    $cMonk = t('บรรพชิต', 'Monk'); $cLay = t('คฤหัสถ์', 'Lay');
    $h = '<div class="overflow-x-auto"><table class="w-full min-w-[40rem] border-collapse text-[0.95rem]"><caption class="sr-only">' . e(fee_title($g)) . '</caption>';
    if ($g['kind'] === 'bachelor') {
        $h .= '<thead><tr><th rowspan="2" class="' . $th . '">' . e($cFac) . '</th><th rowspan="2" class="' . $th . '">' . e($cProg) . '</th><th colspan="2" class="' . $th . '">' . e($cTerm) . '</th><th colspan="2" class="' . $th . '">' . e($cSum) . '</th><th rowspan="2" class="' . $th . '">' . e($cAll) . '<br><span class="font-normal text-xs">' . e($cMonk . ' / ' . $cLay) . '</span></th></tr>'
            . '<tr>' . str_repeat('<th class="' . $th . ' font-semibold">' . e($cMonk) . '</th><th class="' . $th . ' font-semibold">' . e($cLay) . '</th>', 2) . '</tr></thead><tbody>';
        foreach ($g['rows'] as $r)
            $h .= '<tr><td class="' . $td . '">' . e(fee_faculty($r)) . '</td><td class="' . $td . ' font-semibold">' . e(fee_prog($r)) . '</td><td class="' . $n . '">' . fee_baht($r['term'][0]) . '</td><td class="' . $n . '">' . fee_baht($r['term'][1]) . '</td><td class="' . $n . '">' . fee_baht($r['summer'][0]) . '</td><td class="' . $n . '">' . fee_baht($r['summer'][1]) . '</td><td class="' . $n . ' font-bold">' . fee_total_text($r) . '</td></tr>';
    } else {
        $doc = $g['kind'] === 'doctor';
        $h .= '<thead><tr><th class="' . $th . '">' . e($cFac) . '</th><th class="' . $th . '">' . e($cProg) . '</th><th class="' . $th . '">' . e(t('จำนวนภาคการศึกษา', 'Number of semesters')) . '</th><th class="' . $th . '">' . e($cTerm) . '</th>' . ($doc ? '<th class="' . $th . '">' . e(t('ค่าดุษฎีนิพนธ์ (บาท)', 'Dissertation fee (THB)')) . '</th>' : '') . '<th class="' . $th . '">' . e($cAll) . '</th></tr></thead><tbody>';
        foreach ($g['rows'] as $r)
            $h .= '<tr><td class="' . $td . '">' . e(fee_faculty($r)) . '</td><td class="' . $td . ' font-semibold">' . e(fee_prog($r)) . '</td><td class="' . $td . ' text-center">' . (int)$r['terms'] . '</td><td class="' . $n . '">' . fee_baht($r['per_term']) . '</td>' . ($doc ? '<td class="' . $n . '">' . fee_baht($r['thesis']) . '</td>' : '') . '<td class="' . $n . ' font-bold">' . fee_baht($r['total']) . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
}
/** ช่วงค่าใช้จ่ายตลอดหลักสูตรของแต่ละระดับ [ระดับ => [min, max, จำนวนสาขา]] (ใช้สรุปในหน้าแรก) */
function fee_ranges(): array
{
    $out = [];
    foreach (fee_data() as $g) {
        $vals = $out[$g['level']]['vals'] ?? [];
        foreach ($g['rows'] as $r) foreach ($g['kind'] === 'bachelor' ? $r['total'] : [$r['total']] as $v) if ($v !== null) $vals[] = $v;
        $out[$g['level']]['vals'] = $vals;
    }
    foreach ($out as $lv => $o) $out[$lv] = ['min' => min($o['vals']), 'max' => max($o['vals'])];
    return $out;
}

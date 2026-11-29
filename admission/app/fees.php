<?php
// ค่าธรรมเนียมการศึกษา ปีการศึกษา ๒๕๗๐ — ตามประกาศมหาวิทยาลัย (ตารางอัตราค่าธรรมเนียมการศึกษา)
// แก้ไขตัวเลขได้ที่ไฟล์นี้ไฟล์เดียว: หน้า fees.php, ส่วนสรุปในหน้าแรก และกล่องค่าใช้จ่ายในฟอร์มสมัครอ่านจากข้อมูลชุดนี้
// หมายเหตุ: เป็นค่าธรรมเนียมการศึกษา "ไม่รวม" ค่าสมัครสอบ/ค่าแรกเข้า (ตั้งที่ payment.* ใน config และแจ้งในหน้าชำระเงิน)
//   null = “-” (ไม่มีรายการ/ไม่เก็บ ตามตารางประกาศ)

/**
 * ระดับปริญญาตรี: แต่ละแถว = [คณะ, สาขาวิชา, ภาคการศึกษาละ (บรรพชิต, คฤหัสถ์), ภาคฤดูร้อน (บรรพชิต, คฤหัสถ์), ตลอดหลักสูตร (บรรพชิต, คฤหัสถ์ — ถ้าตารางประกาศตัวเลขเดียวใส่ไว้ที่ lay และ monk = null, 'single' => true)]
 * 'match' = [ระดับในตาราง programs, ชื่อสาขาไม่รวมคำว่า “สาขาวิชา”] ใช้จับคู่กับสาขาที่เปิดรับสมัคร
 */
function fee_data(): array
{
    return [
        'bachelor_weekday' => [
            'title' => 'ระดับปริญญาตรี — ภาคปกติ (จันทร์–ศุกร์)', 'level' => 'ปริญญาตรี', 'kind' => 'bachelor',
            'rows' => [
                ['faculty' => 'พุทธศาสตร์', 'program' => 'พระพุทธศาสนา', 'match' => ['ปริญญาตรี', 'พระพุทธศาสนา'], 'term' => [null, 1500], 'summer' => [null, null], 'total' => [null, 12000], 'single' => true],
                ['faculty' => 'สังคมศาสตร์', 'program' => 'รัฐศาสตร์', 'match' => ['ปริญญาตรี', 'รัฐศาสตร์'], 'term' => [4500, 6000], 'summer' => [3000, 4000], 'total' => [33000, 44000]],
                ['faculty' => 'ครุศาสตร์', 'program' => 'สังคมศึกษา', 'match' => ['ปริญญาตรี', 'สังคมศึกษา'], 'term' => [4500, 6000], 'summer' => [3000, 4000], 'total' => [34500, 46000]],
                ['faculty' => 'ครุศาสตร์', 'program' => 'การสอนภาษาอังกฤษ', 'match' => ['ปริญญาตรี', 'การสอนภาษาอังกฤษ'], 'term' => [4500, 6000], 'summer' => [null, null], 'total' => [31500, 42000]],
            ],
        ],
        'bachelor_weekend' => [
            'title' => 'ระดับปริญญาตรี — ภาคพิเศษ (เสาร์–อาทิตย์)', 'level' => 'ปริญญาตรี', 'kind' => 'bachelor',
            'rows' => [
                ['faculty' => 'สังคมศาสตร์', 'program' => 'นิติศาสตร์ (4 ปี)', 'match' => ['ปริญญาตรี', 'นิติศาสตร์'], 'term' => [6000, 6500], 'summer' => [6000, 6500], 'total' => [null, 65000], 'single' => true],
                ['faculty' => '', 'program' => 'นิติศาสตร์ (เทียบโอน)', 'match' => ['ปริญญาตรี', 'นิติศาสตร์'], 'term' => [8000, 10000], 'summer' => [8000, 10000], 'total' => [null, 70000], 'single' => true],
                ['faculty' => '', 'program' => 'รัฐศาสตร์ (4 ปี)', 'match' => ['ปริญญาตรี', 'รัฐศาสตร์'], 'term' => [6500, 6500], 'summer' => [6500, 6500], 'total' => [null, 65000], 'single' => true],
                ['faculty' => '', 'program' => 'รัฐศาสตร์ (เทียบโอน)', 'match' => ['ปริญญาตรี', 'รัฐศาสตร์'], 'term' => [7500, 7500], 'summer' => [7500, 7500], 'total' => [null, 52500], 'single' => true],
            ],
        ],
        'master' => [
            'title' => 'ระดับปริญญาโท', 'level' => 'ปริญญาโท', 'kind' => 'master',
            'rows' => [
                ['faculty' => 'บัณฑิตวิทยาลัย', 'program' => 'พระพุทธมหาบัณฑิต', 'match' => ['ปริญญาโท', 'พระพุทธศาสนา'], 'terms' => 4, 'per_term' => 10000, 'total' => 40000],
                ['faculty' => '', 'program' => 'รัฐศาสตรมหาบัณฑิต', 'match' => ['ปริญญาโท', 'รัฐศาสตร์'], 'terms' => 5, 'per_term' => 16000, 'total' => 80000],
            ],
        ],
        'doctor' => [
            'title' => 'ระดับปริญญาเอก', 'level' => 'ปริญญาเอก', 'kind' => 'doctor',
            'rows' => [
                ['faculty' => 'บัณฑิตวิทยาลัย', 'program' => 'พระพุทธศาสตรดุษฎีบัณฑิต', 'match' => ['ปริญญาเอก', 'พระพุทธศาสนา'], 'terms' => 6, 'per_term' => 28000, 'thesis' => 54000, 'total' => 222000],
            ],
        ],
    ];
}
function fee_baht($n): string { return $n === null ? '-' : number_format((float)$n); }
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
        if ($g['kind'] === 'bachelor') {
            $sched = str_contains($g['title'], 'เสาร์') ? 'ภาคพิเศษ (เสาร์–อาทิตย์)' : 'ภาคปกติ (จันทร์–ศุกร์)'; $var = preg_match('/\(([^)]+)\)$/u', $r['program'], $m) ? ' · ' . $m[1] : '';
            $t = $r['term']; $term = $t[0] === null ? 'ภาคการศึกษาละ ' . fee_baht($t[1]) . ' บาท' : 'ภาคการศึกษาละ ' . fee_baht($t[0]) . ' บาท (บรรพชิต) / ' . fee_baht($t[1]) . ' บาท (คฤหัสถ์)';
            $tot = !empty($r['single']) ? 'ตลอดหลักสูตร ' . fee_baht($r['total'][1]) . ' บาท' : 'ตลอดหลักสูตร ' . fee_baht($r['total'][0]) . ' บาท (บรรพชิต) / ' . fee_baht($r['total'][1]) . ' บาท (คฤหัสถ์)';
            $lines[] = $sched . $var . ': ' . $term . ' · ' . $tot;
        } elseif ($g['kind'] === 'master') {
            $lines[] = $r['program'] . ': ' . $r['terms'] . ' ภาคการศึกษา ภาคการศึกษาละ ' . fee_baht($r['per_term']) . ' บาท · ตลอดหลักสูตร ' . fee_baht($r['total']) . ' บาท';
        } else {
            $lines[] = $r['program'] . ': ' . $r['terms'] . ' ภาคการศึกษา ภาคการศึกษาละ ' . fee_baht($r['per_term']) . ' บาท + ค่าดุษฎีนิพนธ์ ' . fee_baht($r['thesis']) . ' บาท · ตลอดหลักสูตร ' . fee_baht($r['total']) . ' บาท';
        }
    }
    return $lines;
}
/** ตารางค่าธรรมเนียมของกลุ่มหนึ่ง (HTML พร้อม Tailwind) */
function fee_table_html(array $g): string
{
    $th = 'border border-line px-3 py-2 text-center font-bold bg-[#F6E9EF] text-maroon-dk'; $td = 'border border-line px-3 py-2'; $n = $td . ' text-right tabular-nums';
    $h = '<div class="overflow-x-auto"><table class="w-full min-w-[40rem] border-collapse text-[0.95rem]"><caption class="sr-only">' . e($g['title']) . '</caption>';
    if ($g['kind'] === 'bachelor') {
        $h .= '<thead><tr><th rowspan="2" class="' . $th . '">คณะ</th><th rowspan="2" class="' . $th . '">สาขาวิชา</th><th colspan="2" class="' . $th . '">ภาคการศึกษาละ (บาท)</th><th colspan="2" class="' . $th . '">ภาคฤดูร้อน (บาท)</th><th rowspan="2" class="' . $th . '">ตลอดหลักสูตร (บาท)<br><span class="font-normal text-xs">บรรพชิต / คฤหัสถ์</span></th></tr>'
            . '<tr>' . str_repeat('<th class="' . $th . ' font-semibold">บรรพชิต</th><th class="' . $th . ' font-semibold">คฤหัสถ์</th>', 2) . '</tr></thead><tbody>';
        foreach ($g['rows'] as $r)
            $h .= '<tr><td class="' . $td . '">' . e($r['faculty']) . '</td><td class="' . $td . ' font-semibold">' . e($r['program']) . '</td><td class="' . $n . '">' . fee_baht($r['term'][0]) . '</td><td class="' . $n . '">' . fee_baht($r['term'][1]) . '</td><td class="' . $n . '">' . fee_baht($r['summer'][0]) . '</td><td class="' . $n . '">' . fee_baht($r['summer'][1]) . '</td><td class="' . $n . ' font-bold">' . fee_total_text($r) . '</td></tr>';
    } else {
        $doc = $g['kind'] === 'doctor';
        $h .= '<thead><tr><th class="' . $th . '">คณะ</th><th class="' . $th . '">สาขาวิชา</th><th class="' . $th . '">จำนวนภาคการศึกษา</th><th class="' . $th . '">ภาคการศึกษาละ (บาท)</th>' . ($doc ? '<th class="' . $th . '">ค่าดุษฎีนิพนธ์ (บาท)</th>' : '') . '<th class="' . $th . '">ตลอดหลักสูตร (บาท)</th></tr></thead><tbody>';
        foreach ($g['rows'] as $r)
            $h .= '<tr><td class="' . $td . '">' . e($r['faculty']) . '</td><td class="' . $td . ' font-semibold">' . e($r['program']) . '</td><td class="' . $td . ' text-center">' . (int)$r['terms'] . '</td><td class="' . $n . '">' . fee_baht($r['per_term']) . '</td>' . ($doc ? '<td class="' . $n . '">' . fee_baht($r['thesis']) . '</td>' : '') . '<td class="' . $n . ' font-bold">' . fee_baht($r['total']) . '</td></tr>';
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

<?php
// ช่องกรอกข้อมูลแบบเดียวกับโปรเจกต์ Formsmith (https://github.com/kittiphunr/Formsmith)
//  - เลขบัตรประชาชน: 13 ช่องทีละหลัก จัดกลุ่ม 1-4-5-2-1  → เก็บ/แสดง x-xxxx-xxxxx-xx-x
//  - โทรศัพท์: เลือกประเทศ (ธงชาติ) + จัดรูปแบบตามประเทศ  → ไทย 081-234-5678 / ต่างประเทศ +856 20 1234 5678
//  - ที่อยู่: จังหวัด → อำเภอ/เขต → ตำบล/แขวง → รหัสไปรษณีย์ (ข้อมูล kongvut/thai-province-data, MIT)
// ฝั่งเบราว์เซอร์ทำงานด้วย assets/js/fields.js ส่วนฟังก์ชันตรวจ/จัดรูปแบบฝั่งเซิร์ฟเวอร์อยู่ที่นี่ (เซิร์ฟเวอร์ตรวจซ้ำเสมอ)

/** ตารางรหัสประเทศ/รูปแบบเบอร์ (ตรงกับ PHONE ใน Formsmith form.js) */
function phone_countries(): array
{
    return [
        ['id' => 'TH', 'dial' => '66', 'tpl' => 'XXX-XXX-XXXX', 'local' => true, 'alt' => [['prefix' => '02', 'tpl' => 'XX-XXX-XXXX']]],
        ['id' => 'LA', 'dial' => '856', 'tpl' => 'XX XXXX XXXX'], ['id' => 'MM', 'dial' => '95', 'tpl' => 'XX XXX XXXX'], ['id' => 'KH', 'dial' => '855', 'tpl' => 'XX XXX XXX'],
        ['id' => 'VN', 'dial' => '84', 'tpl' => 'XXX XXX XXX'], ['id' => 'MY', 'dial' => '60', 'tpl' => 'XX-XXX XXXX'], ['id' => 'SG', 'dial' => '65', 'tpl' => 'XXXX XXXX'],
        ['id' => 'ID', 'dial' => '62', 'tpl' => 'XXX-XXXX-XXXX'], ['id' => 'PH', 'dial' => '63', 'tpl' => 'XXX XXX XXXX'], ['id' => 'CN', 'dial' => '86', 'tpl' => 'XXX XXXX XXXX'],
        ['id' => 'JP', 'dial' => '81', 'tpl' => 'XX XXXX XXXX'], ['id' => 'KR', 'dial' => '82', 'tpl' => 'XX XXXX XXXX'], ['id' => 'IN', 'dial' => '91', 'tpl' => 'XXXXX XXXXX'],
        ['id' => 'AE', 'dial' => '971', 'tpl' => 'XX XXX XXXX'], ['id' => 'GB', 'dial' => '44', 'tpl' => 'XXXX XXXXXX'], ['id' => 'DE', 'dial' => '49', 'tpl' => 'XXX XXXXXXXX'],
        ['id' => 'FR', 'dial' => '33', 'tpl' => 'X XX XX XX XX'], ['id' => 'AU', 'dial' => '61', 'tpl' => 'XXX XXX XXX'], ['id' => 'US', 'dial' => '1', 'tpl' => '(XXX) XXX-XXXX'],
    ];
}
/** จัดรูปแบบตามแม่แบบ X (เหมือน phoneFormat ใน Formsmith) */
function phone_apply_tpl(string $tpl, string $digits): string
{
    $out = ''; $pend = ''; $i = 0;
    for ($k = 0; $k < strlen($tpl); $k++) {
        if ($tpl[$k] !== 'X') { $pend .= $tpl[$k]; continue; }
        if ($i >= strlen($digits)) break;
        $out .= $pend . $digits[$i]; $pend = ''; $i++;
    }
    return $out;
}
/**
 * ตรวจและจัดรูปแบบเบอร์โทร: คืน [ค่าที่จัดรูปแล้ว, ok]  — ว่าง = ['', true]
 * รับทั้งตัวเลขล้วน (0812345678), มีขีด (081-234-5678) และ +รหัสประเทศ (+856 20 1234 5678)
 */
function phone_normalize(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') return ['', true];
    $cs = phone_countries();
    $c = $cs[0]; $nat = null;
    if (preg_match('/^\s*\+\s*(\d[\d\s().-]*)$/', $raw, $m)) {
        $d = preg_replace('/\D/', '', $m[1]); $best = null;
        foreach ($cs as $x) if (str_starts_with($d, $x['dial']) && (!$best || strlen($x['dial']) > strlen($best['dial']))) $best = $x;
        if (!$best) return [$raw, false];
        $c = $best; $nat = substr($d, strlen($best['dial']));
        if ($c['id'] === 'TH') { $c['local'] = true; $nat = '0' . ltrim($nat, '0'); }   // +66 81 234 5678 → 081-234-5678
    } else {
        if (preg_match('/[^\d\s().-]/', $raw)) return [$raw, false];
        $nat = preg_replace('/\D/', '', $raw);
    }
    $local = !empty($c['local']);
    if (!$local) $nat = ltrim($nat, '0');
    $nat = substr($nat, 0, 15);
    $tpl = $c['tpl'];
    foreach ($c['alt'] ?? [] as $a) if (str_starts_with($nat, $a['prefix'])) $tpl = $a['tpl'];
    $ok = $nat !== '' && strlen($nat) === substr_count($tpl, 'X');
    $fmt = phone_apply_tpl($tpl, $nat);
    return [$local ? $fmt : '+' . $c['dial'] . ' ' . $fmt, $ok];
}
/** เลขบัตรประชาชนแบบ x-xxxx-xxxxx-xx-x */
function nid_format(string $nid): string
{
    $d = preg_replace('/\D/', '', $nid);
    return implode('-', array_filter([substr($d, 0, 1), substr($d, 1, 4), substr($d, 5, 5), substr($d, 10, 2), substr($d, 12, 1)], fn($x) => $x !== ''));
}

// ---------- ที่อยู่ (จังหวัด/อำเภอ/ตำบล/รหัสไปรษณีย์) ----------
function address_data(): array
{
    static $d = null;
    if ($d === null) $d = json_decode((string)@file_get_contents(APP_ROOT . '/assets/data/th-address.json'), true)['p'] ?? [];
    return $d;
}
/** ตรวจว่าจังหวัด → อำเภอ → ตำบล เป็นชุดที่มีจริง คืน [ok, zipที่ถูกต้องตามข้อมูล|null] */
function address_lookup(string $province, string $district, string $sub): array
{
    foreach (address_data() as $p) {
        if ($p[0] !== $province) continue;
        foreach ($p[2] as $a) {
            if ($a[0] !== $district) continue;
            foreach ($a[2] as $t) if ($t[0] === $sub) return [true, (string)$t[2]];
        }
    }
    return [false, null];
}
/** ส่วนย่อยของที่อยู่ (ชื่อฟิลด์ = prefix_ส่วน) */
const ADDR_PARTS = ['line', 'province', 'district', 'subdistrict', 'zip'];
const ADDR_LABELS = ['line' => 'บ้านเลขที่ หมู่ ถนน', 'province' => 'จังหวัด', 'district' => 'อำเภอ/เขต', 'subdistrict' => 'ตำบล/แขวง', 'zip' => 'รหัสไปรษณีย์'];
/** ป้ายส่วนของที่อยู่ตามภาษา */
function addr_label(string $p): string
{
    return t(ADDR_LABELS[$p], ['line' => 'House no., village, street', 'province' => 'Province', 'district' => 'District', 'subdistrict' => 'Sub-district', 'zip' => 'Postal code'][$p]);
}
/** ตรวจที่อยู่ที่ส่งมา คืนรายการ error (key = ส่วนย่อย) ; $strict = ต้องกรอกครบ (ตอนส่งใบสมัคร) */
function address_errors(array $v, bool $strict): array
{
    $e = []; $any = false;
    foreach (ADDR_PARTS as $p) if (($v[$p] ?? '') !== '') $any = true;
    if (!$any && !$strict) return [];
    foreach (ADDR_PARTS as $p) if (($v[$p] ?? '') === '' && $strict) $e[$p] = t('กรุณากรอก', 'Please enter: ') . addr_label($p);
    if (mb_strlen($v['line'] ?? '') > 200) $e['line'] = t('ยาวเกินไป (ไม่เกิน 200 ตัวอักษร)', 'Too long (200 characters at most)');
    if (($v['province'] ?? '') !== '' && ($v['district'] ?? '') !== '' && ($v['subdistrict'] ?? '') !== '') {
        [$ok] = address_lookup($v['province'], $v['district'], $v['subdistrict']);
        if (!$ok) $e['subdistrict'] = t('จังหวัด อำเภอ และตำบลไม่สัมพันธ์กัน กรุณาเลือกใหม่', 'The province, district and sub-district do not match; please select again');
    } else {
        if (($v['province'] ?? '') !== '' && !in_array($v['province'], array_column(address_data(), 0), true)) $e['province'] = t('ไม่พบจังหวัดนี้', 'Province not found');
    }
    if (($v['zip'] ?? '') !== '' && !preg_match('/^\d{5}$/', $v['zip'])) $e['zip'] = t('รหัสไปรษณีย์ต้องเป็นตัวเลข 5 หลัก', 'The postal code must be 5 digits');
    return $e;
}
/** รวมที่อยู่เป็นข้อความบรรทัดเดียว (เก็บใน applications.address เพื่อใช้ร่วมกับหน้าเดิม/ส่งออก) */
function address_compose(array $v): string
{
    $bkk = ($v['province'] ?? '') === 'กรุงเทพมหานคร';
    $parts = [trim($v['line'] ?? '')];
    if (($v['subdistrict'] ?? '') !== '') $parts[] = ($bkk ? 'แขวง' : 'ตำบล') . $v['subdistrict'];
    if (($v['district'] ?? '') !== '') $parts[] = ($bkk ? 'เขต' : 'อำเภอ') . $v['district'];
    if (($v['province'] ?? '') !== '') $parts[] = ($bkk ? '' : 'จังหวัด') . $v['province'];
    if (($v['zip'] ?? '') !== '') $parts[] = $v['zip'];
    return trim(implode(' ', array_filter($parts, fn($x) => $x !== '')));
}

// ---------- HTML ของช่องกรอก (เบราว์เซอร์ผูกการทำงานด้วย assets/js/fields.js) ----------
/** เลขบัตรประชาชน 13 ช่อง (1-4-5-2-1) — input ซ่อน name=$name เก็บค่าแบบมีขีด */
function widget_nid(string $name, string $value): string
{
    $digits = substr(preg_replace('/\D/', '', $value), 0, 13); $n = 0; $nb = INPUT_CLS . ' !w-0 min-w-0 flex-1 !px-0 !py-0 h-11 text-center text-base font-medium tabular-nums focus:z-10 sm:h-12 sm:text-lg';
    $groups = '';
    foreach ([1, 4, 5, 2, 1] as $gi => $len) {
        $cells = '';
        for ($k = 0; $k < $len; $k++, $n++) {
            $rc = $len === 1 ? '' : ($k === 0 ? ' !rounded-r-none' : ($k === $len - 1 ? ' !rounded-l-none -ml-px' : ' !rounded-none -ml-px'));
            $cells .= '<input type="text" inputmode="numeric" autocomplete="off" maxlength="2" data-nid-box="' . e($name) . '" data-nid-i="' . ($n + 1) . '" aria-label="' . e(t('เลขบัตรประชาชน หลักที่ ', 'National ID digit ')) . ($n + 1) . '" value="' . e($digits[$n] ?? '') . '" class="' . $nb . $rc . '">';
        }
        $groups .= ($gi ? '<span class="w-2.5 shrink-0 text-center text-muted sm:w-4" aria-hidden="true">-</span>' : '') . '<span class="flex min-w-0" style="flex:' . $len . ' 1 0%;max-width:' . ($len * 3) . 'rem">' . $cells . '</span>';
    }
    return '<div role="group" aria-labelledby="' . e($name) . '-l"><div class="flex items-center" data-nid-boxes="' . e($name) . '"><input type="hidden" id="' . e($name) . '" name="' . e($name) . '" value="' . e(nid_format($digits)) . '">' . $groups . '</div></div>';
}
/** เบอร์โทรพร้อมเลือกประเทศ — input ซ่อน name=$name เก็บค่า (ไทย 081-234-5678 / +856 20 1234 5678) */
function widget_phone(string $name, string $value): string
{
    $pi = INPUT_CLS;
    return '<div class="flex gap-2" data-phone-wrap="' . e($name) . '"><input type="hidden" id="' . e($name) . '" name="' . e($name) . '" value="' . e($value) . '">'
        . '<div class="relative flex-none"><button type="button" role="combobox" aria-haspopup="listbox" aria-expanded="false" aria-controls="' . e($name) . '-cc" data-phone-cc="' . e($name) . '" class="flex h-11 w-[4.75rem] items-center justify-between gap-1 rounded-lg border-[1.5px] border-[#D3BCC9] bg-white pl-3 pr-2 sm:h-12 cursor-pointer"><img data-phone-flag alt="" width="24" height="16" class="h-4 w-6 shrink-0 rounded-sm object-cover ring-1 ring-black/10"><span data-phone-code class="sr-only"></span><svg class="h-4 w-4 shrink-0 text-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg></button>'
        . '<ul id="' . e($name) . '-cc" role="listbox" hidden tabindex="-1" data-phone-list="' . e($name) . '" class="absolute left-0 top-full z-30 mt-1 max-h-64 w-64 max-w-[calc(100vw-2rem)] overflow-auto rounded-lg border border-[#D3BCC9] bg-white py-1 shadow-lg"></ul></div>'
        . '<input id="' . e($name) . '-num" type="tel" inputmode="tel" autocomplete="tel-national" enterkeyhint="next" maxlength="24" data-phone-num="' . e($name) . '" class="' . $pi . ' h-11 min-w-0 flex-1 !py-0 text-base tabular-nums tracking-wide sm:h-12"></div>'
        . '<p data-phone-hint="' . e($name) . '" role="status" class="text-sm text-muted mt-1"></p>';
}
/** ชุดที่อยู่ (บ้านเลขที่ + จังหวัด/อำเภอ/ตำบล + ไปรษณีย์) ชื่อฟิลด์ = $prefix_line|province|district|subdistrict|zip */
function widget_address(string $prefix, array $v, array $errors, ?string $copyFrom = null, bool $copyChecked = false): string
{
    $lab = fn(string $p, string $label = '') => '<label class="font-semibold" for="' . $prefix . '_' . $p . '">' . e(addr_label($p)) . ' <span class="text-[#B3261E]">*</span></label>';
    $er = fn(string $p) => field_err($errors, $prefix . '_' . $p);
    $sel = fn(string $p) => '<select class="' . INPUT_CLS . ' disabled:opacity-60 disabled:cursor-not-allowed" id="' . $prefix . '_' . $p . '" name="' . $prefix . '_' . $p . '" data-addr="' . $p . '" data-value="' . e($v[$p] ?? '') . '"><option value="">' . e(t('— เลือก —', '— Select —')) . '</option>' . (($v[$p] ?? '') !== '' ? '<option selected>' . e($v[$p]) . '</option>' : '') . '</select>';
    return '<fieldset data-addr-set="' . $prefix . '" class="grid sm:grid-cols-2 gap-4">'
        . ($copyFrom ? '<label class="sm:col-span-2 flex items-center gap-2 cursor-pointer"><input type="checkbox" name="' . $prefix . '_same" value="1" data-addr-copy="' . e($copyFrom) . '" data-addr-to="' . $prefix . '" class="h-5 w-5 rounded" ' . ($copyChecked ? 'checked' : '') . '> <span>' . e(t('ใช้ที่อยู่เดียวกับที่อยู่ตามทะเบียนบ้าน', 'Same as my registered (house registration) address')) . '</span></label>' : '')
        . '<div class="sm:col-span-2">' . $lab('line') . '<input class="' . INPUT_CLS . '" id="' . $prefix . '_line" name="' . $prefix . '_line" maxlength="200" autocomplete="street-address" data-addr="line" value="' . e($v['line'] ?? '') . '">' . $er('line') . '</div>'
        . '<div>' . $lab('province') . $sel('province') . $er('province') . '</div>'
        . '<div>' . $lab('district') . $sel('district') . $er('district') . '</div>'
        . '<div>' . $lab('subdistrict') . $sel('subdistrict') . $er('subdistrict') . '</div>'
        . '<div>' . $lab('zip') . '<input class="' . INPUT_CLS . '" id="' . $prefix . '_zip" name="' . $prefix . '_zip" inputmode="numeric" maxlength="5" autocomplete="postal-code" data-addr="zip" value="' . e($v['zip'] ?? '') . '">' . $er('zip') . '</div>'
        . '</fieldset>';
}

<?php
declare(strict_types=1);
// ตัวเลือกสำหรับฟอร์มผู้สมัครต่างชาติ — ค่าที่เก็บเป็นภาษาอังกฤษ (เจ้าหน้าที่อ่านได้ทันที) ป้ายแสดงตามภาษา
/** ประเทศ (ชื่อภาษาอังกฤษ) สำหรับสัญชาติ/ประเทศเกิด/ประเทศที่พำนัก/ประเทศของสถานศึกษา */
function country_list(): array
{
    static $c = null;
    return $c ??= ['Afghanistan', 'Albania', 'Algeria', 'Andorra', 'Angola', 'Argentina', 'Armenia', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas', 'Bahrain', 'Bangladesh', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'Brunei', 'Bulgaria', 'Burkina Faso', 'Burundi',
        'Cambodia', 'Cameroon', 'Canada', 'Chad', 'Chile', 'China', 'Colombia', 'Congo (DR)', 'Congo (Republic)', 'Costa Rica', 'Croatia', 'Cuba', 'Cyprus', 'Czechia', 'Denmark', 'Djibouti', 'Dominican Republic', 'Ecuador', 'Egypt', 'El Salvador', 'Eritrea', 'Estonia', 'Eswatini', 'Ethiopia',
        'Fiji', 'Finland', 'France', 'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Greece', 'Guatemala', 'Guinea', 'Guyana', 'Haiti', 'Honduras', 'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia', 'Iran', 'Iraq', 'Ireland', 'Israel', 'Italy', 'Ivory Coast', 'Jamaica', 'Japan', 'Jordan',
        'Kazakhstan', 'Kenya', 'Kuwait', 'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Lithuania', 'Luxembourg', 'Macau', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives', 'Mali', 'Malta', 'Mauritania', 'Mauritius', 'Mexico', 'Moldova', 'Mongolia', 'Montenegro', 'Morocco', 'Mozambique', 'Myanmar',
        'Namibia', 'Nepal', 'Netherlands', 'New Zealand', 'Nicaragua', 'Niger', 'Nigeria', 'North Korea', 'North Macedonia', 'Norway', 'Oman', 'Pakistan', 'Palestine', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Poland', 'Portugal', 'Qatar', 'Romania', 'Russia', 'Rwanda',
        'Saudi Arabia', 'Senegal', 'Serbia', 'Sierra Leone', 'Singapore', 'Slovakia', 'Slovenia', 'Somalia', 'South Africa', 'South Korea', 'South Sudan', 'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Sweden', 'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand', 'Timor-Leste', 'Togo', 'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan',
        'Uganda', 'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Uruguay', 'Uzbekistan', 'Venezuela', 'Vietnam', 'Yemen', 'Zambia', 'Zimbabwe', 'Other'];
}
/** กลุ่มตัวเลือก: ค่าที่เก็บ => [ไทย, English] */
function option_groups(): array
{
    return [
        'blood' => ['A' => ['A', 'A'], 'B' => ['B', 'B'], 'AB' => ['AB', 'AB'], 'O' => ['O', 'O'], 'Unknown' => ['ไม่ทราบ', 'Unknown']],
        'naktham' => ['Naktham Tri' => ['นักธรรมตรี', 'Naktham Tri (Dhamma Study, Grade 1)'], 'Naktham Tho' => ['นักธรรมโท', 'Naktham Tho (Grade 2)'], 'Naktham Ek' => ['นักธรรมเอก', 'Naktham Ek (Grade 3)']],
        'parian' => ['Parian 3' => ['เปรียญธรรม ๓ ประโยค', 'Parian 3 (Pali Grade 3)'], 'Parian 4' => ['เปรียญธรรม ๔ ประโยค', 'Parian 4'], 'Parian 5' => ['เปรียญธรรม ๕ ประโยค', 'Parian 5'], 'Parian 6' => ['เปรียญธรรม ๖ ประโยค', 'Parian 6'], 'Parian 7' => ['เปรียญธรรม ๗ ประโยค', 'Parian 7'], 'Parian 8' => ['เปรียญธรรม ๘ ประโยค', 'Parian 8'], 'Parian 9' => ['เปรียญธรรม ๙ ประโยค', 'Parian 9']],
        'special' => ['None' => ['ไม่มีความต้องการพิเศษ', 'No special needs'], 'Vision' => ['ด้านการมองเห็น (สายตาเลือนราง/บอด)', 'Vision (low vision / blind)'], 'Hearing' => ['ด้านการได้ยิน', 'Hearing'], 'Mobility' => ['ด้านการเคลื่อนไหว', 'Mobility'], 'Learning' => ['ด้านการเรียนรู้/การอ่าน', 'Learning / reading'], 'Other' => ['อื่น ๆ (ระบุในช่องหมายเหตุ)', 'Other (state in the note)']],
        'monk_duty' => ['Abbot' => ['เจ้าอาวาส', 'Abbot'], 'Deputy' => ['รองเจ้าอาวาส', 'Deputy abbot'], 'Teacher' => ['ครูสอนปริยัติธรรม', 'Teacher of Dhamma / Pali'], 'Secretary' => ['เลขานุการเจ้าคณะ/เจ้าอาวาส', 'Secretary to the abbot / Sangha official'], 'Monk' => ['พระลูกวัด (ไม่มีตำแหน่งปกครอง)', 'Resident monk (no administrative post)'], 'Other' => ['อื่น ๆ (ระบุในช่องเพิ่มเติม)', 'Other (state below)']],
        'monk_stay' => ['Temple' => ['พักที่วัดที่สังกัด/จำพรรษาอยู่เดิม', 'Stay at my own temple'], 'Campus' => ['ขอพักที่หอพักสงฆ์/สามเณรของวิทยาเขต', 'Request campus monastic dormitory'], 'Other' => ['อื่น ๆ (ระบุในช่องหมายเหตุ)', 'Other (state in the note)']],
        'monk_travel' => ['Own' => ['เดินทางมาเอง', 'Travel on my own'], 'Public' => ['รถโดยสารสาธารณะ', 'Public transport'], 'Pickup' => ['ขอให้วิทยาเขตรับที่สถานีขนส่ง/สนามบิน', 'Ask for pick-up at the bus station / airport']],
        'nikaya' => ['Maha Nikaya' => ['มหานิกาย', 'Maha Nikaya'], 'Dhammayut' => ['ธรรมยุต', 'Dhammayut Nikaya'], 'Other' => ['อื่น ๆ', 'Other / not applicable']],
        'edu_level' => ['High school' => ['มัธยมศึกษาตอนปลาย', 'High school'], 'Diploma' => ['ประกาศนียบัตร/อนุปริญญา', 'Diploma / associate degree'], 'Bachelor' => ['ปริญญาตรี', "Bachelor's degree"], 'Master' => ['ปริญญาโท', "Master's degree"], 'Pali' => ['เปรียญธรรม (ป.ธ.) / นักธรรม', 'Pali / Dhamma studies certificate'], 'Other' => ['อื่น ๆ', 'Other']],
        'visa' => ['Non-Immigrant ED' => ['Non-Immigrant ED (การศึกษา)', 'Non-Immigrant ED (education)'], 'Non-Immigrant O' => ['Non-Immigrant O (ผู้ติดตาม/อื่น ๆ)', 'Non-Immigrant O (dependent / other)'], 'Non-Immigrant B' => ['Non-Immigrant B (ทำงาน)', 'Non-Immigrant B (business / work)'], 'Tourist' => ['นักท่องเที่ยว (TR)', 'Tourist (TR)'], 'Other' => ['อื่น ๆ', 'Other']],
        'english' => ['None' => ['ไม่มี', 'None'], 'IELTS' => ['IELTS', 'IELTS'], 'TOEFL' => ['TOEFL', 'TOEFL'], 'TOEIC' => ['TOEIC', 'TOEIC'], 'Duolingo' => ['Duolingo', 'Duolingo'], 'Native speaker' => ['เจ้าของภาษา', 'Native speaker'], 'Other' => ['อื่น ๆ', 'Other']],
        'thai' => ['None' => ['ไม่มีพื้นฐาน', 'None'], 'Basic' => ['พื้นฐาน', 'Basic'], 'Intermediate' => ['ปานกลาง', 'Intermediate'], 'Advanced' => ['ดี', 'Advanced'], 'Native' => ['เจ้าของภาษา', 'Native']],
        'funding' => ['Self' => ['ทุนส่วนตัว', 'Self-funded'], 'Family' => ['ครอบครัวสนับสนุน', 'Family support'], 'Scholarship' => ['ทุนการศึกษา', 'Scholarship'], 'Sponsor' => ['ผู้สนับสนุน (วัด/องค์กร)', 'Sponsor (temple / organisation)'], 'Other' => ['อื่น ๆ', 'Other']],
    ];
}
function option_label(string $group, string $value): string
{
    $o = option_groups()[$group][$value] ?? null;
    return $o ? t($o[0], $o[1]) : $value;
}
/** <option> ทั้งชุดของกลุ่มตัวเลือก (ค่าว่าง = “— เลือก —”) */
function option_html(string $group, string $selected): string
{
    $h = '<option value="">' . e(t('— เลือก —', '— Select —')) . '</option>';
    foreach (array_keys(option_groups()[$group]) as $v) $h .= '<option value="' . e($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . e(option_label($group, $v)) . '</option>';
    return $h;
}
function country_options_html(string $selected): string
{
    $h = '<option value="">' . e(t('— เลือก —', '— Select —')) . '</option>';
    foreach (country_list() as $c) $h .= '<option' . ($c === $selected ? ' selected' : '') . '>' . e($c) . '</option>';
    return $h;
}
function option_valid(string $group, string $v): bool { return $v === '' || isset(option_groups()[$group][$v]); }
function country_valid(string $v): bool { return $v === '' || in_array($v, country_list(), true); }

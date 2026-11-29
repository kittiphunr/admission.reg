<?php
declare(strict_types=1);

/**
 * เทมเพลตอีเมลทางการ (HTML แบบตาราง + inline CSS เพื่อให้แสดงผลได้ในทุกโปรแกรมอีเมล)
 * ทุกฟังก์ชันคืนค่า [subject, html, text]
 */

function mail_layout(string $preheader, string $title, string $inner, ?array $button = null, string $footerNote = ''): string
{
    $contact = cfg('contact');
    $btn = '';
    if ($button) {
        $btn = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:28px auto 8px"><tr><td align="center" bgcolor="#B0006A" style="border-radius:8px">'
            . '<a href="' . e($button['url']) . '" style="display:inline-block;padding:14px 34px;font-family:Sarabun,Tahoma,Arial,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;border:2px solid #B0006A">'
            . e($button['label']) . '</a></td></tr></table>'
            . '<p style="margin:12px 0 0;font-size:12px;color:#8a7f82;text-align:center;word-break:break-all">หากปุ่มกดไม่ได้ ให้คัดลอกลิงก์นี้ไปเปิดในเบราว์เซอร์:<br><a href="' . e($button['url']) . '" style="color:#B0006A">' . e($button['url']) . '</a></p>';
    }
    return '<!doctype html><html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#F7EEF2;font-family:Sarabun,Tahoma,Arial,sans-serif;color:#2A2024">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . e($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#F7EEF2"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #EBDCE3">'
        // header
        . '<tr><td bgcolor="#B0006A" style="padding:22px 28px;border-bottom:5px solid #C99D21"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
        . '<td width="64" valign="middle"><div style="width:56px;height:56px;border-radius:50%;background:#ffffff;text-align:center;line-height:56px"><img src="' . e(url('assets/logo-crest.png')) . '" alt="มจร" width="34" style="width:34px;height:auto;vertical-align:middle;border:0"></div></td>'
        . '<td valign="middle" style="padding-left:14px;color:#ffffff"><div style="font-size:17px;font-weight:bold;line-height:1.3">มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย</div>'
        . '<div style="font-size:13px;color:#F5DDB0">วิทยาเขตแพร่ · งานรับสมัครนิสิต ปีการศึกษา ๒๕๗๐</div></td></tr></table></td></tr>'
        // body
        . '<tr><td style="padding:32px 32px 24px;font-size:16px;line-height:1.75"><h1 style="margin:0 0 18px;font-size:21px;color:#B0006A;line-height:1.35">' . e($title) . '</h1>'
        . $inner . $btn . '</td></tr>'
        // signature
        . '<tr><td style="padding:0 32px 28px;font-size:15px;line-height:1.7"><p style="margin:0">จึงเรียนมาเพื่อโปรดทราบ</p><p style="margin:14px 0 0">ขอแสดงความนับถือ<br><b>' . e($contact['office']) . '</b></p></td></tr>'
        // footer
        . '<tr><td bgcolor="#FDF6F9" style="padding:18px 32px;font-size:12px;line-height:1.7;color:#6B5F63;border-top:1px solid #EBDCE3">'
        . ($footerNote !== '' ? '<p style="margin:0 0 8px">' . $footerNote . '</p>' : '')
        . (!empty($contact['address']) ? '<p style="margin:0 0 4px">' . e($contact['address']) . '</p>' : '') . '<p style="margin:0">โทร. ' . e($contact['phone']) . ' · อีเมล ' . e($contact['email']) . '</p>'
        . '<p style="margin:8px 0 0">อีเมลฉบับนี้ส่งโดยระบบอัตโนมัติ กรุณาอย่าตอบกลับโดยตรง หากท่านไม่ได้เป็นผู้ดำเนินการ โปรดละเว้นอีเมลนี้ ทางมหาวิทยาลัยจะไม่ขอรหัสผ่านของท่านทางอีเมลหรือโทรศัพท์</p>'
        . '</td></tr></table></td></tr></table></body></html>';
}

function mail_p(string $s): string
{
    return '<p style="margin:0 0 14px">' . $s . '</p>';
}
function mail_box(array $rows, string $accent = '#C99D21'): string
{
    $h = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 16px;background:#FDF6F9;border-left:5px solid ' . $accent . ';border-radius:6px">';
    foreach ($rows as $k => $v) {
        $h .= '<tr><td style="padding:9px 16px 9px;font-size:14px;color:#6B5F63;width:38%;vertical-align:top">' . e($k) . '</td><td style="padding:9px 16px;font-size:15px;color:#2A2024;font-weight:bold;vertical-align:top">' . $v . '</td></tr>';
    }
    return $h . '</table>';
}
function plain(string $s): string
{
    return trim(html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $s)), ENT_QUOTES, 'UTF-8'));
}

// 1) ยืนยันอีเมล
function mail_verify(string $name, string $link): array
{
    $subject = 'ยืนยันที่อยู่อีเมลเพื่อเริ่มสมัครเรียน — มจร.วิทยาเขตแพร่ ปีการศึกษา ๒๕๗๐';
    $inner = mail_p('เรียน คุณ' . e($name))
        . mail_p('ขอบคุณที่สนใจสมัครเข้าศึกษาต่อ ณ มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่ เพื่อความปลอดภัยของข้อมูลและเพื่อให้เจ้าหน้าที่ติดต่อท่านได้ ขอให้ท่านยืนยันที่อยู่อีเมลนี้ โดยกดปุ่มด้านล่าง')
        . mail_p('ลิงก์นี้ใช้ได้ภายใน <b>24 ชั่วโมง</b> นับจากเวลาที่ได้รับอีเมลนี้');
    $html = mail_layout('กดยืนยันอีเมลเพื่อเริ่มกรอกใบสมัคร', 'ยืนยันที่อยู่อีเมลของท่าน', $inner, ['url' => $link, 'label' => 'ยืนยันอีเมล']);
    $text = "เรียน คุณ{$name}\n\nกรุณายืนยันอีเมลเพื่อเริ่มสมัครเรียน (ลิงก์ใช้ได้ 24 ชั่วโมง):\n{$link}\n\nหากท่านไม่ได้สมัครสมาชิก โปรดละเว้นอีเมลนี้\n\nงานรับสมัครนิสิต มจร.วิทยาเขตแพร่";
    return [$subject, $html, $text];
}

// 2) ส่งใบสมัครสำเร็จ
function mail_submitted(array $user, array $app, ?string $programName): array
{
    $subject = 'ได้รับใบสมัครของท่านแล้ว เลขที่ ' . $app['app_no'];
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $inner = mail_p('เรียน คุณ' . e($name))
        . mail_p('มหาวิทยาลัยฯ ได้รับใบสมัครเข้าศึกษาต่อของท่านเรียบร้อยแล้ว โดยมีรายละเอียดดังนี้')
        . mail_box([
            'เลขที่ใบสมัคร' => '<span style="font-size:18px;color:#B0006A">' . e($app['app_no']) . '</span>',
            'สาขาวิชา' => e($programName ?? '-'),
            'วันที่ส่งใบสมัคร' => e(thai_date($app['submitted_at'], true)),
            'สถานะปัจจุบัน' => e(STATUS_LABELS['pending']),
        ])
        . mail_p('เจ้าหน้าที่จะตรวจสอบเอกสารและแจ้งผลทางอีเมลนี้ ท่านสามารถเข้าสู่ระบบเพื่อติดตามสถานะได้ตลอดเวลา');
    $html = mail_layout('เลขที่ใบสมัครของท่านคือ ' . $app['app_no'], 'ยืนยันการรับใบสมัคร', $inner,
        ['url' => url('dashboard.php'), 'label' => 'ตรวจสอบสถานะการสมัคร'], 'โปรดเก็บเลขที่ใบสมัครไว้เป็นหลักฐานในการติดต่อเจ้าหน้าที่');
    $text = "เรียน คุณ{$name}\n\nได้รับใบสมัครแล้ว\nเลขที่ใบสมัคร: {$app['app_no']}\nสาขา: " . ($programName ?? '-') . "\nสถานะ: " . STATUS_LABELS['pending'] . "\n\nตรวจสอบสถานะ: " . url('dashboard.php');
    return [$subject, $html, $text];
}

// 3) เจ้าหน้าที่เปลี่ยนสถานะ
function mail_status(array $app, string $status, string $note): array
{
    $label = STATUS_LABELS[$status];
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    [, $fg] = STATUS_COLORS[$status];
    $accent = ['approved' => '#1E7A46', 'revision' => '#1F5E8C', 'rejected' => '#B3261E', 'pending' => '#C9922B'][$status] ?? '#C9922B';
    $subject = "แจ้งผลการตรวจสอบใบสมัคร {$app['app_no']}: {$label}";
    $inner = mail_p('เรียน คุณ' . e($name))
        . mail_p('งานรับสมัครนิสิตขอแจ้งผลการพิจารณาใบสมัครของท่าน ดังนี้')
        . mail_box(['เลขที่ใบสมัคร' => e($app['app_no']), 'สถานะ' => '<span style="color:' . $fg . '">' . e($label) . '</span>'], $accent)
        . mail_p(e(STATUS_HELP[$status]));
    if ($note !== '') {
        $inner .= '<p style="margin:0 0 6px;font-size:14px;color:#6B5F63">ข้อความจากเจ้าหน้าที่:</p>'
            . '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px">' . nl2br(e($note)) . '</div>';
    }
    $btnLabel = $status === 'revision' ? 'เข้าสู่ระบบเพื่อแก้ไขใบสมัคร' : 'ตรวจสอบสถานะการสมัคร';
    $html = mail_layout("สถานะใบสมัคร {$app['app_no']}: {$label}", 'แจ้งผลการตรวจสอบใบสมัคร', $inner, ['url' => url('dashboard.php'), 'label' => $btnLabel]);
    $text = "เรียน คุณ{$name}\n\nใบสมัครเลขที่ {$app['app_no']}\nสถานะ: {$label}\n" . STATUS_HELP[$status] . ($note !== '' ? "\n\nข้อความจากเจ้าหน้าที่:\n{$note}" : '') . "\n\nตรวจสอบสถานะ: " . url('dashboard.php');
    return [$subject, $html, $text];
}

// 4) รีเซ็ตรหัสผ่าน
function mail_reset(string $name, string $link): array
{
    $subject = 'ตั้งรหัสผ่านใหม่ — ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่';
    $inner = mail_p('เรียน คุณ' . e($name))
        . mail_p('ระบบได้รับคำขอตั้งรหัสผ่านใหม่สำหรับบัญชีของท่าน กรุณากดปุ่มด้านล่างเพื่อกำหนดรหัสผ่านใหม่ ลิงก์ใช้ได้ภายใน <b>1 ชั่วโมง</b>')
        . mail_p('หากท่านไม่ได้เป็นผู้ขอ โปรดละเว้นอีเมลนี้ รหัสผ่านเดิมของท่านจะไม่เปลี่ยนแปลง');
    $html = mail_layout('ลิงก์ตั้งรหัสผ่านใหม่ (ใช้ได้ 1 ชั่วโมง)', 'ตั้งรหัสผ่านใหม่', $inner, ['url' => $link, 'label' => 'ตั้งรหัสผ่านใหม่']);
    $text = "เรียน คุณ{$name}\n\nตั้งรหัสผ่านใหม่ (ใช้ได้ 1 ชั่วโมง):\n{$link}\n\nหากท่านไม่ได้เป็นผู้ขอ โปรดละเว้นอีเมลนี้";
    return [$subject, $html, $text];
}

// 5) แจ้งกำหนดการสอบ/สัมภาษณ์
function mail_exam(array $app, array $session, ?int $seat): array
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $kind = EXAM_KINDS[$session['kind']] ?? 'สอบ';
    $subject = "แจ้งกำหนดการ{$kind} ใบสมัคร {$app['app_no']}";
    $rows = [
        'เลขที่ใบสมัคร' => e($app['app_no']),
        'รายการ' => e($session['title'] . ' (' . $kind . ')'),
        'วันที่' => e(thai_date_long($session['exam_date'])),
        'เวลา' => e(exam_time_range($session)),
        'สถานที่' => e($session['venue'] . ($session['room'] !== '' ? ' ' . $session['room'] : '')),
    ];
    if ($seat) $rows['เลขที่นั่งสอบ/ลำดับ'] = '<span style="font-size:18px;color:#B0006A">' . (int)$seat . '</span>';
    $inner = mail_p('เรียน คุณ' . e($name))
        . mail_p('มหาวิทยาลัยฯ ขอแจ้งกำหนดการ' . e($kind) . 'สำหรับผู้สมัครที่ผ่านการตรวจเอกสาร ดังนี้')
        . mail_box($rows, '#C99D21')
        . '<p style="margin:0 0 6px;font-weight:bold">สิ่งที่ต้องนำมาในวันสอบ</p>'
        . '<ul style="margin:0 0 14px;padding-left:22px"><li>บัตรประจำตัวผู้เข้าสอบ (พิมพ์จากระบบ)</li><li>บัตรประจำตัวประชาชนฉบับจริง</li><li>เครื่องเขียนตามที่จำเป็น</li></ul>'
        . mail_p('กรุณามาถึงสถานที่สอบก่อนเวลาอย่างน้อย <b>30 นาที</b> และแต่งกายสุภาพ');
    if (!empty($session['note'])) {
        $inner .= '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px"><b>หมายเหตุ:</b> ' . nl2br(e($session['note'])) . '</div>';
    }
    $html = mail_layout('วันสอบของท่าน: ' . thai_date_long($session['exam_date']) . ' ' . exam_time_range($session), 'แจ้งกำหนดการ' . $kind, $inner,
        ['url' => url('dashboard.php'), 'label' => 'ดูกำหนดการและพิมพ์บัตรประจำตัวสอบ']);
    $text = "เรียน คุณ{$name}\n\nแจ้งกำหนดการ{$kind} ใบสมัคร {$app['app_no']}\n{$session['title']}\nวันที่: " . thai_date_long($session['exam_date']) . "\nเวลา: " . exam_time_range($session)
        . "\nสถานที่: {$session['venue']} {$session['room']}" . ($seat ? "\nเลขที่นั่ง: {$seat}" : '') . "\n\nนำบัตรประจำตัวผู้เข้าสอบ (พิมพ์จากระบบ) และบัตรประชาชนมาด้วย มาก่อนเวลา 30 นาที\n"
        . (!empty($session['note']) ? "หมายเหตุ: {$session['note']}\n" : '') . "\nพิมพ์บัตรสอบ: " . url('dashboard.php');
    return [$subject, $html, $text];
}

// 6) ประกาศผลการคัดเลือก
function mail_result(array $app, ?string $programName): array
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $r = $app['result'];
    $label = RESULT_LABELS[$r] . ($r === 'reserve' && $app['result_rank'] ? ' ลำดับที่ ' . $app['result_rank'] : '');
    $accent = ['passed' => '#1E7A46', 'reserve' => '#9A6200', 'failed' => '#B3261E'][$r];
    $subject = "ประกาศผลการคัดเลือก ใบสมัคร {$app['app_no']}: {$label}";
    $msg = [
        'passed' => 'ขอแสดงความยินดี ท่านผ่านการคัดเลือกเข้าศึกษาต่อ กรุณาติดตามประกาศขั้นตอนการรายงานตัวและลงทะเบียนเรียนจากมหาวิทยาลัยอย่างใกล้ชิด',
        'reserve' => 'ท่านอยู่ในบัญชีรายชื่อสำรอง หากมีผู้สละสิทธิ์ มหาวิทยาลัยจะติดต่อท่านตามลำดับ กรุณาติดตามประกาศอย่างต่อเนื่อง',
        'failed' => 'ขอขอบคุณที่ให้ความสนใจสมัครเข้าศึกษาต่อ ในการนี้ท่านไม่ผ่านการคัดเลือกในรอบนี้ ทางมหาวิทยาลัยขอเป็นกำลังใจและหวังว่าจะได้ต้อนรับท่านในโอกาสต่อไป',
    ][$r];
    $rows = ['เลขที่ใบสมัคร' => e($app['app_no']), 'สาขาวิชา' => e($programName ?? '-'), 'ผลการคัดเลือก' => '<span style="color:' . $accent . '">' . e($label) . '</span>'];
    $inner = mail_p('เรียน คุณ' . e($name)) . mail_p('มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่ ขอประกาศผลการคัดเลือกเข้าศึกษา ปีการศึกษา ๒๕๗๐ ดังนี้')
        . mail_box($rows, $accent) . mail_p(e($msg));
    if (!empty($app['result_note'])) {
        $inner .= '<p style="margin:0 0 6px;font-size:14px;color:#6B5F63">หมายเหตุจากเจ้าหน้าที่:</p><div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px">' . nl2br(e($app['result_note'])) . '</div>';
    }
    $html = mail_layout("ผลการคัดเลือก: {$label}", 'ประกาศผลการคัดเลือก', $inner, ['url' => url('dashboard.php'), 'label' => 'เข้าสู่ระบบเพื่อดูผลการคัดเลือก']);
    $text = "เรียน คุณ{$name}\n\nประกาศผลการคัดเลือก ใบสมัคร {$app['app_no']}\nสาขา: " . ($programName ?? '-') . "\nผล: {$label}\n\n{$msg}\n" . (!empty($app['result_note']) ? "หมายเหตุ: {$app['result_note']}\n" : '') . "\nดูรายละเอียด: " . url('dashboard.php');
    return [$subject, $html, $text];
}

// 7) ยืนยันการชำระเงิน
function mail_payment_verified(array $app, array $pay): array
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $kind = PAY_KINDS[$pay['kind']];
    $subject = "ยืนยันการชำระเงิน{$kind} ใบสมัคร {$app['app_no']}";
    $next = $pay['kind'] === 'application' ? 'ท่านมีสิทธิ์ได้รับการจัดรอบสอบ/สัมภาษณ์ ระบบจะแจ้งกำหนดการทางอีเมลเมื่อจัดรอบเรียบร้อย' : 'กรุณาดำเนินการรายงานตัวในระบบให้ครบถ้วนภายในกำหนด';
    $inner = mail_p('เรียน คุณ' . e($name)) . mail_p('มหาวิทยาลัยฯ ได้ตรวจสอบหลักฐานและยืนยันการรับชำระเงินของท่านเรียบร้อยแล้ว ดังนี้')
        . mail_box(['เลขที่ใบสมัคร' => e($app['app_no']), 'รายการ' => e($kind), 'จำนวนเงิน' => e(money($pay['amount'])) . ' บาท',
                    'เลขที่หลักฐาน' => e($pay['receipt_no']), 'วันที่ชำระ' => e(thai_date($pay['paid_at'], true))], '#1E7A46')
        . mail_p(e($next));
    $html = mail_layout('ยืนยันการรับชำระเงินแล้ว', 'ยืนยันการรับชำระเงิน', $inner, ['url' => url('dashboard.php'), 'label' => 'ดูสถานะและพิมพ์หลักฐานการชำระเงิน']);
    $text = "เรียน คุณ{$name}\n\nยืนยันการรับชำระ{$kind} จำนวน " . money($pay['amount']) . " บาท\nเลขที่หลักฐาน: {$pay['receipt_no']}\nใบสมัคร: {$app['app_no']}\n\n{$next}\n\nพิมพ์หลักฐาน: " . url('dashboard.php');
    return [$subject, $html, $text];
}

// 8) หลักฐานการชำระเงินไม่ถูกต้อง
function mail_payment_rejected(array $app, array $pay): array
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $kind = PAY_KINDS[$pay['kind']];
    $subject = "หลักฐานการชำระเงินไม่ถูกต้อง ใบสมัคร {$app['app_no']}";
    $inner = mail_p('เรียน คุณ' . e($name)) . mail_p('เจ้าหน้าที่ตรวจสอบหลักฐานการชำระเงิน' . e($kind) . ' (จำนวน ' . e(money($pay['amount'])) . ' บาท) แล้วพบว่ายังไม่สามารถยืนยันได้')
        . '<p style="margin:0 0 6px;font-size:14px;color:#6B5F63">เหตุผล:</p><div style="margin:0 0 14px;padding:14px 16px;background:#FDECEA;border:1px solid #F3B8B3;border-radius:8px;font-size:15px">' . nl2br(e($pay['reject_reason'])) . '</div>'
        . mail_p('กรุณาเข้าสู่ระบบและแนบหลักฐานการชำระเงินที่ถูกต้องอีกครั้ง');
    $html = mail_layout('กรุณาส่งหลักฐานการชำระเงินใหม่', 'หลักฐานการชำระเงินไม่ถูกต้อง', $inner, ['url' => url('pay.php?kind=' . $pay['kind']), 'label' => 'ส่งหลักฐานการชำระเงินอีกครั้ง']);
    $text = "เรียน คุณ{$name}\n\nหลักฐานการชำระ{$kind}ของใบสมัคร {$app['app_no']} ไม่ถูกต้อง\nเหตุผล: {$pay['reject_reason']}\n\nส่งหลักฐานอีกครั้ง: " . url('pay.php?kind=' . $pay['kind']);
    return [$subject, $html, $text];
}

// 9) รายงานตัวเรียบร้อย
function mail_reportin_ok(array $app, ?string $programName, ?string $studentNo, ?string $note): array
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $subject = "ยืนยันการรายงานตัวนิสิตใหม่ ใบสมัคร {$app['app_no']}";
    $rows = ['เลขที่ใบสมัคร' => e($app['app_no']), 'สาขาวิชา' => e($programName ?? '-'), 'สถานะ' => '<span style="color:#1E7A46">รายงานตัวเรียบร้อย</span>'];
    if ($studentNo) $rows['รหัสนิสิต'] = '<span style="font-size:18px;color:#B0006A">' . e($studentNo) . '</span>';
    $inner = mail_p('เรียน คุณ' . e($name)) . mail_p('มหาวิทยาลัยฯ ได้ตรวจสอบเอกสารการรายงานตัวของท่านเรียบร้อยแล้ว ขอต้อนรับเข้าสู่ครอบครัว มจร.วิทยาเขตแพร่')
        . mail_box($rows, '#1E7A46');
    if ($note) $inner .= '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px"><b>แจ้งเพิ่มเติม:</b> ' . nl2br(e($note)) . '</div>';
    $inner .= mail_p('กรุณาติดตามประกาศการปฐมนิเทศและการลงทะเบียนเรียนจากมหาวิทยาลัย');
    $html = mail_layout('ขอต้อนรับนิสิตใหม่', 'รายงานตัวเรียบร้อย', $inner, ['url' => url('dashboard.php'), 'label' => 'ดูสถานะและพิมพ์แบบรายงานตัว']);
    $text = "เรียน คุณ{$name}\n\nรายงานตัวเรียบร้อย ใบสมัคร {$app['app_no']}" . ($studentNo ? "\nรหัสนิสิต: {$studentNo}" : '') . ($note ? "\n{$note}" : '') . "\n\nติดตามประกาศปฐมนิเทศและลงทะเบียนเรียนจากมหาวิทยาลัย\n" . url('dashboard.php');
    return [$subject, $html, $text];
}

// 10) ขอให้แก้ไขเอกสารรายงานตัว
function mail_reportin_revision(array $app, string $note): array
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $subject = "แจ้งแก้ไขเอกสารรายงานตัว ใบสมัคร {$app['app_no']}";
    $inner = mail_p('เรียน คุณ' . e($name)) . mail_p('เจ้าหน้าที่ตรวจเอกสารรายงานตัวของท่านแล้ว พบรายการที่ต้องแก้ไข ดังนี้')
        . '<div style="margin:0 0 14px;padding:14px 16px;background:#E8F1F8;border:1px solid #B9D3E8;border-radius:8px;font-size:15px">' . nl2br(e($note)) . '</div>'
        . mail_p('กรุณาเข้าสู่ระบบแก้ไขและส่งใหม่ภายในกำหนดรายงานตัว');
    $html = mail_layout('กรุณาแก้ไขเอกสารรายงานตัว', 'แจ้งแก้ไขเอกสารรายงานตัว', $inner, ['url' => url('reportin.php'), 'label' => 'แก้ไขข้อมูลรายงานตัว']);
    $text = "เรียน คุณ{$name}\n\nเอกสารรายงานตัว ใบสมัคร {$app['app_no']} ต้องแก้ไข:\n{$note}\n\nแก้ไขที่: " . url('reportin.php');
    return [$subject, $html, $text];
}

// 11) เตือนรายงานตัว
function mail_reportin_reminder(array $app, array $prog): array
{
    $name = trim($app['prefix'] . $app['first_name'] . ' ' . $app['last_name']);
    $subject = 'เตือนการรายงานตัวนิสิตใหม่ — ใบสมัคร ' . $app['app_no'];
    $win = ($prog['report_open'] ? thai_date($prog['report_open']) : 'บัดนี้') . ' ถึง ' . ($prog['report_close'] ? thai_date($prog['report_close']) : 'ตามประกาศ');
    $inner = mail_p('เรียน คุณ' . e($name)) . mail_p('ท่านผ่านการคัดเลือกเข้าศึกษา แต่ระบบยังไม่พบการรายงานตัวของท่าน กรุณาดำเนินการในระบบภายในกำหนด มิฉะนั้นอาจถือว่าสละสิทธิ์')
        . mail_box(['เลขที่ใบสมัคร' => e($app['app_no']), 'ช่วงรายงานตัว' => e($win)], '#C99D21');
    if (!empty($prog['report_note'])) $inner .= '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px">' . nl2br(e($prog['report_note'])) . '</div>';
    $html = mail_layout('ถึงเวลารายงานตัวนิสิตใหม่', 'เตือนการรายงานตัว', $inner, ['url' => url('reportin.php'), 'label' => 'รายงานตัวออนไลน์']);
    $text = "เรียน คุณ{$name}\n\nกรุณารายงานตัวในระบบ ช่วง {$win} (ใบสมัคร {$app['app_no']})\n" . url('reportin.php');
    return [$subject, $html, $text];
}

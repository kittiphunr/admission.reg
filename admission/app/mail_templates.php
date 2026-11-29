<?php
declare(strict_types=1);

/**
 * เทมเพลตอีเมลทางการ (HTML แบบตาราง + inline CSS เพื่อให้แสดงผลได้ในทุกโปรแกรมอีเมล)
 * ทุกฟังก์ชันคืนค่า [subject, html, text]
 */

// ตัวติดตั้ง (install.php) ไม่ได้โหลด bootstrap — ให้แน่ใจว่ามีฟังก์ชันสองภาษา
if (!function_exists('t')) require_once __DIR__ . '/i18n.php';

function mail_layout(string $preheader, string $title, string $inner, ?array $button = null, string $footerNote = ''): string
{
    $contact = cfg('contact');
    $en = is_en();
    $office = $en ? mail_office_en($contact) : (string)$contact['office'];
    $address = $en ? (string)(($contact['address_en'] ?? '') !== '' ? $contact['address_en'] : ($contact['address'] ?? '')) : (string)($contact['address'] ?? '');
    $btn = '';
    if ($button) {
        $btn = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:28px auto 8px"><tr><td align="center" bgcolor="#B0006A" style="border-radius:8px">'
            . '<a href="' . e($button['url']) . '" style="display:inline-block;padding:14px 34px;font-family:Sarabun,Tahoma,Arial,sans-serif;font-size:16px;font-weight:bold;color:#ffffff;text-decoration:none;border-radius:8px;border:2px solid #B0006A">'
            . e($button['label']) . '</a></td></tr></table>'
            . '<p style="margin:12px 0 0;font-size:12px;color:#8a7f82;text-align:center;word-break:break-all">' . t('หากปุ่มกดไม่ได้ ให้คัดลอกลิงก์นี้ไปเปิดในเบราว์เซอร์:', 'If the button does not work, copy this link into your browser:') . '<br><a href="' . e($button['url']) . '" style="color:#B0006A">' . e($button['url']) . '</a></p>';
    }
    return '<!doctype html><html lang="' . ($en ? 'en' : 'th') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#F7EEF2;font-family:Sarabun,Tahoma,Arial,sans-serif;color:#2A2024">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0">' . e($preheader) . '</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#F7EEF2"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #EBDCE3">'
        // header
        . '<tr><td bgcolor="#B0006A" style="padding:22px 28px;border-bottom:5px solid #C99D21"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
        . '<td width="64" valign="middle"><div style="width:56px;height:56px;border-radius:50%;background:#ffffff;text-align:center;line-height:56px"><img src="' . e(url('assets/logo-crest.png')) . '" alt="' . t('มจร', 'MCU') . '" width="34" style="width:34px;height:auto;vertical-align:middle;border:0"></div></td>'
        . '<td valign="middle" style="padding-left:14px;color:#ffffff"><div style="font-size:17px;font-weight:bold;line-height:1.3">' . t('มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย', 'Mahachulalongkornrajavidyalaya University') . '</div>'
        . '<div style="font-size:13px;color:#F5DDB0">' . t('วิทยาเขตแพร่ · งานรับสมัครนิสิต ปีการศึกษา ๒๕๗๐', 'Phrae Campus · Student Admissions · Academic Year ' . ((int)cfg('cycle.year_be', 2570) - 543)) . '</div></td></tr></table></td></tr>'
        // body
        . '<tr><td style="padding:32px 32px 24px;font-size:16px;line-height:1.75"><h1 style="margin:0 0 18px;font-size:21px;color:#B0006A;line-height:1.35">' . e($title) . '</h1>'
        . $inner . $btn . '</td></tr>'
        // signature
        . '<tr><td style="padding:0 32px 28px;font-size:15px;line-height:1.7"><p style="margin:0">' . t('จึงเรียนมาเพื่อโปรดทราบ', 'Thank you for your attention.') . '</p><p style="margin:14px 0 0">' . t('ขอแสดงความนับถือ', 'Yours sincerely,') . '<br><b>' . e($office) . '</b></p></td></tr>'
        // footer
        . '<tr><td bgcolor="#FDF6F9" style="padding:18px 32px;font-size:12px;line-height:1.7;color:#6B5F63;border-top:1px solid #EBDCE3">'
        . ($footerNote !== '' ? '<p style="margin:0 0 8px">' . $footerNote . '</p>' : '')
        . (($cp = contact_person()) ? '<p style="margin:0 0 4px"><b>' . t('ผู้รับผิดชอบการรับสมัคร: ', 'Admissions officer in charge: ') . '</b>' . e($cp['name']) . ($cp['phone'] !== '' ? ' · ' . t('โทร. ', 'Tel. ') . e($cp['phone']) : '') . ($cp['email'] !== '' ? ' · ' . e($cp['email']) : '') . '</p>' : '')
        . ($address !== '' ? '<p style="margin:0 0 4px">' . e($address) . '</p>' : '') . '<p style="margin:0">' . t('โทร. ', 'Tel. ') . e($contact['phone']) . ' · ' . t('อีเมล ', 'E-mail ') . e($contact['email']) . '</p>'
        . '<p style="margin:8px 0 0">' . t('อีเมลฉบับนี้ส่งโดยระบบอัตโนมัติ กรุณาอย่าตอบกลับโดยตรง หากท่านไม่ได้เป็นผู้ดำเนินการ โปรดละเว้นอีเมลนี้ ทางมหาวิทยาลัยจะไม่ขอรหัสผ่านของท่านทางอีเมลหรือโทรศัพท์',
            'This e-mail was sent automatically; please do not reply to it directly. If you did not initiate this request, please ignore this message. The University will never ask for your password by e-mail or telephone.') . '</p>'
        . '</td></tr></table></td></tr></table></body></html>';
}

/** ชื่อหน่วยงานผู้ส่งภาษาอังกฤษ (office_en → office ถ้าไม่มีอักษรไทย → ค่าเริ่มต้น) */
function mail_office_en(array $contact): string
{
    if (!empty($contact['office_en'])) return (string)$contact['office_en'];
    $o = (string)($contact['office'] ?? '');
    if ($o !== '' && !preg_match('/[\x{0E00}-\x{0E7F}]/u', $o)) return $o;
    return 'Student Admissions Office, Mahachulalongkornrajavidyalaya University, Phrae Campus';
}
/** ชื่อผู้สมัครสำหรับคำขึ้นต้นอีเมล (ไทย: คงรูปเดิม; อังกฤษ: แปลงคำนำหน้าไทยเป็น Mr./Ms. ...) */
function mail_person_name(array $app): string
{
    $pre = (string)($app['prefix'] ?? '');
    if (!is_en()) return trim($pre . ($app['first_name'] ?? '') . ' ' . ($app['last_name'] ?? ''));
    $pre = ['นาย' => 'Mr.', 'นางสาว' => 'Ms.', 'นาง' => 'Mrs.', 'พระ' => 'Venerable', 'สามเณร' => 'Novice', 'อื่น ๆ' => '', 'Other' => ''][$pre] ?? $pre;
    return full_name($pre, (string)($app['first_name'] ?? ''), (string)($app['last_name'] ?? ''));
}
/** คำขึ้นต้น HTML / ข้อความธรรมดา */
function mail_dear(string $name): string
{
    return mail_p(t('เรียน คุณ' . e($name), 'Dear ' . e($name) . ','));
}
function mail_dear_text(string $name): string
{
    return t("เรียน คุณ{$name}", "Dear {$name},");
}
/** ชื่อสาขาตามภาษาของอีเมล (อังกฤษ: หา name_en จากชื่อไทยที่ส่งมา ถ้าไม่พบใช้ชื่อเดิม) */
function mail_prog_name(?string $name): ?string
{
    if ($name === null || !is_en()) return $name;
    try {
        $r = row('SELECT name, name_en FROM programs WHERE name=? LIMIT 1', [$name]);
        if ($r) return prog_name($r);
    } catch (Throwable $e) {
    }
    return $name;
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

// 1) ยืนยันอีเมล  ($lang: ภาษาของผู้รับ ถ้าไม่ระบุใช้ภาษาของผู้เยี่ยมชมปัจจุบัน)
function mail_verify(string $name, string $link, ?string $lang = null): array
{
    return lang_scope($lang ?? lang(), function () use ($name, $link): array {
        $subject = t('ยืนยันที่อยู่อีเมลเพื่อเริ่มสมัครเรียน — มจร.วิทยาเขตแพร่ ปีการศึกษา ๒๕๗๐', 'Please verify your e-mail address to start your application — MCU Phrae Campus');
        $inner = mail_dear($name)
            . mail_p(t('ขอบคุณที่สนใจสมัครเข้าศึกษาต่อ ณ มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่ เพื่อความปลอดภัยของข้อมูลและเพื่อให้เจ้าหน้าที่ติดต่อท่านได้ ขอให้ท่านยืนยันที่อยู่อีเมลนี้ โดยกดปุ่มด้านล่าง',
                'Thank you for your interest in studying at Mahachulalongkornrajavidyalaya University, Phrae Campus. To keep your information secure and to allow our staff to contact you, please verify this e-mail address by pressing the button below.'))
            . mail_p(t('ลิงก์นี้ใช้ได้ภายใน <b>24 ชั่วโมง</b> นับจากเวลาที่ได้รับอีเมลนี้', 'This link is valid for <b>24 hours</b> from the time you received this e-mail.'));
        $html = mail_layout(t('กดยืนยันอีเมลเพื่อเริ่มกรอกใบสมัคร', 'Verify your e-mail to start your application'), t('ยืนยันที่อยู่อีเมลของท่าน', 'Verify your e-mail address'), $inner,
            ['url' => $link, 'label' => t('ยืนยันอีเมล', 'Verify e-mail')]);
        $text = mail_dear_text($name) . t("\n\nกรุณายืนยันอีเมลเพื่อเริ่มสมัครเรียน (ลิงก์ใช้ได้ 24 ชั่วโมง):\n{$link}\n\nหากท่านไม่ได้สมัครสมาชิก โปรดละเว้นอีเมลนี้\n\nงานรับสมัครนิสิต มจร.วิทยาเขตแพร่",
            "\n\nPlease verify your e-mail address to start your application (the link is valid for 24 hours):\n{$link}\n\nIf you did not register an account, please ignore this e-mail.\n\nYours sincerely,\nStudent Admissions, MCU Phrae Campus");
        return [$subject, $html, $text];
    });
}

// 2) ส่งใบสมัครสำเร็จ
function mail_submitted(array $user, array $app, ?string $programName): array
{
    return lang_scope(user_lang($user ?: $app), function () use ($app, $programName): array {
        $programName = mail_prog_name($programName);
        $subject = t('ได้รับใบสมัครของท่านแล้ว เลขที่ ', 'We have received your application — No. ') . $app['app_no'];
        $name = mail_person_name($app);
        $inner = mail_dear($name)
            . mail_p(t('มหาวิทยาลัยฯ ได้รับใบสมัครเข้าศึกษาต่อของท่านเรียบร้อยแล้ว โดยมีรายละเอียดดังนี้', 'The University has received your application for admission. The details are as follows:'))
            . mail_box([
                t('เลขที่ใบสมัคร', 'Application No.') => '<span style="font-size:18px;color:#B0006A">' . e($app['app_no']) . '</span>',
                t('สาขาวิชา', 'Program') => e($programName ?? '-'),
                t('วันที่ส่งใบสมัคร', 'Date submitted') => e(thai_date($app['submitted_at'], true)),
                t('สถานะปัจจุบัน', 'Current status') => e(status_label('pending')),
            ])
            . mail_p(t('เจ้าหน้าที่จะตรวจสอบเอกสารและแจ้งผลทางอีเมลนี้ ท่านสามารถเข้าสู่ระบบเพื่อติดตามสถานะได้ตลอดเวลา', 'Our staff will check your documents and notify you of the outcome by e-mail. You may also log in at any time to follow the status of your application.'));
        $html = mail_layout(t('เลขที่ใบสมัครของท่านคือ ', 'Your application number is ') . $app['app_no'], t('ยืนยันการรับใบสมัคร', 'Application received'), $inner,
            ['url' => url('dashboard.php'), 'label' => t('ตรวจสอบสถานะการสมัคร', 'Check application status')], t('โปรดเก็บเลขที่ใบสมัครไว้เป็นหลักฐานในการติดต่อเจ้าหน้าที่', 'Please keep your application number for any correspondence with our staff.'));
        $text = mail_dear_text($name) . t("\n\nได้รับใบสมัครแล้ว\nเลขที่ใบสมัคร: {$app['app_no']}\nสาขา: ", "\n\nWe have received your application.\nApplication No.: {$app['app_no']}\nProgram: ") . ($programName ?? '-')
            . t("\nสถานะ: ", "\nStatus: ") . status_label('pending') . t("\n\nตรวจสอบสถานะ: ", "\n\nCheck your status: ") . url('dashboard.php');
        return [$subject, $html, $text];
    });
}

// 3) เจ้าหน้าที่เปลี่ยนสถานะ
function mail_status(array $app, string $status, string $note): array
{
    return lang_scope(user_lang($app), function () use ($app, $status, $note): array {
        $label = status_label($status);
        $name = mail_person_name($app);
        [, $fg] = STATUS_COLORS[$status];
        $accent = ['approved' => '#1E7A46', 'revision' => '#1F5E8C', 'rejected' => '#B3261E', 'pending' => '#C9922B'][$status] ?? '#C9922B';
        $subject = t("แจ้งผลการตรวจสอบใบสมัคร {$app['app_no']}: {$label}", "Application {$app['app_no']} — review result: {$label}");
        $inner = mail_dear($name)
            . mail_p(t('งานรับสมัครนิสิตขอแจ้งผลการพิจารณาใบสมัครของท่าน ดังนี้', 'The Student Admissions Office would like to inform you of the outcome of the review of your application:'))
            . mail_box([t('เลขที่ใบสมัคร', 'Application No.') => e($app['app_no']), t('สถานะ', 'Status') => '<span style="color:' . $fg . '">' . e($label) . '</span>'], $accent)
            . mail_p(e(status_help($status)));
        if ($note !== '') {
            $inner .= '<p style="margin:0 0 6px;font-size:14px;color:#6B5F63">' . t('ข้อความจากเจ้าหน้าที่:', 'Message from the staff:') . '</p>'
                . '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px">' . nl2br(e($note)) . '</div>';
        }
        $btnLabel = $status === 'revision' ? t('เข้าสู่ระบบเพื่อแก้ไขใบสมัคร', 'Log in to correct your application') : t('ตรวจสอบสถานะการสมัคร', 'Check application status');
        $html = mail_layout(t("สถานะใบสมัคร {$app['app_no']}: {$label}", "Application {$app['app_no']} status: {$label}"), t('แจ้งผลการตรวจสอบใบสมัคร', 'Application review result'), $inner, ['url' => url('dashboard.php'), 'label' => $btnLabel]);
        $text = mail_dear_text($name) . t("\n\nใบสมัครเลขที่ {$app['app_no']}\nสถานะ: {$label}\n", "\n\nApplication No. {$app['app_no']}\nStatus: {$label}\n") . status_help($status)
            . ($note !== '' ? t("\n\nข้อความจากเจ้าหน้าที่:\n{$note}", "\n\nMessage from the staff:\n{$note}") : '') . t("\n\nตรวจสอบสถานะ: ", "\n\nCheck your status: ") . url('dashboard.php');
        return [$subject, $html, $text];
    });
}

// 4) รีเซ็ตรหัสผ่าน  ($lang: ภาษาของผู้รับ ถ้าไม่ระบุใช้ภาษาของผู้เยี่ยมชมปัจจุบัน)
function mail_reset(string $name, string $link, ?string $lang = null): array
{
    return lang_scope($lang ?? lang(), function () use ($name, $link): array {
        $subject = t('ตั้งรหัสผ่านใหม่ — ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่', 'Reset your password — MCU Phrae Campus Admissions');
        $inner = mail_dear($name)
            . mail_p(t('ระบบได้รับคำขอตั้งรหัสผ่านใหม่สำหรับบัญชีของท่าน กรุณากดปุ่มด้านล่างเพื่อกำหนดรหัสผ่านใหม่ ลิงก์ใช้ได้ภายใน <b>1 ชั่วโมง</b>',
                'We received a request to reset the password of your account. Please press the button below to choose a new password. The link is valid for <b>1 hour</b>.'))
            . mail_p(t('หากท่านไม่ได้เป็นผู้ขอ โปรดละเว้นอีเมลนี้ รหัสผ่านเดิมของท่านจะไม่เปลี่ยนแปลง', 'If you did not make this request, please ignore this e-mail; your current password will remain unchanged.'));
        $html = mail_layout(t('ลิงก์ตั้งรหัสผ่านใหม่ (ใช้ได้ 1 ชั่วโมง)', 'Password reset link (valid for 1 hour)'), t('ตั้งรหัสผ่านใหม่', 'Reset your password'), $inner, ['url' => $link, 'label' => t('ตั้งรหัสผ่านใหม่', 'Reset password')]);
        $text = mail_dear_text($name) . t("\n\nตั้งรหัสผ่านใหม่ (ใช้ได้ 1 ชั่วโมง):\n{$link}\n\nหากท่านไม่ได้เป็นผู้ขอ โปรดละเว้นอีเมลนี้",
            "\n\nReset your password (the link is valid for 1 hour):\n{$link}\n\nIf you did not make this request, please ignore this e-mail.");
        return [$subject, $html, $text];
    });
}

// 5) แจ้งกำหนดการสอบ/สัมภาษณ์
function mail_exam(array $app, array $session, ?int $seat): array
{
    return lang_scope(user_lang($app), function () use ($app, $session, $seat): array {
        $name = mail_person_name($app);
        $kind = t(EXAM_KINDS[$session['kind']] ?? 'สอบ', ['written' => 'written examination', 'interview' => 'interview', 'both' => 'written examination and interview'][$session['kind']] ?? 'examination');
        $subject = t("แจ้งกำหนดการ{$kind} ใบสมัคร {$app['app_no']}", "Schedule of your {$kind} — Application {$app['app_no']}");
        $rows = [
            t('เลขที่ใบสมัคร', 'Application No.') => e($app['app_no']),
            t('รายการ', 'Session') => e($session['title'] . ' (' . $kind . ')'),
            t('วันที่', 'Date') => e(thai_date_long($session['exam_date'])),
            t('เวลา', 'Time') => e(exam_time_range($session)),
            t('สถานที่', 'Venue') => e($session['venue'] . ($session['room'] !== '' ? ' ' . $session['room'] : '')),
        ];
        if ($seat) $rows[t('เลขที่นั่งสอบ/ลำดับ', 'Seat / queue No.')] = '<span style="font-size:18px;color:#B0006A">' . (int)$seat . '</span>';
        $inner = mail_dear($name)
            . mail_p(t('มหาวิทยาลัยฯ ขอแจ้งกำหนดการ' . e($kind) . 'สำหรับผู้สมัครที่ผ่านการตรวจเอกสาร ดังนี้', 'The University is pleased to inform you of the schedule of your ' . e($kind) . ', for applicants whose documents have been approved:'))
            . mail_box($rows, '#C99D21')
            . '<p style="margin:0 0 6px;font-weight:bold">' . t('สิ่งที่ต้องนำมาในวันสอบ', 'Please bring the following on the day') . '</p>'
            . '<ul style="margin:0 0 14px;padding-left:22px"><li>' . t('บัตรประจำตัวผู้เข้าสอบ (พิมพ์จากระบบ)', 'Your candidate card (printed from the system)') . '</li><li>' . t('บัตรประจำตัวประชาชนฉบับจริง', 'Your original identity document (national ID card or passport)') . '</li><li>' . t('เครื่องเขียนตามที่จำเป็น', 'Any stationery you may need') . '</li></ul>'
            . mail_p(t('กรุณามาถึงสถานที่สอบก่อนเวลาอย่างน้อย <b>30 นาที</b> และแต่งกายสุภาพ', 'Please arrive at least <b>30 minutes</b> before the start time and dress neatly.'));
        if (!empty($session['note'])) {
            $inner .= '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px"><b>' . t('หมายเหตุ:', 'Note:') . '</b> ' . nl2br(e($session['note'])) . '</div>';
        }
        $html = mail_layout(t('วันสอบของท่าน: ', 'Your session: ') . thai_date_long($session['exam_date']) . ' ' . exam_time_range($session), t('แจ้งกำหนดการ' . $kind, 'Schedule of your ' . $kind), $inner,
            ['url' => url('dashboard.php'), 'label' => t('ดูกำหนดการและพิมพ์บัตรประจำตัวสอบ', 'View schedule and print your candidate card')]);
        $text = mail_dear_text($name) . t("\n\nแจ้งกำหนดการ{$kind} ใบสมัคร {$app['app_no']}\n{$session['title']}\nวันที่: ", "\n\nSchedule of your {$kind} — Application {$app['app_no']}\n{$session['title']}\nDate: ") . thai_date_long($session['exam_date'])
            . t("\nเวลา: ", "\nTime: ") . exam_time_range($session)
            . t("\nสถานที่: ", "\nVenue: ") . "{$session['venue']} {$session['room']}" . ($seat ? t("\nเลขที่นั่ง: ", "\nSeat No.: ") . $seat : '')
            . t("\n\nนำบัตรประจำตัวผู้เข้าสอบ (พิมพ์จากระบบ) และบัตรประชาชนมาด้วย มาก่อนเวลา 30 นาที\n", "\n\nPlease bring your candidate card (printed from the system) and your identity document, and arrive 30 minutes early.\n")
            . (!empty($session['note']) ? t('หมายเหตุ: ', 'Note: ') . "{$session['note']}\n" : '') . t("\nพิมพ์บัตรสอบ: ", "\nPrint your candidate card: ") . url('dashboard.php');
        return [$subject, $html, $text];
    });
}

// 6) ประกาศผลการคัดเลือก
function mail_result(array $app, ?string $programName): array
{
    return lang_scope(user_lang($app), function () use ($app, $programName): array {
        $programName = mail_prog_name($programName);
        $name = mail_person_name($app);
        $r = $app['result'];
        $label = result_label($r) . ($r === 'reserve' && $app['result_rank'] ? t(' ลำดับที่ ', ' no. ') . $app['result_rank'] : '');
        $accent = ['passed' => '#1E7A46', 'reserve' => '#9A6200', 'failed' => '#B3261E'][$r];
        $subject = t("ประกาศผลการคัดเลือก ใบสมัคร {$app['app_no']}: {$label}", "Admission result — Application {$app['app_no']}: {$label}");
        $msg = [
            'passed' => t('ขอแสดงความยินดี ท่านผ่านการคัดเลือกเข้าศึกษาต่อ กรุณาติดตามประกาศขั้นตอนการรายงานตัวและลงทะเบียนเรียนจากมหาวิทยาลัยอย่างใกล้ชิด',
                'Congratulations! You have been selected for admission. Please follow the University\'s announcements closely regarding the report-in and course registration procedures.'),
            'reserve' => t('ท่านอยู่ในบัญชีรายชื่อสำรอง หากมีผู้สละสิทธิ์ มหาวิทยาลัยจะติดต่อท่านตามลำดับ กรุณาติดตามประกาศอย่างต่อเนื่อง',
                'You are on the waiting list. If a place becomes available, the University will contact you in order of ranking. Please keep following the announcements.'),
            'failed' => t('ขอขอบคุณที่ให้ความสนใจสมัครเข้าศึกษาต่อ ในการนี้ท่านไม่ผ่านการคัดเลือกในรอบนี้ ทางมหาวิทยาลัยขอเป็นกำลังใจและหวังว่าจะได้ต้อนรับท่านในโอกาสต่อไป',
                'Thank you for your interest in studying with us. We regret to inform you that you were not selected in this round. We wish you every success and hope to welcome you in the future.'),
        ][$r];
        $rows = [t('เลขที่ใบสมัคร', 'Application No.') => e($app['app_no']), t('สาขาวิชา', 'Program') => e($programName ?? '-'), t('ผลการคัดเลือก', 'Result') => '<span style="color:' . $accent . '">' . e($label) . '</span>'];
        $inner = mail_dear($name) . mail_p(t('มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่ ขอประกาศผลการคัดเลือกเข้าศึกษา ปีการศึกษา ๒๕๗๐ ดังนี้', 'Mahachulalongkornrajavidyalaya University, Phrae Campus, is pleased to announce the admission result for academic year ' . ((int)cfg('cycle.year_be', 2570) - 543) . ' as follows:'))
            . mail_box($rows, $accent) . mail_p(e($msg));
        if (!empty($app['result_note'])) {
            $inner .= '<p style="margin:0 0 6px;font-size:14px;color:#6B5F63">' . t('หมายเหตุจากเจ้าหน้าที่:', 'Note from the staff:') . '</p><div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px">' . nl2br(e($app['result_note'])) . '</div>';
        }
        $html = mail_layout(t("ผลการคัดเลือก: {$label}", "Admission result: {$label}"), t('ประกาศผลการคัดเลือก', 'Admission result announcement'), $inner, ['url' => url('dashboard.php'), 'label' => t('เข้าสู่ระบบเพื่อดูผลการคัดเลือก', 'Log in to view your result')]);
        $text = mail_dear_text($name) . t("\n\nประกาศผลการคัดเลือก ใบสมัคร {$app['app_no']}\nสาขา: ", "\n\nAdmission result — Application {$app['app_no']}\nProgram: ") . ($programName ?? '-') . t("\nผล: ", "\nResult: ") . "{$label}\n\n{$msg}\n"
            . (!empty($app['result_note']) ? t('หมายเหตุ: ', 'Note: ') . "{$app['result_note']}\n" : '') . t("\nดูรายละเอียด: ", "\nView details: ") . url('dashboard.php');
        return [$subject, $html, $text];
    });
}

// 7) ยืนยันการชำระเงิน
function mail_payment_verified(array $app, array $pay): array
{
    return lang_scope(user_lang($app), function () use ($app, $pay): array {
        $name = mail_person_name($app);
        $kind = pay_kind_label($pay['kind']);
        $subject = t("ยืนยันการชำระเงิน{$kind} ใบสมัคร {$app['app_no']}", "Payment confirmed: {$kind} — Application {$app['app_no']}");
        $next = $pay['kind'] === 'application'
            ? t('ท่านมีสิทธิ์ได้รับการจัดรอบสอบ/สัมภาษณ์ ระบบจะแจ้งกำหนดการทางอีเมลเมื่อจัดรอบเรียบร้อย', 'You are now eligible to be assigned an examination / interview session. We will notify you of the schedule by e-mail once it has been arranged.')
            : t('กรุณาดำเนินการรายงานตัวในระบบให้ครบถ้วนภายในกำหนด', 'Please complete your report-in in the system before the deadline.');
        $inner = mail_dear($name) . mail_p(t('มหาวิทยาลัยฯ ได้ตรวจสอบหลักฐานและยืนยันการรับชำระเงินของท่านเรียบร้อยแล้ว ดังนี้', 'The University has checked your evidence of payment and confirmed receipt of your payment, as follows:'))
            . mail_box([t('เลขที่ใบสมัคร', 'Application No.') => e($app['app_no']), t('รายการ', 'Item') => e($kind), t('จำนวนเงิน', 'Amount') => e(money($pay['amount'])) . t(' บาท', ' THB'),
                        t('เลขที่หลักฐาน', 'Receipt No.') => e($pay['receipt_no']), t('วันที่ชำระ', 'Date paid') => e(thai_date($pay['paid_at'], true))], '#1E7A46')
            . mail_p(e($next));
        $html = mail_layout(t('ยืนยันการรับชำระเงินแล้ว', 'Your payment has been confirmed'), t('ยืนยันการรับชำระเงิน', 'Payment confirmation'), $inner, ['url' => url('dashboard.php'), 'label' => t('ดูสถานะและพิมพ์หลักฐานการชำระเงิน', 'View status and print your receipt')]);
        $text = mail_dear_text($name) . t("\n\nยืนยันการรับชำระ{$kind} จำนวน ", "\n\nWe confirm receipt of your payment ({$kind}) of ") . money($pay['amount']) . t(" บาท\nเลขที่หลักฐาน: {$pay['receipt_no']}\nใบสมัคร: {$app['app_no']}\n\n{$next}\n\nพิมพ์หลักฐาน: ", " THB\nReceipt No.: {$pay['receipt_no']}\nApplication No.: {$app['app_no']}\n\n{$next}\n\nPrint your receipt: ") . url('dashboard.php');
        return [$subject, $html, $text];
    });
}

// 8) หลักฐานการชำระเงินไม่ถูกต้อง
function mail_payment_rejected(array $app, array $pay): array
{
    return lang_scope(user_lang($app), function () use ($app, $pay): array {
        $name = mail_person_name($app);
        $kind = pay_kind_label($pay['kind']);
        $subject = t("หลักฐานการชำระเงินไม่ถูกต้อง ใบสมัคร {$app['app_no']}", "Payment evidence not accepted — Application {$app['app_no']}");
        $inner = mail_dear($name) . mail_p(t('เจ้าหน้าที่ตรวจสอบหลักฐานการชำระเงิน' . e($kind) . ' (จำนวน ' . e(money($pay['amount'])) . ' บาท) แล้วพบว่ายังไม่สามารถยืนยันได้',
                'Our staff have checked your evidence of payment for the ' . e($kind) . ' (amount: ' . e(money($pay['amount'])) . ' THB) and unfortunately could not confirm it.'))
            . '<p style="margin:0 0 6px;font-size:14px;color:#6B5F63">' . t('เหตุผล:', 'Reason:') . '</p><div style="margin:0 0 14px;padding:14px 16px;background:#FDECEA;border:1px solid #F3B8B3;border-radius:8px;font-size:15px">' . nl2br(e($pay['reject_reason'])) . '</div>'
            . mail_p(t('กรุณาเข้าสู่ระบบและแนบหลักฐานการชำระเงินที่ถูกต้องอีกครั้ง', 'Please log in and upload the correct evidence of payment again.'));
        $html = mail_layout(t('กรุณาส่งหลักฐานการชำระเงินใหม่', 'Please resubmit your payment evidence'), t('หลักฐานการชำระเงินไม่ถูกต้อง', 'Payment evidence not accepted'), $inner, ['url' => url('pay.php?kind=' . $pay['kind']), 'label' => t('ส่งหลักฐานการชำระเงินอีกครั้ง', 'Resubmit payment evidence')]);
        $text = mail_dear_text($name) . t("\n\nหลักฐานการชำระ{$kind}ของใบสมัคร {$app['app_no']} ไม่ถูกต้อง\nเหตุผล: {$pay['reject_reason']}\n\nส่งหลักฐานอีกครั้ง: ",
            "\n\nThe evidence of payment ({$kind}) for application {$app['app_no']} was not accepted.\nReason: {$pay['reject_reason']}\n\nResubmit your evidence: ") . url('pay.php?kind=' . $pay['kind']);
        return [$subject, $html, $text];
    });
}

// 9) รายงานตัวเรียบร้อย
function mail_reportin_ok(array $app, ?string $programName, ?string $studentNo, ?string $note): array
{
    return lang_scope(user_lang($app), function () use ($app, $programName, $studentNo, $note): array {
        $programName = mail_prog_name($programName);
        $name = mail_person_name($app);
        $subject = t("ยืนยันการรายงานตัวนิสิตใหม่ ใบสมัคร {$app['app_no']}", "New student report-in confirmed — Application {$app['app_no']}");
        $rows = [t('เลขที่ใบสมัคร', 'Application No.') => e($app['app_no']), t('สาขาวิชา', 'Program') => e($programName ?? '-'), t('สถานะ', 'Status') => '<span style="color:#1E7A46">' . e(report_label('verified')) . '</span>'];
        if ($studentNo) $rows[t('รหัสนิสิต', 'Student ID')] = '<span style="font-size:18px;color:#B0006A">' . e($studentNo) . '</span>';
        $inner = mail_dear($name) . mail_p(t('มหาวิทยาลัยฯ ได้ตรวจสอบเอกสารการรายงานตัวของท่านเรียบร้อยแล้ว ขอต้อนรับเข้าสู่ครอบครัว มจร.วิทยาเขตแพร่', 'The University has checked your report-in documents. Welcome to the MCU Phrae Campus family!'))
            . mail_box($rows, '#1E7A46');
        if ($note) $inner .= '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px"><b>' . t('แจ้งเพิ่มเติม:', 'Additional information:') . '</b> ' . nl2br(e($note)) . '</div>';
        $inner .= mail_p(t('กรุณาติดตามประกาศการปฐมนิเทศและการลงทะเบียนเรียนจากมหาวิทยาลัย', 'Please follow the University\'s announcements on orientation and course registration.'));
        $html = mail_layout(t('ขอต้อนรับนิสิตใหม่', 'Welcome, new student'), t('รายงานตัวเรียบร้อย', 'Report-in complete'), $inner, ['url' => url('dashboard.php'), 'label' => t('ดูสถานะและพิมพ์แบบรายงานตัว', 'View status and print your report-in form')]);
        $text = mail_dear_text($name) . t("\n\nรายงานตัวเรียบร้อย ใบสมัคร {$app['app_no']}", "\n\nYour report-in is complete — Application {$app['app_no']}") . ($studentNo ? t("\nรหัสนิสิต: ", "\nStudent ID: ") . $studentNo : '') . ($note ? "\n{$note}" : '')
            . t("\n\nติดตามประกาศปฐมนิเทศและลงทะเบียนเรียนจากมหาวิทยาลัย\n", "\n\nPlease follow the University's announcements on orientation and course registration.\n") . url('dashboard.php');
        return [$subject, $html, $text];
    });
}

// 10) ขอให้แก้ไขเอกสารรายงานตัว
function mail_reportin_revision(array $app, string $note): array
{
    return lang_scope(user_lang($app), function () use ($app, $note): array {
        $name = mail_person_name($app);
        $subject = t("แจ้งแก้ไขเอกสารรายงานตัว ใบสมัคร {$app['app_no']}", "Report-in documents need correction — Application {$app['app_no']}");
        $inner = mail_dear($name) . mail_p(t('เจ้าหน้าที่ตรวจเอกสารรายงานตัวของท่านแล้ว พบรายการที่ต้องแก้ไข ดังนี้', 'Our staff have checked your report-in documents and found items that need to be corrected:'))
            . '<div style="margin:0 0 14px;padding:14px 16px;background:#E8F1F8;border:1px solid #B9D3E8;border-radius:8px;font-size:15px">' . nl2br(e($note)) . '</div>'
            . mail_p(t('กรุณาเข้าสู่ระบบแก้ไขและส่งใหม่ภายในกำหนดรายงานตัว', 'Please log in, correct them and resubmit before the report-in deadline.'));
        $html = mail_layout(t('กรุณาแก้ไขเอกสารรายงานตัว', 'Please correct your report-in documents'), t('แจ้งแก้ไขเอกสารรายงานตัว', 'Report-in documents need correction'), $inner, ['url' => url('reportin.php'), 'label' => t('แก้ไขข้อมูลรายงานตัว', 'Correct report-in information')]);
        $text = mail_dear_text($name) . t("\n\nเอกสารรายงานตัว ใบสมัคร {$app['app_no']} ต้องแก้ไข:\n{$note}\n\nแก้ไขที่: ", "\n\nThe report-in documents for application {$app['app_no']} need correction:\n{$note}\n\nCorrect them here: ") . url('reportin.php');
        return [$subject, $html, $text];
    });
}

// 11) เตือนรายงานตัว
function mail_reportin_reminder(array $app, array $prog): array
{
    return lang_scope(user_lang($app), function () use ($app, $prog): array {
        $name = mail_person_name($app);
        $subject = t('เตือนการรายงานตัวนิสิตใหม่ — ใบสมัคร ', 'Reminder: new student report-in — Application ') . $app['app_no'];
        $win = ($prog['report_open'] ? thai_date($prog['report_open']) : t('บัดนี้', 'now')) . t(' ถึง ', ' to ') . ($prog['report_close'] ? thai_date($prog['report_close']) : t('ตามประกาศ', 'the date announced'));
        $inner = mail_dear($name) . mail_p(t('ท่านผ่านการคัดเลือกเข้าศึกษา แต่ระบบยังไม่พบการรายงานตัวของท่าน กรุณาดำเนินการในระบบภายในกำหนด มิฉะนั้นอาจถือว่าสละสิทธิ์',
                'You have been selected for admission, but we have not yet received your report-in. Please complete it in the system before the deadline; otherwise your place may be considered forfeited.'))
            . mail_box([t('เลขที่ใบสมัคร', 'Application No.') => e($app['app_no']), t('ช่วงรายงานตัว', 'Report-in period') => e($win)], '#C99D21');
        if (!empty($prog['report_note'])) $inner .= '<div style="margin:0 0 14px;padding:14px 16px;background:#FFF8E6;border:1px solid #F0D9A0;border-radius:8px;font-size:15px">' . nl2br(e($prog['report_note'])) . '</div>';
        $html = mail_layout(t('ถึงเวลารายงานตัวนิสิตใหม่', 'It is time for new student report-in'), t('เตือนการรายงานตัว', 'Report-in reminder'), $inner, ['url' => url('reportin.php'), 'label' => t('รายงานตัวออนไลน์', 'Report in online')]);
        $text = mail_dear_text($name) . t("\n\nกรุณารายงานตัวในระบบ ช่วง {$win} (ใบสมัคร {$app['app_no']})\n", "\n\nPlease complete your report-in in the system during {$win} (application {$app['app_no']}).\n") . url('reportin.php');
        return [$subject, $html, $text];
    });
}

<?php
declare(strict_types=1);

/** ส่งอีเมลแจ้งกำหนดการสอบแบบเป็นชุด (กันหมดเวลา) — คืน [ส่งสำเร็จ, ล้มเหลว, คงเหลือ] */
function send_exam_notices(int $sessionId, int $limit = 100): array
{
    @set_time_limit(180);
    $session = row('SELECT * FROM exam_sessions WHERE id=?', [$sessionId]);
    if (!$session) return [0, 0, 0];
    $list = rows('SELECT a.*, u.email, u.full_name AS acct_name FROM applications a JOIN users u ON u.id=a.user_id
                  WHERE a.exam_session_id=? AND a.status="approved" AND a.exam_notified_at IS NULL ORDER BY a.exam_seat LIMIT ' . (int)$limit, [$sessionId]);
    $ok = $bad = 0;
    foreach ($list as $a) {
        [$s, $h, $t] = lang_scope(user_lang($a), fn() => mail_exam($a, $session, $a['exam_seat'] ? (int)$a['exam_seat'] : null));
        if (send_mail($a['email'], $a['acct_name'], $s, $h, $t)) {
            q('UPDATE applications SET exam_notified_at=? WHERE id=?', [now(), $a['id']]);
            $ok++;
        } else $bad++;
    }
    $left = (int)row('SELECT COUNT(*) c FROM applications WHERE exam_session_id=? AND status="approved" AND exam_notified_at IS NULL', [$sessionId])['c'];
    return [$ok, $bad, $left];
}

/** ส่งอีเมลแจ้งผลการคัดเลือกแบบเป็นชุด — คืน [ส่งสำเร็จ, ล้มเหลว, คงเหลือ] */
function send_result_notices(int $programId, int $limit = 100): array
{
    @set_time_limit(180);
    $prog = row('SELECT name, name_en, faculty_en FROM programs WHERE id=?', [$programId]);
    $list = rows('SELECT a.*, u.email, u.full_name AS acct_name FROM applications a JOIN users u ON u.id=a.user_id
                  WHERE a.program_id=? AND a.status="approved" AND a.result IS NOT NULL AND a.result_notified_at IS NULL ORDER BY a.id LIMIT ' . (int)$limit, [$programId]);
    $ok = $bad = 0;
    foreach ($list as $a) {
        [$s, $h, $t] = lang_scope(user_lang($a), fn() => mail_result($a, $prog ? prog_name($prog) : null));
        if (send_mail($a['email'], $a['acct_name'], $s, $h, $t)) {
            q('UPDATE applications SET result_notified_at=? WHERE id=?', [now(), $a['id']]);
            $ok++;
        } else $bad++;
    }
    $left = (int)row('SELECT COUNT(*) c FROM applications WHERE program_id=? AND status="approved" AND result IS NOT NULL AND result_notified_at IS NULL', [$programId])['c'];
    return [$ok, $bad, $left];
}

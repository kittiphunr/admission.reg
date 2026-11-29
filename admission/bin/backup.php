<?php
/**
 * สำรองข้อมูลอัตโนมัติ (ฐานข้อมูล + ไฟล์แนบ) — ตั้งใน cron ของโฮสต์ เช่นทุกวันตี 2:
 *   0 2 * * *  /usr/bin/php /path/to/admission/bin/backup.php --quiet
 *
 * ใช้งาน:  php bin/backup.php [run] [--no-files] [--no-copy] [--no-prune] [--quiet]
 *          php bin/backup.php list
 *          php bin/backup.php verify [รหัสชุด|all]
 *          php bin/backup.php prune
 * รหัสออก 0 = สำเร็จ, 1 = ล้มเหลว (cron จะส่งอีเมลแจ้งเองถ้าตั้ง MAILTO)
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

$args = array_slice($argv, 1);
$flags = array_filter($args, fn($a) => str_starts_with($a, '--'));
$pos = array_values(array_filter($args, fn($a) => !str_starts_with($a, '--')));
$quiet = in_array('--quiet', $flags, true);
$say = function (string $m) use ($quiet) { if (!$quiet) echo $m . "\n"; };
$cmd = $pos[0] ?? 'run';

switch ($cmd) {
    case 'run':
        $r = bk_run(['files' => !in_array('--no-files', $flags, true) && (bool)bk_cfg('include_files', true), 'copy' => !in_array('--no-copy', $flags, true), 'prune' => !in_array('--no-prune', $flags, true), 'source' => 'cron']);
        foreach ($r['steps'] as $s) $say(' - ' . $s);
        if ($r['ok']) { $say('OK ' . ($r['id'] ?? '') . ' — ' . $r['msg']); exit(0); }
        fwrite(STDERR, 'สำรองข้อมูลล้มเหลว: ' . $r['msg'] . "\n"); exit(1);
    case 'list':
        foreach (bk_list() as $b) echo sprintf("%s  %-10s  %s%s\n", $b['id'], bk_fmt_size($b['total_size']), array_sum($b['tables']) . ' แถว/' . $b['files']['count'] . ' ไฟล์', $b['encrypted'] ? '  [เข้ารหัส]' : '');
        break;
    case 'verify':
        $ids = ($pos[1] ?? 'all') === 'all' ? array_column(bk_list(), 'id') : [$pos[1]];
        $bad = 0;
        foreach ($ids as $id) {
            if (!bk_valid_id($id)) { fwrite(STDERR, "รหัสชุดไม่ถูกต้อง: $id\n"); exit(1); }
            [$ok, $msgs] = bk_verify($id);
            echo ($ok ? 'OK   ' : 'FAIL ') . $id . "\n"; foreach ($msgs as $m) echo "       $m\n";
            $bad += $ok ? 0 : 1;
        }
        exit($bad ? 1 : 0);
    case 'prune':
        $p = bk_prune(); echo 'เก็บ ' . count($p['keep']) . ' ชุด ลบ ' . count($p['delete']) . " ชุด\n";
        break;
    default:
        fwrite(STDERR, "คำสั่งไม่ถูกต้อง — ดูวิธีใช้ที่หัวไฟล์ bin/backup.php\n"); exit(2);
}

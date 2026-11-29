<?php
declare(strict_types=1);

/** ตารางทั้งหมดของระบบ (เพิ่มตารางใหม่ต้องเพิ่มที่นี่ — ใช้ใส่คำนำหน้า และเลือกตารางตอนสำรองข้อมูล) */
const DB_TABLES = ['users', 'programs', 'applications', 'exam_sessions', 'payments', 'reportins', 'admin_users', 'status_history', 'email_log', 'fee_revisions', 'settings', 'audit_log'];

/** ข้อความนำหน้าชื่อตาราง (เหมือน $table_prefix ของ WordPress เช่น 'ams_') จาก config db.prefix · ค่าไม่ถูกต้อง = หยุดทำงาน (ห้ามเงียบแล้วไปใช้ตารางของระบบอื่น) */
function db_prefix(): string
{
    $p = (string)cfg('db.prefix', '');
    if (!preg_match('/^[A-Za-z0-9_]{0,20}$/', $p)) throw new RuntimeException('db.prefix ไม่ถูกต้อง (ใช้ได้เฉพาะ A-Z a-z 0-9 _ ไม่เกิน 20 ตัว)');
    return $p;
}
/** ชื่อตารางจริงในฐานข้อมูล (ตารางของระบบ + คำนำหน้า) */
function db_table(string $t): string { return db_prefix() . $t; }
/**
 * ใส่คำนำหน้าให้ชื่อตารางของระบบในคำสั่ง SQL (ข้ามข้อความในเครื่องหมายคำพูด/backtick/คอมเมนต์ และชื่อที่ตามหลังจุด)
 * ใช้กับ q()/row()/rows() อัตโนมัติ — โค้ดทั้งระบบจึงเขียนชื่อตารางแบบไม่มีคำนำหน้าได้เหมือนเดิม · $prefix = null → ใช้ค่าจาก config
 */
function sql_prefix(string $sql, ?string $prefix = null): string
{
    $prefix ??= db_prefix();
    if ($prefix === '') return $sql;
    static $re = null;
    // 1 = ข้อความ/คอมเมนต์ (ข้าม) · 2 = ชื่อตาราง · 3,4 = CONSTRAINT <ชื่อ> (ชื่อ foreign key ต้องไม่ซ้ำทั้งฐานข้อมูล จึงใส่คำนำหน้าด้วย)
    $re ??= '~(\'(?:[^\'\\\\]|\\\\.|\'\')*\'|"(?:[^"\\\\]|\\\\.)*"|`[^`]*`|--[^\n]*|/\*.*?\*/)|(?<![\w$.])(' . implode('|', DB_TABLES) . ')(?![\w$])|\b(CONSTRAINT\s+)([A-Za-z_]\w*)~su';
    return preg_replace_callback($re, fn($m) => isset($m[4]) && $m[4] !== '' ? $m[3] . $prefix . $m[4] : (($m[2] ?? '') !== '' ? $prefix . $m[2] : $m[0]), $sql);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db');
    $dsn = "mysql:host={$c['host']};" . (isset($c['port']) ? "port={$c['port']};" : '') . "dbname={$c['name']};charset={$c['charset']}";
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare(sql_prefix($sql));
    $st->execute($params);
    return $st;
}
function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}
function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}
/** รันคำสั่ง SQL ตรง ๆ (DDL ฯลฯ) พร้อมใส่คำนำหน้าตาราง */
function db_exec(string $sql): int|false { return db()->exec(sql_prefix($sql)); }
function now(): string
{
    return date('Y-m-d H:i:s');
}

<?php
/**
 * PDO ที่ใส่ข้อความนำหน้าชื่อตาราง (db.prefix) ให้ SQL ของเทสต์อัตโนมัติ — เทสต์เขียนชื่อตารางแบบไม่มีคำนำหน้าได้เหมือนเดิม
 * ใช้ตอนรันชุดทดสอบด้วย TEST_DB_PREFIX=ams_ (ไม่ตั้ง = ไม่มีคำนำหน้า พฤติกรรมเหมือน PDO ปกติ)
 */
final class PrefixedPDO extends PDO
{
    public string $pfx = '';
    public function exec(string $statement): int|false { return parent::exec(sql_prefix($statement, $this->pfx)); }
    public function prepare(string $query, array $options = []): PDOStatement|false { return parent::prepare(sql_prefix($query, $this->pfx), $options); }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $q = sql_prefix($query, $this->pfx);
        return $fetchMode === null ? parent::query($q) : parent::query($q, $fetchMode, ...$fetchModeArgs);
    }
}

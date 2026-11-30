<?php
// จัดการเจ้าหน้าที่หลังบ้าน: เพิ่มบัญชี · ตั้งรหัสผ่านใหม่ · ปลดล็อกบัญชีที่ถูกล็อก · ลบบัญชี
// เจ้าหน้าที่ทุกคนมีสิทธิ์เท่ากัน (ยังไม่แยกบทบาท) — ผู้ที่เข้าหน้านี้ได้ เพิ่ม/ลบเจ้าหน้าที่คนอื่นได้
require dirname(__DIR__) . '/app/bootstrap.php';
$me = require_admin();
$adminArea = true;

if (is_post()) {
    csrf_check();
    $act = post('act'); $id = (int)post('id');
    $target = $id ? row('SELECT id, username, name FROM admin_users WHERE id=?', [$id]) : null;
    if ($act === 'add') {
        $u = post('username'); $n = mb_substr(post('name'), 0, 190); $p = (string)($_POST['password'] ?? ''); $p2 = (string)($_POST['password2'] ?? '');
        $err = null;
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $u)) $err = 'ชื่อผู้ใช้ต้องยาว 3–50 ตัว ใช้ได้เฉพาะ A-Z a-z 0-9 . _ -';
        elseif ($n === '') $err = 'กรุณากรอกชื่อที่แสดง';
        elseif ($p !== $p2) $err = 'รหัสผ่านทั้งสองช่องไม่ตรงกัน';
        elseif ($m = password_ok($p)) $err = $m;
        elseif (row('SELECT id FROM admin_users WHERE username=?', [$u])) $err = 'ชื่อผู้ใช้นี้มีอยู่แล้ว';
        if ($err) flash('error', $err);
        else {
            q('INSERT INTO admin_users (username, name, password_hash, created_at) VALUES (?,?,?,?)', [$u, $n, password_hash($p, PASSWORD_DEFAULT), now()]);
            audit('admin_create', $u); flash('success', "เพิ่มเจ้าหน้าที่ $u แล้ว — แจ้งชื่อผู้ใช้และรหัสผ่านให้เจ้าตัว และแนะนำให้เปลี่ยนรหัสผ่านทันที");
        }
    } elseif (!$target) {
        flash('error', 'ไม่พบเจ้าหน้าที่ที่เลือก');
    } elseif ($act === 'reset') {
        $p = (string)($_POST['password'] ?? '');
        if ($m = password_ok($p)) flash('error', $m);
        else { q('UPDATE admin_users SET password_hash=?, failed_logins=0, locked_until=NULL WHERE id=?', [password_hash($p, PASSWORD_DEFAULT), $target['id']]); audit('admin_reset', $target['username']); flash('success', 'ตั้งรหัสผ่านใหม่ให้ ' . $target['username'] . ' แล้ว (ถ้าเจ้าตัวล็อกอินค้างอยู่ จะยังใช้งานต่อได้จนออกจากระบบ)'); }
    } elseif ($act === 'unlock') {
        q('UPDATE admin_users SET failed_logins=0, locked_until=NULL WHERE id=?', [$target['id']]); audit('admin_unlock', $target['username']); flash('success', 'ปลดล็อกบัญชี ' . $target['username'] . ' แล้ว');
    } elseif ($act === 'delete') {
        if ((int)$target['id'] === (int)$me['id']) flash('error', 'ลบบัญชีของตัวเองไม่ได้');
        elseif ((int)row('SELECT COUNT(*) c FROM admin_users')['c'] <= 1) flash('error', 'ต้องเหลือเจ้าหน้าที่อย่างน้อย 1 คน');
        else { q('DELETE FROM admin_users WHERE id=?', [$target['id']]); audit('admin_delete', $target['username']); flash('success', 'ลบเจ้าหน้าที่ ' . $target['username'] . ' แล้ว (บัญชีที่ล็อกอินค้างอยู่ใช้งานต่อไม่ได้ทันที)'); }
    }
    redirect('admin/staff.php');
}

$list = rows('SELECT id, username, name, created_at, failed_logins, locked_until FROM admin_users ORDER BY id');
$pageTitle = 'เจ้าหน้าที่';
require dirname(__DIR__) . '/partials/header.php';
?>
<div class="max-w-5xl mx-auto px-4 py-8 space-y-5">
  <div><h2 class="text-2xl font-bold text-maroon">เจ้าหน้าที่หลังบ้าน</h2>
    <p class="text-muted text-sm">เจ้าหน้าที่ทุกคนมีสิทธิ์เท่ากัน (ดูและแก้ข้อมูลได้ทุกเมนู รวมถึงเพิ่ม/ลบเจ้าหน้าที่) · เพิ่มเฉพาะผู้ที่ไว้ใจ · รหัสผ่านไม่ถูกบันทึกในบันทึกการใช้งาน</p></div>

  <form method="post" class="<?= CARD_CLS ?> space-y-3" data-lock autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="act" value="add">
    <h3 class="font-bold text-maroon">เพิ่มเจ้าหน้าที่</h3>
    <div class="grid sm:grid-cols-2 gap-3">
      <div><label class="block text-sm font-semibold mb-1" for="st-user">ชื่อผู้ใช้ (3–50 ตัว A-Z a-z 0-9 . _ -)</label><input id="st-user" name="username" class="<?= INPUT_CLS ?>" required maxlength="50" autocomplete="off" autocapitalize="none" spellcheck="false"></div>
      <div><label class="block text-sm font-semibold mb-1" for="st-name">ชื่อที่แสดง</label><input id="st-name" name="name" class="<?= INPUT_CLS ?>" required maxlength="190" autocomplete="off"></div>
      <div><label class="block text-sm font-semibold mb-1" for="st-pass">รหัสผ่าน (อย่างน้อย 8 ตัว มีตัวอักษรและตัวเลข)</label><input id="st-pass" type="password" name="password" class="<?= INPUT_CLS ?>" required autocomplete="new-password"></div>
      <div><label class="block text-sm font-semibold mb-1" for="st-pass2">ยืนยันรหัสผ่าน</label><input id="st-pass2" type="password" name="password2" class="<?= INPUT_CLS ?>" required autocomplete="new-password"></div>
    </div>
    <button class="<?= BTN_CLS ?> inline-flex items-center min-h-[44px] !py-2">เพิ่มเจ้าหน้าที่</button>
  </form>

  <div class="<?= CARD_CLS ?> !p-0 overflow-hidden"><h3 class="font-bold text-maroon p-4 pb-2">รายชื่อเจ้าหน้าที่ (<?= count($list) ?> คน)</h3>
    <ul class="divide-y divide-line">
      <?php foreach ($list as $r): $locked = $r['locked_until'] && strtotime($r['locked_until']) > time(); $self = (int)$r['id'] === (int)$me['id']; ?>
        <li class="p-4 space-y-2">
          <div class="flex flex-wrap items-center gap-x-3 gap-y-1"><b><?= e($r['username']) ?></b><span><?= e($r['name']) ?></span>
            <?php if ($self): ?><span class="text-xs rounded-full bg-[#F6E9EF] text-maroon px-2 py-0.5">คุณ</span><?php endif; ?>
            <?php if ($locked): ?><span class="text-xs rounded-full bg-red-100 text-red-800 px-2 py-0.5">ถูกล็อกถึง <?= e(substr((string)$r['locked_until'], 0, 16)) ?></span><?php endif; ?>
            <span class="text-sm text-muted ml-auto">สร้างเมื่อ <?= e(thai_date($r['created_at'])) ?></span></div>
          <div class="flex flex-wrap items-end gap-2">
            <form method="post" class="flex flex-wrap items-end gap-2" data-lock autocomplete="off"><?= csrf_field() ?><input type="hidden" name="act" value="reset"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <div><label class="block text-xs font-semibold mb-1" for="rs-<?= (int)$r['id'] ?>">ตั้งรหัสผ่านใหม่ให้ <?= e($r['username']) ?></label><input id="rs-<?= (int)$r['id'] ?>" type="password" name="password" class="<?= INPUT_CLS ?> !w-64" required autocomplete="new-password"></div>
              <button class="rounded-lg border-2 border-line px-4 font-bold min-h-[44px] hover:bg-[#F6E9EF]">ตั้งรหัสผ่านใหม่</button></form>
            <?php if ($locked || (int)$r['failed_logins'] > 0): ?><form method="post" data-lock><?= csrf_field() ?><input type="hidden" name="act" value="unlock"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="rounded-lg border-2 border-line px-4 font-bold min-h-[44px] hover:bg-[#F6E9EF]">ปลดล็อก</button></form><?php endif; ?>
            <?php if (!$self && count($list) > 1): ?><form method="post" class="ml-auto" data-lock><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="text-sm font-semibold text-red-700 hover:underline px-3 min-h-[44px]" data-confirm="ลบเจ้าหน้าที่ <?= e($r['username']) ?> ออกจากระบบ?">ลบ</button></form><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</div>
<?php require dirname(__DIR__) . '/partials/footer.php'; ?>

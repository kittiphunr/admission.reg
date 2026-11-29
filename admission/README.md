# ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่ ปีการศึกษา ๒๕๗๐

PHP 8.1+ · MySQL/MariaDB · Tailwind CSS (CDN) · SweetAlert2 · ส่งอีเมล SMTP ในตัว (ไม่ต้องใช้ Composer)

## ฟีเจอร์
- สมัครสมาชิก → **ยืนยันอีเมล** (ลิงก์ใช้ได้ 24 ชม.) → เข้าสู่ระบบ → กรอกใบสมัคร (บันทึกร่างได้) → ส่งใบสมัคร
- ผู้สมัครกลับมา **ตรวจสอบสถานะ** ได้ที่ `dashboard.php` (ประวัติ + ข้อความจากเจ้าหน้าที่ + แก้ไขเอกสารเมื่อถูกส่งกลับ)
- อีเมลทางการ (HTML + text): ยืนยันอีเมล · ได้รับใบสมัคร · แจ้งผลสถานะ · ตั้งรหัสผ่านใหม่
- หลังบ้านเจ้าหน้าที่ `admin/`: ค้นหา/กรอง, ตรวจเอกสาร, เปลี่ยนสถานะ + ส่งอีเมล, ส่งออก CSV, audit log
- ความปลอดภัย: เลขบัตร ปชช. เข้ารหัส AES-256-GCM, bcrypt, CSRF, prepared statements, ล็อกบัญชีเมื่อใส่รหัสผิด 5 ครั้ง,
  ตรวจชนิดไฟล์จากเนื้อไฟล์จริง, ไฟล์แนบเก็บใน `storage/` (ปิดไม่ให้เข้าตรง) และดาวน์โหลดผ่าน `file.php` ที่ตรวจสิทธิ์

## ติดตั้งที่ https://phrae.mcu.ac.th/admission/
1. อัปโหลดโฟลเดอร์ `admission/` ไปที่ `public_html/admission/`
2. สร้างฐานข้อมูล MySQL (utf8mb4) แล้วนำเข้า `database/schema.sql` (phpMyAdmin → Import)
3. คัดลอก `config/config.sample.php` → `config/config.php` แล้วแก้: `db`, `base_url`, `mail`, `cycle`, `contact`
   และสร้าง `app_key` ด้วย `php -r "echo bin2hex(random_bytes(32));"` (**สำรองคีย์นี้ไว้ ถ้าหายจะถอดรหัสเลขบัตรเดิมไม่ได้**)
4. ให้ PHP เขียนได้ที่ `storage/` และ `storage/uploads/` (เช่น chmod 750/770 ตามโฮสต์)
5. สร้างเจ้าหน้าที่ (ต้องมี SSH/Terminal):  `php bin/create_admin.php admin "ชื่อเจ้าหน้าที่"`
   หากโฮสต์ไม่มี Terminal ให้ใช้ SQL: `INSERT INTO admin_users (username,name,password_hash,created_at) VALUES ('admin','ชื่อ','<ผลจาก password_hash>',NOW());`
6. ทดสอบอีเมล: ตั้ง `mail.driver` เป็น `smtp` (แนะนำ ใช้ SMTP ของมหาวิทยาลัย/Google Workspace + SPF/DKIM) หรือ `log` เพื่อทดสอบ (เขียนที่ `storage/mail.log`)
7. ต้องใช้ HTTPS และ Apache (`.htaccess` ปิดโฟลเดอร์ `app/ config/ database/ bin/ storage/ partials/`) — ถ้าใช้ Nginx ต้องตั้ง deny เอง

## หมายเหตุ
- Tailwind โหลดผ่าน CDN เพื่อไม่ต้อง build; ถ้าต้องการ production เต็มรูปแบบให้คอมไพล์ CSS แล้วแทน `<script>` ใน `partials/header.php`
- ต้นแบบหน้าจอ HTML เดิมอยู่ที่ `../prototype/`

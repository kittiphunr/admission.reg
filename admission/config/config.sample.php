<?php
// คัดลอกไฟล์นี้เป็น config.php แล้วแก้ค่าให้ตรงกับเซิร์ฟเวอร์จริง (ห้าม commit config.php)
return [
    'app_name'  => 'ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่',
    'base_url'  => 'https://phrae.mcu.ac.th/admission',   // ไม่ต้องมี / ท้าย (ใช้ในลิงก์ที่ส่งทางอีเมล)
    'timezone'  => 'Asia/Bangkok',
    'debug'     => false,

    'db' => [
        'host' => 'localhost', 'name' => 'DBNAME', 'user' => 'DBUSER', 'pass' => 'DBPASS', 'charset' => 'utf8mb4',
        'prefix' => '',   // ข้อความนำหน้าชื่อตาราง (เหมือน $table_prefix ของ WordPress) เช่น 'ams_' — ใช้เมื่อแชร์ฐานข้อมูลกับระบบอื่น · ตั้งแล้วต้องตรงกับตารางที่สร้างไว้ (ดู bin/schema_sql.php)
    ],

    // คีย์เข้ารหัสเลขบัตรประชาชน: สร้างด้วย  php -r "echo bin2hex(random_bytes(32));"  แล้ววางที่นี่
    // *** สำรองไว้ให้ดี ถ้าทำหาย จะถอดรหัสเลขบัตรเดิมไม่ได้ ***
    'app_key' => 'CHANGE_ME_64_HEX_CHARS',

    'cycle' => [                       // รอบรับสมัคร
        'year_be'  => 2570,
        'code'     => '70',            // ใช้ในเลขที่ใบสมัคร MCUPR70-00001
        'open'     => '2026-09-01 00:00:00',   // ควรครอบคลุมทุกรอบที่แสดงหน้าแรก (รอบ ๑ เริ่ม ๑ ก.ย. – รอบ ๓ สิ้นสุด ๒๓ พ.ค.)
        'close'    => '2027-05-23 23:59:59',
        // (ไม่บังคับ) รอบที่แสดงหน้าแรก [รอบที่, เริ่ม, สิ้นสุด] — ไม่ตั้ง = ๓ รอบตามประกาศปีการศึกษา ๒๕๗๐
        // 'rounds' => [[1, '2026-09-01', '2026-11-22'], [2, '2026-11-23', '2027-03-21'], [3, '2027-03-22', '2027-05-23']],
    ],

    'upload' => [ 'max_mb' => 5 ],

    // (ไม่บังคับ) โฟลเดอร์เก็บไฟล์แนบ/บันทึกอีเมล — ใช้เมื่อโฮสต์ไม่ให้ PHP เขียน storage/ ได้ เลือกโฟลเดอร์นอก public_html ที่ PHP เขียนได้ (ต้องมีโฟลเดอร์ย่อย uploads/)
    // 'storage' => [ 'dir' => '/home/USER/admission_storage' ],

    // การชำระเงิน: ค่าเป็น 0 = ไม่เก็บค่านั้น (ถ้าเก็บค่าสมัคร ผู้สมัครต้องชำระก่อนจึงจะถูกจัดรอบสอบ)
    'payment' => [
        'application_fee' => 200,        // ค่าสมัครสอบ (บาท)
        'enrollment_fee'  => 0,          // ค่าธรรมเนียมแรกเข้า/ลงทะเบียน ตอนรายงานตัว (บาท)
        'bank_name'       => 'ธนาคารกรุงไทย',
        'account_name'    => 'มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่',
        'account_no'      => '000-0-00000-0',
        'promptpay_id'    => '',         // เบอร์โทร 10 หลัก / เลขนิติบุคคล-บัตรประชาชน 13 หลัก (เว้นว่าง = ไม่แสดง QR)
        'note'            => '',         // ข้อความเพิ่มเติมในหน้าชำระเงิน
        'note_en'         => '',         // (ถ้ามี) ข้อความเดียวกันเป็นภาษาอังกฤษ — แสดงเมื่อผู้ใช้เลือก English
    ],

    // สำรองข้อมูลอัตโนมัติ (ฐานข้อมูล + ไฟล์แนบ) — ตั้ง cron ให้เรียก  php bin/backup.php --quiet  วันละครั้ง
    'backup' => [
        'enabled'      => true,
        'dir'          => 'storage/backups',   // แนะนำให้เป็นพาธเต็มนอก public_html เช่น /home/USER/admission_backups
        'include_files'=> true,
        'keep_last'    => 7,                   // เก็บล่าสุดกี่ชุด
        'keep_weekly'  => 4,                   // + ชุดแรกของแต่ละสัปดาห์ย้อนหลังกี่สัปดาห์
        'keep_monthly' => 6,                   // + ชุดแรกของแต่ละเดือนย้อนหลังกี่เดือน
        'passphrase'   => '',                  // ตั้งแล้ว = เข้ารหัส AES-256 (สำรองรหัสนี้ไว้ ถ้าหายกู้ข้อมูลไม่ได้)
        'cron_token'   => 'CHANGE_ME_LONG_RANDOM',   // ใช้กับ backup_cron.php?token=...
        'notify_email' => '',                  // อีเมลผู้ดูแล (คั่นด้วย ,) รับแจ้งเมื่อสำรองล้มเหลว
        'warn_hours'   => 48,                  // เตือนในหลังบ้านถ้าไม่มีการสำรองสำเร็จเกินกี่ชั่วโมง
        'auto_on_admin_visit' => false,        // โฮสต์ไม่มี cron: สำรองให้เองเมื่อผู้ดูแลเปิดหลังบ้านและชุดล่าสุดเก่ากว่า 24 ชม.
        'copy_dir'     => '',                  // คัดลอกชุดสำรองไปอีกโฟลเดอร์/ดิสก์ (เช่น /mnt/backup)
        'copy_keep'    => 14,
        'ftp'          => ['enabled' => false, 'host' => '', 'port' => 21, 'user' => '', 'pass' => '', 'path' => '/admission_backups', 'ssl' => true, 'passive' => true, 'keep' => 14],
    ],

    'mail' => [
        'driver'     => 'smtp',        // smtp | mail (ฟังก์ชัน mail() ของ PHP) | log (ทดสอบ: เขียนลง storage/mail.log)
        'host'       => 'smtp.example.com',
        'port'       => 587,
        'encryption' => 'tls',         // tls (STARTTLS 587) | ssl (465) | none
        'username'   => 'admission@example.com',
        'password'   => 'SMTP_PASSWORD',
        'from_email' => 'admission@example.com',
        'from_name'  => 'งานรับสมัครนิสิต มจร.วิทยาเขตแพร่',
        'reply_to'   => 'admission@example.com',
        // (ไม่บังคับ) ตัวเลือกเพื่อให้อีเมลถึง Gmail/Hotmail — ตรวจผลที่หลังบ้านเมนู “ตรวจระบบอีเมล” (admin/mail_check.php)
        // 'from_auto'       => true,   // ถ้า from_email ไม่ใช่โดเมนจริงและ username ไม่ใช่อีเมล: ใช้ no-reply@โดเมนเว็บ (จาก base_url)
        // 'envelope_sender' => true,   // เฉพาะ driver = mail: ใส่ -f ผู้ส่ง (ลองใหม่แบบไม่ใส่ถ้าโฮสต์ปฏิเสธ) — ค่าเริ่มต้นไม่ใส่ เพราะบางโฮสต์ทำให้อีเมลไม่ถึง
        // 'verify_peer'     => false,  // เฉพาะทดสอบ: ปิดการตรวจใบรับรอง TLS ของ SMTP (ค่าเริ่มต้น = ตรวจ)
    ],

    'contact' => [
        'office'  => 'กลุ่มงานทะเบียนและวัดผล มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่',
        'office_en' => 'Registrar and Assessment Group',
        'address' => '111 หมู่ที่ 5 บ้านหนองห้า ถนนยันตรกิจโกศล ตำบลแม่คำมี อำเภอเมืองแพร่ จังหวัดแพร่ 54000',
        // ผู้รับผิดชอบการรับสมัคร: แสดงท้ายเว็บและท้ายอีเมลทุกฉบับ (เว้น person ว่าง = ไม่แสดง; โทร/อีเมลว่าง = ใช้ของหน่วยงานด้านบน)
        'person'       => '',   // เช่น 'นางสาวสมหญิง ใจดี (นักวิชาการศึกษา)'
        'person_en'    => '',   // เช่น 'Ms. Somying Jaidee (Academic Officer)'
        'person_phone' => '',
        'person_email' => '',
        'address_en' => '111 Moo 5, Ban Nong Ha, Yantrakitkosol Road, Mae Kham Mi, Mueang Phrae, Phrae 54000, Thailand',
        'phone'   => '054-646585',
        'email'   => 'sarabanphrae@mcu.ac.th',
    ],
];

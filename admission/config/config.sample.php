<?php
// คัดลอกไฟล์นี้เป็น config.php แล้วแก้ค่าให้ตรงกับเซิร์ฟเวอร์จริง (ห้าม commit config.php)
return [
    'app_name'  => 'ระบบรับสมัครนิสิต มจร.วิทยาเขตแพร่',
    'base_url'  => 'https://phrae.mcu.ac.th/admission',   // ไม่ต้องมี / ท้าย (ใช้ในลิงก์ที่ส่งทางอีเมล)
    'timezone'  => 'Asia/Bangkok',
    'debug'     => false,

    'db' => [
        'host' => 'localhost', 'name' => 'DBNAME', 'user' => 'DBUSER', 'pass' => 'DBPASS', 'charset' => 'utf8mb4',
    ],

    // คีย์เข้ารหัสเลขบัตรประชาชน: สร้างด้วย  php -r "echo bin2hex(random_bytes(32));"  แล้ววางที่นี่
    // *** สำรองไว้ให้ดี ถ้าทำหาย จะถอดรหัสเลขบัตรเดิมไม่ได้ ***
    'app_key' => 'CHANGE_ME_64_HEX_CHARS',

    'cycle' => [                       // รอบรับสมัคร
        'year_be'  => 2570,
        'code'     => '70',            // ใช้ในเลขที่ใบสมัคร MCUPR70-00001
        'open'     => '2026-12-01 00:00:00',
        'close'    => '2027-03-31 23:59:59',
    ],

    'upload' => [ 'max_mb' => 5 ],

    // การชำระเงิน: ค่าเป็น 0 = ไม่เก็บค่านั้น (ถ้าเก็บค่าสมัคร ผู้สมัครต้องชำระก่อนจึงจะถูกจัดรอบสอบ)
    'payment' => [
        'application_fee' => 200,        // ค่าสมัครสอบ (บาท)
        'enrollment_fee'  => 0,          // ค่าธรรมเนียมแรกเข้า/ลงทะเบียน ตอนรายงานตัว (บาท)
        'bank_name'       => 'ธนาคารกรุงไทย',
        'account_name'    => 'มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่',
        'account_no'      => '000-0-00000-0',
        'promptpay_id'    => '',         // เบอร์โทร 10 หลัก / เลขนิติบุคคล-บัตรประชาชน 13 หลัก (เว้นว่าง = ไม่แสดง QR)
        'note'            => '',         // ข้อความเพิ่มเติมในหน้าชำระเงิน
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
    ],

    'contact' => [ 'phone' => '0-5451-xxxx', 'email' => 'admission@example.com', 'office' => 'งานรับสมัครนิสิต มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่' ],
];

# ไลบรารีและฟอนต์ที่ใช้ในระบบ (Third-party)

ไฟล์ทั้งหมดอยู่ในโฟลเดอร์ `assets/` ของระบบเอง (self-host) — ไม่ต้องโหลดจาก CDN ยกเว้น Tailwind CSS (Play CDN) และ Chart.js (หน้าสถิติ)

| ไลบรารี | ใช้ทำอะไร | สัญญาอนุญาต | ตำแหน่งไฟล์ |
|---|---|---|---|
| [Feather Icons](https://feathericons.com/) 4.29.2 | ไอคอนทั้งเว็บ (ฝังเป็น SVG ผ่าน `icon()` ใน `app/helpers.php`) | MIT | `app/helpers.php` |
| [Sarabun](https://fonts.google.com/specimen/Sarabun) (Cadson Demak) | ฟอนต์หลักของเว็บ/เอกสารพิมพ์ | SIL OFL 1.1 | `assets/fonts/` |
| [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) 2.0.4 (Kazuhiko Arase) | QR Code ตรวจสอบใบสมัคร (ทุกเอกสารพิมพ์) และ QR พร้อมเพย์ | MIT | `assets/vendor/qrcode/` |
| [html2canvas](https://html2canvas.hertzen.com/) 1.4.1 + [jsPDF](https://github.com/parallax/jsPDF) 4.2.1 | บันทึกใบสมัคร/บัตรสอบ/ใบเสร็จเป็น PDF และภาพ PNG | MIT | `assets/vendor/pdf/` |
| Code 128 (เขียนเอง ตาม ISO/IEC 15417) | บาร์โค้ดเลขที่ใบสมัครสำหรับเครื่องสแกนบาร์โค้ดของเจ้าหน้าที่ | โค้ดของโครงการนี้ | `assets/js/barcode-render.js` |
| [flag-icons](https://github.com/yammadev/flag-icons) 3.0.0 (Yefferson) | ธงชาติในช่องเลือกประเทศของเบอร์โทร (เฉพาะ 19 ประเทศ) | MIT | `assets/vendor/flag-icons/` |
| [thai-province-data](https://github.com/kongvut/thai-province-data) (kongvut, ข้อมูล ณ 2025-09-20) | จังหวัด/อำเภอ/ตำบล/รหัสไปรษณีย์ ในช่องที่อยู่ | MIT | `assets/data/th-address.json` |
| [page-mascot](https://github.com/nilbuild/page-mascot) (Kamran Ahmed) ผ่านการพอร์ตของ Formsmith | มาสคอตมุมจอ (จิ้งจอก แมว นากน้ำ แพนด้า เพนกวิน กระต่าย) หันหน้าตามเมาส์ กะพริบ และแสดงอารมณ์ตามเหตุการณ์ | MIT | `assets/mascots/` (สไปรต์ 3×3 + LICENSE), `assets/js/mascot.js` |
| [PDF.js](https://mozilla.github.io/pdf.js/) 4.10.38 (Mozilla) | ดูตัวอย่างเอกสารแนบ (PDF) ในหน้าตรวจใบสมัครของเจ้าหน้าที่ | Apache 2.0 | `assets/vendor/pdfjs/` (เฉพาะ `pdf.min.js`, `pdf.worker.min.js`) |
| [Anime.js](https://animejs.com/) 4.5.0 (Julian Garnier) | เอฟเฟกต์เลื่อนเข้าจอแบบนุ่ม (ปิดเองเมื่อผู้ใช้ตั้ง “ลดการเคลื่อนไหว”) | MIT | `assets/vendor/animejs/` |
| [SweetAlert2](https://sweetalert2.github.io/) 11.26.25 | กล่องแจ้งเตือน/ยืนยัน | MIT | `assets/vendor/sweetalert2/` |
| [Tailwind CSS](https://tailwindcss.com/) 3.4.16 (Play CDN) | จัดรูปแบบหน้าเว็บ | MIT | โหลดจาก CDN |
| [Chart.js](https://www.chartjs.org/) 4.4.1 | กราฟในหน้าสถิติผู้บริหาร | MIT | โหลดจาก CDN (เฉพาะหน้าสถิติ) |

รูปแบบช่องกรอกเลขบัตรประชาชน (13 ช่อง 1-4-5-2-1) เบอร์โทร (เลือกประเทศ + จัดรูปแบบ) และที่อยู่ ปรับตามโปรเจกต์ [Formsmith](https://github.com/kittiphunr/Formsmith) — โค้ดอยู่ใน `assets/js/fields.js` และ `app/form_widgets.php`

ไม่ได้ใช้ในระบบนี้: **JSZip** (ระบบสร้างไฟล์สำรองด้วยโค้ดของตัวเองฝั่งเซิร์ฟเวอร์) และ **CKEditor 5** (ไม่มีช่องแก้ไขข้อความแบบ Rich text; ใบอนุญาต GPL-2.0+ จึงไม่ใส่โดยไม่จำเป็น)

ไฟล์สัญญาอนุญาตของแต่ละไลบรารีเก็บไว้ในโฟลเดอร์เดียวกับไลบรารีนั้น

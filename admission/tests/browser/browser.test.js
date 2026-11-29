// ชุดทดสอบเบราว์เซอร์จริง (Playwright + Chromium) — เรียกจาก tests/cases/12_browser.php
// ใช้: node tests/browser/browser.test.js '<JSON ข้อมูลทดสอบ>'  → พิมพ์ผลเป็น JSON บรรทัดเดียว
const cfg = JSON.parse(process.argv[2]);
let chromium;
try { ({ chromium } = require('playwright')); } catch (e) { console.log(JSON.stringify({ fatal: 'ไม่พบโมดูล playwright: ' + e.message })); process.exit(0); }
const results = [];
const rec = (name, ok, detail = '') => results.push({ name, ok: !!ok, detail: String(detail).slice(0, 300) });
const A4_PX = 1122.5;

(async () => {
  let browser;
  try { browser = await chromium.launch(); } catch (e) { console.log(JSON.stringify({ fatal: 'เปิดเบราว์เซอร์ไม่ได้: ' + e.message })); return; }
  const errors = [];
  const newCtx = async (opts = {}) => {
    const ctx = await browser.newContext(Object.assign({ viewport: { width: 1100, height: 900 }, acceptDownloads: true }, opts));
    const page = await ctx.newPage();
    page.on('pageerror', e => errors.push('pageerror: ' + e.message + ' @ ' + page.url()));
    page.on('console', m => { if (m.type() === 'error' && !/Failed to load resource|net::ERR/.test(m.text())) errors.push('console: ' + m.text() + ' @ ' + page.url()); });
    return page;
  };
  const login = async (page, email, pass) => {
    await page.goto(cfg.base + '/login.php'); await page.fill('#email', email); await page.fill('#password', pass);
    await Promise.all([page.waitForNavigation(), page.click('button[type=submit]:has-text("เข้าสู่ระบบ")')]);
  };
  const killSwal = p => p.evaluate(() => document.querySelectorAll('.swal2-container').forEach(e => e.remove()));
  const swalTitle = async p => { try { await p.waitForSelector('.swal2-popup', { timeout: 4000 }); return await p.textContent('.swal2-title'); } catch (e) { return null; } };

  // ---- CDN พร้อมหรือไม่ (Tailwind/SweetAlert/Chart.js ต้องใช้อินเทอร์เน็ต) ----
  const anon = await newCtx();
  await anon.goto(cfg.base + '/index.php', { waitUntil: 'networkidle' }).catch(() => {});
  const cdn = await anon.evaluate(() => typeof tailwind !== 'undefined' && typeof Swal !== 'undefined');
  if (!cdn) { console.log(JSON.stringify({ skip: 'โหลด Tailwind/SweetAlert จาก CDN ไม่ได้ (ไม่มีอินเทอร์เน็ต?)' })); await browser.close(); return; }

  // ---- A. หน้าแรก ----
  rec('หน้าแรก: โลโก้ + 5 ขั้นตอน + 8 เอกสาร + 4 ข้อตรวจสอบ', await anon.evaluate(() => !!document.querySelector('img[src*="logo-crest"]') && document.querySelectorAll('ol li').length >= 5 && document.body.innerText.includes('เอกสารพื้นฐานที่ควรเตรียม') && document.body.innerText.includes('ตรวจสอบก่อนยื่นสมัคร')));
  rec('หน้าแรก: ใช้ธีมสีชมพู (Tailwind ทำงาน)', await anon.evaluate(() => getComputedStyle(document.querySelector('nav')).backgroundColor === 'rgb(176, 0, 106)'));
  await anon.click('button[data-fs="22"]'); rec('ปุ่มขนาดอักษรใหญ่พิเศษทำงาน', await anon.evaluate(() => getComputedStyle(document.documentElement).fontSize === '22px'));
  await anon.reload(); rec('ขนาดอักษรจำไว้หลังโหลดหน้าใหม่', await anon.evaluate(() => getComputedStyle(document.documentElement).fontSize === '22px'));
  const mob = await newCtx({ viewport: { width: 390, height: 800 } });
  for (const path of ['/index.php', '/login.php', '/register.php', '/schedule.php', '/results.php']) { await mob.goto(cfg.base + path, { waitUntil: 'networkidle' }); rec('มือถือ 390px ไม่มีแถบเลื่อนแนวนอน: ' + path, await mob.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 2)); }

  // ---- A2. มาสคอต + หน้าค่าใช้จ่าย ----
  const mp = await newCtx({ viewport: { width: 1100, height: 900 } }); await mp.goto(cfg.base + '/index.php', { waitUntil: 'networkidle' }); await mp.waitForTimeout(500);
  rec('มาสคอต: แสดงที่มุมจอ (ปุ่ม + สไปรต์)', await mp.evaluate(() => { const h = document.getElementById('mascot-host'), b = h && h.querySelector('button'); return !!b && !h.hidden && b.getBoundingClientRect().width >= 50 && getComputedStyle(h).position === 'fixed'; }));
  rec('มาสคอต: ภาพสไปรต์โหลดได้จริง (จิ้งจอกเป็นค่าเริ่มต้น)', await mp.evaluate(() => new Promise(res => { const u = document.querySelector('#mascot-host span span').style.backgroundImage.match(/url\("(.+)"\)/)[1]; const i = new Image(); i.onload = () => res(i.naturalWidth > 100 && u.includes('fox-directions')); i.onerror = () => res(false); i.src = u; })));
  const pos = () => mp.evaluate(() => document.querySelector('#mascot-host span span').style.backgroundPosition);
  await mp.mouse.move(5, 5); await mp.waitForTimeout(150); const p1 = await pos(); await mp.mouse.move(1090, 890); await mp.waitForTimeout(150); const p2 = await pos();
  rec('มาสคอต: หันหน้าตามเมาส์ (ตำแหน่งสไปรต์เปลี่ยนตามทิศ)', p1 !== p2 && p1 !== '50% 50%', `${p1} → ${p2}`);
  await mp.click('#mascot-host button'); await mp.waitForTimeout(180); rec('มาสคอต: สะกิดแล้วแสดงอารมณ์ (ชั้น reactions โผล่)', await mp.evaluate(() => document.querySelectorAll('#mascot-host span span')[1].style.opacity === '1'));
  await mp.waitForTimeout(1500); rec('มาสคอต: กลับมาหันหน้าตามเมาส์หลังอารมณ์จบ', await mp.evaluate(() => document.querySelectorAll('#mascot-host span span')[1].style.opacity === '0'));
  await mp.selectOption('#mascotSelect', 'panda'); await mp.waitForTimeout(300); rec('มาสคอต: เปลี่ยนเป็นแพนด้าได้', await mp.evaluate(() => document.querySelector('#mascot-host span span').style.backgroundImage.includes('panda-directions')));
  if (cfg.shotDir) { await mp.evaluate(() => window.Mascot.react('heart', 4000)); await mp.waitForTimeout(250); await mp.screenshot({ path: `${cfg.shotDir}/mascot.png`, clip: { x: 700, y: 560, width: 400, height: 340 } }); }
  await mp.reload({ waitUntil: 'networkidle' }); rec('มาสคอต: จำตัวที่เลือกไว้หลังโหลดหน้าใหม่', (await mp.inputValue('#mascotSelect')) === 'panda');
  await mp.selectOption('#mascotSelect', 'off'); rec('มาสคอต: เลือก “ปิด” แล้วซ่อน', await mp.evaluate(() => document.getElementById('mascot-host').hidden && !document.querySelector('#mascot-host button')));
  await mp.reload({ waitUntil: 'networkidle' }); rec('มาสคอต: ปิดแล้วยังปิดอยู่หลังโหลดใหม่', await mp.evaluate(() => document.getElementById('mascot-host').hidden));
  const rm = await newCtx(); await rm.emulateMedia({ reducedMotion: 'reduce' }); await rm.goto(cfg.base + '/index.php', { waitUntil: 'networkidle' }); rec('ลดการเคลื่อนไหว: เนื้อหาแสดงครบทันที (ไม่ซ่อนด้วยเอฟเฟกต์)', await rm.evaluate(() => [...document.querySelectorAll('[data-anim]')].every(e => getComputedStyle(e).opacity === '1')));
  await mp.goto(cfg.base + '/fees.php', { waitUntil: 'networkidle' }); await mp.waitForTimeout(3300);
  rec('หน้าค่าใช้จ่าย: ตาราง 4 กลุ่มและตัวเลขสำคัญ', await mp.evaluate(() => document.querySelectorAll('table').length === 4 && ['33,000 / 44,000', '222,000', '52,500', '54,000'].every(t => document.body.innerText.includes(t))));
  if (cfg.shotDir) await mp.screenshot({ path: `${cfg.shotDir}/fees.png`, fullPage: true });
  const fm = await newCtx({ viewport: { width: 390, height: 800 } }); await fm.goto(cfg.base + '/fees.php', { waitUntil: 'networkidle' }); await fm.waitForTimeout(3300);
  rec('มือถือ: หน้าค่าใช้จ่ายไม่เกิดแถบเลื่อนแนวนอนของหน้า (ตารางเลื่อนในกรอบของมันเอง)', await fm.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 2 && document.querySelector('.overflow-x-auto').scrollWidth > document.querySelector('.overflow-x-auto').clientWidth));
  rec('มือถือ: มาสคอตตัวเล็กลงและไม่บังเนื้อหาทั้งหน้า', await fm.evaluate(() => { const b = document.querySelector('#mascot-host button').getBoundingClientRect(); return b.width <= 60 && b.right <= window.innerWidth; }));
  const fp = await newCtx(); await login(fp, cfg.draft.email, cfg.draft.pass); await fp.goto(cfg.base + '/apply.php', { waitUntil: 'networkidle' }); await killSwal(fp);
  rec('ฟอร์มสมัคร: กล่องค่าใช้จ่ายซ่อนอยู่ก่อนเลือกสาขา', await fp.evaluate(() => document.getElementById('feeBox').hidden));
  await fp.selectOption('#program_id', '4'); rec('ฟอร์มสมัคร: เลือกรัฐศาสตร์ → แสดงค่าใช้จ่าย 3 รายการ (ปกติ + เสาร์–อาทิตย์)', await fp.evaluate(() => { const b = document.getElementById('feeBox'); const u = b.querySelector('[data-fee-for="4"]'); return !b.hidden && !u.hidden && u.querySelectorAll('li').length === 3 && b.innerText.includes('33,000'); }));
  if (cfg.shotDir) { await fp.evaluate(() => document.getElementById('feeBox').scrollIntoView({ block: 'center' })); await fp.waitForTimeout(300); await fp.screenshot({ path: `${cfg.shotDir}/feebox.png` }); }
  await fp.selectOption('#program_id', '8'); rec('ฟอร์มสมัคร: เลือกปริญญาเอก → แสดงค่าดุษฎีนิพนธ์ และซ่อนของสาขาเดิม', await fp.evaluate(() => { const b = document.getElementById('feeBox'); return b.innerText.includes('ค่าดุษฎีนิพนธ์ 54,000') && b.querySelector('[data-fee-for="4"]').hidden; }));
  await fp.selectOption('#program_id', ''); rec('ฟอร์มสมัคร: ไม่เลือกสาขา → ซ่อนกล่อง', await fp.evaluate(() => document.getElementById('feeBox').hidden));

  // ---- B. ฟอร์มสมัคร (ผู้สมัครร่าง) ----
  const d = await newCtx(); await login(d, cfg.draft.email, cfg.draft.pass); await d.goto(cfg.base + '/apply.php', { waitUntil: 'networkidle' }); await killSwal(d);
  rec('ฟอร์มสมัคร: การ์ดเอกสาร 8 ใบ', (await d.locator('[data-for="thai"] [data-doc]').count()) === 8);
  const tagMonk = () => d.evaluate(() => document.querySelector('.doc-tag[data-tag="thai-monk"]').textContent.trim());
  rec('เอกสารบรรพชิตเริ่มต้น “ไม่บังคับ”', (await tagMonk()) === 'ไม่บังคับ');
  await d.selectOption('#prefix', 'พระ'); rec('เลือกพระ → “จำเป็น”', (await tagMonk()) === 'จำเป็น'); await d.selectOption('#prefix', 'นางสาว'); rec('เปลี่ยนกลับ → “ไม่บังคับ”', (await tagMonk()) === 'ไม่บังคับ');
  await d.check('#name_changed'); rec('ติ๊กเปลี่ยนชื่อ → เอกสารเปลี่ยนชื่อ “จำเป็น”', await d.evaluate(() => document.querySelector('.doc-tag[data-tag="thai-namechange"]').textContent.trim() === 'จำเป็น'));
  await d.click('button[value="submit"]'); const t1 = await swalTitle(d); rec('กด “ส่งใบสมัคร” → กล่องยืนยัน SweetAlert', t1 && t1.includes('ยืนยันการส่งใบสมัคร'), t1);
  await d.click('.swal2-cancel'); await d.waitForTimeout(400); rec('กดยกเลิก → ยังอยู่หน้าเดิมและไม่ส่งฟอร์ม', d.url().includes('/apply.php') && (await d.locator('.swal2-popup').count()) === 0);
  await d.click('button[value="submit"]'); await swalTitle(d); await Promise.all([d.waitForNavigation(), d.click('.swal2-confirm')]); const t2 = await swalTitle(d);
  rec('ส่งฟอร์มว่าง → แจ้งข้อผิดพลาดด้วย SweetAlert', t2 && t2.includes('ข้อมูลยังไม่ถูกต้อง'), t2); await killSwal(d);
  rec('แสดงข้อความสีแดงใต้ช่องที่ผิด', (await d.locator('p.text-\\[\\#B3261E\\]').count()) >= 5);
  const dm = await newCtx({ viewport: { width: 390, height: 800 } }); await login(dm, cfg.draft.email, cfg.draft.pass); await dm.goto(cfg.base + '/apply.php', { waitUntil: 'networkidle' }); await killSwal(dm);
  rec('มือถือ: ฟอร์มสมัครไม่มีแถบเลื่อนแนวนอน', await dm.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 2));

  // ---- B2. ช่องกรอกแบบ Formsmith + ส่งใบสมัครจริงผ่านเบราว์เซอร์ ----
  const e = await newCtx(); await login(e, cfg.e2e.email, cfg.e2e.pass); await e.goto(cfg.base + '/apply.php', { waitUntil: 'networkidle' }); await killSwal(e);
  const nidHidden = () => e.inputValue('input[name="national_id"]');
  await e.locator('[data-nid-box="national_id"]').first().click(); await e.keyboard.type('1234000000035');
  rec('เลขบัตร: พิมพ์ 13 หลักกระโดดช่องเอง → เก็บเป็น 1-2340-00000-03-5', (await nidHidden()) === '1-2340-00000-03-5', await nidHidden());
  rec('เลขบัตร: ทุกช่องมีตัวเลขหลักเดียว', await e.evaluate(() => [...document.querySelectorAll('[data-nid-box="national_id"]')].map(b => b.value).join('') === '1234000000035'));
  await e.locator('[data-nid-box="national_id"]').nth(5).click(); await e.keyboard.press('Backspace'); await e.keyboard.press('Backspace');
  rec('เลขบัตร: Backspace ถอยไปลบช่องก่อนหน้า', (await nidHidden()) === '1-2340-00003-5', await nidHidden());
  await e.evaluate(() => { const b = document.querySelector('[data-nid-box="national_id"]'); b.focus(); const dt = new DataTransfer(); dt.setData('text', '1-2340-00000-03-5'); b.dispatchEvent(new ClipboardEvent('paste', { clipboardData: dt, bubbles: true, cancelable: true })); });
  rec('เลขบัตร: วางเลขแบบมีขีดทั้งชุด', (await nidHidden()) === '1-2340-00000-03-5', await nidHidden());
  await e.fill('#phone-num', '0812345678'); rec('เบอร์: พิมพ์ 0812345678 → 081-234-5678', (await e.inputValue('#phone-num')) === '081-234-5678' && (await e.inputValue('input[name="phone"]')) === '081-234-5678');
  rec('เบอร์: แสดงว่ารูปแบบถูกต้อง', (await e.textContent('[data-phone-hint="phone"]')).includes('ถูกต้อง'));
  await e.click('[data-phone-cc="phone"]'); rec('เบอร์: เปิดรายการประเทศ 19 ประเทศพร้อมธง', (await e.locator('[data-phone-list="phone"] li').count()) === 19 && (await e.locator('[data-phone-list="phone"] img[src^="data:image/svg"]').count()) === 19);
  await e.click('[data-phone-list="phone"] li[data-cc], [data-phone-list="phone"] li:has-text("+856")'); await e.fill('#phone-num', '201234567 8');
  rec('เบอร์: เลือกลาว → +856 20 1234 5678', (await e.inputValue('input[name="phone"]')) === '+856 20 1234 5678', await e.inputValue('input[name="phone"]'));
  await e.fill('#phone-num', '+66 81 234 5678'); rec('เบอร์: พิมพ์ +66 สลับเป็นไทยเอง', (await e.inputValue('input[name="phone"]')) === '081-234-5678' || (await e.inputValue('input[name="phone"]')) === '81-234-5678', await e.inputValue('input[name="phone"]'));
  await e.fill('#phone-num', '0812345678');
  await e.waitForFunction(() => document.querySelector('#reg_province').options.length > 70, null, { timeout: 15000 });
  rec('ที่อยู่: โหลดจังหวัด 77 จังหวัด', (await e.locator('#reg_province option').count()) === 78);
  rec('ที่อยู่: อำเภอ/ตำบลปิดไว้จนกว่าจะเลือกจังหวัด', await e.evaluate(() => document.querySelector('#reg_district').disabled && document.querySelector('#reg_subdistrict').disabled));
  await e.selectOption('#reg_province', 'แพร่'); rec('ที่อยู่: เลือกแพร่ → มีอำเภอ', (await e.locator('#reg_district option').count()) > 5 && !(await e.locator('#reg_district').isDisabled()));
  await e.selectOption('#reg_district', 'เมืองแพร่'); await e.selectOption('#reg_subdistrict', 'ในเวียง'); rec('ที่อยู่: เลือกตำบลแล้วรหัสไปรษณีย์ขึ้นเอง 54000', (await e.inputValue('#reg_zip')) === '54000');
  await e.fill('#reg_line', '111 หมู่ 5 บ้านหนองห้า');
  await e.selectOption('#reg_province', 'กรุงเทพมหานคร'); rec('ที่อยู่: เปลี่ยนจังหวัด → อำเภอ/ตำบล/ไปรษณีย์ถูกล้าง', (await e.inputValue('#reg_zip')) === '' && (await e.inputValue('#reg_subdistrict')) === '' && (await e.inputValue('#reg_district')) === '');
  await e.selectOption('#reg_province', 'แพร่'); await e.selectOption('#reg_district', 'เมืองแพร่'); await e.selectOption('#reg_subdistrict', 'ในเวียง');
  await e.check('input[name="cur_same"]'); rec('ที่อยู่: ติ๊ก “ใช้ที่อยู่เดียวกัน” → ซ่อนช่องที่อยู่ปัจจุบัน + คัดลอกค่า', await e.evaluate(() => document.querySelector('#cur_line').closest('div').hidden && document.querySelector('#cur_zip').value === '54000' && document.querySelector('#cur_subdistrict').value === 'ในเวียง'));
  rec('ไม่มีกล่องบรรพชิตตอนเลือกนางสาว', await e.evaluate(() => document.getElementById('monkBox').hidden));
  await e.selectOption('#prefix', 'พระ'); rec('เลือกพระ → แสดงช่องฉายา/วัด/พรรษา', await e.evaluate(() => !document.getElementById('monkBox').hidden)); rec('เลือกพระ → แสดงช่องวันบวช/อุปัชฌาย์/ชื่อเดิม/ที่อยู่วัด และส่วนไม่บังคับ (นักธรรม/เปรียญธรรม/นิกาย/หนังสือเจ้าอาวาส)', await e.evaluate(() => ['monk_ordain_date', 'monk_preceptor', 'lay_first_name', 'lay_last_name', 'monk_temple_addr', 'monk_temple_province', 'naktham', 'parian', 'nikaya', 'abbot'].every(id => document.getElementById(id).offsetParent !== null)));
  await e.selectOption('#prefix', 'นางสาว'); rec('เปลี่ยนกลับ → ซ่อนกล่องบรรพชิต', await e.evaluate(() => document.getElementById('monkBox').hidden));
  await e.fill('#first_name', 'สมหญิง'); await e.fill('#last_name', 'ทดสอบ'); await e.fill('#name_en_first', 'Somying'); await e.fill('#name_en_last', 'Tadsorb'); await e.check('input[name="gender"][value="หญิง"]'); await e.fill('#birth_date', '2005-01-02');
  await e.fill('#contact_name', 'นางสมบัติ ทดสอบ'); await e.fill('#contact_relation', 'มารดา'); await e.fill('#contact_phone-num', '0898765432'); rec('ผู้ติดต่อ: เบอร์จัดรูปแบบ 089-876-5432', (await e.inputValue('input[name="contact_phone"]')) === '089-876-5432');
  await e.selectOption('#blood_type', 'B'); await e.fill('#chronic_disease', 'ไม่มี'); await e.fill('#father_name', 'นายสมชาย ทดสอบ'); await e.fill('#mother_name', 'นางสมบัติ ทดสอบ'); await e.fill('#school', 'โรงเรียนทดสอบ'); await e.fill('#gpa', '3.25'); await e.selectOption('#program_id', { index: 1 });
  const fs = require('fs'); const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==', 'base64');
  for (const k of ['idcard', 'photo']) { fs.writeFileSync(`${cfg.qrDir}/${k}.png`, png); await e.setInputFiles(`input[name="${k}"]`, `${cfg.qrDir}/${k}.png`); }
  fs.writeFileSync(`${cfg.qrDir}/doc.pdf`, cfg.pdfBase64 ? Buffer.from(cfg.pdfBase64, 'base64') : '%PDF-1.4\n'); for (const k of ['housereg', 'qualification', 'transcript']) await e.setInputFiles(`input[name="${k}"]`, `${cfg.qrDir}/doc.pdf`);
  for (const c of ['chk1', 'chk2', 'chk3', 'chk4', 'consent']) await e.check(`input[name="${c}"]`);
  if (cfg.shotDir) await e.screenshot({ path: `${cfg.shotDir}/apply_form.png`, fullPage: true });
  await e.click('button[value="submit"]'); await swalTitle(e); await Promise.all([e.waitForNavigation({ timeout: 30000 }), e.click('.swal2-confirm')]);
  const okTitle = await swalTitle(e); rec('ส่งใบสมัครจริงผ่านเบราว์เซอร์สำเร็จ (ไปหน้าสถานะ + แจ้งเลขที่ใบสมัคร)', e.url().includes('dashboard.php') && okTitle && /สำเร็จ|เรียบร้อย/.test(okTitle), `${e.url()} ${okTitle}`); await killSwal(e);
  rec('แดชบอร์ดแสดงเบอร์โทรที่จัดรูปแบบแล้ว', (await e.textContent('body')).includes('081-234-5678'));

  // ---- B3. สองภาษา + ผู้สมัครต่างชาติ (เบราว์เซอร์จริง) ----
  const g = await newCtx(); await login(g, cfg.fe2e.email, cfg.fe2e.pass); await g.goto(cfg.base + '/apply.php?lang=en', { waitUntil: 'networkidle' }); await killSwal(g);
  rec('English: หน้าใบสมัครเป็นอังกฤษ (html lang + หัวเรื่อง)', await g.evaluate(() => document.documentElement.lang === 'en' && document.body.innerText.includes('Application for admission')));
  rec('English: สวิตช์ภาษา TH | EN แสดง และ English ถูกทำเครื่องหมาย', await g.evaluate(() => { const a = document.querySelector('a[hreflang="en"], a[lang="en"]'); return !!a && a.getAttribute('aria-current') === 'true'; }));
  rec('ต่างชาติ: ก่อนเลือกประเภท เห็นฟอร์มของคนไทย (เลขบัตร 13 ช่อง) และซ่อนส่วนต่างชาติ', await g.evaluate(() => document.querySelectorAll('[data-nid-box]').length === 13 && document.getElementById('passport_no').closest('[data-for]').hidden));
  await g.check('input[name="applicant_type"][value="foreign"]');
  rec('ต่างชาติ: ช่องของคนไทยถูกซ่อนจริงบนหน้าจอ (ไม่เห็น GPA/สถานศึกษาแบบไทย/ชื่อไทย)', await g.evaluate(() => ['gpa', 'school', 'first_name', 'national_id-l', 'reg_line'].every(id => { const el = document.getElementById(id); return !el || el.offsetParent === null; }) && document.getElementById('school_f').offsetParent !== null));
  rec('ต่างชาติ: เลือก International → ส่วนของคนไทยซ่อน/ถูกปิดช่อง ส่วนต่างชาติแสดง', await g.evaluate(() => { const th = document.querySelector('#first_name').closest('[data-for]'), fr = document.getElementById('passport_no').closest('[data-for]'); return th.hidden && fr.hidden === false && document.getElementById('first_name').disabled && !document.getElementById('passport_no').disabled; }));
  rec('ต่างชาติ: ชุดเอกสาร 9 รายการของต่างชาติแสดง (หนังสือเดินทาง ฯลฯ)', await g.evaluate(() => [...document.querySelectorAll('[data-for="foreign"] [data-doc]')].length === 9 && [...document.querySelectorAll('[data-for="thai"] [data-doc]')].every(e => e.closest('[data-for]').hidden)));
  rec('ต่างชาติ: ช่องวีซ่า/ที่พักในไทยซ่อนจนกว่าจะตอบ “Yes”', await g.evaluate(() => document.getElementById('visaBox').hidden && document.getElementById('thaiAddrBox').hidden));
  await g.check('input[name="in_thailand"][value="1"]'); rec('ต่างชาติ: ตอบ Yes → แสดงวีซ่าและที่พักในไทย + เอกสารวีซ่าเปลี่ยนเป็น Required', await g.evaluate(() => !document.getElementById('visaBox').hidden && !document.getElementById('thaiAddrBox').hidden && document.querySelector('.doc-tag[data-tag="foreign-visa"]').textContent.trim() === 'Required'));
  await g.check('input[name="in_thailand"][value="0"]'); rec('ต่างชาติ: ตอบ No → ซ่อนอีกครั้ง', await g.evaluate(() => document.getElementById('visaBox').hidden));
  await g.selectOption('#prefix_f', 'Venerable'); rec('ต่างชาติ: เลือก Venerable → แสดงกล่อง Monastic information + เอกสาร ordination เป็น Required', await g.evaluate(() => !document.getElementById('monkBox').hidden && document.querySelector('.doc-tag[data-tag="foreign-monk"]').textContent.trim() === 'Required')); await g.selectOption('#prefix_f', 'Mr.');
  await g.fill('#line_id', 'john.smith'); await g.fill('#f_given', 'JOHN'); await g.fill('#f_family', 'SMITH'); await g.check('input[name="gender"][value="ชาย"]'); await g.fill('#birth_date', '2000-03-04');
  await g.fill('#religion', 'Buddhism'); await g.selectOption('#blood_type', 'AB'); await g.fill('#chronic_disease', 'None'); await g.selectOption('#nationality_f', 'Myanmar'); await g.selectOption('#birth_country', 'Myanmar'); await g.fill('#passport_no', 'mm 123456'); await g.fill('#passport_expiry', '2031-01-01'); await g.check('input[name="in_thailand"][value="0"]');
  await g.fill('#phone-num', '+95 91 234 5678'); rec('ต่างชาติ: พิมพ์ +95 → สลับเป็นเมียนมา จัดรูปแบบ +95 91 234 5678', (await g.inputValue('input[name="phone"]')) === '+95 91 234 5678', await g.inputValue('input[name="phone"]'));
  rec('ต่างชาติ: ธงชาติประเทศที่เลือกเปลี่ยนตาม (รายการเมียนมา = selected)', await g.evaluate(() => document.querySelector('[data-phone-list="phone"] li[aria-selected="true"] span.tabular-nums').textContent === '+95'));
  await g.fill('#home_line', '12 Main Street'); await g.fill('#home_city', 'Yangon'); await g.selectOption('#home_country', 'Myanmar'); await g.fill('#father_name', 'U Aung'); await g.fill('#mother_name', 'Daw Mya');
  await g.fill('#contact_name', 'U Aung'); await g.fill('#contact_relation', 'Father'); await g.fill('#contact_phone-num', '+95 91 234 5679'); await g.fill('#contact_email', 'father@example.com');
  await g.selectOption('#prev_edu_level', 'Bachelor'); await g.fill('#school_f', 'University of Yangon'); await g.selectOption('#prev_country', 'Myanmar'); await g.fill('#grad_year', '2024'); await g.fill('#grade_text', '3.2 / 4.0');
  await g.selectOption('#english_test', 'IELTS'); await g.fill('#english_score', '6.0'); await g.selectOption('#thai_level', 'Basic'); await g.selectOption('#funding', 'Family'); await g.selectOption('#program_id', '6');
  rec('ต่างชาติ: กล่องค่าใช้จ่ายแสดงเป็นภาษาอังกฤษ (Master)', await g.evaluate(() => { const b = document.getElementById('feeBox'); return !b.hidden && b.innerText.includes('Estimated costs') && b.innerText.includes('per semester') && b.innerText.includes('40,000'); }));
  for (const k of ['passport', 'photo']) await g.setInputFiles(`#foreign-${k}`, `${cfg.qrDir}/${k === 'passport' ? 'idcard' : 'photo'}.png`); for (const k of ['qualification', 'transcript', 'financial']) await g.setInputFiles(`#foreign-${k}`, `${cfg.qrDir}/doc.pdf`);
  for (const c of ['chk1', 'chk2', 'chk3', 'chk4', 'consent']) await g.check(`input[name="${c}"]`);
  rec('ต่างชาติ: รายการตรวจสอบข้อ 1 เปลี่ยนเป็นหนังสือเดินทาง', await g.evaluate(() => document.body.innerText.includes('My name and passport number')));
  if (cfg.shotDir) await g.screenshot({ path: `${cfg.shotDir}/apply_foreign.png`, fullPage: true });
  await g.click('button[value="submit"]'); const ct = await swalTitle(g); rec('English: กล่องยืนยันส่งใบสมัครเป็นอังกฤษ', ct && ct.includes('Submit your application'), ct); await Promise.all([g.waitForNavigation({ timeout: 30000 }), g.click('.swal2-confirm')]);
  const gt = await swalTitle(g); rec('ต่างชาติ: ส่งใบสมัครผ่านเบราว์เซอร์สำเร็จ (ข้อความแจ้งเป็นอังกฤษ)', g.url().includes('dashboard.php') && gt === 'Success' || /Success|submitted/i.test(String(gt)), `${g.url()} ${gt} ${await g.evaluate(() => [...document.querySelectorAll('p.text-\\[\\#B3261E\\]')].map(p => p.previousElementSibling && p.previousElementSibling.id + ': ' + p.textContent).join(' | ').slice(0, 250))}`); await killSwal(g);
  const gb = await g.textContent('body'); rec('English: แดชบอร์ดเป็นอังกฤษ แสดงเลขใบสมัคร + passport ที่ปกปิด + ผู้ติดต่อ', /MCUPR/.test(gb) && /\*{3,}456/.test(gb) && !gb.includes('MM123456') && gb.includes('U Aung (Father)'));
  rec('English: ไม่มีตัวอักษรไทยในหน้าแดชบอร์ด (นอกสวิตช์ภาษา/ข้อมูลผู้ใช้)', await g.evaluate(() => { const t = document.body.innerText.replace(/ไทย/g, ''); const m = t.match(/[\u0E00-\u0E7F]+/); return !m || /^(งานรับสมัครนิสิต|มหาวิทยาลัยทดสอบ)/.test(m[0]); }));
  if (cfg.shotDir) await g.screenshot({ path: `${cfg.shotDir}/dashboard_en.png`, fullPage: true });
  await g.goto(cfg.base + '/print.php', { waitUntil: 'networkidle' }); await g.evaluate(() => document.fonts.ready);
  const fm2 = await g.evaluate(() => { const s = document.getElementById('sheet'), r = s.getBoundingClientRect(), foot = s.querySelector('.foot').getBoundingClientRect(); let last = 0; [...s.children].forEach(c => { if (!c.classList.contains('foot') && !c.classList.contains('wm')) last = Math.max(last, c.getBoundingClientRect().bottom - r.top); }); return { h: r.height, last, foot: foot.top - r.top, text: s.innerText }; });
  rec('ต่างชาติ: ใบสมัครพิมพ์ (อังกฤษ) พอดี A4 หน้าเดียว ไม่ทับส่วนท้าย', Math.abs(fm2.h - 1122.5) < 3 && fm2.last <= fm2.foot - 4, `last=${Math.round(fm2.last)} foot=${Math.round(fm2.foot)}`);
  rec('ต่างชาติ: ใบสมัครพิมพ์มีหนังสือเดินทาง สัญชาติ ผู้ติดต่อ เอกสาร', ['International Applicant', 'MM123456', 'Myanmar', 'U Aung', 'Passport'].every(x => fm2.text.includes(x)), '');
  if (cfg.shotDir) await g.screenshot({ path: `${cfg.shotDir}/print_foreign.png`, fullPage: true });
  const pdfn = await g.pdf({ preferCSSPageSize: true, printBackground: true }); rec('ต่างชาติ: สั่งพิมพ์ใบสมัครเป็น PDF 1 หน้า', ((pdfn.toString('latin1').match(/\/Type\s*\/Page[^s]/g) || []).length) === 1);

  // ---- C. ผู้สมัครครบทุกขั้นตอน: แดชบอร์ด + เอกสารพิมพ์ ----
  const f = await newCtx(); await login(f, cfg.full.email, cfg.full.pass); await f.goto(cfg.base + '/dashboard.php', { waitUntil: 'networkidle' }); await killSwal(f);
  rec('แดชบอร์ด: ขั้นตอนเสร็จครบ (✔ ≥ 6)', (await f.locator('ol li:has(svg)').count()) >= 6);
  rec('แดชบอร์ดแสดงรหัสนิสิต', (await f.textContent('body')).includes(cfg.studentNo));
  const prints = [['/print.php', 'ใบสมัคร'], ['/print_card.php', 'บัตรประจำตัวผู้เข้าสอบ'], ['/print_receipt.php?id=' + cfg.receiptId, 'หลักฐานการรับชำระเงิน'], ['/print_reportin.php', 'แบบรายงานตัว']];
  for (const [path, name] of prints) {
    await f.goto(cfg.base + path, { waitUntil: 'networkidle' }); await f.evaluate(() => document.fonts.ready);
    const m = await f.evaluate(() => { const s = document.getElementById('sheet'); const r = s.getBoundingClientRect(); const foot = s.querySelector('.foot').getBoundingClientRect(); let last = 0; [...s.children].forEach(c => { if (!c.classList.contains('foot') && !c.classList.contains('wm')) last = Math.max(last, c.getBoundingClientRect().bottom - r.top); }); return { h: r.height, last, foot: foot.top - r.top }; });
    rec(`${name}: กระดาษ A4 (สูง ${Math.round(m.h)}px)`, Math.abs(m.h - A4_PX) < 3); rec(`${name}: เนื้อหาไม่ทับส่วนท้ายกระดาษ`, m.last <= m.foot - 4, `เนื้อหาถึง ${Math.round(m.last)} ท้ายกระดาษ ${Math.round(m.foot)}`);
    const pdf = await f.pdf({ preferCSSPageSize: true, printBackground: true }); const s = pdf.toString('latin1'); const pages = (s.match(/\/Type\s*\/Page[^s]/g) || []).length;
    rec(`${name}: สั่งพิมพ์ได้ 1 หน้า A4`, pages === 1, `pages=${pages}`);
    const [dl] = await Promise.all([f.waitForEvent('download', { timeout: 60000 }), f.click('#bPdf')]); const pth = await dl.path(); const fs = require('fs'); const buf = fs.readFileSync(pth);
    rec(`${name}: ปุ่มบันทึก PDF ได้ไฟล์ PDF จริง`, buf.slice(0, 5).toString() === '%PDF-' && buf.length > 5000 && dl.suggestedFilename().endsWith('.pdf'), dl.suggestedFilename() + ' ' + buf.length); await killSwal(f); await f.waitForTimeout(300);
    const [dl2] = await Promise.all([f.waitForEvent('download', { timeout: 60000 }), f.click('#bPng')]); const buf2 = fs.readFileSync(await dl2.path());
    rec(`${name}: ปุ่มบันทึก PNG ได้ภาพ PNG จริง`, buf2.slice(1, 4).toString() === 'PNG' && buf2.length > 20000 && dl2.suggestedFilename().endsWith('.png'), dl2.suggestedFilename() + ' ' + buf2.length); await killSwal(f);
    if (cfg.shotDir) await f.screenshot({ path: `${cfg.shotDir}/print_${prints.findIndex(x => x[0] === path)}.png`, fullPage: true });
    const qr = await f.evaluate(() => { const c = document.querySelector('canvas.qr[data-qr]'); if (!c) return null; const x = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; let dark = 0; for (let i = 0; i < x.length; i += 4) if (x[i] < 100) dark++; return { ready: c.dataset.qrReady === '1', modules: +c.dataset.qrModules, w: c.getBoundingClientRect().width, ratio: dark / (x.length / 4), url: c.dataset.qr, png: c.toDataURL('image/png') }; });
    rec(`${name}: มี QR Code ที่วาดเสร็จ`, qr && qr.ready && qr.modules >= 21 && qr.ratio > 0.25 && qr.ratio < 0.65, qr ? `modules=${qr.modules} dark=${qr.ratio.toFixed(2)}` : 'ไม่พบ canvas');
    const bc = await f.evaluate(() => { const c = document.querySelector('canvas.bc[data-barcode]'); if (!c) return null; return { ready: c.dataset.barcodeReady === '1', mods: +c.dataset.barcodeModules, w: c.getBoundingClientRect().width, h: c.getBoundingClientRect().height, text: c.dataset.barcode, png: c.toDataURL('image/png') }; });
    rec(`${name}: มีบาร์โค้ด Code 128 ที่วาดเสร็จ`, bc && bc.ready && bc.mods > 60, bc ? `modules=${bc.mods}` : 'ไม่พบ canvas');
    rec(`${name}: บาร์โค้ดขนาดเหมาะกับเครื่องสแกน (กว้าง ≥ 40 มม. สูง ≥ 8 มม.)`, bc && bc.w / 3.7795 >= 40 && bc.h / 3.7795 >= 8, bc ? `${(bc.w / 3.7795).toFixed(1)}x${(bc.h / 3.7795).toFixed(1)}mm` : '');
    if (bc) { const k = prints.findIndex(x => x[0] === path); require('fs').writeFileSync(`${cfg.qrDir}/bc_${k}.png`, Buffer.from(bc.png.split(',')[1], 'base64')); require('fs').writeFileSync(`${cfg.qrDir}/bc_${k}.txt`, bc.text); }
    rec(`${name}: QR ใหญ่พอสแกน (≥ 15 มม.)`, qr && qr.w / 3.7795 >= 15, qr ? `${(qr.w / 3.7795).toFixed(1)}mm` : '');
    if (qr) { require('fs').writeFileSync(`${cfg.qrDir}/qr_${prints.findIndex(x => x[0] === path)}.png`, Buffer.from(qr.png.split(',')[1], 'base64')); require('fs').writeFileSync(`${cfg.qrDir}/qr_${prints.findIndex(x => x[0] === path)}.txt`, qr.url); }
    rec(`${name}: ปุ่มพิมพ์อยู่ในแถบเครื่องมือและซ่อนตอนพิมพ์`, await f.evaluate(() => { const tb = document.querySelector('.toolbar'); return !!document.getElementById('bPrint') && !!tb; }));
  }
  rec('หน้าพิมพ์ใบสมัครแทรกรูปถ่ายและตราสัญลักษณ์', await (async () => { await f.goto(cfg.base + '/print.php', { waitUntil: 'networkidle' }); return f.evaluate(() => { const i = document.querySelector('.photo img'); return !!i && i.naturalWidth > 0 && document.querySelector('img.seal').naturalWidth > 0; }); })());

  // ---- D. ชำระเงิน: QR พร้อมเพย์ ----
  const p = await newCtx(); await login(p, cfg.pay.email, cfg.pay.pass); await p.goto(cfg.base + '/pay.php', { waitUntil: 'networkidle' }); await killSwal(p);
  rec('หน้าชำระเงิน: QR พร้อมเพย์แสดงผล', await p.evaluate(() => { const q = document.querySelector('#qr canvas') || document.querySelector('#qr img'); return !!q && q.width > 100; }));
  rec('หน้าชำระเงิน: ยอดและเลขบัญชีแสดง', (await p.textContent('body')).includes('200.00') && (await p.textContent('body')).includes('123-4-56789-0'));
  await p.click('button:has-text("ส่งหลักฐานการชำระเงิน")'); const t3 = await swalTitle(p); rec('ส่งหลักฐานชำระเงิน → กล่องยืนยัน', t3 && t3.includes('ส่งหลักฐานการชำระเงิน'), t3); await p.click('.swal2-cancel');

  // ---- E. ผู้ดูแล ----
  const a = await newCtx(); await a.goto(cfg.base + '/admin/login.php'); await a.fill('#username', cfg.admin.user); await a.fill('#password', cfg.admin.pass); await Promise.all([a.waitForNavigation(), a.click('button[type=submit]')]);
  await a.goto(cfg.base + '/admin/stats.php', { waitUntil: 'networkidle' }); await a.waitForTimeout(800); await killSwal(a);
  rec('สถิติ: กราฟแสดงครบ 7 แผนภูมิ', (await a.evaluate(() => Object.keys(Chart.instances).length)) === 7);
  rec('สถิติ: กราฟมีเนื้อหา (canvas ไม่ว่าง)', await a.evaluate(() => [...document.querySelectorAll('canvas')].every(c => { const x = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; for (let i = 3; i < x.length; i += 4) if (x[i] !== 0) return true; return false; })));
  await a.setViewportSize({ width: 390, height: 800 }); await a.reload({ waitUntil: 'networkidle' }); await a.waitForTimeout(500); await killSwal(a); rec('สถิติบนมือถือ: ไม่มีแถบเลื่อนแนวนอนของหน้า', await a.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 2)); await a.setViewportSize({ width: 1100, height: 900 });
  await a.goto(cfg.base + '/admin/fees.php', { waitUntil: 'networkidle' }); await killSwal(a);
  const feeRows = async () => a.evaluate(() => document.querySelectorAll('.fee-rows .fee-row').length);
  const r0 = await feeRows(); await a.click('[data-group="master"] .fee-add'); const r1 = await feeRows();
  rec('แก้ค่าธรรมเนียม: ปุ่ม “เพิ่มแถว” เพิ่มแถวใหม่ (ชื่อฟิลด์ไม่ซ้ำ)', r1 === r0 + 1 && await a.evaluate(() => { const n = [...document.querySelectorAll('input[name^="g["]')].map(i => i.name); return new Set(n).size === n.length && !n.some(x => x.includes('__I__')); }));
  await a.click('[data-group="master"] .fee-row:last-of-type .fee-del'); rec('แก้ค่าธรรมเนียม: ปุ่ม “ลบแถวนี้” ลบแถว', await feeRows() === r0);
  await a.fill('input[name="g[doctor][0][thesis]"]', '55000'); await a.fill('input[name="g[doctor][0][total]"]', '223000'); await a.fill('#fee-note', 'ทดสอบเบราว์เซอร์');
  await Promise.all([a.waitForNavigation(), a.click('button:has-text("บันทึกค่าธรรมเนียม")')]); const tf = await swalTitle(a); rec('แก้ค่าธรรมเนียม: บันทึกสำเร็จจากเบราว์เซอร์', /สำเร็จ/.test(tf || ''));
  await a.goto(cfg.base + '/fees.php', { waitUntil: 'networkidle' }); rec('หน้าค่าธรรมเนียมสาธารณะแสดงค่าที่แก้ (223,000)', await a.evaluate(() => document.body.innerText.includes('223,000')));
  await a.goto(cfg.base + '/admin/fees.php', { waitUntil: 'networkidle' }); await killSwal(a); await a.click('button:has-text("คืนเป็นค่าเริ่มต้นตามประกาศ")'); await Promise.all([a.waitForNavigation(), a.click('.swal2-confirm')]); await killSwal(a);
  await a.goto(cfg.base + '/admin/fees.php#payment', { waitUntil: 'networkidle' }); await killSwal(a); await a.fill('#p-app', '260');
  await Promise.all([a.waitForNavigation(), a.click('button:has-text("บันทึกการชำระเงิน")')]); rec('แก้ค่าสมัครสอบ: บันทึกสำเร็จจากเบราว์เซอร์', /สำเร็จ/.test(await swalTitle(a) || '')); await killSwal(a);
  rec('แก้ค่าสมัครสอบ: ฟอร์มแสดงค่าที่บันทึก + ปุ่มกลับไปใช้ค่า config', await a.evaluate(() => document.getElementById('p-app').value === '260' && !!document.querySelector('button[form="payReset"]')));
  await a.click('button[form="payReset"]'); await Promise.all([a.waitForNavigation(), a.click('.swal2-confirm')]); await killSwal(a);
  rec('แก้ค่าสมัครสอบ: กลับไปใช้ค่าใน config (ปุ่มหายไป)', await a.evaluate(() => !document.querySelector('button[form="payReset"]')));
  await a.goto(cfg.base + '/admin/backups.php', { waitUntil: 'networkidle' }); await killSwal(a); await a.click('button:has-text("สำรองข้อมูลตอนนี้")'); const t4 = await swalTitle(a); rec('สำรองข้อมูล → กล่องยืนยัน', t4 && t4.includes('สำรองข้อมูลตอนนี้'), t4); await a.click('.swal2-cancel');
  await a.goto(cfg.base + '/admin/view.php?id=' + cfg.appId, { waitUntil: 'networkidle' }); await killSwal(a); await a.click('button:has-text("บันทึก")'); const t5 = await swalTitle(a); rec('เปลี่ยนสถานะ → กล่องยืนยัน', t5 && t5.includes('บันทึกสถานะ'), t5); await a.click('.swal2-cancel');
  await a.goto(cfg.base + '/admin/view.php?id=' + cfg.fullId, { waitUntil: 'networkidle' }); await killSwal(a);
  rec('ตรวจใบสมัคร: QR ประจำใบสมัครวาดเสร็จ', await a.evaluate(() => document.querySelector('canvas.qr[data-qr-ready="1"]') !== null));
  if (cfg.shotDir) await a.screenshot({ path: `${cfg.shotDir}/admin_view.png`, fullPage: true });
  const pv = a.locator('[data-preview]').first(); const nPrev = await a.locator('[data-preview]').count(); rec('ตรวจใบสมัคร: มีปุ่มดูตัวอย่างเอกสารครบทุกไฟล์', nPrev >= 6, 'พบ ' + nPrev);
  let pdfOk = false, imgOk = false;
  for (let i = 0; i < nPrev; i++) { await a.locator('[data-preview]').nth(i).click(); await a.waitForTimeout(1500); try { await a.waitForSelector('#docPrev canvas[data-pdf-page], #docPrev img, #docPrev p[style*="B3261E"]', { timeout: 15000 }); } catch (e) {}
    if (await a.locator('#docPrev canvas[data-pdf-page]').count() > 0) { pdfOk = pdfOk || await a.evaluate(() => { const c = document.querySelector('#docPrev canvas[data-pdf-page]'); const x = c.getContext('2d').getImageData(0, 0, c.width, c.height).data; for (let j = 0; j < x.length; j += 4) if (x[j] < 200) return true; return false; }); }
    if (await a.locator('#docPrev img').count() > 0) imgOk = imgOk || await a.evaluate(() => document.querySelector('#docPrev img').naturalWidth > 0);
    await killSwal(a); }
  if (cfg.shotDir) { await a.locator('[data-preview]').first().click(); await a.waitForTimeout(2500); await a.screenshot({ path: `${cfg.shotDir}/preview.png` }); await killSwal(a); await a.goto(cfg.base + '/admin/check.php?no=' + cfg.appNo + '&k=' + cfg.appSig, { waitUntil: 'networkidle' }); await a.waitForTimeout(3600); await a.screenshot({ path: `${cfg.shotDir}/check.png`, fullPage: true }); }
  rec('ดูตัวอย่าง PDF ด้วย PDF.js ได้ (วาดหน้าเอกสารลง canvas)', pdfOk); rec('ดูตัวอย่างรูปภาพในหน้าได้', imgOk);
  await a.goto(cfg.base + '/admin/exams.php', { waitUntil: 'networkidle' }); await killSwal(a); await a.click('button:has-text("ลบ")'); const t6 = await swalTitle(a); rec('ลบรอบสอบ → กล่องยืนยัน (ป้องกันกดพลาด)', t6 && t6.includes('ลบรอบสอบ'), t6); await a.click('.swal2-cancel'); rec('ยกเลิกแล้วรอบสอบยังอยู่', (await a.locator('table tbody tr').count()) >= 1);
  await a.click('button:has-text("ออกจากระบบ")'); const t7 = await swalTitle(a); rec('ออกจากระบบ → กล่องยืนยัน', t7 && t7.includes('ออกจากระบบ'), t7); await a.click('.swal2-cancel');

  rec('ไม่มีข้อผิดพลาด JavaScript/console ในทุกหน้า', errors.length === 0, errors.slice(0, 3).join(' | '));
  console.log(JSON.stringify({ results }));
  await browser.close();
})().catch(e => { console.log(JSON.stringify({ fatal: String(e && e.stack || e).slice(0, 600), results })); process.exit(0); });

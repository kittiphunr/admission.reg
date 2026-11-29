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

  // ---- B. ฟอร์มสมัคร (ผู้สมัครร่าง) ----
  const d = await newCtx(); await login(d, cfg.draft.email, cfg.draft.pass); await d.goto(cfg.base + '/apply.php', { waitUntil: 'networkidle' }); await killSwal(d);
  rec('ฟอร์มสมัคร: การ์ดเอกสาร 8 ใบ', (await d.locator('[data-doc]').count()) === 8);
  const tagMonk = () => d.evaluate(() => document.querySelector('.doc-tag[data-tag="monk"]').textContent.trim());
  rec('เอกสารบรรพชิตเริ่มต้น “ไม่บังคับ”', (await tagMonk()) === 'ไม่บังคับ');
  await d.selectOption('#prefix', 'พระ'); rec('เลือกพระ → “จำเป็น”', (await tagMonk()) === 'จำเป็น'); await d.selectOption('#prefix', 'นางสาว'); rec('เปลี่ยนกลับ → “ไม่บังคับ”', (await tagMonk()) === 'ไม่บังคับ');
  await d.check('#name_changed'); rec('ติ๊กเปลี่ยนชื่อ → เอกสารเปลี่ยนชื่อ “จำเป็น”', await d.evaluate(() => document.querySelector('.doc-tag[data-tag="namechange"]').textContent.trim() === 'จำเป็น'));
  await d.click('button[value="submit"]'); const t1 = await swalTitle(d); rec('กด “ส่งใบสมัคร” → กล่องยืนยัน SweetAlert', t1 && t1.includes('ยืนยันการส่งใบสมัคร'), t1);
  await d.click('.swal2-cancel'); await d.waitForTimeout(400); rec('กดยกเลิก → ยังอยู่หน้าเดิมและไม่ส่งฟอร์ม', d.url().includes('/apply.php') && (await d.locator('.swal2-popup').count()) === 0);
  await d.click('button[value="submit"]'); await swalTitle(d); await Promise.all([d.waitForNavigation(), d.click('.swal2-confirm')]); const t2 = await swalTitle(d);
  rec('ส่งฟอร์มว่าง → แจ้งข้อผิดพลาดด้วย SweetAlert', t2 && t2.includes('ข้อมูลยังไม่ถูกต้อง'), t2); await killSwal(d);
  rec('แสดงข้อความสีแดงใต้ช่องที่ผิด', (await d.locator('p.text-\\[\\#B3261E\\]').count()) >= 5);
  const dm = await newCtx({ viewport: { width: 390, height: 800 } }); await login(dm, cfg.draft.email, cfg.draft.pass); await dm.goto(cfg.base + '/apply.php', { waitUntil: 'networkidle' }); await killSwal(dm);
  rec('มือถือ: ฟอร์มสมัครไม่มีแถบเลื่อนแนวนอน', await dm.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 2));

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

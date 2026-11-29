/* วาด QR Code ลงใน <canvas data-qr="ข้อความ"> ด้วย qrcode-generator (Kazuhiko Arase, MIT)
 * ใช้ canvas เพื่อให้ทั้งพิมพ์จริง บันทึก PDF/PNG (html2canvas) ได้คมชัด */
(function () {
  function draw(cv) {
    if (typeof qrcode === 'undefined') return;
    var qr = qrcode(0, 'M'); qr.addData(cv.getAttribute('data-qr') || '', 'Byte'); qr.make();
    var n = qr.getModuleCount(), q = 2, px = 8, size = (n + q * 2) * px, ctx;
    cv.width = size; cv.height = size; ctx = cv.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, size, size); ctx.fillStyle = '#000';
    for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (qr.isDark(r, c)) ctx.fillRect((c + q) * px, (r + q) * px, px, px);
    cv.setAttribute('data-qr-modules', n); cv.setAttribute('data-qr-ready', '1');
  }
  function all() { document.querySelectorAll('canvas[data-qr]').forEach(draw); }
  window.drawQr = draw;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', all); else all();
})();

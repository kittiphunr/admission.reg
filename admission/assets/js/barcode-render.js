/* วาดบาร์โค้ด Code 128 (ชุดอักขระ B) ลงใน <canvas data-barcode="ข้อความ"> — เขียนเองตามมาตรฐาน ISO/IEC 15417 ไม่พึ่งไลบรารีภายนอก
 * ใช้กับเลขที่ใบสมัคร (A-Z, 0-9, -) เพื่อให้เครื่องสแกนบาร์โค้ดของเจ้าหน้าที่ (USB/Bluetooth แบบพิมพ์ผ่านคีย์บอร์ด) ใช้งานได้ */
(function () {
  var P = ['212222','222122','222221','121223','121322','131222','122213','122312','132212','221213','221312','231212','112232','122132','122231','113222','123122','123221','223211','221132','221231','213212','223112','312131','311222','321122','321221','312212','322112','322211','212123','212321','232121','111323','131123','131321','112313','132113','132311','211313','231113','231311','112133','112331','132131','113123','113321','133121','313121','211331','231131','213113','213311','213131','311123','311321','331121','312113','312311','332111','314111','221411','431111','111224','111422','121124','121421','141122','141221','112214','112412','122114','122411','142112','142211','241211','221114','413111','241112','134111','111242','121142','121241','114212','124112','124211','411212','421112','421211','212141','214121','412121','111143','111341','131141','114113','114311','411113','411311','113141','114131','311141','411131','211412','211214','211232','2331112'];
  function encode(text) {
    var codes = [104], sum = 104;                       // 104 = Start Code B
    for (var i = 0; i < text.length; i++) {
      var v = text.charCodeAt(i) - 32;
      if (v < 0 || v > 95) v = 0;                       // อักขระนอกชุด B แทนด้วยช่องว่าง (เลขที่ใบสมัครมีแต่ A-Z 0-9 -)
      codes.push(v); sum += v * (i + 1);
    }
    codes.push(sum % 103); codes.push(106);             // checksum + Stop
    return codes.map(function (c) { return P[c]; }).join('');
  }
  function draw(cv) {
    var pat = encode(cv.getAttribute('data-barcode') || ''), px = 4, quiet = 10, mods = 0, i;
    for (i = 0; i < pat.length; i++) mods += +pat[i];
    var w = (mods + quiet * 2) * px, h = 120, ctx;
    cv.width = w; cv.height = h; ctx = cv.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, h); ctx.fillStyle = '#000';
    var x = quiet * px;
    for (i = 0; i < pat.length; i++) { var n = +pat[i] * px; if (i % 2 === 0) ctx.fillRect(x, 0, n, h); x += n; }
    cv.setAttribute('data-barcode-ready', '1'); cv.setAttribute('data-barcode-modules', mods);
  }
  function all() { document.querySelectorAll('canvas[data-barcode]').forEach(draw); }
  window.drawBarcode = draw; window.code128 = encode;
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', all); else all();
})();

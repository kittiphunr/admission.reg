/* เอฟเฟกต์เลื่อนเข้าจอแบบนุ่ม ด้วย Anime.js (Julian Garnier, MIT) — ใช้กับองค์ประกอบที่ใส่ data-anim
 * ปิดอัตโนมัติเมื่อผู้ใช้ตั้งค่า "ลดการเคลื่อนไหว" หรือไม่มี Anime.js (หน้าแสดงผลปกติทันที ไม่ซ่อนเนื้อหา) */
(function () {
  var reduce = (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) || document.documentElement.classList.contains('a11y-nomotion');
  function run() {
    var A = window.anime, els = [].slice.call(document.querySelectorAll('[data-anim]'));
    if (!els.length || reduce || !A || !A.animate || !('IntersectionObserver' in window)) return;
    var n = 0;
    els.forEach(function (el) { el.style.opacity = '0'; });
    var io = new IntersectionObserver(function (list) {
      list.forEach(function (en) {
        if (!en.isIntersecting) return;
        var el = en.target; io.unobserve(el);
        var done = function () { el.style.opacity = ''; el.style.transform = ''; };
        try { A.animate(el, { opacity: [0, 1], translateY: [14, 0], duration: 520, delay: (n++ % 6) * 70, ease: 'outCubic', onComplete: done }); } catch (e) { done(); }
      });
    }, { threshold: 0.08 });
    els.forEach(function (el) { io.observe(el); });
    function reveal() { els.forEach(function (el) { if (el.style.opacity === '0') { el.style.opacity = ''; el.style.transform = ''; } }); }
    setTimeout(reveal, 3000);   // กันเนื้อหาค้างซ่อน
    window.addEventListener('beforeprint', reveal);   // สั่งพิมพ์ก่อนเลื่อนหน้า: แสดงทุกส่วน
  }
  if (document.readyState === 'complete') run(); else window.addEventListener('load', run);
})();

/* โครงหน้าแบบแดชบอร์ด: ลิ้นชักเมนูบนมือถือ · ขยาย/ย่อแถบเมนูบนจอกว้าง (จำค่าในเบราว์เซอร์) · ปิดเมนูผู้ใช้เมื่อคลิกข้างนอก */
(function () {
  var h = document.documentElement, wrap = document.getElementById('rail-wrap'), burger = document.getElementById('rail-burger'), tg = document.getElementById('rail-toggle'), bd = document.getElementById('rail-backdrop');
  function openDrawer(on) { if (!wrap) return; wrap.classList.toggle('open', on); if (burger) burger.setAttribute('aria-expanded', String(on)); if (on) { var a = wrap.querySelector('.rail-i.active') || wrap.querySelector('.rail-i'); if (a) a.focus(); } }
  if (burger) burger.addEventListener('click', function () { openDrawer(!wrap.classList.contains('open')); });
  if (bd) bd.addEventListener('click', function () { openDrawer(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { if (wrap && wrap.classList.contains('open')) { openDrawer(false); if (burger) burger.focus(); } var d = document.querySelector('.tb-user[open]'); if (d) { d.open = false; d.querySelector('summary').focus(); } } });
  document.addEventListener('click', function (e) { var d = document.querySelector('.tb-user[open]'); if (d && !d.contains(e.target)) d.open = false; });
  function center(smooth) {
    var act = document.querySelector('.rail-nav .rail-i.active'); if (!act) return;
    var reduce = (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) || h.classList.contains('a11y-nomotion');
    [document.querySelector('.rail-nav'), wrap].forEach(function (box) {
      if (!box || box.scrollHeight <= box.clientHeight + 1) return;
      var ar = act.getBoundingClientRect(), br = box.getBoundingClientRect();
      box.scrollTo({ top: Math.max(0, box.scrollTop + (ar.top - br.top) - (box.clientHeight - ar.height) / 2), behavior: (smooth && !reduce) ? 'smooth' : 'auto' });
    });
  }
  /* ไม่แสดง tooltip ของเบราว์เซอร์ซ้ำกับป้ายข้อความที่เห็นอยู่แล้ว (แสดงเฉพาะตอนเมนูย่อเหลือไอคอน) */
  function titles() {
    [].forEach.call(document.querySelectorAll('.rail-i[title],.rail-i[data-title]'), function (a) {
      var t = a.querySelector('.t'); if (!t || a.classList.contains('rail-toggle')) return;
      var shown = getComputedStyle(t).display !== 'none';
      if (shown && a.hasAttribute('title')) { a.dataset.title = a.getAttribute('title'); a.removeAttribute('title'); }
      else if (!shown && a.dataset.title && !a.hasAttribute('title')) a.setAttribute('title', a.dataset.title);
    });
  }
  center(false); titles();
  if (wrap) new MutationObserver(function () { titles(); if (wrap.classList.contains('open')) center(false); }).observe(wrap, { attributes: true, attributeFilter: ['class'] });
  new MutationObserver(function () { titles(); setTimeout(function () { center(true); }, 230); }).observe(h, { attributes: true, attributeFilter: ['class'] });
  window.addEventListener('resize', titles);
  /* ชี้แคปซูลเมนู (จอกว้างตอนเมนูย่อ): แคปซูลขยายเป็นแผงแสดงชื่อ — สำเนาลอยสร้างด้วย Anime.js เหมือนระบบเงินเดือน */

  /* เมนูแบบดรอปดาวน์บนแถบบน (หลังบ้าน) + เงาของแถบเมื่อเลื่อนหน้า */
  var bar = document.querySelector('.topbar.tb-long');
  function stuck() { if (bar) bar.classList.toggle('is-stuck', (window.scrollY || document.documentElement.scrollTop) > 8); }
  window.addEventListener('scroll', stuck, { passive: true }); stuck();
  var dds = [].slice.call(document.querySelectorAll('.tb-dd'));
  function closeDD(except, focusBtn) { dds.forEach(function (d) { if (d === except) return; var b = d.querySelector('.tb-dd-btn'), m = d.querySelector('.tb-dd-menu'); if (!m.hidden) { m.hidden = true; b.setAttribute('aria-expanded', 'false'); if (focusBtn) b.focus(); } }); }
  dds.forEach(function (d) {
    var b = d.querySelector('.tb-dd-btn'), m = d.querySelector('.tb-dd-menu'), links = [].slice.call(m.querySelectorAll('a'));
    function open(focusFirst) { closeDD(d); m.hidden = false; b.setAttribute('aria-expanded', 'true'); if (focusFirst && links[0]) links[0].focus(); }
    b.addEventListener('click', function () { if (m.hidden) open(false); else closeDD(null); });
    b.addEventListener('keydown', function (e) { if (e.key === 'ArrowDown') { e.preventDefault(); open(true); } });
    m.addEventListener('keydown', function (e) {
      var i = links.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); links[(i + 1) % links.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); links[(i - 1 + links.length) % links.length].focus(); }
      else if (e.key === 'Escape') { e.preventDefault(); closeDD(null, true); }
      else if (e.key === 'Tab') { setTimeout(function () { if (!d.contains(document.activeElement)) closeDD(null); }, 0); }
    });
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('.tb-dd')) closeDD(null); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDD(null); });

  /* คำถามที่พบบ่อย: พับ/ขยายคำตอบแบบนุ่ม ๆ (ปิดเมื่อผู้ใช้ตั้งลดการเคลื่อนไหว) */
  [].forEach.call(document.querySelectorAll('details[data-faq]'), function (d) {
    var sum = d.querySelector('summary'), body = d.querySelector('.faq-a'), anim = null;
    function still() { return (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) || h.classList.contains('a11y-nomotion') || !body.animate; }
    sum.addEventListener('click', function (e) {
      if (still()) return; e.preventDefault(); if (anim) anim.cancel();
      if (!d.open) {
        d.open = true; var to = body.offsetHeight; body.style.overflow = 'hidden';
        anim = body.animate([{ height: '0px', opacity: 0 }, { height: to + 'px', opacity: 1 }], { duration: 280, easing: 'cubic-bezier(.2,.8,.3,1)' });
        anim.onfinish = anim.oncancel = function () { anim = null; body.style.overflow = ''; };
      } else {
        var from = body.offsetHeight; body.style.overflow = 'hidden';
        anim = body.animate([{ height: from + 'px', opacity: 1 }, { height: '0px', opacity: 0 }], { duration: 220, easing: 'ease-in' });
        anim.onfinish = function () { d.open = false; anim = null; body.style.overflow = ''; }; anim.oncancel = function () { anim = null; body.style.overflow = ''; };
      }
    });
  });
  var nav = document.querySelector('.rail .rail-nav'), pop = null, popTok = 0;
  function wide() { return window.matchMedia && matchMedia('(min-width:1024px)').matches; }
  function still() { return (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) || h.classList.contains('a11y-nomotion'); }
  function closePop(now) {
    if (!pop) return; var el = pop, src = nav; pop = null;
    var A = window.anime;
    if (now || !A || !A.animate) { el.remove(); return; }
    A.animate(el, { width: src.getBoundingClientRect().width, duration: 240, ease: 'inOutQuad', onComplete: function () { el.remove(); } });
    A.animate(el.querySelectorAll('.t'), { opacity: 0, duration: 120, ease: 'linear' });
  }
  function openPop() {
    var A = window.anime;
    if (!nav || !wide() || h.classList.contains('rail-open') || pop || still() || !A || !A.animate) return;
    var r = nav.getBoundingClientRect(), cl = nav.cloneNode(true);
    cl.classList.add('rail-pop'); cl.classList.remove('rail-card'); cl.removeAttribute('aria-label');
    cl.style.cssText = 'left:' + r.left + 'px;top:' + r.top + 'px;width:' + r.width + 'px;height:' + r.height + 'px;overflow-y:auto';
    cl.scrollTop = nav.scrollTop; cl.setAttribute('role', 'presentation');
    [].forEach.call(cl.querySelectorAll('a'), function (a) { a.removeAttribute('title'); a.setAttribute('tabindex', '-1'); });
    document.body.appendChild(cl); pop = cl; popTok++;
    var labels = cl.querySelectorAll('.t'); [].forEach.call(labels, function (n) { n.style.opacity = '0'; });
    A.animate(cl, { width: [r.width, Math.max(248, r.width)], duration: 380, ease: 'outBack(1.2)' });
    A.animate(labels, { opacity: [0, 1], translateX: [-8, 0], duration: 320, delay: A.stagger(14, { start: 90 }), ease: 'outCubic' });
    cl.addEventListener('mouseleave', function () { if (pop === cl) closePop(false); });
  }
  if (nav) { nav.addEventListener('mouseenter', openPop); window.addEventListener('scroll', function () { closePop(true); }, { passive: true }); }
  if (tg) {
    function set(on) { h.classList.toggle('rail-open', on); tg.setAttribute('aria-pressed', String(on)); var l = on ? (h.lang === 'en' ? 'Collapse menu' : 'ย่อเมนู') : (h.lang === 'en' ? 'Expand menu' : 'ขยายเมนู'); tg.title = l; tg.setAttribute('aria-label', l); var t = tg.querySelector('.t'); if (t) t.textContent = l; center(); }
    var on = false; try { on = localStorage.getItem('adm-rail') === 'open'; } catch (e) { }
    set(on);
    tg.addEventListener('click', function () { closePop(true); });
    tg.addEventListener('click', function () { var n = !h.classList.contains('rail-open'); set(n); try { localStorage.setItem('adm-rail', n ? 'open' : 'closed'); } catch (e) { } });
  }
})();

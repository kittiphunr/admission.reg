/* โครงหน้าแบบแดชบอร์ด: ลิ้นชักเมนูบนมือถือ · ขยาย/ย่อแถบเมนูบนจอกว้าง (จำค่าในเบราว์เซอร์) · ปิดเมนูผู้ใช้เมื่อคลิกข้างนอก */
(function () {
  var h = document.documentElement, wrap = document.getElementById('rail-wrap'), burger = document.getElementById('rail-burger'), tg = document.getElementById('rail-toggle'), bd = document.getElementById('rail-backdrop');
  function openDrawer(on) { if (!wrap) return; wrap.classList.toggle('open', on); if (burger) burger.setAttribute('aria-expanded', String(on)); if (on) { var a = wrap.querySelector('.rail-i.active') || wrap.querySelector('.rail-i'); if (a) a.focus(); } }
  if (burger) burger.addEventListener('click', function () { openDrawer(!wrap.classList.contains('open')); });
  if (bd) bd.addEventListener('click', function () { openDrawer(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { if (wrap && wrap.classList.contains('open')) { openDrawer(false); if (burger) burger.focus(); } var d = document.querySelector('.tb-user[open]'); if (d) { d.open = false; d.querySelector('summary').focus(); } } });
  document.addEventListener('click', function (e) { var d = document.querySelector('.tb-user[open]'); if (d && !d.contains(e.target)) d.open = false; });
  function center() { var a = document.querySelector('.rail-nav .rail-i.active'), n = document.querySelector('.rail-nav'); if (a && n && n.scrollHeight > n.clientHeight) n.scrollTop = a.offsetTop - n.clientHeight / 2 + a.offsetHeight / 2; }
  center();
  if (tg) {
    function set(on) { h.classList.toggle('rail-open', on); tg.setAttribute('aria-pressed', String(on)); var t = tg.querySelector('.t'); if (t) t.textContent = on ? (h.lang === 'en' ? 'Collapse menu' : 'ย่อเมนู') : (h.lang === 'en' ? 'Expand menu' : 'ขยายเมนู'); center(); }
    var on = false; try { on = localStorage.getItem('adm-rail') === 'open'; } catch (e) { }
    set(on);
    tg.addEventListener('click', function () { var n = !h.classList.contains('rail-open'); set(n); try { localStorage.setItem('adm-rail', n ? 'open' : 'closed'); } catch (e) { } });
  }
})();

/* ค้นหาด่วน (Ctrl/Cmd K หรือ /) — ปรับจากระบบเงินเดือน: หน้าในเว็บ (จากเมนู) + ใบสมัคร (เฉพาะเจ้าหน้าที่ ผ่าน admin/search.php) */
(function () {
  'use strict';
  var box = document.getElementById('qs'); if (!box) return;
  var inp = document.getElementById('qs-q'), res = document.getElementById('qs-res'), A = window.anime;
  var staff = box.dataset.staff === '1', items = [], act = -1, ctl = null, timer = 0, lastQ = null, appItems = [], opener = null;
  var extra = []; try { extra = JSON.parse(box.dataset.extra || '[]'); } catch (e) { }
  function still() { return (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) || document.documentElement.classList.contains('a11y-nomotion'); }
  function pages() {
    var seen = {}, out = [];
    [].slice.call(document.querySelectorAll('.rail-nav a.rail-i[href], .tb-nav a[href], .tb-dd-menu a[href]')).forEach(function (a) {
      var t = (a.dataset.title || a.getAttribute('title') || a.textContent || '').trim().replace(/\s+/g, ' '), u = a.getAttribute('href'), sv = a.querySelector('svg');
      if (t && !seen[u]) { seen[u] = 1; out.push({ t: t, u: u, svg: sv ? sv.outerHTML : '' }); }
    });
    extra.forEach(function (x) { if (!seen[x.u]) { seen[x.u] = 1; out.push(x); } });
    return out;
  }
  function norm(s) { return (s || '').toLowerCase().replace(/\s+/g, ''); }
  function el(tag, cls, txt) { var n = document.createElement(tag); if (cls) n.className = cls; if (txt != null) n.textContent = txt; return n; }
  function render() {
    var q = norm(inp.value), pg = pages().filter(function (x) { return !q || norm(x.t).indexOf(q) >= 0; }).slice(0, 8);
    items = []; res.textContent = '';
    function group(label, list, mk) {
      if (!list.length) return; res.appendChild(el('div', 'qs-g', label));
      list.forEach(function (x) { var a = mk(x); a.dataset.i = items.length; a.id = 'qs-o' + items.length; items.push({ u: x.u, n: a }); res.appendChild(a); });
    }
    group(staff ? box.dataset.lApps : '', staff ? appItems : [], function (x) {
      var a = el('a', 'qs-i'); a.href = x.u; a.setAttribute('role', 'option');
      a.appendChild(el('span', 'qs-av', (x.t || '?').slice(0, 1))); var d = el('span', 'qs-tx'); d.appendChild(el('b', '', x.t)); d.appendChild(el('small', '', x.c)); a.appendChild(d); return a;
    });
    group(box.dataset.lPages, pg, function (x) {
      var a = el('a', 'qs-i'); a.href = x.u; a.setAttribute('role', 'option'); var ic = el('span', 'qs-av pg'); ic.setAttribute('aria-hidden', 'true'); ic.innerHTML = x.svg || box.dataset.arrow || ''; a.appendChild(ic); var d = el('span', 'qs-tx'); d.appendChild(el('b', '', x.t)); a.appendChild(d); a.appendChild(el('span', 'qs-go')); return a;
    });
    if (!items.length) res.appendChild(el('div', 'qs-none', box.dataset.lNone));
    act = items.length ? 0 : -1; mark();
    if (A && A.animate && !still()) A.animate(res.querySelectorAll('.qs-i'), { opacity: [0, 1], translateY: [6, 0], duration: 220, delay: A.stagger(18), ease: 'outCubic' });
  }
  function mark() { items.forEach(function (it, i) { it.n.classList.toggle('on', i === act); it.n.setAttribute('aria-selected', i === act ? 'true' : 'false'); }); var c = items[act]; if (c) { inp.setAttribute('aria-activedescendant', c.n.id || ''); if (c.n.scrollIntoView) c.n.scrollIntoView({ block: 'nearest' }); } }
  function fetchApps() {
    if (!staff) return; var q = inp.value.trim(); if (q === lastQ) return; lastQ = q;
    if (!q) { appItems = []; render(); return; }
    if (ctl && ctl.abort) ctl.abort(); ctl = window.AbortController ? new AbortController() : null;
    fetch(box.dataset.url + '?q=' + encodeURIComponent(q), { credentials: 'same-origin', signal: ctl ? ctl.signal : undefined })
      .then(function (r) { return r.ok ? r.json() : { items: [] }; })
      .then(function (d) { if (inp.value.trim() !== q) return; appItems = (d.items || []).map(function (x) { return { t: x.name, c: x.code, u: x.url }; }); render(); })
      .catch(function () { });
  }
  function open(from) {
    if (!box.hidden) return; opener = from || document.activeElement; box.hidden = false; inp.value = ''; lastQ = null; appItems = []; render(); inp.focus();
    var p = box.querySelector('.qs-box');
    if (A && A.animate && !still()) { A.animate(box.querySelector('.qs-bd'), { opacity: [0, 1], duration: 200, ease: 'linear' }); A.animate(p, { opacity: [0, 1], translateY: [-14, 0], scale: [0.97, 1], duration: 320, ease: 'outCubic', onComplete: function () { p.style.removeProperty('transform'); } }); }
    [].forEach.call(document.querySelectorAll('[data-search-open]'), function (b) { b.setAttribute('aria-expanded', 'true'); });
  }
  function close() {
    if (box.hidden) return; box.hidden = true;
    [].forEach.call(document.querySelectorAll('[data-search-open]'), function (b) { b.setAttribute('aria-expanded', 'false'); });
    if (opener && opener.focus) opener.focus();
  }
  inp.addEventListener('input', function () { render(); clearTimeout(timer); timer = setTimeout(fetchApps, 180); });
  inp.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); if (items.length) { act = (act + 1) % items.length; mark(); } }
    else if (e.key === 'ArrowUp') { e.preventDefault(); if (items.length) { act = (act - 1 + items.length) % items.length; mark(); } }
    else if (e.key === 'Enter') { e.preventDefault(); var c = items[act]; if (c) location.href = c.u; }
    else if (e.key === 'Tab') { e.preventDefault(); }
  });
  res.addEventListener('mousemove', function (e) { var a = e.target.closest && e.target.closest('.qs-i'); if (a && +a.dataset.i !== act) { act = +a.dataset.i; mark(); } });
  box.addEventListener('click', function (e) { if (e.target.closest('[data-qs-close]')) close(); });
  [].forEach.call(document.querySelectorAll('[data-search-open]'), function (b) { b.addEventListener('click', function () { open(b); }); });
  var kb = (navigator.platform || '').toLowerCase().indexOf('mac') >= 0 ? 'Cmd K' : 'Ctrl K';
  [].forEach.call(document.querySelectorAll('[data-kbd]'), function (k) { k.textContent = kb; });
  document.addEventListener('keydown', function (e) {
    var t = e.target, typing = t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable);
    if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); box.hidden ? open() : close(); }
    else if (e.key === '/' && !typing && box.hidden && !document.querySelector('.swal2-container')) { e.preventDefault(); open(); }
    else if (e.key === 'Escape' && !box.hidden) { e.preventDefault(); close(); }
  });
})();

/* ช่องกรอกข้อมูลแบบเดียวกับ Formsmith (https://github.com/kittiphunr/Formsmith) — เลขบัตรประชาชน 13 ช่อง, เบอร์โทรเลือกประเทศ (ธงชาติ), ที่อยู่จังหวัด/อำเภอ/ตำบล
 * ธงชาติ: flag-icons (MIT) — assets/vendor/flag-icons/ · ข้อมูลที่อยู่: kongvut/thai-province-data (MIT) — assets/data/th-address.json */
(function () {
  var me = document.currentScript, form = document.currentScript.closest('form') || document.querySelector('form[data-fields]') || document;
  var EN = (document.documentElement.lang || 'th') === 'en', tr = function (th, en) { return EN ? en : th; };
  var q = function (s, r) { return (r || document).querySelector(s); }, qa = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

  // ---------- เลขบัตรประชาชน: 13 ช่อง จัดกลุ่ม 1-4-5-2-1 ----------
  var nidFormat = function (d) { return [d.slice(0, 1), d.slice(1, 5), d.slice(5, 10), d.slice(10, 12), d.slice(12, 13)].filter(Boolean).join('-'); };
  function nidSync(name) {
    var boxes = qa('[data-nid-box="' + name + '"]'), digits = boxes.map(function (b) { return b.value; }).join('');
    q('input[type="hidden"][name="' + name + '"]').value = nidFormat(digits);
  }
  qa('[data-nid-boxes]').forEach(function (wrap) {
    var name = wrap.getAttribute('data-nid-boxes'), boxes = qa('[data-nid-box]', wrap);
    var fill = function (from, digits) {
      var i = from; digits.split('').forEach(function (d) { if (boxes[i]) boxes[i++].value = d; });
      nidSync(name); boxes[Math.min(i, boxes.length - 1)].focus();
    };
    boxes.forEach(function (b, i) {
      var prev = '';
      b.addEventListener('input', function () {
        var d = b.value.replace(/\D/g, '');
        if (prev && d.length === 2) d = d.charAt(0) === prev ? d.charAt(1) : d.charAt(0);
        b.value = prev = '';
        if (d) fill(i, d.slice(0, boxes.length - i)); else nidSync(name);
      });
      b.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !b.value && i > 0) { e.preventDefault(); boxes[i - 1].value = ''; nidSync(name); boxes[i - 1].focus(); }
        else if (e.key === 'ArrowLeft' && i > 0) { e.preventDefault(); boxes[i - 1].focus(); }
        else if (e.key === 'ArrowRight' && i < boxes.length - 1) { e.preventDefault(); boxes[i + 1].focus(); }
      });
      b.addEventListener('paste', function (e) {
        var d = ((e.clipboardData || window.clipboardData).getData('text') || '').replace(/\D/g, '');
        if (!d) return; e.preventDefault();
        if (d.length >= boxes.length) i = 0;
        fill(i, d.slice(0, boxes.length - i));
      });
      b.addEventListener('focus', function () { prev = b.value; b.select(); });
    });
  });

  // ---------- เบอร์โทร: เลือกประเทศ + จัดรูปแบบตามประเทศ ----------
  var PHONE = [
    { id: 'TH', dial: '66', tpl: 'XXX-XXX-XXXX', local: true, alt: [{ prefix: '02', tpl: 'XX-XXX-XXXX' }] },
    { id: 'LA', dial: '856', tpl: 'XX XXXX XXXX' }, { id: 'MM', dial: '95', tpl: 'XX XXX XXXX' }, { id: 'KH', dial: '855', tpl: 'XX XXX XXX' },
    { id: 'VN', dial: '84', tpl: 'XXX XXX XXX' }, { id: 'MY', dial: '60', tpl: 'XX-XXX XXXX' }, { id: 'SG', dial: '65', tpl: 'XXXX XXXX' },
    { id: 'ID', dial: '62', tpl: 'XXX-XXXX-XXXX' }, { id: 'PH', dial: '63', tpl: 'XXX XXX XXXX' }, { id: 'CN', dial: '86', tpl: 'XXX XXXX XXXX' },
    { id: 'JP', dial: '81', tpl: 'XX XXXX XXXX' }, { id: 'KR', dial: '82', tpl: 'XX XXXX XXXX' }, { id: 'IN', dial: '91', tpl: 'XXXXX XXXXX' },
    { id: 'AE', dial: '971', tpl: 'XX XXX XXXX' }, { id: 'GB', dial: '44', tpl: 'XXXX XXXXXX' }, { id: 'DE', dial: '49', tpl: 'XXX XXXXXXXX' },
    { id: 'FR', dial: '33', tpl: 'X XX XX XX XX' }, { id: 'AU', dial: '61', tpl: 'XXX XXX XXX' }, { id: 'US', dial: '1', tpl: '(XXX) XXX-XXXX' }
  ];
  var digitsOf = function (v) { return String(v || '').replace(/\D/g, ''); };
  var pName = function (c) { try { return new Intl.DisplayNames([EN ? 'en' : 'th'], { type: 'region' }).of(c.id) || c.id; } catch (e) { return c.id; } };
  var pTpl = function (c, d) { var a = (c.alt || []).filter(function (x) { return d.indexOf(x.prefix) === 0; })[0]; return a ? a.tpl : c.tpl; };
  var pNat = function (c, raw) { var d = digitsOf(raw); return c.local ? d : d.replace(/^0+/, ''); };
  function pFormat(c, raw) {
    var d = pNat(c, raw).slice(0, 15), tpl = pTpl(c, d), i = 0, out = '', pend = '';
    for (var k = 0; k < tpl.length; k++) { if (tpl.charAt(k) !== 'X') { pend += tpl.charAt(k); continue; } if (i >= d.length) break; out += pend + d.charAt(i); pend = ''; i++; }
    return out;
  }
  var pComplete = function (c, raw) { var d = pNat(c, raw); return d.length > 0 && d.length === (pTpl(c, d).match(/X/g) || []).length; };
  function pDetect(text) {
    var m = /^\s*\+\s*(\d[\d\s().-]*)/.exec(String(text || '')); if (!m) return null;
    var d = digitsOf(m[1]), hit = PHONE.filter(function (c) { return d.indexOf(c.dial) === 0; }).sort(function (a, b) { return b.dial.length - a.dial.length; })[0];
    if (!hit) return null;
    var nat = d.slice(hit.dial.length);
    return { c: hit, national: hit.local ? '0' + nat.replace(/^0+/, '') : nat };   // +66 81 234 5678 → 081-234-5678
  }
  var pValue = function (c, raw) { var n = pFormat(c, raw); return !n ? '' : c.local ? n : '+' + c.dial + ' ' + n; };
  var pSample = function (c) { var x = c.tpl.replace(/X/g, '0'); return c.local ? x : '+' + c.dial + ' ' + x; };
  var flagSrc = function (id) { var s = window.FlagIcons && FlagIcons.get(id); return s ? 'data:image/svg+xml,' + encodeURIComponent(s) : ''; };

  qa('[data-phone-wrap]').forEach(function (wrap) {
    var name = wrap.getAttribute('data-phone-wrap'), hidden = q('input[type="hidden"]', wrap), btn = q('[data-phone-cc]', wrap), list = q('[data-phone-list]', wrap), num = q('[data-phone-num]', wrap);
    var btnFlag = q('[data-phone-flag]', btn), hint = q('[data-phone-hint="' + name + '"]'), cc = PHONE[0], active = -1, typed = '', typedAt = 0;
    var items = PHONE.map(function (c) {
      var li = document.createElement('li'), im = document.createElement('img'), nm = document.createElement('span'), tx = document.createElement('span');
      li.setAttribute('role', 'option'); li.id = list.id + '-' + c.id; li.setAttribute('aria-selected', 'false');
      li.className = 'flex cursor-pointer items-center gap-2.5 px-3 py-2 hover:bg-[#F6E9EF] aria-selected:font-bold';
      im.alt = ''; im.width = 24; im.height = 16; im.className = 'h-4 w-6 shrink-0 rounded-sm object-cover ring-1 ring-black/10'; if (flagSrc(c.id)) im.src = flagSrc(c.id);
      nm.className = 'min-w-0 flex-1 truncate'; nm.textContent = pName(c); tx.className = 'shrink-0 tabular-nums text-muted'; tx.textContent = '+' + c.dial;
      li.appendChild(im); li.appendChild(nm); li.appendChild(tx);
      li.addEventListener('mousedown', function (e) { e.preventDefault(); });
      li.addEventListener('click', function () { choose(c, true); });
      list.appendChild(li); return li;
    });
    function status() {
      var d = pNat(cc, num.value), ok = d && pComplete(cc, num.value);
      hint.textContent = !d ? tr('ตัวอย่าง ', 'Example ') + pSample(cc) : ok ? tr('รูปแบบเบอร์ถูกต้อง', 'Number format is valid') : tr('กรอกแล้ว ' + d.length + ' หลัก — รูปแบบ ', d.length + ' digits entered — format ') + pSample(cc);
      hint.classList.toggle('text-[#1E7A46]', !!ok); hint.classList.toggle('font-semibold', !!ok); hint.classList.toggle('text-muted', !ok);
    }
    function showCc() {
      var s = flagSrc(cc.id); if (s) btnFlag.src = s; else btnFlag.removeAttribute('src');
      btn.setAttribute('aria-label', tr('ประเทศ: ', 'Country: ') + pName(cc) + ' +' + cc.dial); btn.title = pName(cc) + ' +' + cc.dial;
      items.forEach(function (li, i) { li.setAttribute('aria-selected', String(PHONE[i].id === cc.id)); });
    }
    function commit() { hidden.value = pValue(cc, num.value); status(); }
    var isOpen = function () { return !list.hidden; };
    function mark(i) {
      active = i; items.forEach(function (li, k) { li.classList.toggle('bg-[#F6E9EF]', k === i); });
      if (i >= 0) { btn.setAttribute('aria-activedescendant', items[i].id); items[i].scrollIntoView({ block: 'nearest' }); } else btn.removeAttribute('aria-activedescendant');
    }
    function open() { if (isOpen()) return; list.hidden = false; btn.setAttribute('aria-expanded', 'true'); mark(PHONE.indexOf(cc)); }
    function close() { if (!isOpen()) return; list.hidden = true; btn.setAttribute('aria-expanded', 'false'); mark(-1); }
    function choose(c, refocus) { cc = c; showCc(); num.value = pFormat(cc, num.value); commit(); close(); if (refocus) num.focus(); }
    function setValue(v) {
      var s = String(v || '').trim(), det = pDetect(s); cc = det ? det.c : PHONE[0]; showCc();
      num.value = det ? pFormat(cc, det.national) : pFormat(cc, s) || s; commit();
    }
    btn.addEventListener('click', function () { if (isOpen()) close(); else open(); });
    btn.addEventListener('blur', close);
    btn.addEventListener('keydown', function (e) {
      var k = e.key;
      if (k === 'ArrowDown' || k === 'ArrowUp') { e.preventDefault(); if (!isOpen()) open(); else mark(Math.max(0, Math.min(PHONE.length - 1, active + (k === 'ArrowDown' ? 1 : -1)))); }
      else if (k === 'Enter' || k === ' ') { e.preventDefault(); if (isOpen() && active >= 0) choose(PHONE[active], true); else open(); }
      else if (k === 'Escape') { if (isOpen()) { e.preventDefault(); close(); } }
      else if (/^[0-9]$/.test(k)) {
        var now = Date.now(); typed = now - typedAt > 800 ? k : typed + k; typedAt = now;   // พิมพ์รหัสประเทศ (เช่น 8 5 6) เพื่อข้ามไปประเทศนั้น
        var hit = PHONE.filter(function (c) { return c.dial.indexOf(typed) === 0; })[0];
        if (hit) { e.preventDefault(); if (!isOpen()) open(); mark(PHONE.indexOf(hit)); }
      }
    });
    document.addEventListener('click', function (e) { if (isOpen() && !wrap.contains(e.target)) close(); });
    num.addEventListener('input', function () {
      var det = pDetect(num.value);
      if (det) { cc = det.c; showCc(); num.value = pFormat(cc, det.national); }
      else if (/^\s*\+/.test(num.value)) num.value = num.value.replace(/[^\d+\s()-]/g, '');
      else num.value = pFormat(cc, num.value);
      commit();
    });
    wrap.__phone = { set: setValue };
    setValue(hidden.value);
  });

  // ---------- ที่อยู่: จังหวัด → อำเภอ → ตำบล → รหัสไปรษณีย์ ----------
  var sets = qa('[data-addr-set]');
  if (sets.length) {
    var src = me.getAttribute('data-addr-src');
    fetch(src, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (data) {
      var P = data.p;
      sets.forEach(function (set) {
        var g = function (n) { return q('[data-addr="' + n + '"]', set); }, prov = g('province'), dist = g('district'), sub = g('subdistrict'), zip = g('zip');
        var opts = function (sel, arr, keep) {
          var cur = keep || '';
          sel.innerHTML = '<option value="">' + tr('— เลือก —', '— Select —') + '</option>';
          arr.forEach(function (n) { var o = document.createElement('option'); o.value = n[0]; o.textContent = EN && n[1] ? n[1] : n[0]; if (n[0] === cur) o.selected = true; sel.appendChild(o); });   // ค่าที่ส่ง = ชื่อไทย, ป้ายตามภาษา
          sel.disabled = !arr.length;
        };
        var pOf = function () { return P.filter(function (p) { return p[0] === prov.value; })[0]; };
        var dOf = function () { var p = pOf(); return p && p[2].filter(function (d) { return d[0] === dist.value; })[0]; };
        var fillDist = function (keep) { var p = pOf(); opts(dist, p ? p[2].map(function (d) { return [d[0], d[1]]; }) : [], keep); };
        var fillSub = function (keep) { var d = dOf(); opts(sub, d ? d[2].map(function (s) { return [s[0], s[1]]; }) : [], keep); };
        opts(prov, P.map(function (p) { return [p[0], p[1]]; }), prov.getAttribute('data-value'));
        fillDist(dist.getAttribute('data-value')); fillSub(sub.getAttribute('data-value'));
        prov.addEventListener('change', function () { fillDist(); fillSub(); zip.value = ''; });
        dist.addEventListener('change', function () { fillSub(); zip.value = ''; });
        sub.addEventListener('change', function () { var d = dOf(), s = d && d[2].filter(function (x) { return x[0] === sub.value; })[0]; if (s) zip.value = s[2]; });
        zip.addEventListener('input', function () { zip.value = zip.value.replace(/\D/g, '').slice(0, 5); });
        set.__fill = function (v) {   // คัดลอกค่าจากชุดอื่น
          prov.value = v.province; fillDist(v.district); fillSub(v.subdistrict); g('line').value = v.line; zip.value = v.zip;
        };
      });
      // "ใช้ที่อยู่เดียวกัน": ซ่อนช่องของชุดปลายทาง (เซิร์ฟเวอร์คัดลอกให้เองตอนบันทึก)
      qa('[data-addr-copy]').forEach(function (cb) {
        var to = q('[data-addr-set="' + cb.getAttribute('data-addr-to') + '"]'), from = q('[data-addr-set="' + cb.getAttribute('data-addr-copy') + '"]');
        function apply() {
          [].slice.call(to.children).forEach(function (c) { if (!c.contains(cb)) c.hidden = cb.checked; });
          if (cb.checked && to.__fill) { var v = {}; ['line', 'province', 'district', 'subdistrict', 'zip'].forEach(function (n) { v[n] = (q('[data-addr="' + n + '"]', from) || {}).value || ''; }); to.__fill(v); }
        }
        cb.addEventListener('change', apply); from.addEventListener('change', function () { if (cb.checked) apply(); }); from.addEventListener('input', function () { if (cb.checked) apply(); });
        apply();
      });
    }).catch(function () { /* ถ้าโหลดข้อมูลที่อยู่ไม่ได้ ช่องจะยังกรอกไม่ได้ — ให้ลองโหลดหน้าใหม่ */ });
  }
})();

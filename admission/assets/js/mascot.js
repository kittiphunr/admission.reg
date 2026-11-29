/* มาสคอตมุมจอ: หันหน้าตามเมาส์ กะพริบเมื่อสะกิด และแสดงอารมณ์ตามเหตุการณ์ (สำเร็จ/ผิดพลาด)
 * พอร์ตเป็น JS ล้วนตามโปรเจกต์ Formsmith (https://github.com/kittiphunr/Formsmith) จาก page-mascot
 * (MIT © Kamran Ahmed, https://github.com/nilbuild/page-mascot) — สไปรต์ 3×3 อยู่ใน assets/mascots/ พร้อมไฟล์สัญญาอนุญาต
 * ใช้: Mascot.react('heart'|'sparkle'|'surprised'|'wink'|'bashful'|'sleepy'|'dizzy'|'delighted', ms) · Mascot.set('fox'|'cat'|'otter'|'panda'|'penguin'|'bunny'|'off') */
(function () {
  var me = document.currentScript, host = document.getElementById('mascot-host');
  if (!host) return;
  var DIR = me.getAttribute('data-dir'), KEY = 'adm-mascot', DEFAULT = me.getAttribute('data-default') || 'fox';
  var CHARS = { fox: 'จิ้งจอก', cat: 'แมว', otter: 'นากน้ำ', panda: 'แพนด้า', penguin: 'เพนกวิน', bunny: 'กระต่าย' };
  var DIRS = ['up-left', 'up', 'up-right', 'left', 'center', 'right', 'down-left', 'down', 'down-right'];
  var REACTS = ['blink', 'heart', 'sparkle', 'surprised', 'wink', 'bashful', 'sleepy', 'dizzy', 'delighted'];
  var CW = ['right', 'down-right', 'down', 'down-left', 'left', 'up-left', 'up', 'up-right'];   // ตามเข็มนาฬิกาจากทางขวา = atan2 เมื่อแกน y ชี้ลง
  var SIZE = window.innerWidth < 640 ? 56 : 76, SECTOR = Math.PI * 2 / CW.length, HYST = 0.12, DEAD = SIZE / 2, PAYOFFS = ['heart', 'sparkle', 'delighted'];
  var SQUASH = [
    { transform: 'scale(1, 1)', easing: 'ease-in' }, { transform: 'scale(1.10, 0.86)', offset: 0.18, easing: 'ease-out' },
    { transform: 'scale(0.95, 1.08)', offset: 0.45, easing: 'ease-in-out' }, { transform: 'scale(1.03, 0.97)', offset: 0.72, easing: 'ease-in-out' }, { transform: 'scale(1, 1)' }
  ];
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var name = 'off', direction = 'center', reaction = null, sector = -1, pointer = null, timers = [], boops = { count: 0, at: 0 }, btn, squash, dirLayer, reactLayer;
  function stored() { try { var v = localStorage.getItem(KEY) || DEFAULT; return v === 'off' || CHARS[v] ? v : DEFAULT; } catch (e) { return DEFAULT; } }
  function layer(url) { var s = document.createElement('span'); s.style.cssText = 'position:absolute;inset:0;background-size:300% 300%;background-repeat:no-repeat;background-image:url("' + url + '")'; return s; }
  var cell = function (i) { return (i % 3) * 50 + '% ' + Math.floor(i / 3) * 50 + '%'; };
  function paint() {
    if (!btn) return;
    dirLayer.style.backgroundPosition = cell(DIRS.indexOf(direction)); dirLayer.style.opacity = reaction ? '0' : '1';
    reactLayer.style.backgroundPosition = cell(REACTS.indexOf(reaction || 'blink')); reactLayer.style.opacity = reaction ? '1' : '0';
  }
  function clear() { timers.forEach(clearTimeout); timers = []; }
  function later(ms, next) { timers.push(setTimeout(function () { reaction = next; paint(); }, ms)); }
  function react(r, ms) { if (!btn || REACTS.indexOf(r) < 0) return; clear(); reaction = r; paint(); later(ms || 1400, null); }
  function boop() {
    clear(); var now = Date.now();
    boops.count = now - boops.at < 1600 ? boops.count + 1 : 1; boops.at = now;
    if (boops.count >= 4) { boops.count = 0; reaction = 'dizzy'; later(1100, null); }
    else { reaction = 'blink'; later(120, PAYOFFS[(boops.count - 1) % PAYOFFS.length]); later(560, null); }
    paint();
    if (!reduce && squash.animate) squash.animate(SQUASH, { duration: 420, easing: 'linear' });
  }
  function aim() {
    if (!pointer || !btn) return;
    var b = btn.getBoundingClientRect(), dx = pointer.x - (b.left + b.width / 2), dy = pointer.y - (b.top + b.height / 2), next = direction;
    if (Math.hypot(dx, dy) < DEAD) { sector = -1; next = 'center'; }
    else {
      var a = Math.atan2(dy, dx);
      if (sector === -1 || Math.abs(Math.atan2(Math.sin(a - sector * SECTOR), Math.cos(a - sector * SECTOR))) >= SECTOR / 2 + HYST) { sector = (Math.round(a / SECTOR) + CW.length) % CW.length; next = CW[sector]; }
    }
    if (next !== direction) { direction = next; paint(); }
  }
  function build() {
    host.innerHTML = '';
    btn = document.createElement('button'); squash = document.createElement('span');
    dirLayer = layer(DIR + name + '-directions.webp'); reactLayer = layer(DIR + name + '-reactions.webp');
    btn.type = 'button'; btn.setAttribute('aria-label', 'สะกิด' + CHARS[name] + ' (มาสคอตประจำเว็บไซต์)'); btn.title = 'สะกิด' + CHARS[name];
    btn.className = 'rounded-full focus:outline-none focus-visible:ring-4 focus-visible:ring-[#C99D21]';
    btn.style.cssText = 'display:block;width:' + SIZE + 'px;height:' + SIZE + 'px;padding:0;border:0;background:transparent;appearance:none;cursor:pointer;user-select:none';
    squash.style.cssText = 'position:relative;display:block;width:100%;height:100%;transform-origin:50% 78%';
    squash.appendChild(dirLayer); squash.appendChild(reactLayer); btn.appendChild(squash); host.appendChild(btn);
    btn.addEventListener('click', boop); paint();
  }
  function set(n) {
    if (n !== 'off' && !CHARS[n]) n = DEFAULT; name = n; try { localStorage.setItem(KEY, n); } catch (e) {}
    clear(); reaction = null; direction = 'center'; sector = -1;
    if (n === 'off') { host.innerHTML = ''; btn = null; host.hidden = true; } else { host.hidden = false; build(); }
    var sel = document.getElementById('mascotSelect'); if (sel && sel.value !== n) sel.value = n;
  }
  if (window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches) {
    addEventListener('pointermove', function (e) { pointer = { x: e.clientX, y: e.clientY }; aim(); }, { passive: true });
    addEventListener('scroll', aim, { passive: true });
  }
  var sel = document.getElementById('mascotSelect');
  if (sel) sel.addEventListener('change', function () { set(sel.value); if (sel.value !== 'off') react('wink', 1500); });
  window.Mascot = { react: react, set: set, current: function () { return name; }, characters: CHARS };
  set(stored());
  // นัดต้อนรับเบา ๆ เมื่อเปิดหน้า (ไม่ทำเมื่อผู้ใช้ลดการเคลื่อนไหว)
  if (!reduce && name !== 'off') setTimeout(function () { react('wink', 1200); }, 900);
})();

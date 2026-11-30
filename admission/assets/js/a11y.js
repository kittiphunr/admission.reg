/* แผงช่วยการมองเห็น: ขนาดอักษร · ความคมชัดสูง · ระยะบรรทัด · ขีดเส้นใต้ลิงก์ · ปิดการเคลื่อนไหว
 * ค่าเก็บใน localStorage ของผู้ใช้เท่านั้น (ไม่ส่งไปเซิร์ฟเวอร์) */
(function(){
  var KEY='adm-a11y',STEPS=[16,19,22,26,30],h=document.documentElement,st={fs:16,contrast:'',space:0,links:0,nomotion:0,palette:'',theme:'light'};
  try{var j=JSON.parse(localStorage.getItem(KEY)||'{}')||{};for(var k in st)if(j[k]!==undefined)st[k]=j[k];var o=localStorage.getItem('adm-fs');if(o&&!j.fs)st.fs=+o||16;}catch(e){}
  var btn=document.getElementById('a11y-btn'),panel=document.getElementById('a11y-panel');if(!btn||!panel)return;
  var mq=window.matchMedia?matchMedia('(prefers-color-scheme: dark)'):null;
  function dark(){return st.theme==='dark'||(st.theme==='auto'&&mq&&mq.matches)}
  function still(){return (window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)||h.classList.contains('a11y-nomotion')}
  /* เปลี่ยนโหมดสี: วงกลมขยายจากปุ่มที่กด (View Transitions) หรือไล่สีนุ่ม ๆ ถ้าเบราว์เซอร์ไม่รองรับ · ปิดเมื่อผู้ใช้ตั้งลดการเคลื่อนไหว */
  function themeSwitch(fn,from){
    if(still()){fn();return}
    if(document.startViewTransition&&from){
      var r=from.getBoundingClientRect(),x=r.left+r.width/2,y=r.top+r.height/2,R=Math.hypot(Math.max(x,innerWidth-x),Math.max(y,innerHeight-y));
      var t=document.startViewTransition(fn);
      t.ready.then(function(){h.animate({clipPath:['circle(0px at '+x+'px '+y+'px)','circle('+R+'px at '+x+'px '+y+'px)']},{duration:650,easing:'cubic-bezier(.4,0,.2,1)',pseudoElement:'::view-transition-new(root)'})}).catch(function(){});
    } else { h.classList.add('theme-fade'); fn(); setTimeout(function(){h.classList.remove('theme-fade')},450); }
  }
  function save(){try{localStorage.setItem(KEY,JSON.stringify(st));localStorage.removeItem('adm-fs')}catch(e){}}
  function apply(){
    h.style.setProperty('--fs',st.fs+'px');
    h.setAttribute('data-theme-pref',st.theme);if(dark())h.setAttribute('data-theme','dark');else h.removeAttribute('data-theme');
    [].forEach.call(panel.querySelectorAll('[data-theme]'),function(b){b.setAttribute('aria-pressed',String(b.dataset.theme===st.theme))});
    var tb=document.getElementById('theme-btn');if(tb)tb.setAttribute('aria-pressed',String(dark()));
    if(st.palette)h.setAttribute('data-palette',st.palette);else h.removeAttribute('data-palette');
    [].forEach.call(panel.querySelectorAll('[data-pal]'),function(b){var on=(b.dataset.pal||'')===(st.palette||'');b.setAttribute('aria-pressed',String(on));if(on){var n=panel.querySelector('[data-palname]');if(n)n.textContent=b.getAttribute('aria-label')}});
    if(st.contrast)h.setAttribute('data-contrast',st.contrast);else h.removeAttribute('data-contrast');
    h.classList.toggle('a11y-space',!!st.space);h.classList.toggle('a11y-links',!!st.links);h.classList.toggle('a11y-nomotion',!!st.nomotion);
    [].forEach.call(panel.querySelectorAll('[data-contrast]'),function(b){b.setAttribute('aria-pressed',String((b.dataset.contrast||'')===st.contrast))});
    [].forEach.call(panel.querySelectorAll('input[data-opt]'),function(i){i.checked=!!st[i.dataset.opt]});
    var cur=panel.querySelector('[data-size-now]');if(cur)cur.textContent=Math.round(st.fs/16*100)+'%';
    var inc=panel.querySelector('[data-size="up"]'),dec=panel.querySelector('[data-size="down"]');
    if(inc)inc.disabled=st.fs>=STEPS[STEPS.length-1];if(dec)dec.disabled=st.fs<=STEPS[0];
  }
  function step(d){var i=0;STEPS.forEach(function(v,n){if(Math.abs(v-st.fs)<Math.abs(STEPS[i]-st.fs))i=n});i=Math.max(0,Math.min(STEPS.length-1,i+d));st.fs=STEPS[i]}
  function say(msg){var s=panel.querySelector('[data-live]');if(s)s.textContent=msg}
  function open(){panel.hidden=false;btn.setAttribute('aria-expanded','true');var f=panel.querySelector('button,input');if(f)f.focus()}
  function close(back){panel.hidden=true;btn.setAttribute('aria-expanded','false');if(back!==false)btn.focus()}
  btn.addEventListener('click',function(){panel.hidden?open():close()});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!panel.hidden)close()});
  document.addEventListener('click',function(e){if(!panel.hidden&&!panel.contains(e.target)&&!btn.contains(e.target))close(false)});
  panel.addEventListener('click',function(e){
    var b=e.target.closest('button');if(!b)return;
    if(b.dataset.size==='up'){step(1)}else if(b.dataset.size==='down'){step(-1)}else if(b.dataset.size==='reset'){st.fs=16}
    else if(b.hasAttribute('data-contrast')){st.contrast=b.dataset.contrast||''}
    else if(b.hasAttribute('data-pal')){st.palette=b.dataset.pal||''}
    else if(b.hasAttribute('data-theme')){var tv=b.dataset.theme;themeSwitch(function(){st.theme=tv;save();apply();say(b.getAttribute('data-say')||'')},b);return}
    else if(b.hasAttribute('data-reset')){st={fs:16,contrast:'',space:0,links:0,nomotion:0,palette:'',theme:'light'}}
    else if(b.hasAttribute('data-close')){close();return}
    else return;
    save();apply();say(b.getAttribute('data-say')||'');
  });
  panel.addEventListener('change',function(e){var i=e.target;if(i.dataset&&i.dataset.opt){st[i.dataset.opt]=i.checked?1:0;save();apply()}});
  var tbtn=document.getElementById('theme-btn');
  if(tbtn)tbtn.addEventListener('click',function(){themeSwitch(function(){st.theme=dark()?'light':'dark';save();apply();say(dark()?(h.lang==='en'?'Night mode on':'ใช้โหมดกลางคืน'):(h.lang==='en'?'Day mode on':'ใช้โหมดกลางวัน'))},tbtn)});
  if(mq&&mq.addEventListener)mq.addEventListener('change',function(){if(st.theme==='auto')apply()});
  apply();
})();

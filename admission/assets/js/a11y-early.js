/* รันในส่วน <head> ก่อนวาดหน้า: ใช้ค่าช่วยการมองเห็นที่ผู้ใช้เคยตั้งไว้ (กันหน้ากะพริบ) */
(function(){var h=document.documentElement,s={};try{if(localStorage.getItem('adm-rail')==='open')h.classList.add('rail-open')}catch(e){}try{s=JSON.parse(localStorage.getItem('adm-a11y')||'{}')||{};var o=localStorage.getItem('adm-fs');if(o&&!s.fs){s.fs=+o;}}catch(e){}
var th=s.theme||'light';h.setAttribute('data-theme-pref',th);if(th==='dark'||(th==='auto'&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches))h.setAttribute('data-theme','dark');
var fs=+s.fs;if(fs>=14&&fs<=32)h.style.setProperty('--fs',fs+'px');
if(s.contrast==='dark'||s.contrast==='light')h.setAttribute('data-contrast',s.contrast);
if(/^(green|teal|blue|violet|orange)$/.test(s.palette||''))h.setAttribute('data-palette',s.palette);
if(s.space)h.classList.add('a11y-space');if(s.links)h.classList.add('a11y-links');if(s.nomotion)h.classList.add('a11y-nomotion');})();

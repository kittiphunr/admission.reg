// font size switcher (ปกติ / ใหญ่ / ใหญ่พิเศษ) — remembered per browser
(function(){
  var sizes={n:16,l:19,xl:22},root=document.documentElement,saved;
  try{saved=localStorage.getItem('adm-fs')}catch(e){}
  function set(k){root.style.setProperty('--fs',sizes[k]+'px');
    document.querySelectorAll('[data-fs]').forEach(function(b){b.setAttribute('aria-pressed',b.dataset.fs===k)});
    try{localStorage.setItem('adm-fs',k)}catch(e){}}
  document.addEventListener('click',function(e){var b=e.target.closest('[data-fs]');if(b)set(b.dataset.fs)});
  set(sizes[saved]?saved:'n');
})();
// status table filter
document.addEventListener('input',function(e){
  if(!e.target.matches('[data-filter]'))return;
  var q=e.target.value.trim().toLowerCase();
  document.querySelectorAll(e.target.dataset.filter+' tbody tr').forEach(function(tr){
    tr.style.display=tr.textContent.toLowerCase().indexOf(q)>-1?'':'none'});
});

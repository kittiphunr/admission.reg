</main>
<footer class="bg-maroon-dk text-[#E9D9DB] text-sm mt-10 py-7">
  <div class="max-w-6xl mx-auto px-4 space-y-1">
    <?php if (is_en() && empty($isAdminArea)): ?>
    <p><b><?= e(cfg('contact.office_en') ?: cfg('contact.office')) ?></b> <span class="opacity-80">· Mahachulalongkornrajavidyalaya University, Phrae Campus</span></p>
    <?php if ($addr = (cfg('contact.address_en') ?: cfg('contact.address'))): ?><p><?= icon('map-pin') ?> <?= e($addr) ?></p><?php endif; ?>
    <p><?= icon('phone') ?> Tel. <?= e(cfg('contact.phone')) ?> · <?= icon('mail') ?> <?= e(cfg('contact.email')) ?></p>
    <?php if ($cp = contact_person()): ?><p><?= icon('user') ?> <b>Admissions officer in charge:</b> <?= e($cp['name']) ?><?= $cp['phone'] !== '' ? ' · Tel. ' . e($cp['phone']) : '' ?><?= $cp['email'] !== '' ? ' · ' . e($cp['email']) : '' ?></p><?php endif; ?>
    <p class="opacity-80">Your personal data is protected under the Personal Data Protection Act B.E. 2562 (2019) of Thailand.</p>
    <?php else: ?>
    <p><b><?= e(cfg('contact.office')) ?></b><?php if (cfg('contact.office_en')): ?> <span class="opacity-80">· <?= e(cfg('contact.office_en')) ?></span><?php endif; ?></p>
    <?php if (cfg('contact.address')): ?><p><?= icon('map-pin') ?> <?= e(cfg('contact.address')) ?></p><?php endif; ?>
    <p><?= icon('phone') ?> โทร. <?= e(cfg('contact.phone')) ?> · <?= icon('mail') ?> <?= e(cfg('contact.email')) ?></p>
    <?php if ($cp = contact_person()): ?><p><?= icon('user') ?> <b>ผู้รับผิดชอบการรับสมัคร:</b> <?= e($cp['name']) ?><?= $cp['phone'] !== '' ? ' · โทร. ' . e($cp['phone']) : '' ?><?= $cp['email'] !== '' ? ' · ' . e($cp['email']) : '' ?></p><?php endif; ?>
    <p class="opacity-80">ข้อมูลส่วนบุคคลของท่านได้รับการคุ้มครองตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. ๒๕๖๒</p>
    <?php endif; ?>
  </div>
</footer>
<?php if (empty($isAdminArea)): ?>
<div id="mascot-host" class="print:hidden" style="position:fixed;right:12px;bottom:10px;z-index:40" hidden></div>
<script src="<?= e(href('assets/js/mascot.js')) ?>" data-dir="<?= e(href('assets/mascots/')) ?>"></script>
<?php endif; ?>
<?php if (!empty($needQr)) echo qr_scripts(), "\n"; ?>
<script src="<?= e(href('assets/vendor/animejs/anime.umd.min.js')) ?>" defer></script>
<script src="<?= e(href('assets/js/motion.js')) ?>" defer></script>
<script>
(function(){
  var NAVY='#B0006A';
  // ขนาดอักษร (จำไว้ในเบราว์เซอร์)
  var root=document.documentElement;
  function setFs(v){root.style.setProperty('--fs',v+'px');try{localStorage.setItem('adm-fs',v)}catch(e){}}
  try{var s=localStorage.getItem('adm-fs');if(s)setFs(s)}catch(e){}
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-fs]'); if(b){setFs(b.dataset.fs);return}
    // กล่องยืนยัน SweetAlert ก่อนส่งฟอร์ม
    var c=e.target.closest('[data-confirm]');
    if(c){
      e.preventDefault();
      var form=c.form;
      if(window.Mascot)Mascot.react('surprised',1200);
      Swal.fire({title:c.dataset.confirm,text:c.dataset.confirmText||'',icon:c.dataset.confirmIcon||'question',showCancelButton:true,
        confirmButtonColor:NAVY,cancelButtonColor:'#8a7f82',confirmButtonText:c.dataset.confirmYes||<?= json_encode(!empty($isAdminArea) ? 'ยืนยัน' : t('ยืนยัน', 'Confirm'), JSON_UNESCAPED_UNICODE) ?>,cancelButtonText:<?= json_encode(!empty($isAdminArea) ? 'ยกเลิก' : t('ยกเลิก', 'Cancel'), JSON_UNESCAPED_UNICODE) ?>,reverseButtons:true
      }).then(function(r){ if(r.isConfirmed){ form.requestSubmit ? form.requestSubmit(c.dataset.noSubmitter?undefined:c) : form.submit(); } });
    }
  });
  // ป้องกันกดส่งซ้ำ
  document.addEventListener('submit',function(e){
    var f=e.target; if(f.dataset.busy)return;
    if(f.hasAttribute('data-lock')){ f.dataset.busy=1; f.querySelectorAll('button[type=submit]').forEach(function(b){b.classList.add('opacity-60')}); }
  });
  // แจ้งเตือนจาก flash message
  var flashes=<?= json_encode(pull_flash(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  (function next(i){
    if(i>=flashes.length)return; var f=flashes[i];
    if(window.Mascot)Mascot.react({success:'heart',error:'surprised',warning:'bashful'}[f.type]||'sparkle',2600);
    Swal.fire({icon:f.type,title:f.title||({success:<?= json_encode(!empty($isAdminArea) ? 'สำเร็จ' : t('สำเร็จ', 'Success'), JSON_UNESCAPED_UNICODE) ?>,error:<?= json_encode(!empty($isAdminArea) ? 'เกิดข้อผิดพลาด' : t('เกิดข้อผิดพลาด', 'Error'), JSON_UNESCAPED_UNICODE) ?>,warning:<?= json_encode(!empty($isAdminArea) ? 'โปรดทราบ' : t('โปรดทราบ', 'Please note'), JSON_UNESCAPED_UNICODE) ?>,info:<?= json_encode(!empty($isAdminArea) ? 'แจ้งให้ทราบ' : t('แจ้งให้ทราบ', 'Notice'), JSON_UNESCAPED_UNICODE) ?>}[f.type]||''),text:f.msg,confirmButtonColor:NAVY,confirmButtonText:<?= json_encode(!empty($isAdminArea) ? 'ตกลง' : t('ตกลง', 'OK'), JSON_UNESCAPED_UNICODE) ?>}).then(function(){next(i+1)});
  })(0);
})();
</script>
</body>
</html>

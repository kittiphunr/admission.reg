</main>
    </div>
  </div>
<footer class="app-foot text-sm mt-4">
  <div class="space-y-1">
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
    <?php $F = fn(string $th, string $en): string => !empty($isAdminArea) ? $th : t($th, $en); $yr = is_en() && empty($isAdminArea) ? date('Y') : (string)((int)date('Y') + 543); ?>
    <p class="pt-2 mt-2 border-t border-white/25 flex flex-wrap items-center gap-x-4 gap-y-1">
      <a href="<?= e(href('accessibility.php')) ?>" class="underline font-semibold inline-flex items-center min-h-[24px]"><?= icon('eye') ?>&nbsp;<?= e($F('ช่วยเหลือการเข้าถึง', 'Accessibility help')) ?></a>
      <button type="button" data-about class="underline font-semibold inline-flex items-center min-h-[24px]"><?= icon('info') ?>&nbsp;<?= e($F('เกี่ยวกับระบบ', 'About')) ?> · <?= e(!empty($isAdminArea) ? app_version()['label'] : app_version_label()) ?></button>
      <span class="opacity-90">© <?= e($yr) ?> <?= e(is_en() && empty($isAdminArea) ? (cfg('contact.office_en') ?: 'Mahachulalongkornrajavidyalaya University, Phrae Campus') : 'มหาวิทยาลัยมหาจุฬาลงกรณราชวิทยาลัย วิทยาเขตแพร่') ?> <?= e($F('สงวนลิขสิทธิ์', 'All rights reserved')) ?></span>
    </p>
  </div>
</footer>
</div>
<?php $F0 = fn(string $th, string $en): string => !empty($isAdminArea) ? $th : t($th, $en); ?>
<div class="qs" id="qs" hidden data-staff="<?= !empty($isAdminArea) ? '1' : '0' ?>" data-url="<?= e(href('admin/search.php')) ?>" data-l-pages="<?= e($F0('หน้าในเว็บไซต์', 'Pages')) ?>" data-l-apps="ใบสมัคร" data-arrow="<?= e(icon('arrow-right', '1.1rem')) ?>" data-l-none="<?= e($F0('ไม่พบรายการที่ตรงกัน', 'No matching results')) ?>" data-extra="<?= e(json_encode([['t' => $F0('ช่วยเหลือการเข้าถึง', 'Accessibility help'), 'u' => href('accessibility.php')]], JSON_UNESCAPED_UNICODE)) ?>">
  <div class="qs-bd" data-qs-close></div>
  <div class="qs-box" role="dialog" aria-modal="true" aria-label="<?= e($F0('ค้นหา', 'Search')) ?>">
    <div class="qs-in"><?= icon('search', '1.25rem') ?>
      <input id="qs-q" type="search" role="combobox" aria-expanded="true" aria-controls="qs-res" aria-autocomplete="list" autocomplete="off" placeholder="<?= e(!empty($isAdminArea) ? 'ค้นหาเลขที่ใบสมัคร ชื่อ อีเมล หรือชื่อหน้า' : t('ค้นหาหน้าในเว็บไซต์ เช่น ค่าใช้จ่าย ใบสมัคร', 'Search pages, e.g. fees, application')) ?>" aria-label="<?= e($F0('ค้นหา', 'Search')) ?>">
      <kbd>Esc</kbd></div>
    <div class="qs-res" id="qs-res" role="listbox"></div>
    <div class="qs-ft"><span><kbd><?= icon('chevron-down', '.9rem', 'qs-up') ?><span class="sr-only"><?= e($F0('ลูกศรขึ้น', 'Up arrow')) ?></span></kbd> <kbd><?= icon('chevron-down', '.9rem') ?><span class="sr-only"><?= e($F0('ลูกศรลง', 'Down arrow')) ?></span></kbd> <?= e($F0('เลือก', 'select')) ?></span><span><kbd>Enter</kbd> <?= e($F0('เปิด', 'open')) ?></span><span><kbd>Esc</kbd> <?= e($F0('ปิด', 'close')) ?></span><span><kbd data-kbd>Ctrl K</kbd> <?= e($F0('เปิด/ปิดค้นหา', 'toggle search')) ?></span></div>
  </div>
</div>
<?php if (empty($isAdminArea)): ?>
<div id="mascot-host" class="print:hidden" style="position:fixed;right:12px;bottom:10px;z-index:40" hidden></div>
<script src="<?= e(href('assets/js/mascot.js')) ?>" data-dir="<?= e(href('assets/mascots/')) ?>"></script>
<?php endif; ?>
<?php if (!empty($needQr)) echo qr_scripts(), "\n"; ?>
<script src="<?= e(href('assets/vendor/animejs/anime.umd.min.js')) ?>" defer></script>
<script src="<?= e(href('assets/js/motion.js')) ?>" defer></script>
<script src="<?= e(href('assets/js/a11y.js')) ?>" defer></script>
<script src="<?= e(href('assets/js/shell.js')) ?>" defer></script>
<script src="<?= e(href('assets/js/search.js')) ?>" defer></script>
<script>
(function(){
  var NAVY='#B0006A';
  document.addEventListener('click',function(e){
    var ab=e.target.closest('[data-about]');
    if(ab){
      e.preventDefault();
      fetch(<?= json_encode(href('about.php') . (!empty($isAdminArea) ? '?lang=th' : (lang() !== 'th' ? '?lang=' . lang() : ''))) ?>,{credentials:'same-origin'}).then(function(r){return r.json()}).then(function(d){
        Swal.fire({html:d.html,width:640,confirmButtonColor:NAVY,confirmButtonText:<?= json_encode(!empty($isAdminArea) ? 'ปิดหน้าต่าง' : t('ปิดหน้าต่าง', 'Close'), JSON_UNESCAPED_UNICODE) ?>});
      }).catch(function(){Swal.fire({icon:'error',text:<?= json_encode(!empty($isAdminArea) ? 'โหลดข้อมูลไม่สำเร็จ' : t('โหลดข้อมูลไม่สำเร็จ', 'Could not load the information'), JSON_UNESCAPED_UNICODE) ?>,confirmButtonColor:NAVY});});
      return;
    }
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

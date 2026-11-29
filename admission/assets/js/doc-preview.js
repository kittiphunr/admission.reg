/* ดูตัวอย่างเอกสารแนบ (PDF/รูปภาพ) ในหน้าตรวจใบสมัคร โดยไม่ต้องเปิดแท็บใหม่
 * PDF แสดงด้วย PDF.js (Mozilla, Apache-2.0) — โหลดไลบรารีเฉพาะตอนกดดูไฟล์ PDF ครั้งแรก */
(function () {
  var me = document.currentScript, pdfjsUrl = me.dataset.pdfjs, workerUrl = me.dataset.worker, lib = null;
  function load() {
    if (lib) return lib;
    lib = import(pdfjsUrl).then(function (m) { m.GlobalWorkerOptions.workerSrc = workerUrl; return m; });
    return lib;
  }
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  function showPdf(box, buf) {
    return load().then(function (pdfjs) {
      return pdfjs.getDocument({ data: new Uint8Array(buf) }).promise;
    }).then(function (pdf) {
      box.innerHTML = ''; var chain = Promise.resolve();
      var w = Math.min(box.clientWidth || 700, 900);
      for (var i = 1; i <= pdf.numPages; i++) (function (n) {
        chain = chain.then(function () { return pdf.getPage(n); }).then(function (page) {
          var v0 = page.getViewport({ scale: 1 }), sc = (w / v0.width) * (window.devicePixelRatio || 1), v = page.getViewport({ scale: sc });
          var cv = document.createElement('canvas'); cv.width = v.width; cv.height = v.height;
          cv.style.cssText = 'width:100%;height:auto;display:block;margin:0 auto 10px;border:1px solid #ddd;background:#fff'; cv.setAttribute('data-pdf-page', n);
          box.appendChild(cv);
          return page.render({ canvasContext: cv.getContext('2d'), viewport: v }).promise;
        });
      })(i);
      return chain.then(function () { box.setAttribute('data-pdf-pages', pdf.numPages); });
    });
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-preview]'); if (!b) return;
    var url = b.dataset.preview, title = b.dataset.title || 'เอกสาร';
    Swal.fire({
      title: esc(title), width: 'min(960px,96vw)', showConfirmButton: false, showCloseButton: true,
      html: '<div id="docPrev" style="max-height:72vh;overflow:auto;text-align:center"><p style="color:#6B5F63">กำลังโหลด…</p></div>',
      didOpen: function () {
        var box = document.getElementById('docPrev');
        fetch(url, { credentials: 'same-origin' }).then(function (r) {
          if (!r.ok) throw new Error('โหลดไฟล์ไม่ได้ (' + r.status + ')');
          var ct = r.headers.get('Content-Type') || '';
          return r.arrayBuffer().then(function (buf) { return [ct, buf]; });
        }).then(function (x) {
          if (x[0].indexOf('pdf') > -1) return showPdf(box, x[1]);
          var u = URL.createObjectURL(new Blob([x[1]], { type: x[0] }));
          box.innerHTML = '<img alt="' + esc(title) + '" style="max-width:100%;height:auto" src="' + u + '">';
        }).catch(function (err) { box.innerHTML = '<p style="color:#B3261E">' + esc(err.message || 'แสดงไฟล์ไม่ได้') + ' — <a href="' + url + '" target="_blank">เปิดในแท็บใหม่</a></p>'; });
      }
    });
  });
})();

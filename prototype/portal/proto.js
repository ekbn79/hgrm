// Prototype behaviour: pages are snapshots of the real portal with sample data, so nothing is saved.
(function () {
  function toast(msg) {
    var t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = 'position:fixed;left:50%;top:18px;transform:translateX(-50%);z-index:10000;background:#0f766e;color:#fff;' +
      'font:600 14px/1.4 system-ui,sans-serif;padding:10px 16px;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.25);max-width:90vw';
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3200);
  }
  document.querySelectorAll('form input[type=password]').forEach(function (pw) {
    var f = pw.form;
    f.querySelectorAll('[required]').forEach(function (i) { i.removeAttribute('required'); });
    var em = f.querySelector('input[type=email], input[name=email]');
    if (em && !em.value) em.value = 'supervisor@hgrm.local';
    if (!pw.value) pw.value = 'sample-only';
  });
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href="#proto"]');
    if (a) { e.preventDefault(); toast('This page is part of the live system; the prototype shows the main screens only.'); }
  }, true);
  document.addEventListener('submit', function (e) {
    var f = e.target;
    e.preventDefault();
    if (/index\.html$|\/$/.test(location.pathname) && f.querySelector('input[type=password]')) { location.href = 'dashboard.html'; return; }
    if ((f.method || 'get').toLowerCase() === 'get') { toast('Filtering and searching work in the live system. Here you see the sample list.'); return; }
    toast('In the live system this is saved, logged in the audit trail and the case moves on.');
  }, true);
})();

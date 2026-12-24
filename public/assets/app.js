(function () {
  var dlg = document.getElementById('dlg');
  var body = document.getElementById('dlg-body');

  document.addEventListener('click', function (ev) {
    var t = ev.target.closest('[data-modal]');
    if (t && dlg) {
      ev.preventDefault();
      body.innerHTML = '<p class="muted" style="padding:20px">Memuat…</p>';
      dlg.showModal();
      fetch(t.getAttribute('data-modal'), { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error(r.status); return r.text(); })
        .then(function (h) { body.innerHTML = h; })
        .catch(function () { body.innerHTML = '<p class="bad" style="padding:20px">Gagal memuat. Muat ulang halaman.</p>'; });
    }
    if (ev.target.closest('[data-close]') && dlg) dlg.close();
    if (ev.target === dlg) dlg.close();
  });

  // Konfirmasi, tombol dikunci setelah submit (cegah klik ganda), dan simpan filter halaman agar kembali ke tampilan yang sama.
  document.addEventListener('submit', function (ev) {
    var f = ev.target;
    var msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { ev.preventDefault(); return; }
    if (f.method && f.method.toLowerCase() === 'post' && !f.querySelector('input[name=_back]') && location.search) {
      var i = document.createElement('input');
      i.type = 'hidden'; i.name = '_back'; i.value = location.search.replace(/^\?/, '');
      f.appendChild(i);
    }
    setTimeout(function () {
      f.querySelectorAll('button:not([type=button])').forEach(function (b) { b.disabled = true; b.textContent = 'Memproses…'; });
    }, 0);
  });
})();

// assets/js/admin.js
(function () {
    'use strict';

    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var body = document.body;

    // ---------- Sidebar (mobile) ----------
    $$('[data-toggle-sidebar]').forEach(function (el) {
        el.addEventListener('click', function () { body.classList.toggle('sidebar-buka'); });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { body.classList.remove('sidebar-buka'); }
    });

    // ---------- Modal form ----------
    function bukaModal(tombol) {
        var dlg = document.getElementById(tombol.dataset.modal);
        if (!dlg) { return; }
        var data = null;
        if (tombol.dataset.isi) {
            try { data = JSON.parse(tombol.dataset.isi); } catch (err) { data = null; }
        }
        var form = $('form', dlg);
        if (form) {
            form.reset();
            if (data) {
                Object.keys(data).forEach(function (nama) {
                    var el = form.elements[nama];
                    if (el && typeof el.value !== 'undefined' && !(el instanceof RadioNodeList)) {
                        el.value = data[nama] === null ? '' : data[nama];
                    }
                });
                $$('[data-min-dari]', form).forEach(function (el) {
                    el.min = data[el.dataset.minDari] || '';
                });
            }
        }
        $$('[data-teks]', dlg).forEach(function (el) {
            el.textContent = data && data[el.dataset.teks] != null ? data[el.dataset.teks] : '';
        });
        if (tombol.dataset.judul) {
            var t = $('[data-judul-target]', dlg);
            if (t) { t.textContent = tombol.dataset.judul; }
        }
        var tombolSimpan = $('[data-label-simpan]', dlg);
        if (tombolSimpan && tombol.dataset.simpan) { tombolSimpan.textContent = tombol.dataset.simpan; }
        dlg.showModal();
        var pertama = $('input:not([type=hidden]):not([readonly]), select, textarea', dlg);
        if (pertama) { pertama.focus(); }
    }

    document.addEventListener('click', function (e) {
        var t = e.target;
        var tombol = t.closest ? t.closest('[data-modal]') : null;
        if (tombol) { e.preventDefault(); bukaModal(tombol); return; }

        var tutup = t.closest ? t.closest('[data-tutup]') : null;
        if (tutup) {
            var d = tutup.closest('dialog');
            if (d) { d.close(); }
            return;
        }
        if (t.tagName === 'DIALOG') { t.close(); return; }

        var x = t.closest ? t.closest('[data-flash-tutup]') : null;
        if (x) { x.closest('.alert').remove(); }
    });

    // ---------- Dialog konfirmasi ----------
    var dlgKonfirmasi = document.getElementById('dlg-konfirmasi');
    document.addEventListener('submit', function (e) {
        var form = e.target;

        if (form.dataset.konfirmasi && !form.dataset.sudah && dlgKonfirmasi) {
            e.preventDefault();
            $('#konfirmasi-pesan').textContent = form.dataset.konfirmasi;
            var ya = $('#konfirmasi-ya');
            ya.textContent = form.dataset.konfirmasiYa || 'Lanjutkan';
            ya.className = 'btn ' + (form.dataset.konfirmasiKelas || 'btn-danger');
            ya.onclick = function () {
                dlgKonfirmasi.close();
                form.dataset.sudah = '1';
                form.submit();
            };
            dlgKonfirmasi.showModal();
            return;
        }

        // Cegah kirim ganda (lewati form yang ditangani skrip lain, misalnya pemindai)
        if (e.defaultPrevented) { return; }
        var pengirim = e.submitter;
        if (pengirim) { setTimeout(function () { pengirim.disabled = true; }, 0); }
    });

    // ---------- Filter otomatis ----------
    $$('[data-auto-submit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    // ---------- Pesan sukses hilang sendiri ----------
    $$('.alert-success').forEach(function (el) {
        setTimeout(function () { if (el.parentNode) { el.remove(); } }, 6000);
    });
})();
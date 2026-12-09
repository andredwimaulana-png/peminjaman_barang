// assets/js/scan.js - pemindai barcode untuk peminjam
// Tiga cara memindai: kamera langsung, foto barcode, atau ketik kode / scanner USB.
(function () {
    'use strict';

    var app = document.getElementById('scan-app');
    if (!app) { return; }

    var $ = function (s) { return app.querySelector(s); };
    var video = $('#video');
    var stage = $('#stage');
    var statusEl = $('#scan-status');
    var btnKamera = $('#btn-kamera');
    var inputFoto = $('#input-foto');
    var formManual = $('#form-manual');
    var inputKode = $('#input-kode');
    var hasil = $('#hasil');
    var tombolKirim = $('#btn-kirim');

    var stream = null;
    var detector = null;
    var timer = null;
    var sibuk = false;
    var punyaDetector = 'BarcodeDetector' in window;

    function setStatus(teks, jenis) {
        statusEl.textContent = teks;
        statusEl.className = 'scan-status' + (jenis ? ' ' + jenis : '');
    }

    function buatDetector() {
        if (!punyaDetector) { return Promise.resolve(null); }
        var diinginkan = ['code_128', 'code_39', 'ean_13', 'ean_8', 'upc_a', 'qr_code'];
        return BarcodeDetector.getSupportedFormats().then(function (ada) {
            var f = diinginkan.filter(function (x) { return ada.indexOf(x) !== -1; });
            return new BarcodeDetector({ formats: f.length ? f : undefined });
        }).catch(function () {
            return new BarcodeDetector();
        });
    }

    // ---------- Kamera ----------
    function mulaiKamera() {
        if (!window.isSecureContext) {
            setStatus('Kamera hanya bisa dibuka lewat https atau localhost. Gunakan Foto barcode, atau ketik kodenya.', 'err');
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            setStatus('Peramban ini tidak mendukung kamera. Gunakan Foto barcode, atau ketik kodenya.', 'err');
            return;
        }
        if (!punyaDetector) {
            setStatus('Peramban ini belum bisa membaca barcode. Pakai Chrome di Android, atau ketik kode / pakai scanner USB.', 'err');
            return;
        }
        navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
            .then(function (s) {
                stream = s;
                video.srcObject = s;
                return video.play();
            })
            .then(function () { return buatDetector(); })
            .then(function (d) {
                detector = d;
                stage.classList.add('aktif');
                btnKamera.textContent = 'Matikan kamera';
                setStatus('Arahkan kamera ke barcode pada barang.', '');
                timer = setInterval(baca, 250);
            })
            .catch(function () {
                hentikan();
                setStatus('Kamera tidak bisa dibuka. Izinkan akses kamera pada peramban, lalu coba lagi.', 'err');
            });
    }

    function hentikan() {
        if (timer) { clearInterval(timer); timer = null; }
        if (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null;
        }
        video.srcObject = null;
        stage.classList.remove('aktif');
        btnKamera.textContent = 'Nyalakan kamera';
    }

    function baca() {
        if (sibuk || !detector || video.readyState < 2) { return; }
        sibuk = true;
        detector.detect(video).then(function (hasilDeteksi) {
            sibuk = false;
            if (hasilDeteksi.length) {
                if (navigator.vibrate) { navigator.vibrate(60); }
                hentikan();
                cari(hasilDeteksi[0].rawValue);
            }
        }).catch(function () { sibuk = false; });
    }

    btnKamera.addEventListener('click', function () {
        if (stream) { hentikan(); setStatus('Kamera dimatikan.', ''); } else { mulaiKamera(); }
    });

    // ---------- Foto barcode (tidak butuh https) ----------
    inputFoto.addEventListener('change', function () {
        var file = inputFoto.files && inputFoto.files[0];
        if (!file) { return; }
        if (!punyaDetector) {
            setStatus('Peramban ini belum bisa membaca barcode dari foto. Ketik kodenya saja.', 'err');
            inputFoto.value = '';
            return;
        }
        setStatus('Membaca foto...', '');
        buatDetector().then(function (d) {
            return createImageBitmap(file).then(function (bmp) { return d.detect(bmp); });
        }).then(function (r) {
            if (r.length) { cari(r[0].rawValue); }
            else { setStatus('Barcode tidak terbaca. Foto lebih dekat, tegak lurus, dan cukup terang.', 'err'); }
        }).catch(function () {
            setStatus('Foto tidak bisa dibaca. Coba foto ulang atau ketik kodenya.', 'err');
        }).then(function () { inputFoto.value = ''; });
    });

    // ---------- Ketik kode / scanner USB ----------
    formManual.addEventListener('submit', function (e) {
        e.preventDefault();
        cari(inputKode.value);
    });

    // ---------- Cari kode ke server ----------
    function cari(kode) {
        kode = String(kode || '').trim().toUpperCase();
        if (!kode) { return; }
        inputKode.value = kode;
        setStatus('Mencari ' + kode + '...', '');
        fetch(app.dataset.cek + '?aksi=cek&kode=' + encodeURIComponent(kode), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(tampil).catch(function () {
            setStatus('Tidak bisa menghubungi server. Periksa koneksi lalu coba lagi.', 'err');
        });
    }

    function isi(nama, teks) {
        var el = hasil.querySelector('[data-f="' + nama + '"]');
        if (el) { el.textContent = teks; }
    }

    function tampil(d) {
        if (!d || !d.ok) {
            hasil.hidden = true;
            setStatus((d && d.pesan) || 'Kode tidak dikenali.', 'err');
            return;
        }
        setStatus('Ditemukan: ' + d.nama, 'ok');
        isi('nama', d.nama);
        isi('kode', d.kode);
        isi('kategori', d.kategori);
        isi('info', d.info);
        hasil.querySelector('.strip').style.setProperty('--warna', d.warna);
        hasil.querySelector('[name="tipe"]').value = d.tipe;
        hasil.querySelector('[name="id"]').value = d.id;

        var barisJumlah = hasil.querySelector('#baris-jumlah');
        var inputJumlah = hasil.querySelector('[name="jumlah"]');
        if (d.tipe === 'barang') {
            barisJumlah.hidden = false;
            var sisa = parseInt(app.dataset.sisa, 10);
            inputJumlah.max = isNaN(sisa) ? d.stok : Math.max(1, Math.min(d.stok, sisa));
            inputJumlah.value = 1;
        } else {
            barisJumlah.hidden = true;
            inputJumlah.value = 1;
        }

        var pesan = hasil.querySelector('#hasil-pesan');
        var bisa = d.tersedia && !app.dataset.penuh;
        if (!d.tersedia) {
            pesan.textContent = d.pesan;
            pesan.hidden = false;
        } else if (app.dataset.penuh) {
            pesan.textContent = 'Kamu sudah meminjam 3 barang (batas maksimal). Kembalikan salah satu dulu sebelum meminjam lagi.';
            pesan.hidden = false;
        } else {
            pesan.hidden = true;
        }
        tombolKirim.disabled = !bisa;
        hasil.hidden = false;
        hasil.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    window.addEventListener('pagehide', hentikan);

    // Perangkat dengan keyboard (scanner USB): fokus langsung ke kolom kode
    if (window.matchMedia && !window.matchMedia('(pointer: coarse)').matches) {
        inputKode.focus();
    }
    // Dibuka dari tautan berisi ?kode=
    if (app.dataset.kodeAwal) { cari(app.dataset.kodeAwal); }
})();
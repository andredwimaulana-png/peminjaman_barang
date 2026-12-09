</main>

<nav class="pj-nav" aria-label="Menu utama">
    <a href="<?= BASE_URL ?>/peminjam/dashboard.php" class="<?= ($menu_aktif ?? '') === 'beranda' ? 'aktif' : '' ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
        <span>Beranda</span>
    </a>
    <a href="<?= BASE_URL ?>/peminjam/pinjam.php" class="tengah <?= ($menu_aktif ?? '') === 'pinjam' ? 'aktif' : '' ?>">
        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg>
        <span>Pinjam</span>
    </a>
    <a href="<?= BASE_URL ?>/peminjam/laporan.php" class="<?= ($menu_aktif ?? '') === 'laporan' ? 'aktif' : '' ?>">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6l1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"/></svg>
        <span>Laporan</span>
    </a>
</nav>

<script>
(function () {
    var area = document.querySelector('.toast-area');
    if (!area) { return; }
    Array.prototype.forEach.call(area.children, function (el) {
        var tutup = function () { el.classList.add('hilang'); setTimeout(function () { el.remove(); }, 300); };
        el.addEventListener('click', tutup);
        setTimeout(tutup, 7000);
    });
})();
</script>
</body>
</html> 
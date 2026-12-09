</main>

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
        </main>
        <footer class="admin-footer">
            &copy; <?= date('Y') ?> Rengginang Merak &middot; Panel Admin
        </footer>
    </div>
</div>
<script>
(function () {
    var toggle = document.getElementById('adminMenuToggle');
    var sidebar = document.getElementById('adminSidebar');
    if (!toggle || !sidebar) { return; }

    function tutup() {
        document.body.classList.remove('admin-sidebar-open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function () {
        var terbuka = document.body.classList.toggle('admin-sidebar-open');
        toggle.setAttribute('aria-expanded', terbuka ? 'true' : 'false');
    });

    /* Tutup saat klik area gelap atau memilih menu */
    document.addEventListener('click', function (ev) {
        if (!document.body.classList.contains('admin-sidebar-open')) { return; }
        if (ev.target === toggle || toggle.contains(ev.target)) { return; }
        if (sidebar.contains(ev.target)) {
            if (ev.target.closest('a')) { tutup(); }
            return;
        }
        tutup();
    });

    /* Tutup dengan tombol Escape dan saat melebar ke ukuran desktop */
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') { tutup(); }
    });
    window.addEventListener('resize', function () {
        if (window.innerWidth > 980) { tutup(); }
    });
})();
</script>
<script src="../script.js"></script>
</body>
</html>

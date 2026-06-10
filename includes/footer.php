    </main><!-- /.main-content -->
</div><!-- /.app-wrapper -->

<!-- Bootstrap 5.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- Custom JS -->
<script src="<?= APP_URL ?>/assets/js/app.js"></script>
<script>
// Load notifikasi saat dropdown dibuka
document.querySelector('.notif-btn')?.addEventListener('click', function() {
    fetch('<?= APP_URL ?>/ajax/notif.php?action=get')
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('notifList');
            if (data.length === 0) {
                list.innerHTML = '<div class="text-center py-4 text-muted"><i class="bi bi-bell-slash fs-3 d-block mb-2"></i><small>Tidak ada notifikasi</small></div>';
                return;
            }
            list.innerHTML = data.map(n => `
                <a href="${n.link || '#'}" class="notif-item d-flex gap-2 px-3 py-2 text-decoration-none border-bottom ${n.is_read == 0 ? 'notif-unread' : ''}">
                    <div class="notif-icon flex-shrink-0"><i class="bi bi-info-circle-fill text-primary"></i></div>
                    <div class="flex-grow-1">
                        <div class="notif-title small fw-semibold">${n.judul}</div>
                        <div class="notif-msg text-muted" style="font-size:0.78rem">${n.pesan}</div>
                        <div class="notif-time text-muted" style="font-size:0.72rem">${n.waktu}</div>
                    </div>
                </a>
            `).join('');
        });
});
</script>
<?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>

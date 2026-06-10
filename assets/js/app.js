/* =====================================================
   OBE Kurikulum IK-S1 — Main JavaScript
   ===================================================== */

'use strict';

// Toggle sidebar di mobile
document.addEventListener('DOMContentLoaded', function () {
    const sidebar   = document.getElementById('sidebar');
    const toggler   = document.querySelector('.navbar-toggler');

    if (toggler && sidebar) {
        toggler.addEventListener('click', function () {
            sidebar.classList.toggle('show');
        });
        // Klik di luar sidebar menutupnya
        document.addEventListener('click', function (e) {
            if (window.innerWidth < 992 &&
                !sidebar.contains(e.target) &&
                !toggler.contains(e.target)) {
                sidebar.classList.remove('show');
            }
        });
    }

    // Auto-dismiss alert setelah 4 detik
    document.querySelectorAll('.alert.fade.show').forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 4000);
    });

    // Konfirmasi hapus
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.dataset.confirm || 'Yakin ingin menghapus data ini?')) {
                e.preventDefault();
            }
        });
    });

    // Tooltip Bootstrap
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
        new bootstrap.Tooltip(el);
    });
});

// =====================================================
// AJAX Helper
// =====================================================
function ajaxPost(url, data) {
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(data)
    }).then(function (r) { return r.json(); });
}

function ajaxGet(url) {
    return fetch(url).then(function (r) { return r.json(); });
}

// =====================================================
// Format tanggal ke Bahasa Indonesia
// =====================================================
function formatTanggal(dateStr) {
    const months = ['Januari','Februari','Maret','April','Mei','Juni',
                    'Juli','Agustus','September','Oktober','November','Desember'];
    const d = new Date(dateStr);
    return d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
}

// =====================================================
// Loading overlay
// =====================================================
function showLoading(msg) {
    const el = document.createElement('div');
    el.id = 'loadingOverlay';
    el.innerHTML = `<div style="position:fixed;inset:0;background:rgba(0,0,0,0.4);z-index:9999;
        display:flex;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:12px;padding:24px 32px;text-align:center;">
            <div class="spinner-border text-primary mb-3" role="status"></div>
            <div class="fw-600">${msg || 'Memproses...'}</div>
        </div></div>`;
    document.body.appendChild(el);
}

function hideLoading() {
    const el = document.getElementById('loadingOverlay');
    if (el) el.remove();
}

<?php
require_once __DIR__ . '/../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'Dashboard Admin';

// Statistik utama
$stats = [];
$stats['total_user']    = $db->query("SELECT COUNT(*) c FROM users WHERE role='dosen'")->fetch_assoc()['c'];
$stats['total_mk']      = $db->query("SELECT COUNT(*) c FROM mata_kuliah")->fetch_assoc()['c'];
$stats['total_kur']     = $db->query("SELECT COUNT(*) c FROM kurikulum")->fetch_assoc()['c'];
$stats['kur_disetujui'] = $db->query("SELECT COUNT(*) c FROM kurikulum WHERE status='Disetujui'")->fetch_assoc()['c'];
$stats['kur_diajukan']  = $db->query("SELECT COUNT(*) c FROM kurikulum WHERE status='Diajukan'")->fetch_assoc()['c'];
$stats['total_plo']     = $db->query("SELECT COUNT(*) c FROM plo")->fetch_assoc()['c'];

// Kurikulum terbaru
$recent_kur = $db->query("
    SELECT k.*, mk.nama_mk, mk.kode_mk, mk.sks, u.nama_lengkap AS dosen_nama
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id = mk.id
    JOIN users u ON k.dosen_id = u.id
    ORDER BY k.updated_at DESC LIMIT 8
");

// Distribusi status kurikulum (untuk chart)
$dist_status = $db->query("SELECT status, COUNT(*) cnt FROM kurikulum GROUP BY status");
$status_labels = []; $status_data = [];
while ($r = $dist_status->fetch_assoc()) {
    $status_labels[] = $r['status'];
    $status_data[] = $r['cnt'];
}

// Distribusi MK per semester
$dist_smt = $db->query("SELECT semester, COUNT(*) cnt FROM mata_kuliah GROUP BY semester ORDER BY semester");
$smt_labels = []; $smt_data = [];
while ($r = $dist_smt->fetch_assoc()) {
    $smt_labels[] = 'Sem ' . $r['semester'];
    $smt_data[] = $r['cnt'];
}

// Aktivitas dosen (kurikulum dibuat)
$activity_dosen = $db->query("
    SELECT u.nama_lengkap, COUNT(k.id) AS total, SUM(k.status='Disetujui') AS approved
    FROM users u
    LEFT JOIN kurikulum k ON u.id = k.dosen_id
    WHERE u.role = 'dosen'
    GROUP BY u.id ORDER BY total DESC LIMIT 5
");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h1><i class="bi bi-grid-fill me-2 text-primary-custom"></i>Dashboard Administrator</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item active">Dashboard</li>
                </ol>
            </nav>
        </div>
        <div class="text-end text-muted small">
            <i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?>
        </div>
    </div>
</div>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="stat-icon" style="background:#e8f4f8;color:#0c6291;"><i class="bi bi-people-fill"></i></div>
                <span class="badge bg-light text-muted small">Dosen</span>
            </div>
            <div class="stat-value"><?= $stats['total_user'] ?></div>
            <div class="stat-label">Total Dosen</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="stat-icon" style="background:#f0fdf4;color:#15803d;"><i class="bi bi-book-fill"></i></div>
                <span class="badge bg-light text-muted small">MK</span>
            </div>
            <div class="stat-value"><?= $stats['total_mk'] ?></div>
            <div class="stat-label">Mata Kuliah</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="stat-icon" style="background:#eff6ff;color:#1d4ed8;"><i class="bi bi-file-earmark-text-fill"></i></div>
                <span class="badge bg-light text-muted small">Kurikulum</span>
            </div>
            <div class="stat-value"><?= $stats['total_kur'] ?></div>
            <div class="stat-label">Total Kurikulum</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="stat-icon" style="background:#f0fdf4;color:#15803d;"><i class="bi bi-check-circle-fill"></i></div>
                <span class="badge bg-success text-white small">OK</span>
            </div>
            <div class="stat-value"><?= $stats['kur_disetujui'] ?></div>
            <div class="stat-label">Disetujui</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="stat-icon" style="background:#eff6ff;color:#1d4ed8;"><i class="bi bi-clock-fill"></i></div>
                <span class="badge bg-warning text-dark small">Review</span>
            </div>
            <div class="stat-value"><?= $stats['kur_diajukan'] ?></div>
            <div class="stat-label">Perlu Review</div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="stat-icon" style="background:#fef3c7;color:#d97706;"><i class="bi bi-trophy-fill"></i></div>
                <span class="badge bg-light text-muted small">PLO</span>
            </div>
            <div class="stat-value"><?= $stats['total_plo'] ?></div>
            <div class="stat-label">PLO Program</div>
        </div>
    </div>
</div>

<!-- CHARTS ROW -->
<div class="row g-3 mb-4">
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-pie-chart-fill me-2 text-primary-custom"></i>Status Kurikulum</span>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="max-width:260px;width:100%">
                    <canvas id="statusChart" height="260"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header">
                <i class="bi bi-bar-chart-fill me-2 text-primary-custom"></i>Distribusi Mata Kuliah per Semester
            </div>
            <div class="card-body">
                <canvas id="smtChart" height="180"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- RECENT KURIKULUM + AKTIVITAS DOSEN -->
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-2 text-primary-custom"></i>Kurikulum Terbaru</span>
                <a href="<?= APP_URL ?>/admin/pages/kurikulum.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead><tr>
                            <th>Mata Kuliah</th><th>Dosen</th><th>TA</th><th>Status</th><th>Aksi</th>
                        </tr></thead>
                        <tbody>
                        <?php while ($r = $recent_kur->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div class="fw-600"><?= htmlspecialchars($r['kode_mk']) ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($r['nama_mk']) ?></div>
                            </td>
                            <td class="small"><?= htmlspecialchars($r['dosen_nama']) ?></td>
                            <td><span class="badge badge-semester rounded-pill"><?= htmlspecialchars($r['tahun_akademik']) ?></span></td>
                            <td>
                                <?php
                                $sc = ['Draft'=>'status-draft','Diajukan'=>'status-diajukan','Disetujui'=>'status-disetujui','Revisi'=>'status-revisi'];
                                $ic = ['Draft'=>'bi-pencil','Diajukan'=>'bi-send','Disetujui'=>'bi-check-circle','Revisi'=>'bi-arrow-counterclockwise'];
                                ?>
                                <span class="badge <?= $sc[$r['status']] ?? '' ?> rounded-pill">
                                    <i class="<?= $ic[$r['status']] ?? '' ?> me-1"></i><?= $r['status'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= APP_URL ?>/admin/pages/kurikulum_detail.php?id=<?= $r['id'] ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($stats['total_kur'] == 0): ?>
                        <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada kurikulum yang dibuat.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-people-fill me-2 text-primary-custom"></i>Aktivitas Dosen
            </div>
            <div class="card-body p-0">
                <?php $activity_dosen->data_seek(0); while ($r = $activity_dosen->fetch_assoc()): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div class="user-avatar-sm flex-shrink-0"><?= strtoupper(substr($r['nama_lengkap'],0,1)) ?></div>
                    <div class="flex-grow-1">
                        <div class="fw-600 small"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                        <div class="text-muted" style="font-size:0.75rem"><?= $r['total'] ?> kurikulum • <?= $r['approved'] ?> disetujui</div>
                    </div>
                    <div>
                        <?php if ($r['total'] > 0): ?>
                        <span class="badge bg-success rounded-pill"><?= $r['total'] ?></span>
                        <?php else: ?>
                        <span class="badge bg-light text-muted rounded-pill">0</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card mt-3">
            <div class="card-header">
                <i class="bi bi-lightning-fill me-2 text-primary-custom"></i>Aksi Cepat
            </div>
            <div class="card-body d-grid gap-2">
                <a href="<?= APP_URL ?>/admin/pages/users.php?action=tambah" class="btn btn-outline-primary btn-sm text-start">
                    <i class="bi bi-person-plus me-2"></i>Tambah Dosen Baru
                </a>
                <a href="<?= APP_URL ?>/admin/pages/mata_kuliah.php?action=tambah" class="btn btn-outline-primary btn-sm text-start">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Mata Kuliah
                </a>
                <a href="<?= APP_URL ?>/admin/pages/kurikulum.php?status=Diajukan" class="btn btn-outline-warning btn-sm text-start">
                    <i class="bi bi-clock me-2"></i>Review Kurikulum (<?= $stats['kur_diajukan'] ?>)
                </a>
                <a href="<?= APP_URL ?>/admin/pages/laporan.php" class="btn btn-outline-secondary btn-sm text-start">
                    <i class="bi bi-download me-2"></i>Unduh Laporan
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$extra_js = '<script>
// Status Chart
const statusCtx = document.getElementById("statusChart").getContext("2d");
new Chart(statusCtx, {
    type: "doughnut",
    data: {
        labels: ' . json_encode($status_labels) . ',
        datasets: [{
            data: ' . json_encode($status_data) . ',
            backgroundColor: ["#94a3b8","#3b82f6","#22c55e","#f97316"],
            borderWidth: 2, borderColor: "#fff"
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: "bottom", labels: { font: { size: 11 }, padding: 10 } }
        },
        cutout: "65%"
    }
});

// Semester Chart
const smtCtx = document.getElementById("smtChart").getContext("2d");
new Chart(smtCtx, {
    type: "bar",
    data: {
        labels: ' . json_encode($smt_labels) . ',
        datasets: [{
            label: "Jumlah MK",
            data: ' . json_encode($smt_data) . ',
            backgroundColor: "#1e3a5f", borderRadius: 6, barThickness: 32
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: "#f0f4f8" } },
            x: { ticks: { font: { size: 11 } }, grid: { display: false } }
        },
        plugins: { legend: { display: false } }
    }
});
</script>';
include __DIR__ . '/../includes/footer.php';
?>

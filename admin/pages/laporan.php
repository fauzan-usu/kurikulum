<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'Laporan & Statistik';

// Statistik global
$total_mk   = $db->query("SELECT COUNT(*) c FROM mata_kuliah")->fetch_assoc()['c'];
$total_kur  = $db->query("SELECT COUNT(*) c FROM kurikulum")->fetch_assoc()['c'];
$total_sks  = $db->query("SELECT SUM(sks) c FROM mata_kuliah")->fetch_assoc()['c'];
$total_clo  = $db->query("SELECT COUNT(*) c FROM clo")->fetch_assoc()['c'];
$total_map  = $db->query("SELECT COUNT(*) c FROM pemetaan_clo_plo")->fetch_assoc()['c'];
$total_plo  = $db->query("SELECT COUNT(*) c FROM plo")->fetch_assoc()['c'];

// Distribusi status
$dist_status = $db->query("SELECT status, COUNT(*) cnt FROM kurikulum GROUP BY status ORDER BY FIELD(status,'Draft','Diajukan','Disetujui','Revisi')");
$st_labels=[]; $st_data=[]; $st_colors=['#94a3b8','#3b82f6','#22c55e','#f97316'];
while ($r=$dist_status->fetch_assoc()) { $st_labels[]=$r['status']; $st_data[]=$r['cnt']; }

// Cakupan kurikulum per semester (berapa MK sudah ada kurikulum disetujui)
$cov_smt = $db->query("
    SELECT mk.semester,
        COUNT(DISTINCT mk.id) AS total_mk,
        COUNT(DISTINCT CASE WHEN k.status='Disetujui' THEN mk.id END) AS sudah_ok,
        COUNT(DISTINCT CASE WHEN k.id IS NOT NULL THEN mk.id END) AS ada_kur
    FROM mata_kuliah mk
    LEFT JOIN kurikulum k ON mk.id=k.mk_id
    GROUP BY mk.semester ORDER BY mk.semester
");
$cov_smt_arr = [];
while ($r=$cov_smt->fetch_assoc()) $cov_smt_arr[] = $r;

// Cakupan PLO (berapa PLO tercakup dalam kurikulum disetujui)
$plo_coverage = $db->query("
    SELECT p.kode, p.kategori,
        COUNT(DISTINCT m.clo_id) AS total_clo_mapping
    FROM plo p
    LEFT JOIN pemetaan_clo_plo m ON p.id=m.plo_id
    LEFT JOIN clo c ON m.clo_id=c.id
    LEFT JOIN kurikulum k ON c.kurikulum_id=k.id AND k.status='Disetujui'
    GROUP BY p.id ORDER BY p.kode
");

// Top dosen berdasarkan jumlah kurikulum
$top_dosen = $db->query("
    SELECT u.nama_lengkap, COUNT(k.id) AS total,
        SUM(k.status='Disetujui') AS approved,
        SUM(k.status='Diajukan') AS pending
    FROM users u
    LEFT JOIN kurikulum k ON u.id=k.dosen_id
    WHERE u.role='dosen'
    GROUP BY u.id ORDER BY total DESC LIMIT 8
");

// Kelengkapan kurikulum (rata-rata CLO per kurikulum)
$avg_clo = $db->query("SELECT AVG(cnt) avg FROM (SELECT COUNT(*) cnt FROM clo GROUP BY kurikulum_id) t")->fetch_assoc()['avg'];
$avg_rps = $db->query("SELECT AVG(cnt) avg FROM (SELECT COUNT(*) cnt FROM rps GROUP BY kurikulum_id) t")->fetch_assoc()['avg'];
$pct_disetujui = $total_kur > 0 ? round($db->query("SELECT COUNT(*) c FROM kurikulum WHERE status='Disetujui'")->fetch_assoc()['c'] / $total_kur * 100) : 0;

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-bar-chart-fill me-2 text-primary-custom"></i>Laporan & Statistik Kurikulum</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Laporan</li>
            </ol></nav>
        </div>
        <button class="btn btn-outline-primary btn-sm" onclick="window.print()">
            <i class="bi bi-printer me-1"></i>Cetak Laporan
        </button>
    </div>
</div>

<!-- RINGKASAN UTAMA -->
<div class="row g-3 mb-4">
    <?php
    $summary = [
        ['bi-book-fill','#0891b2',$total_mk,'Total Mata Kuliah'],
        ['bi-file-earmark-text-fill','#3b82f6',$total_kur,'Total Kurikulum'],
        ['bi-stack','#1e3a5f',$total_sks.' SKS','Total Beban SKS'],
        ['bi-bullseye','#7c3aed',$total_clo,'Total CLO'],
        ['bi-diagram-3-fill','#b45309',$total_map,'Total Pemetaan CLO-PLO'],
        ['bi-percent','#15803d',$pct_disetujui.'%','Kurikulum Disetujui'],
    ];
    foreach ($summary as [$ic,$c,$val,$lbl]):
    ?>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto mb-2" style="background:<?= $c ?>18;color:<?= $c ?>">
                <i class="bi <?= $ic ?>"></i>
            </div>
            <div class="stat-value"><?= $val ?></div>
            <div class="stat-label"><?= $lbl ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <!-- Grafik Status Kurikulum -->
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-pie-chart-fill me-2 text-primary-custom"></i>Distribusi Status Kurikulum</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <div style="max-width:260px;width:100%">
                    <canvas id="statusChart" height="260"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Cakupan per Semester -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-grid-3x3-gap-fill me-2 text-primary-custom"></i>Cakupan Kurikulum per Semester</div>
            <div class="card-body p-0">
                <table class="table table-custom mb-0">
                    <thead><tr>
                        <th>Semester</th><th>Total MK</th>
                        <th>Ada Kurikulum</th><th>Disetujui</th><th>Cakupan</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($cov_smt_arr as $r):
                        $pct = $r['total_mk'] > 0 ? round($r['sudah_ok']/$r['total_mk']*100) : 0;
                    ?>
                    <tr>
                        <td><span class="badge badge-semester rounded-pill">Semester <?= $r['semester'] ?></span></td>
                        <td class="text-center"><?= $r['total_mk'] ?></td>
                        <td class="text-center">
                            <span class="badge bg-info text-dark"><?= $r['ada_kur'] ?></span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-success"><?= $r['sudah_ok'] ?></span>
                        </td>
                        <td style="min-width:120px">
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height:8px;border-radius:6px">
                                    <div class="progress-bar <?= $pct==100?'bg-success':($pct>=50?'bg-primary':'bg-warning') ?>"
                                         style="width:<?= $pct ?>%"></div>
                                </div>
                                <span class="fw-600 small" style="min-width:30px"><?= $pct ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Cakupan PLO -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-trophy-fill me-2 text-primary-custom"></i>Cakupan PLO dalam Kurikulum Disetujui</div>
            <div class="card-body p-0">
                <table class="table table-custom mb-0">
                    <thead><tr><th>PLO</th><th>Kategori</th><th>Jumlah CLO Terkait</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php
                    $kat_c=['Sikap'=>'#1e3a5f','Pengetahuan'=>'#0891b2','Keterampilan Umum'=>'#7c3aed','Keterampilan Khusus'=>'#b45309'];
                    while ($r=$plo_coverage->fetch_assoc()):
                        $c = $kat_c[$r['kategori']] ?? '#666';
                    ?>
                    <tr>
                        <td><span class="badge rounded-pill fw-700" style="background:<?= $c ?>22;color:<?= $c ?>"><?= htmlspecialchars($r['kode']) ?></span></td>
                        <td><span class="badge rounded-pill" style="background:<?= $c ?>15;color:<?= $c ?>;font-size:0.7rem"><?= htmlspecialchars($r['kategori']) ?></span></td>
                        <td class="text-center">
                            <span class="badge <?= $r['total_clo_mapping']>0?'bg-success':'bg-light text-muted' ?>">
                                <?= $r['total_clo_mapping'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($r['total_clo_mapping']>0): ?>
                            <span class="badge bg-success rounded-pill"><i class="bi bi-check me-1"></i>Tercakup</span>
                            <?php else: ?>
                            <span class="badge bg-warning text-dark rounded-pill"><i class="bi bi-exclamation-triangle me-1"></i>Belum</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Aktivitas Dosen -->
    <div class="col-md-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-people-fill me-2 text-primary-custom"></i>Produktivitas Dosen</div>
            <div class="card-body p-0">
                <?php while ($r=$top_dosen->fetch_assoc()): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div class="user-avatar-sm flex-shrink-0"><?= strtoupper(substr($r['nama_lengkap'],0,1)) ?></div>
                    <div class="flex-grow-1">
                        <div class="fw-600 small"><?= htmlspecialchars($r['nama_lengkap']) ?></div>
                        <div class="d-flex gap-1 mt-1">
                            <span class="badge bg-primary rounded-pill" style="font-size:0.65rem"><?= $r['total'] ?> total</span>
                            <?php if ($r['approved']>0): ?>
                            <span class="badge bg-success rounded-pill" style="font-size:0.65rem"><?= $r['approved'] ?> OK</span>
                            <?php endif; ?>
                            <?php if ($r['pending']>0): ?>
                            <span class="badge bg-info text-dark rounded-pill" style="font-size:0.65rem"><?= $r['pending'] ?> pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <?php if ($r['total']>0): ?>
                        <div class="progress" style="width:60px;height:6px;border-radius:6px">
                            <?php $p_pct = $r['total']>0?round($r['approved']/$r['total']*100):0; ?>
                            <div class="progress-bar bg-success" style="width:<?= $p_pct ?>%"></div>
                        </div>
                        <div class="text-muted text-center" style="font-size:0.65rem"><?= $p_pct ?>% OK</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</div>

<!-- Rata-rata Kelengkapan -->
<div class="card">
    <div class="card-header"><i class="bi bi-clipboard-data-fill me-2 text-primary-custom"></i>Rata-rata Kelengkapan Kurikulum</div>
    <div class="card-body">
        <div class="row g-4 text-center">
            <div class="col-md-3">
                <div class="p-3 rounded" style="background:#f0f4ff">
                    <div style="font-size:2rem;font-weight:800;color:var(--primary)"><?= number_format($avg_clo,1) ?></div>
                    <div class="text-muted small">Rata-rata CLO per Kurikulum</div>
                    <div class="text-muted" style="font-size:0.7rem">(Ideal: 4–6 CLO)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded" style="background:#f0fdf4">
                    <div style="font-size:2rem;font-weight:800;color:#15803d"><?= number_format($avg_rps,1) ?></div>
                    <div class="text-muted small">Rata-rata Pertemuan RPS</div>
                    <div class="text-muted" style="font-size:0.7rem">(Standar: 16 pertemuan)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded" style="background:#fff7ed">
                    <div style="font-size:2rem;font-weight:800;color:#b45309"><?= $total_map ?></div>
                    <div class="text-muted small">Total Pemetaan CLO-PLO</div>
                    <div class="text-muted" style="font-size:0.7rem">(Semakin banyak = lebih komprehensif)</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="p-3 rounded" style="background:#fef3c7">
                    <div style="font-size:2rem;font-weight:800;color:#d97706"><?= $pct_disetujui ?>%</div>
                    <div class="text-muted small">Persentase Kurikulum Disetujui</div>
                    <div class="text-muted" style="font-size:0.7rem">(Target: 100%)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$extra_js = '<script>
const statusCtx = document.getElementById("statusChart").getContext("2d");
new Chart(statusCtx, {
    type: "doughnut",
    data: {
        labels: ' . json_encode($st_labels) . ',
        datasets: [{
            data: ' . json_encode($st_data) . ',
            backgroundColor: ' . json_encode(array_slice($st_colors, 0, count($st_labels))) . ',
            borderWidth: 2, borderColor: "#fff"
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: "bottom", labels: { font: { size: 11 }, padding: 10 } },
            tooltip: { callbacks: { label: function(c){ return c.label + ": " + c.raw + " kurikulum"; } } }
        },
        cutout: "60%"
    }
});
</script>';
include __DIR__ . '/../../includes/footer.php';
?>

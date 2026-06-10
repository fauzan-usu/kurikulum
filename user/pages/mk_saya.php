<?php
// user/pages/mk_saya.php
require_once __DIR__ . '/../../config/database.php';
requireLogin();
if (isAdmin()) redirect(APP_URL . '/admin/index.php');

$db  = getDB();
$uid = $_SESSION['user_id'];
$page_title = 'Mata Kuliah Saya';

// Ambil semua MK yang pernah diampu PLUS semua MK yang sudah ada kurikulumnya
$mks_diampu = $db->query("
    SELECT DISTINCT mk.*,
        dm.tahun_akademik, dm.semester_akademik,
        (SELECT COUNT(*) FROM kurikulum k WHERE k.mk_id=mk.id AND k.dosen_id=$uid) AS total_kur,
        (SELECT status FROM kurikulum k WHERE k.mk_id=mk.id AND k.dosen_id=$uid ORDER BY k.updated_at DESC LIMIT 1) AS last_status
    FROM dosen_mk dm
    JOIN mata_kuliah mk ON dm.mk_id=mk.id
    WHERE dm.dosen_id=$uid
    ORDER BY mk.semester, mk.kode_mk
");

// Juga ambil MK yang sudah ada kurikulumnya (meski belum ada di dosen_mk)
$mks_kur = $db->query("
    SELECT DISTINCT mk.*,
        k.tahun_akademik, k.semester_akademik,
        COUNT(k.id) AS total_kur,
        (SELECT status FROM kurikulum k2 WHERE k2.mk_id=mk.id AND k2.dosen_id=$uid ORDER BY k2.updated_at DESC LIMIT 1) AS last_status
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id=mk.id
    WHERE k.dosen_id=$uid
    GROUP BY mk.id
    ORDER BY mk.semester, mk.kode_mk
");

// Gabungkan
$mk_ids_seen = [];
$all_mks = [];
while ($r = $mks_diampu->fetch_assoc()) {
    if (!in_array($r['id'], $mk_ids_seen)) {
        $mk_ids_seen[] = $r['id'];
        $all_mks[] = $r;
    }
}
while ($r = $mks_kur->fetch_assoc()) {
    if (!in_array($r['id'], $mk_ids_seen)) {
        $mk_ids_seen[] = $r['id'];
        $all_mks[] = $r;
    }
}

// Sort by semester
usort($all_mks, fn($a,$b) => $a['semester'] <=> $b['semester'] ?: strcmp($a['kode_mk'], $b['kode_mk']));

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-book-fill me-2 text-primary-custom"></i>Mata Kuliah Saya</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/user/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Mata Kuliah Saya</li>
            </ol></nav>
        </div>
        <a href="<?= APP_URL ?>/user/pages/semua_mk.php" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-collection me-1"></i>Lihat Semua MK
        </a>
    </div>
</div>

<?php if (empty($all_mks)): ?>
<div class="card">
    <div class="card-body">
        <div class="empty-state py-5">
            <i class="bi bi-book" style="font-size:3rem;opacity:0.3;display:block;margin-bottom:12px;color:var(--primary)"></i>
            <p class="fw-600 text-muted mb-1">Anda belum ditugaskan pada mata kuliah apapun</p>
            <p class="text-muted small mb-3">Hubungi administrator untuk mendapatkan penugasan mata kuliah,<br>
               atau langsung pilih mata kuliah dari katalog untuk membuat kurikulum.</p>
            <a href="<?= APP_URL ?>/user/pages/semua_mk.php" class="btn btn-primary-custom">
                <i class="bi bi-search me-1"></i>Lihat Katalog Mata Kuliah
            </a>
        </div>
    </div>
</div>
<?php else: ?>

<!-- STATISTIK SINGKAT -->
<?php
$total_mks    = count($all_mks);
$total_kur_ok = array_sum(array_map(fn($m) => $m['total_kur']>0 && $m['last_status']==='Disetujui' ? 1 : 0, $all_mks));
$total_pending = array_sum(array_map(fn($m) => in_array($m['last_status'],['Diajukan','Revisi']) ? 1 : 0, $all_mks));
?>
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="stat-value"><?= $total_mks ?></div>
            <div class="stat-label">Total MK</div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="stat-value text-success"><?= $total_kur_ok ?></div>
            <div class="stat-label">Kurikulum Disetujui</div>
        </div>
    </div>
    <div class="col-4">
        <div class="stat-card text-center">
            <div class="stat-value text-warning"><?= $total_pending ?></div>
            <div class="stat-label">Menunggu/Revisi</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><i class="bi bi-table me-2"></i>Daftar Mata Kuliah</div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr>
                <th>#</th><th>Kode</th><th>Nama Mata Kuliah</th>
                <th>SKS</th><th>Semester</th><th>Jenis</th>
                <th>Status Kurikulum</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($all_mks as $no => $mk):
                $sc = ['Draft'=>'status-draft','Diajukan'=>'status-diajukan','Disetujui'=>'status-disetujui','Revisi'=>'status-revisi'];
                $ic = ['Draft'=>'bi-pencil','Diajukan'=>'bi-send','Disetujui'=>'bi-check-circle','Revisi'=>'bi-arrow-counterclockwise'];
            ?>
            <tr>
                <td class="text-muted small"><?= $no+1 ?></td>
                <td><span class="badge bg-dark rounded-pill"><?= htmlspecialchars($mk['kode_mk']) ?></span></td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($mk['nama_mk']) ?></div>
                    <?php if ($mk['deskripsi']): ?>
                    <div class="text-muted small text-truncate" style="max-width:250px"><?= htmlspecialchars($mk['deskripsi']) ?></div>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-sks rounded-pill"><?= $mk['sks'] ?> SKS</span></td>
                <td><span class="badge badge-semester rounded-pill">Sem <?= $mk['semester'] ?></span></td>
                <td>
                    <span class="badge <?= $mk['jenis']==='Wajib'?'bg-primary':'bg-info text-dark' ?> rounded-pill">
                        <?= $mk['jenis'] ?>
                    </span>
                </td>
                <td>
                    <?php if ($mk['last_status']): ?>
                    <span class="badge <?= $sc[$mk['last_status']] ?> rounded-pill">
                        <i class="bi <?= $ic[$mk['last_status']] ?> me-1"></i><?= $mk['last_status'] ?>
                    </span>
                    <?php else: ?>
                    <span class="badge bg-light text-muted rounded-pill">Belum dibuat</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($mk['total_kur'] > 0): ?>
                        <!-- Ada kurikulum: link ke edit/lihat kurikulum terbaru -->
                        <?php
                        $k_latest = $db->query("SELECT id FROM kurikulum WHERE mk_id={$mk['id']} AND dosen_id=$uid ORDER BY updated_at DESC LIMIT 1")->fetch_assoc();
                        ?>
                        <a href="<?= APP_URL ?>/user/pages/edit_kurikulum.php?id=<?= $k_latest['id'] ?>"
                           class="btn btn-sm btn-primary-custom">
                            <i class="bi bi-pencil me-1"></i>Edit Kurikulum
                        </a>
                    <?php else: ?>
                        <a href="<?= APP_URL ?>/user/pages/buat_kurikulum.php?mk_id=<?= $mk['id'] ?>"
                           class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-plus me-1"></i>Buat Kurikulum
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

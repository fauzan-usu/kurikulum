<?php
require_once __DIR__ . '/../../config/database.php';
requireLogin();
if (isAdmin()) redirect(APP_URL . '/admin/index.php');

$db  = getDB();
$uid = $_SESSION['user_id'];
$page_title = 'Kurikulum Saya';

// Filter
$filter_status = clean($_GET['status'] ?? '');
$search        = clean($_GET['q'] ?? '');

$where = ["k.dosen_id=$uid"];
if ($filter_status) $where[] = "k.status='$filter_status'";
if ($search)        $where[] = "(mk.nama_mk LIKE '%$search%' OR mk.kode_mk LIKE '%$search%')";

$kurikulums = $db->query("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, mk.semester, mk.jenis,
           (SELECT COUNT(*) FROM clo c WHERE c.kurikulum_id=k.id) AS total_clo,
           (SELECT COUNT(*) FROM rps r WHERE r.kurikulum_id=k.id) AS total_rps,
           (SELECT COUNT(*) FROM komponen_penilaian kp WHERE kp.kurikulum_id=k.id) AS total_komp
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id=mk.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY k.updated_at DESC
");

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-file-earmark-text-fill me-2 text-primary-custom"></i>Kurikulum Saya</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/user/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Kurikulum Saya</li>
            </ol></nav>
        </div>
        <a href="<?= APP_URL ?>/user/pages/buat_kurikulum.php" class="btn btn-primary-custom">
            <i class="bi bi-plus-circle-fill me-1"></i>Buat Kurikulum Baru
        </a>
    </div>
</div>

<!-- FILTER -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <div class="input-group" style="max-width:280px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0"
                       placeholder="Cari mata kuliah..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="status" class="form-select" style="width:150px;">
                <option value="">Semua Status</option>
                <?php foreach(['Draft','Diajukan','Disetujui','Revisi'] as $s): ?>
                <option value="<?= $s ?>" <?= $filter_status==$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-primary btn-sm">Filter</button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- KARTU KURIKULUM -->
<?php if ($kurikulums->num_rows === 0): ?>
<div class="card">
    <div class="card-body">
        <div class="empty-state py-5">
            <i class="bi bi-file-earmark-plus" style="font-size:3.5rem;opacity:0.3;display:block;margin-bottom:12px;color:var(--primary)"></i>
            <p class="fw-600 text-muted mb-1">Belum ada kurikulum yang dibuat</p>
            <p class="text-muted small mb-3">Mulai buat kurikulum OBE untuk mata kuliah yang Anda ampu.</p>
            <a href="<?= APP_URL ?>/user/pages/buat_kurikulum.php" class="btn btn-primary-custom">
                <i class="bi bi-plus-circle me-1"></i>Buat Kurikulum Pertama
            </a>
        </div>
    </div>
</div>
<?php else: ?>
<div class="row g-3">
<?php while ($k = $kurikulums->fetch_assoc()):
    $sc=['Draft'=>'status-draft','Diajukan'=>'status-diajukan','Disetujui'=>'status-disetujui','Revisi'=>'status-revisi'];
    $ic=['Draft'=>'bi-pencil','Diajukan'=>'bi-send','Disetujui'=>'bi-check-circle','Revisi'=>'bi-arrow-counterclockwise'];
    $bc=['Draft'=>'#94a3b8','Diajukan'=>'#3b82f6','Disetujui'=>'#22c55e','Revisi'=>'#f97316'];
    // Hitung kelengkapan
    $completeness = 0;
    if ($k['tujuan_mk']) $completeness += 20;
    if ($k['total_clo'] > 0) $completeness += 25;
    if ($k['total_rps'] > 0) $completeness += 25;
    if ($k['total_komp'] > 0) $completeness += 15;
    if ($k['status'] !== 'Draft') $completeness += 15;
?>
<div class="col-md-6 col-xl-4">
    <div class="card h-100" style="border-top:4px solid <?= $bc[$k['status']] ?>">
        <div class="card-body">
            <!-- Header kartu -->
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <span class="badge bg-dark rounded-pill mb-1"><?= htmlspecialchars($k['kode_mk']) ?></span>
                    <h6 class="fw-700 mb-0" style="font-size:0.95rem"><?= htmlspecialchars($k['nama_mk']) ?></h6>
                    <div class="text-muted small"><?= $k['sks'] ?> SKS • Semester <?= $k['semester'] ?> •
                        <span class="badge <?= $k['jenis']==='Wajib'?'bg-primary':'bg-info text-dark' ?> rounded-pill" style="font-size:0.65rem"><?= $k['jenis'] ?></span>
                    </div>
                </div>
                <span class="badge <?= $sc[$k['status']] ?> rounded-pill d-flex align-items-center gap-1">
                    <i class="bi <?= $ic[$k['status']] ?>"></i><?= $k['status'] ?>
                </span>
            </div>

            <!-- Tahun akademik -->
            <div class="text-muted small mb-3">
                <i class="bi bi-calendar3 me-1"></i>
                <?= htmlspecialchars($k['tahun_akademik']) ?> — <?= $k['semester_akademik'] ?>
            </div>

            <!-- Komponen kelengkapan -->
            <div class="row g-2 mb-3 text-center">
                <div class="col-4">
                    <div class="p-2 rounded" style="background:<?= $k['total_clo']>0?'#f0fdf4':'#f8fafc' ?>">
                        <div class="fw-700 <?= $k['total_clo']>0?'text-success':'text-muted' ?>"><?= $k['total_clo'] ?></div>
                        <div class="text-muted" style="font-size:0.65rem">CLO</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 rounded" style="background:<?= $k['total_rps']>0?'#f0fdf4':'#f8fafc' ?>">
                        <div class="fw-700 <?= $k['total_rps']>0?'text-success':'text-muted' ?>"><?= $k['total_rps'] ?>/16</div>
                        <div class="text-muted" style="font-size:0.65rem">RPS</div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="p-2 rounded" style="background:<?= $k['total_komp']>0?'#f0fdf4':'#f8fafc' ?>">
                        <div class="fw-700 <?= $k['total_komp']>0?'text-success':'text-muted' ?>"><?= $k['total_komp'] ?></div>
                        <div class="text-muted" style="font-size:0.65rem">Penilaian</div>
                    </div>
                </div>
            </div>

            <!-- Progress bar kelengkapan -->
            <div class="mb-1 d-flex justify-content-between" style="font-size:0.72rem">
                <span class="text-muted">Kelengkapan</span>
                <span class="fw-600"><?= $completeness ?>%</span>
            </div>
            <div class="progress mb-3" style="height:6px;border-radius:6px">
                <div class="progress-bar <?= $completeness==100?'bg-success':($completeness>=60?'bg-primary':'bg-warning') ?>"
                     style="width:<?= $completeness ?>%;border-radius:6px"></div>
            </div>

            <!-- Catatan revisi -->
            <?php if ($k['status']==='Revisi' && !empty($k['catatan_admin'])): ?>
            <div class="alert alert-warning py-1 px-2 mb-3" style="font-size:0.75rem">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <strong>Catatan:</strong> <?= htmlspecialchars(substr($k['catatan_admin'],0,80)) ?>...
            </div>
            <?php endif; ?>

            <!-- Tombol aksi -->
            <div class="d-flex gap-2">
                <a href="<?= APP_URL ?>/user/pages/edit_kurikulum.php?id=<?= $k['id'] ?>"
                   class="btn btn-primary-custom btn-sm flex-grow-1">
                    <i class="bi bi-pencil me-1"></i>
                    <?= in_array($k['status'],['Draft','Revisi']) ? 'Edit' : 'Lihat Detail' ?>
                </a>
                <?php if (in_array($k['status'],['Draft','Revisi'])): ?>
                <a href="<?= APP_URL ?>/user/pages/edit_kurikulum.php?id=<?= $k['id'] ?>&step=6"
                   class="btn btn-outline-success btn-sm">
                    <i class="bi bi-send"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-footer bg-transparent border-top py-1">
            <span class="text-muted" style="font-size:0.72rem">
                <i class="bi bi-clock me-1"></i>Diperbarui <?= date('d/m/Y H:i',strtotime($k['updated_at'])) ?>
            </span>
        </div>
    </div>
</div>
<?php endwhile; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

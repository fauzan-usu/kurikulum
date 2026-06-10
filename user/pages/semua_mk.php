<?php
// user/pages/semua_mk.php
require_once __DIR__ . '/../../config/database.php';
requireLogin();
if (isAdmin()) redirect(APP_URL . '/admin/index.php');

$db  = getDB();
$uid = $_SESSION['user_id'];
$page_title = 'Katalog Mata Kuliah';

$filter_smt   = (int)($_GET['semester'] ?? 0);
$filter_jenis = clean($_GET['jenis'] ?? '');
$search       = clean($_GET['q'] ?? '');

$where = ['1=1'];
if ($filter_smt)   $where[] = "mk.semester=$filter_smt";
if ($filter_jenis) $where[] = "mk.jenis='$filter_jenis'";
if ($search)       $where[] = "(mk.kode_mk LIKE '%$search%' OR mk.nama_mk LIKE '%$search%')";

$mks = $db->query("
    SELECT mk.*,
        (SELECT COUNT(*) FROM kurikulum k WHERE k.mk_id=mk.id AND k.dosen_id=$uid) AS sudah_buat,
        (SELECT COUNT(*) FROM kurikulum k WHERE k.mk_id=mk.id) AS total_kur
    FROM mata_kuliah mk
    WHERE " . implode(' AND ', $where) . "
    ORDER BY mk.semester, mk.kode_mk
");

include __DIR__ . '/../../includes/header.php';
?>
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-collection-fill me-2 text-primary-custom"></i>Katalog Mata Kuliah</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/user/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Katalog MK</li>
            </ol></nav>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <div class="input-group" style="max-width:260px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0"
                       placeholder="Cari kode/nama MK..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="semester" class="form-select" style="width:150px;">
                <option value="">Semua Semester</option>
                <?php for ($s=1;$s<=8;$s++): ?>
                <option value="<?= $s ?>" <?= $filter_smt==$s?'selected':'' ?>>Semester <?= $s ?></option>
                <?php endfor; ?>
            </select>
            <select name="jenis" class="form-select" style="width:130px;">
                <option value="">Semua Jenis</option>
                <option value="Wajib" <?= $filter_jenis=='Wajib'?'selected':'' ?>>Wajib</option>
                <option value="Pilihan" <?= $filter_jenis=='Pilihan'?'selected':'' ?>>Pilihan</option>
            </select>
            <button class="btn btn-outline-primary btn-sm">Filter</button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="row g-3">
<?php
$last_smt = 0;
while ($mk = $mks->fetch_assoc()):
    if ($mk['semester'] !== $last_smt) {
        if ($last_smt !== 0) echo '</div><div class="row g-3">';
        echo '<div class="col-12"><div class="d-flex align-items-center gap-2 mb-1">
            <div style="width:32px;height:32px;border-radius:8px;background:var(--primary);color:#fff;
                display:flex;align-items:center;justify-content:center;font-weight:800;font-size:0.85rem">'.$mk['semester'].'</div>
            <div class="fw-700 text-primary-custom">Semester '.$mk['semester'].'</div>
        </div></div>';
        $last_smt = $mk['semester'];
    }
?>
<div class="col-md-6 col-lg-4">
    <div class="card h-100 <?= $mk['sudah_buat']>0?'border-success':'' ?>">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="badge bg-dark rounded-pill"><?= htmlspecialchars($mk['kode_mk']) ?></span>
                <div class="d-flex gap-1">
                    <span class="badge badge-sks rounded-pill"><?= $mk['sks'] ?> SKS</span>
                    <span class="badge <?= $mk['jenis']==='Wajib'?'bg-primary':'bg-info text-dark' ?> rounded-pill" style="font-size:0.65rem"><?= $mk['jenis'] ?></span>
                </div>
            </div>
            <h6 class="fw-700 mb-1"><?= htmlspecialchars($mk['nama_mk']) ?></h6>
            <?php if ($mk['deskripsi']): ?>
            <p class="text-muted small mb-2" style="line-height:1.5"><?= htmlspecialchars(substr($mk['deskripsi'],0,100)) ?>...</p>
            <?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted small">
                    <i class="bi bi-file-earmark-text me-1"></i><?= $mk['total_kur'] ?> kurikulum dibuat
                </span>
                <?php if ($mk['sudah_buat'] > 0): ?>
                <span class="badge bg-success rounded-pill"><i class="bi bi-check me-1"></i>Sudah Dibuat</span>
                <?php else: ?>
                <a href="<?= APP_URL ?>/user/pages/buat_kurikulum.php?mk_id=<?= $mk['id'] ?>"
                   class="btn btn-sm btn-primary-custom">
                    <i class="bi bi-plus me-1"></i>Buat Kurikulum
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endwhile; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'Pengampu Mata Kuliah';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'tambah') {
        $dosen_id = (int)($_POST['dosen_id'] ?? 0);
        $mk_id    = (int)($_POST['mk_id'] ?? 0);
        $ta       = clean($_POST['tahun_akademik'] ?? '');
        $smt_ak   = clean($_POST['semester_akademik'] ?? '');

        if (!$dosen_id || !$mk_id || empty($ta)) {
            setFlash('danger', 'Semua field wajib diisi.');
        } else {
            $cek = $db->query("SELECT id FROM dosen_mk WHERE dosen_id=$dosen_id AND mk_id=$mk_id AND tahun_akademik='$ta'");
            if ($cek->num_rows > 0) {
                setFlash('danger', 'Pengampu ini sudah terdaftar untuk tahun akademik tersebut.');
            } else {
                $db->query("INSERT INTO dosen_mk (dosen_id,mk_id,tahun_akademik,semester_akademik)
                    VALUES ($dosen_id,$mk_id,'$ta','$smt_ak')");
                // Notifikasi ke dosen
                $mk_name = $db->query("SELECT nama_mk FROM mata_kuliah WHERE id=$mk_id")->fetch_assoc()['nama_mk'];
                $db->query("INSERT INTO notifikasi (user_id,judul,pesan,link) VALUES
                    ($dosen_id,'Penugasan Mata Kuliah',
                    'Anda telah ditugaskan sebagai pengampu mata kuliah $mk_name pada TA $ta.',
                    '/user/pages/mk_saya.php')");
                setFlash('success', 'Pengampu berhasil ditambahkan.');
            }
        }
        redirect(APP_URL . '/admin/pages/pengampu.php');
    }

    if ($act === 'hapus') {
        $id_del = (int)($_POST['id'] ?? 0);
        $db->query("DELETE FROM dosen_mk WHERE id=$id_del");
        setFlash('success', 'Pengampu berhasil dihapus.');
        redirect(APP_URL . '/admin/pages/pengampu.php');
    }
}

// Filter
$filter_ta = clean($_GET['ta'] ?? '');
$filter_mk = (int)($_GET['mk_id'] ?? 0);
$where = ['1=1'];
if ($filter_ta) $where[] = "dm.tahun_akademik='$filter_ta'";
if ($filter_mk) $where[] = "dm.mk_id=$filter_mk";

$pengampus = $db->query("
    SELECT dm.*, u.nama_lengkap AS dosen_nama, u.nidn,
           mk.kode_mk, mk.nama_mk, mk.sks, mk.semester
    FROM dosen_mk dm
    JOIN users u ON dm.dosen_id=u.id
    JOIN mata_kuliah mk ON dm.mk_id=mk.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY dm.tahun_akademik DESC, mk.semester, mk.kode_mk
");

$dosens = $db->query("SELECT id, nama_lengkap FROM users WHERE role='dosen' AND is_active=1 ORDER BY nama_lengkap");
$mks    = $db->query("SELECT id, kode_mk, nama_mk, semester FROM mata_kuliah ORDER BY semester, kode_mk");
$tas    = $db->query("SELECT DISTINCT tahun_akademik FROM dosen_mk ORDER BY tahun_akademik DESC");

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-person-badge-fill me-2 text-primary-custom"></i>Pengampu Mata Kuliah</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Pengampu MK</li>
            </ol></nav>
        </div>
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalPengampu">
            <i class="bi bi-plus-circle-fill me-1"></i>Tambah Pengampu
        </button>
    </div>
</div>

<!-- FILTER -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <select name="ta" class="form-select" style="width:160px;">
                <option value="">Semua TA</option>
                <?php while ($ta=$tas->fetch_assoc()): ?>
                <option value="<?= $ta['tahun_akademik'] ?>" <?= $filter_ta==$ta['tahun_akademik']?'selected':'' ?>>
                    <?= $ta['tahun_akademik'] ?>
                </option>
                <?php endwhile; ?>
            </select>
            <select name="mk_id" class="form-select" style="width:220px;">
                <option value="">Semua MK</option>
                <?php $mks->data_seek(0); while ($mk=$mks->fetch_assoc()): ?>
                <option value="<?= $mk['id'] ?>" <?= $filter_mk==$mk['id']?'selected':'' ?>>
                    <?= htmlspecialchars($mk['kode_mk'].' — '.$mk['nama_mk']) ?>
                </option>
                <?php endwhile; ?>
            </select>
            <button class="btn btn-outline-primary btn-sm">Filter</button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- TABEL -->
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-table me-2"></i>Daftar Pengampu</span>
        <span class="badge bg-secondary"><?= $pengampus->num_rows ?> data</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr>
                <th>#</th><th>Dosen Pengampu</th><th>Mata Kuliah</th>
                <th>Tahun Akademik</th><th>Semester</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php $no=1; while ($r = $pengampus->fetch_assoc()): ?>
            <tr>
                <td class="text-muted small"><?= $no++ ?></td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar-sm flex-shrink-0"><?= strtoupper(substr($r['dosen_nama'],0,1)) ?></div>
                        <div>
                            <div class="fw-600"><?= htmlspecialchars($r['dosen_nama']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($r['nidn'] ?? '') ?></div>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="badge bg-dark rounded-pill me-1"><?= htmlspecialchars($r['kode_mk']) ?></span>
                    <?= htmlspecialchars($r['nama_mk']) ?>
                    <div class="text-muted small"><?= $r['sks'] ?> SKS • Semester <?= $r['semester'] ?></div>
                </td>
                <td><span class="badge badge-semester rounded-pill"><?= htmlspecialchars($r['tahun_akademik']) ?></span></td>
                <td><span class="badge <?= $r['semester_akademik']==='Ganjil'?'bg-primary':'bg-info text-dark' ?> rounded-pill">
                    <?= $r['semester_akademik'] ?>
                </span></td>
                <td>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="act" value="hapus">
                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                data-confirm="Hapus penugasan pengampu ini?">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endwhile; if ($pengampus->num_rows===0): ?>
            <tr><td colspan="6">
                <div class="empty-state"><i class="bi bi-person-badge"></i><p>Belum ada data pengampu.</p></div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH -->
<div class="modal fade" id="modalPengampu" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff;">
                <h5 class="modal-title"><i class="bi bi-person-badge-fill me-2"></i>Tambah Pengampu MK</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="act" value="tambah">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Dosen <span class="text-danger">*</span></label>
                            <select name="dosen_id" class="form-select" required>
                                <option value="">-- Pilih Dosen --</option>
                                <?php $dosens->data_seek(0); while ($d=$dosens->fetch_assoc()): ?>
                                <option value="<?= $d['id'] ?>"><?= htmlspecialchars($d['nama_lengkap']) ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Mata Kuliah <span class="text-danger">*</span></label>
                            <select name="mk_id" class="form-select" required>
                                <option value="">-- Pilih Mata Kuliah --</option>
                                <?php
                                $mks->data_seek(0);
                                $last_s = 0;
                                while ($mk=$mks->fetch_assoc()):
                                    if ($mk['semester']!=$last_s) {
                                        if ($last_s) echo '</optgroup>';
                                        echo '<optgroup label="Semester '.$mk['semester'].'">';
                                        $last_s=$mk['semester'];
                                    }
                                ?>
                                <option value="<?= $mk['id'] ?>"><?= htmlspecialchars($mk['kode_mk'].' — '.$mk['nama_mk']) ?></option>
                                <?php endwhile; if ($last_s) echo '</optgroup>'; ?>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Tahun Akademik <span class="text-danger">*</span></label>
                            <select name="tahun_akademik" class="form-select" required>
                                <?php foreach(['2024/2025','2025/2026','2026/2027'] as $ta): ?>
                                <option value="<?= $ta ?>"><?= $ta ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Semester</label>
                            <select name="semester_akademik" class="form-select">
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="bi bi-save me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'Mata Kuliah';

// ── PROSES FORM ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'simpan') {
        $kode     = clean($_POST['kode_mk'] ?? '');
        $nama     = clean($_POST['nama_mk'] ?? '');
        $sks      = (int)($_POST['sks'] ?? 3);
        $semester = (int)($_POST['semester'] ?? 1);
        $jenis    = in_array($_POST['jenis'], ['Wajib','Pilihan']) ? $_POST['jenis'] : 'Wajib';
        $deskripsi = clean($_POST['deskripsi'] ?? '');
        $id_edit   = (int)($_POST['id'] ?? 0);

        if (empty($kode) || empty($nama)) {
            setFlash('danger', 'Kode dan nama mata kuliah wajib diisi.');
        } elseif ($sks < 1 || $sks > 6) {
            setFlash('danger', 'SKS harus antara 1 dan 6.');
        } elseif ($semester < 1 || $semester > 8) {
            setFlash('danger', 'Semester harus antara 1 dan 8.');
        } else {
            if ($id_edit) {
                $db->query("UPDATE mata_kuliah SET
                    kode_mk='$kode', nama_mk='$nama', sks=$sks, semester=$semester,
                    jenis='$jenis', deskripsi='$deskripsi' WHERE id=$id_edit");
                setFlash('success', 'Mata kuliah berhasil diperbarui.');
            } else {
                $cek = $db->query("SELECT id FROM mata_kuliah WHERE kode_mk='$kode'");
                if ($cek->num_rows > 0) {
                    setFlash('danger', "Kode MK '$kode' sudah digunakan.");
                } else {
                    $uid = $_SESSION['user_id'];
                    $db->query("INSERT INTO mata_kuliah (kode_mk,nama_mk,sks,semester,jenis,deskripsi,created_by)
                        VALUES ('$kode','$nama',$sks,$semester,'$jenis','$deskripsi',$uid)");
                    setFlash('success', 'Mata kuliah berhasil ditambahkan.');
                }
            }
        }
        redirect(APP_URL . '/admin/pages/mata_kuliah.php');
    }

    if ($act === 'hapus') {
        $id_del = (int)($_POST['id'] ?? 0);
        // Cek apakah sudah ada kurikulum
        $cek = $db->query("SELECT COUNT(*) c FROM kurikulum WHERE mk_id=$id_del");
        if ($cek->fetch_assoc()['c'] > 0) {
            setFlash('danger', 'Tidak dapat menghapus: mata kuliah ini sudah memiliki kurikulum.');
        } else {
            $db->query("DELETE FROM mata_kuliah WHERE id=$id_del");
            setFlash('success', 'Mata kuliah berhasil dihapus.');
        }
        redirect(APP_URL . '/admin/pages/mata_kuliah.php');
    }
}

// ── FILTER & QUERY ────────────────────────────────────────────────────────────
$filter_smt   = (int)($_GET['semester'] ?? 0);
$filter_jenis = clean($_GET['jenis'] ?? '');
$search       = clean($_GET['q'] ?? '');

$where_parts = [];
if ($filter_smt)   $where_parts[] = "semester=$filter_smt";
if ($filter_jenis) $where_parts[] = "jenis='$filter_jenis'";
if ($search)       $where_parts[] = "(kode_mk LIKE '%$search%' OR nama_mk LIKE '%$search%')";
$where = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$mks = $db->query("SELECT mk.*,
    (SELECT COUNT(*) FROM kurikulum k WHERE k.mk_id=mk.id) AS total_kur,
    (SELECT COUNT(*) FROM dosen_mk d WHERE d.mk_id=mk.id) AS total_pengampu
    FROM mata_kuliah mk $where ORDER BY mk.semester ASC, mk.kode_mk ASC");

// Total SKS per semester
$sks_per_smt = $db->query("SELECT semester, SUM(sks) total_sks, COUNT(*) total_mk FROM mata_kuliah GROUP BY semester ORDER BY semester");

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-book-fill me-2 text-primary-custom"></i>Manajemen Mata Kuliah</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Mata Kuliah</li>
            </ol></nav>
        </div>
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalMK"
                onclick="prepareAdd()">
            <i class="bi bi-plus-circle-fill me-1"></i>Tambah MK
        </button>
    </div>
</div>

<!-- RINGKASAN SKS PER SEMESTER -->
<div class="row g-2 mb-3">
<?php while ($r = $sks_per_smt->fetch_assoc()): ?>
<div class="col-6 col-sm-4 col-lg-2">
    <div class="card text-center py-2">
        <div class="small text-muted">Semester <?= $r['semester'] ?></div>
        <div class="fw-700" style="font-size:1.2rem;color:var(--primary)"><?= $r['total_sks'] ?> SKS</div>
        <div class="text-muted" style="font-size:0.72rem"><?= $r['total_mk'] ?> MK</div>
    </div>
</div>
<?php endwhile; ?>
</div>

<!-- FILTER -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <div class="input-group" style="max-width:260px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0"
                       placeholder="Cari kode/nama MK..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="semester" class="form-select" style="width:140px;">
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

<!-- TABEL MK -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Daftar Mata Kuliah</span>
        <span class="badge bg-secondary"><?= $mks->num_rows ?> MK</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr>
                <th>#</th><th>Kode</th><th>Nama Mata Kuliah</th>
                <th>SKS</th><th>Semester</th><th>Jenis</th>
                <th>Kurikulum</th><th>Pengampu</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php $no=1; while ($mk = $mks->fetch_assoc()): ?>
            <tr>
                <td class="text-muted small"><?= $no++ ?></td>
                <td><span class="badge bg-dark rounded-pill" style="font-size:0.75rem"><?= htmlspecialchars($mk['kode_mk']) ?></span></td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($mk['nama_mk']) ?></div>
                    <?php if ($mk['deskripsi']): ?>
                    <div class="text-muted small text-truncate" style="max-width:280px"><?= htmlspecialchars($mk['deskripsi']) ?></div>
                    <?php endif; ?>
                </td>
                <td><span class="badge badge-sks rounded-pill"><?= $mk['sks'] ?> SKS</span></td>
                <td><span class="badge badge-semester rounded-pill">Sem <?= $mk['semester'] ?></span></td>
                <td>
                    <span class="badge <?= $mk['jenis']==='Wajib' ? 'bg-primary' : 'bg-info text-dark' ?> rounded-pill">
                        <?= $mk['jenis'] ?>
                    </span>
                </td>
                <td class="text-center">
                    <span class="badge <?= $mk['total_kur']>0 ? 'bg-success' : 'bg-light text-muted' ?>">
                        <?= $mk['total_kur'] ?>
                    </span>
                </td>
                <td class="text-center">
                    <span class="badge <?= $mk['total_pengampu']>0 ? 'bg-info text-dark' : 'bg-light text-muted' ?>">
                        <?= $mk['total_pengampu'] ?>
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary"
                                onclick="prepareEdit(<?= htmlspecialchars(json_encode($mk)) ?>)"
                                data-bs-toggle="modal" data-bs-target="#modalMK" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="act" value="hapus">
                            <input type="hidden" name="id" value="<?= $mk['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                    data-confirm="Hapus mata kuliah <?= htmlspecialchars($mk['kode_mk']) ?>?">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endwhile; if ($mks->num_rows===0): ?>
            <tr><td colspan="9">
                <div class="empty-state"><i class="bi bi-book"></i><p>Tidak ada mata kuliah yang sesuai filter.</p></div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH/EDIT MK -->
<div class="modal fade" id="modalMK" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff;">
                <h5 class="modal-title" id="modalMKTitle"><i class="bi bi-book-fill me-2"></i>Tambah Mata Kuliah</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="act" value="simpan">
                <input type="hidden" name="id" id="mkId" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode MK <span class="text-danger">*</span></label>
                            <input type="text" name="kode_mk" id="mkKode" class="form-control" required
                                   placeholder="cth: IKO401" maxlength="20">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nama Mata Kuliah <span class="text-danger">*</span></label>
                            <input type="text" name="nama_mk" id="mkNama" class="form-control" required
                                   placeholder="Nama lengkap mata kuliah">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">SKS <span class="text-danger">*</span></label>
                            <input type="number" name="sks" id="mkSks" class="form-control" required
                                   min="1" max="6" value="3">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Semester <span class="text-danger">*</span></label>
                            <select name="semester" id="mkSemester" class="form-select" required>
                                <?php for ($s=1;$s<=8;$s++): ?>
                                <option value="<?= $s ?>">Semester <?= $s ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jenis</label>
                            <select name="jenis" id="mkJenis" class="form-select">
                                <option value="Wajib">Wajib</option>
                                <option value="Pilihan">Pilihan</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi Singkat</label>
                            <textarea name="deskripsi" id="mkDeskripsi" class="form-control" rows="3"
                                      placeholder="Deskripsi singkat isi mata kuliah..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom"><i class="bi bi-save me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function prepareAdd() {
    document.getElementById('modalMKTitle').innerHTML = '<i class="bi bi-book-fill me-2"></i>Tambah Mata Kuliah';
    ['mkId','mkKode','mkNama','mkDeskripsi'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('mkSks').value = '3';
    document.getElementById('mkSemester').value = '1';
    document.getElementById('mkJenis').value = 'Wajib';
}
function prepareEdit(mk) {
    document.getElementById('modalMKTitle').innerHTML = '<i class="bi bi-pencil me-2"></i>Edit Mata Kuliah';
    document.getElementById('mkId').value = mk.id;
    document.getElementById('mkKode').value = mk.kode_mk;
    document.getElementById('mkNama').value = mk.nama_mk;
    document.getElementById('mkSks').value = mk.sks;
    document.getElementById('mkSemester').value = mk.semester;
    document.getElementById('mkJenis').value = mk.jenis;
    document.getElementById('mkDeskripsi').value = mk.deskripsi || '';
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

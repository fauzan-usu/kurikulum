<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'Semua Kurikulum';

// ── PROSES PERSETUJUAN ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';
    $kid = (int)($_POST['id'] ?? 0);

    if (in_array($act, ['setujui','revisi','hapus']) && $kid) {
        if ($act === 'setujui') {
            $db->query("UPDATE kurikulum SET status='Disetujui', catatan_admin='' WHERE id=$kid");
            // Notifikasi ke dosen
            $kur = $db->query("SELECT dosen_id, mk_id FROM kurikulum WHERE id=$kid")->fetch_assoc();
            $mk  = $db->query("SELECT nama_mk FROM mata_kuliah WHERE id={$kur['mk_id']}")->fetch_assoc();
            $db->query("INSERT INTO notifikasi (user_id,judul,pesan,link) VALUES
                ({$kur['dosen_id']},'Kurikulum Disetujui',
                'Kurikulum mata kuliah {$mk['nama_mk']} Anda telah disetujui.',
                '/user/pages/kurikulum.php')");
            setFlash('success', 'Kurikulum berhasil disetujui.');
        } elseif ($act === 'revisi') {
            $catatan = clean($_POST['catatan'] ?? '');
            $db->query("UPDATE kurikulum SET status='Revisi', catatan_admin='$catatan' WHERE id=$kid");
            $kur = $db->query("SELECT dosen_id, mk_id FROM kurikulum WHERE id=$kid")->fetch_assoc();
            $mk  = $db->query("SELECT nama_mk FROM mata_kuliah WHERE id={$kur['mk_id']}")->fetch_assoc();
            $db->query("INSERT INTO notifikasi (user_id,judul,pesan,link) VALUES
                ({$kur['dosen_id']},'Kurikulum Perlu Revisi',
                'Kurikulum mata kuliah {$mk['nama_mk']} Anda memerlukan revisi. Catatan: $catatan',
                '/user/pages/kurikulum.php')");
            setFlash('warning', 'Kurikulum dikembalikan untuk revisi.');
        } elseif ($act === 'hapus') {
            $db->query("DELETE FROM kurikulum WHERE id=$kid");
            setFlash('success', 'Kurikulum berhasil dihapus.');
        }
        redirect(APP_URL . '/admin/pages/kurikulum.php');
    }
}

// ── FILTER ────────────────────────────────────────────────────────────────────
$filter_status = clean($_GET['status'] ?? '');
$filter_dosen  = (int)($_GET['dosen_id'] ?? 0);
$search        = clean($_GET['q'] ?? '');

$where = ['1=1'];
if ($filter_status) $where[] = "k.status='$filter_status'";
if ($filter_dosen)  $where[] = "k.dosen_id=$filter_dosen";
if ($search)        $where[] = "(mk.nama_mk LIKE '%$search%' OR mk.kode_mk LIKE '%$search%')";

$kurikulums = $db->query("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, mk.semester,
           u.nama_lengkap AS dosen_nama,
           (SELECT COUNT(*) FROM clo c WHERE c.kurikulum_id=k.id) AS total_clo,
           (SELECT COUNT(*) FROM rps r WHERE r.kurikulum_id=k.id) AS total_rps
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id=mk.id
    JOIN users u ON k.dosen_id=u.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY k.updated_at DESC
");

$dosens = $db->query("SELECT id, nama_lengkap FROM users WHERE role='dosen' ORDER BY nama_lengkap");

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-file-earmark-text-fill me-2 text-primary-custom"></i>Semua Kurikulum</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Kurikulum</li>
            </ol></nav>
        </div>
    </div>
</div>

<!-- FILTER BAR -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <div class="input-group" style="max-width:260px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0"
                       placeholder="Cari MK..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <select name="status" class="form-select" style="width:150px;">
                <option value="">Semua Status</option>
                <?php foreach(['Draft','Diajukan','Disetujui','Revisi'] as $s): ?>
                <option value="<?= $s ?>" <?= $filter_status==$s?'selected':'' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
            <select name="dosen_id" class="form-select" style="width:200px;">
                <option value="">Semua Dosen</option>
                <?php while ($d=$dosens->fetch_assoc()): ?>
                <option value="<?= $d['id'] ?>" <?= $filter_dosen==$d['id']?'selected':'' ?>>
                    <?= htmlspecialchars($d['nama_lengkap']) ?>
                </option>
                <?php endwhile; ?>
            </select>
            <button class="btn btn-outline-primary btn-sm">Filter</button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- TABEL KURIKULUM -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Daftar Kurikulum OBE</span>
        <span class="badge bg-secondary"><?= $kurikulums->num_rows ?> kurikulum</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr>
                <th>#</th><th>Mata Kuliah</th><th>Dosen</th>
                <th>TA</th><th>CLO</th><th>RPS</th>
                <th>Status</th><th>Terakhir Diubah</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php $no=1; while ($k = $kurikulums->fetch_assoc()):
                $sc = ['Draft'=>'status-draft','Diajukan'=>'status-diajukan','Disetujui'=>'status-disetujui','Revisi'=>'status-revisi'];
                $ic = ['Draft'=>'bi-pencil','Diajukan'=>'bi-send','Disetujui'=>'bi-check-circle','Revisi'=>'bi-arrow-counterclockwise'];
            ?>
            <tr>
                <td class="text-muted small"><?= $no++ ?></td>
                <td>
                    <div class="fw-600"><?= htmlspecialchars($k['kode_mk']) ?> — <?= htmlspecialchars($k['nama_mk']) ?></div>
                    <div class="text-muted small"><?= $k['sks'] ?> SKS • Semester <?= $k['semester'] ?></div>
                </td>
                <td class="small"><?= htmlspecialchars($k['dosen_nama']) ?></td>
                <td>
                    <div class="small"><?= htmlspecialchars($k['tahun_akademik']) ?></div>
                    <div class="text-muted" style="font-size:0.72rem"><?= $k['semester_akademik'] ?></div>
                </td>
                <td class="text-center"><span class="badge bg-info text-dark"><?= $k['total_clo'] ?></span></td>
                <td class="text-center"><span class="badge bg-secondary"><?= $k['total_rps'] ?>/16</span></td>
                <td>
                    <span class="badge <?= $sc[$k['status']] ?> rounded-pill">
                        <i class="bi <?= $ic[$k['status']] ?> me-1"></i><?= $k['status'] ?>
                    </span>
                </td>
                <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($k['updated_at'])) ?></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                        <a href="<?= APP_URL ?>/admin/pages/kurikulum_detail.php?id=<?= $k['id'] ?>"
                           class="btn btn-sm btn-outline-primary" title="Lihat Detail">
                            <i class="bi bi-eye"></i>
                        </a>
                        <?php if ($k['status'] === 'Diajukan'): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="act" value="setujui">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-success" title="Setujui"
                                    data-confirm="Setujui kurikulum ini?">
                                <i class="bi bi-check-lg"></i>
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-warning"
                                onclick="showRevisiModal(<?= $k['id'] ?>)" title="Minta Revisi">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </button>
                        <?php endif; ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="act" value="hapus">
                            <input type="hidden" name="id" value="<?= $k['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                    data-confirm="Hapus kurikulum ini beserta semua data CLO dan RPS?">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endwhile; if ($kurikulums->num_rows===0): ?>
            <tr><td colspan="9">
                <div class="empty-state"><i class="bi bi-file-earmark-x"></i><p>Tidak ada kurikulum yang sesuai filter.</p></div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL REVISI -->
<div class="modal fade" id="modalRevisi" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning">
                <h5 class="modal-title"><i class="bi bi-arrow-counterclockwise me-2"></i>Minta Revisi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="act" value="revisi">
                <input type="hidden" name="id" id="revisiId" value="">
                <div class="modal-body p-4">
                    <label class="form-label fw-600">Catatan untuk Dosen <span class="text-danger">*</span></label>
                    <textarea name="catatan" class="form-control" rows="4" required
                              placeholder="Tuliskan bagian yang perlu direvisi secara spesifik..."></textarea>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning fw-600">
                        <i class="bi bi-send me-1"></i>Kirim Catatan Revisi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function showRevisiModal(id) {
    document.getElementById('revisiId').value = id;
    new bootstrap.Modal(document.getElementById('modalRevisi')).show();
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

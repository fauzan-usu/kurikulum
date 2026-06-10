<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'PLO / CPL Program';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'simpan') {
        $kode      = clean($_POST['kode'] ?? '');
        $deskripsi = clean($_POST['deskripsi'] ?? '');
        $kategori  = clean($_POST['kategori'] ?? '');
        $id_edit   = (int)($_POST['id'] ?? 0);
        $valid_kat = ['Sikap','Pengetahuan','Keterampilan Umum','Keterampilan Khusus'];

        if (empty($kode) || empty($deskripsi) || !in_array($kategori, $valid_kat)) {
            setFlash('danger', 'Semua field wajib diisi dengan benar.');
        } else {
            $uid = $_SESSION['user_id'];
            if ($id_edit) {
                $db->query("UPDATE plo SET kode='$kode', deskripsi='$deskripsi', kategori='$kategori' WHERE id=$id_edit");
                setFlash('success', 'PLO berhasil diperbarui.');
            } else {
                $cek = $db->query("SELECT id FROM plo WHERE kode='$kode'");
                if ($cek->num_rows > 0) {
                    setFlash('danger', "Kode PLO '$kode' sudah ada.");
                } else {
                    $db->query("INSERT INTO plo (kode, deskripsi, kategori, created_by) VALUES ('$kode','$deskripsi','$kategori',$uid)");
                    setFlash('success', 'PLO berhasil ditambahkan.');
                }
            }
        }
        redirect(APP_URL . '/admin/pages/plo.php');
    }

    if ($act === 'hapus') {
        $id_del = (int)($_POST['id'] ?? 0);
        $cek = $db->query("SELECT COUNT(*) c FROM pemetaan_clo_plo WHERE plo_id=$id_del");
        if ($cek->fetch_assoc()['c'] > 0) {
            setFlash('danger', 'Tidak dapat menghapus: PLO ini sudah digunakan dalam pemetaan kurikulum.');
        } else {
            $db->query("DELETE FROM plo WHERE id=$id_del");
            setFlash('success', 'PLO berhasil dihapus.');
        }
        redirect(APP_URL . '/admin/pages/plo.php');
    }
}

$plos = $db->query("SELECT p.*,
    (SELECT COUNT(*) FROM pemetaan_clo_plo m WHERE m.plo_id=p.id) AS total_mapping
    FROM plo p ORDER BY p.kategori, p.kode");

// Hitung per kategori
$per_kat = $db->query("SELECT kategori, COUNT(*) cnt FROM plo GROUP BY kategori");

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-trophy-fill me-2 text-primary-custom"></i>Program Learning Outcomes (PLO/CPL)</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">PLO / CPL Program</li>
            </ol></nav>
        </div>
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalPLO"
                onclick="prepareAdd()">
            <i class="bi bi-plus-circle-fill me-1"></i>Tambah PLO
        </button>
    </div>
</div>

<!-- INFO KATEGORI -->
<div class="row g-2 mb-3">
<?php
$kat_colors = ['Sikap'=>'#1e3a5f','Pengetahuan'=>'#0891b2','Keterampilan Umum'=>'#7c3aed','Keterampilan Khusus'=>'#b45309'];
$kat_icons  = ['Sikap'=>'bi-heart-fill','Pengetahuan'=>'bi-lightbulb-fill','Keterampilan Umum'=>'bi-people-fill','Keterampilan Khusus'=>'bi-gear-fill'];
while ($r = $per_kat->fetch_assoc()):
    $c = $kat_colors[$r['kategori']] ?? '#666';
    $ic = $kat_icons[$r['kategori']] ?? 'bi-star';
?>
<div class="col-6 col-md-3">
    <div class="stat-card">
        <div class="stat-icon mb-2" style="background:<?= $c ?>22;color:<?= $c ?>">
            <i class="bi <?= $ic ?>"></i>
        </div>
        <div class="stat-value"><?= $r['cnt'] ?></div>
        <div class="stat-label"><?= htmlspecialchars($r['kategori']) ?></div>
    </div>
</div>
<?php endwhile; ?>
</div>

<!-- TABEL PLO -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-list-check me-2"></i>Daftar PLO / Capaian Pembelajaran Lulusan</span>
        <span class="badge bg-secondary"><?= $plos->num_rows ?> PLO</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr>
                <th>#</th><th>Kode</th><th>Kategori</th><th>Deskripsi PLO</th><th>Digunakan</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php
            $no = 1;
            $plos->data_seek(0);
            $last_kat = '';
            while ($p = $plos->fetch_assoc()):
                $c = $kat_colors[$p['kategori']] ?? '#666';
            ?>
            <tr>
                <td class="text-muted small"><?= $no++ ?></td>
                <td><span class="badge rounded-pill fw-700" style="background:<?= $c ?>22;color:<?= $c ?>"><?= htmlspecialchars($p['kode']) ?></span></td>
                <td>
                    <span class="badge rounded-pill" style="background:<?= $c ?>15;color:<?= $c ?>;font-size:0.72rem">
                        <i class="<?= $kat_icons[$p['kategori']] ?? '' ?> me-1"></i>
                        <?= htmlspecialchars($p['kategori']) ?>
                    </span>
                </td>
                <td style="max-width:400px"><?= htmlspecialchars($p['deskripsi']) ?></td>
                <td class="text-center">
                    <span class="badge <?= $p['total_mapping']>0 ? 'bg-success' : 'bg-light text-muted' ?>">
                        <?= $p['total_mapping'] ?> CLO
                    </span>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary"
                                onclick="prepareEdit(<?= htmlspecialchars(json_encode($p)) ?>)"
                                data-bs-toggle="modal" data-bs-target="#modalPLO">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="act" value="hapus">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                    data-confirm="Hapus PLO <?= htmlspecialchars($p['kode']) ?>?">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- PANDUAN OBE -->
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-info-circle me-2 text-primary-custom"></i>Panduan Kategori PLO (KKNI/SN-Dikti)</div>
    <div class="card-body">
        <div class="row g-3">
            <?php
            $panduan = [
                'Sikap' => ['#1e3a5f','bi-heart-fill','Berisi nilai-nilai moral, etika, dan sikap yang harus dimiliki lulusan. Contoh: religius, integritas, tanggung jawab sosial, kepedulian lingkungan.'],
                'Pengetahuan' => ['#0891b2','bi-lightbulb-fill','Berisi penguasaan konsep, teori, prinsip ilmiah dalam bidang studi. Contoh: menguasai konsep algoritma, basis data, jaringan komputer.'],
                'Keterampilan Umum' => ['#7c3aed','bi-people-fill','Berisi kemampuan kerja umum yang berlaku lintas profesi. Contoh: kemampuan komunikasi, kerja tim, belajar mandiri, menulis laporan ilmiah.'],
                'Keterampilan Khusus' => ['#b45309','bi-gear-fill','Berisi kemampuan kerja spesifik yang diturunkan dari bidang ilmu. Contoh: mengembangkan perangkat lunak, merancang arsitektur sistem, membangun model ML.'],
            ];
            foreach ($panduan as $nama => [$c, $ic, $desc]):
            ?>
            <div class="col-md-6">
                <div class="d-flex gap-3 p-3 rounded" style="background:<?= $c ?>0d;border:1px solid <?= $c ?>22">
                    <div style="width:36px;height:36px;border-radius:8px;background:<?= $c ?>22;color:<?= $c ?>;
                                display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="bi <?= $ic ?>"></i>
                    </div>
                    <div>
                        <div class="fw-700 small" style="color:<?= $c ?>"><?= $nama ?></div>
                        <div class="text-muted" style="font-size:0.78rem;line-height:1.5"><?= $desc ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- MODAL PLO -->
<div class="modal fade" id="modalPLO" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff;">
                <h5 class="modal-title" id="modalPLOTitle"><i class="bi bi-trophy-fill me-2"></i>Tambah PLO</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="act" value="simpan">
                <input type="hidden" name="id" id="ploId" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode PLO <span class="text-danger">*</span></label>
                            <input type="text" name="kode" id="ploKode" class="form-control" required
                                   placeholder="cth: PLO-1" maxlength="20">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Kategori <span class="text-danger">*</span></label>
                            <select name="kategori" id="ploKategori" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <option value="Sikap">Sikap</option>
                                <option value="Pengetahuan">Pengetahuan</option>
                                <option value="Keterampilan Umum">Keterampilan Umum</option>
                                <option value="Keterampilan Khusus">Keterampilan Khusus</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi PLO <span class="text-danger">*</span></label>
                            <textarea name="deskripsi" id="ploDeskripsi" class="form-control" rows="4" required
                                      placeholder="Tuliskan capaian pembelajaran lulusan secara spesifik dan terukur..."></textarea>
                            <div class="form-text">Gunakan kata kerja operasional yang terukur sesuai Taksonomi Bloom.</div>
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
    document.getElementById('modalPLOTitle').innerHTML = '<i class="bi bi-trophy-fill me-2"></i>Tambah PLO Baru';
    ['ploId','ploKode','ploDeskripsi'].forEach(id => document.getElementById(id).value = '');
    document.getElementById('ploKategori').value = '';
}
function prepareEdit(p) {
    document.getElementById('modalPLOTitle').innerHTML = '<i class="bi bi-pencil me-2"></i>Edit PLO';
    document.getElementById('ploId').value = p.id;
    document.getElementById('ploKode').value = p.kode;
    document.getElementById('ploDeskripsi').value = p.deskripsi;
    document.getElementById('ploKategori').value = p.kategori;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

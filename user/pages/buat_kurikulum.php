<?php
require_once __DIR__ . '/../../config/database.php';
requireLogin();
if (isAdmin()) redirect(APP_URL . '/admin/index.php');

$db  = getDB();
$uid = $_SESSION['user_id'];
$page_title = 'Buat Kurikulum OBE';

// Daftar MK yang bisa dipilih dosen ini ATAU semua MK jika belum ada pengampu
$mk_preselect = (int)($_GET['mk_id'] ?? 0);

// Ambil semua MK (dosen boleh membuat kurikulum untuk MK yang belum ada di dosen_mk juga)
$all_mks = $db->query("SELECT * FROM mata_kuliah ORDER BY semester, kode_mk");
// PLO
$all_plos = $db->query("SELECT * FROM plo ORDER BY kategori, kode");

// Tahun akademik options
$ta_options = ['2024/2025','2025/2026','2026/2027'];

// ── PROSES SIMPAN KURIKULUM ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'simpan_kurikulum') {
    $mk_id   = (int)($_POST['mk_id'] ?? 0);
    $ta      = clean($_POST['tahun_akademik'] ?? '');
    $smt_ak  = in_array($_POST['semester_akademik'],['Ganjil','Genap']) ? $_POST['semester_akademik'] : 'Ganjil';
    $deskripsi_mk   = clean($_POST['deskripsi_mk'] ?? '');
    $tujuan_mk      = clean($_POST['tujuan_mk'] ?? '');
    $metode         = clean($_POST['metode_pembelajaran'] ?? '');
    $media          = clean($_POST['media_pembelajaran'] ?? '');
    $referensi      = clean($_POST['referensi'] ?? '');

    if (!$mk_id) {
        setFlash('danger', 'Pilih mata kuliah terlebih dahulu.');
        redirect(APP_URL . '/user/pages/buat_kurikulum.php');
    }

    // Cek duplikasi
    $cek = $db->query("SELECT id FROM kurikulum WHERE mk_id=$mk_id AND dosen_id=$uid AND tahun_akademik='$ta'");
    if ($cek->num_rows > 0) {
        setFlash('danger', 'Kurikulum untuk MK ini pada tahun akademik tersebut sudah ada. Silakan edit yang sudah ada.');
        redirect(APP_URL . '/user/pages/kurikulum.php');
    }

    $db->query("INSERT INTO kurikulum
        (mk_id,dosen_id,tahun_akademik,semester_akademik,deskripsi_mk,tujuan_mk,metode_pembelajaran,media_pembelajaran,referensi,status)
        VALUES ($mk_id,$uid,'$ta','$smt_ak','$deskripsi_mk','$tujuan_mk','$metode','$media','$referensi','Draft')");

    $new_id = $db->insert_id;
    setFlash('success', 'Kurikulum berhasil dibuat. Lanjutkan mengisi CLO.');
    redirect(APP_URL . '/user/pages/edit_kurikulum.php?id=' . $new_id . '&step=2');
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-plus-circle-fill me-2 text-primary-custom"></i>Buat Kurikulum OBE Baru</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/user/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Buat Kurikulum</li>
            </ol></nav>
        </div>
    </div>
</div>

<!-- STEP INDICATOR -->
<div class="progress-steps mb-4">
    <div class="step active">
        <div class="step-circle">1</div>
        <span class="step-label">Info Dasar</span>
    </div>
    <div class="step">
        <div class="step-circle">2</div>
        <span class="step-label">CLO</span>
    </div>
    <div class="step">
        <div class="step-circle">3</div>
        <span class="step-label">Petakan PLO</span>
    </div>
    <div class="step">
        <div class="step-circle">4</div>
        <span class="step-label">RPS</span>
    </div>
    <div class="step">
        <div class="step-circle">5</div>
        <span class="step-label">Penilaian</span>
    </div>
    <div class="step">
        <div class="step-circle">6</div>
        <span class="step-label">Selesai</span>
    </div>
</div>

<form method="POST" id="formKurikulum">
    <input type="hidden" name="act" value="simpan_kurikulum">

    <!-- STEP 1: Pilih MK & Info Dasar -->
    <div class="form-section">
        <div class="form-section-title"><i class="bi bi-book-fill"></i>Langkah 1: Informasi Dasar Mata Kuliah</div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Pilih Mata Kuliah <span class="text-danger">*</span></label>
                <select name="mk_id" id="mkSelect" class="form-select" required onchange="loadMkInfo(this.value)">
                    <option value="">-- Pilih Mata Kuliah --</option>
                    <?php
                    $semester_group = 0;
                    while ($mk = $all_mks->fetch_assoc()):
                        if ($mk['semester'] != $semester_group) {
                            if ($semester_group) echo '</optgroup>';
                            echo '<optgroup label="Semester ' . $mk['semester'] . '">';
                            $semester_group = $mk['semester'];
                        }
                    ?>
                    <option value="<?= $mk['id'] ?>"
                            data-sks="<?= $mk['sks'] ?>"
                            data-smt="<?= $mk['semester'] ?>"
                            data-desc="<?= htmlspecialchars($mk['deskripsi'] ?? '') ?>"
                            <?= $mk_preselect==$mk['id']?'selected':'' ?>>
                        <?= htmlspecialchars($mk['kode_mk']) ?> — <?= htmlspecialchars($mk['nama_mk']) ?>
                    </option>
                    <?php endwhile; if ($semester_group) echo '</optgroup>'; ?>
                </select>
            </div>

            <!-- Info MK yang terpilih -->
            <div class="col-md-6">
                <div id="mkInfoBox" class="p-3 rounded" style="background:#f0f4ff;border:1px solid #c7d2fe;display:none">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="text-muted" style="font-size:0.7rem">SKS</div>
                            <div class="fw-700 text-primary" id="mkSksInfo">-</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted" style="font-size:0.7rem">Semester</div>
                            <div class="fw-700 text-primary" id="mkSmtInfo">-</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted" style="font-size:0.7rem">Status</div>
                            <div class="fw-700 text-success" style="font-size:0.8rem">Tersedia</div>
                        </div>
                    </div>
                    <div id="mkDescInfo" class="text-muted mt-2" style="font-size:0.78rem"></div>
                </div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Tahun Akademik <span class="text-danger">*</span></label>
                <select name="tahun_akademik" class="form-select" required>
                    <?php foreach($ta_options as $ta): ?>
                    <option value="<?= $ta ?>"><?= $ta ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Semester Akademik <span class="text-danger">*</span></label>
                <select name="semester_akademik" class="form-select" required>
                    <option value="Ganjil">Ganjil</option>
                    <option value="Genap">Genap</option>
                </select>
            </div>

            <div class="col-12">
                <label class="form-label">Deskripsi Mata Kuliah</label>
                <textarea name="deskripsi_mk" class="form-control" rows="3" id="deskripsiMK"
                          placeholder="Uraian singkat tentang lingkup, relevansi, dan konten mata kuliah..."></textarea>
            </div>

            <div class="col-12">
                <label class="form-label">Tujuan Mata Kuliah <span class="text-danger">*</span></label>
                <textarea name="tujuan_mk" class="form-control" rows="3" required
                          placeholder="Setelah menyelesaikan mata kuliah ini, mahasiswa mampu..."></textarea>
                <div class="form-text">Gunakan kata kerja operasional yang terukur. Contoh: menganalisis, mengimplementasikan, mengevaluasi.</div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Metode Pembelajaran</label>
                <textarea name="metode_pembelajaran" class="form-control" rows="2"
                          placeholder="Ceramah, diskusi, praktikum, studi kasus, proyek..."></textarea>
            </div>

            <div class="col-md-6">
                <label class="form-label">Media Pembelajaran</label>
                <textarea name="media_pembelajaran" class="form-control" rows="2"
                          placeholder="Laptop, proyektor, e-learning, Python, dll..."></textarea>
            </div>

            <div class="col-12">
                <label class="form-label">Referensi / Pustaka</label>
                <textarea name="referensi" class="form-control" rows="4"
                          placeholder="Format APA 7th Edition:&#10;1. Nama, A. (tahun). Judul. Penerbit.&#10;2. ..."></textarea>
                <div class="form-text">Masukkan minimal 3 referensi utama. Gunakan format APA edisi ke-7.</div>
            </div>
        </div>
    </div>

    <!-- TOMBOL -->
    <div class="d-flex justify-content-between align-items-center">
        <a href="<?= APP_URL ?>/user/index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
        <button type="submit" class="btn btn-primary-custom px-4">
            Simpan & Lanjut ke CLO <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </div>
</form>

<!-- INFO OBE DI BAWAH FORM -->
<div class="card mt-4">
    <div class="card-header"><i class="bi bi-book me-2 text-primary-custom"></i>Panduan PLO Program — Referensi Anda</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-custom mb-0">
                <thead><tr><th>Kode</th><th>Kategori</th><th>Deskripsi PLO</th></tr></thead>
                <tbody>
                <?php
                $all_plos->data_seek(0);
                while ($p=$all_plos->fetch_assoc()):
                    $kat_c=['Sikap'=>'#1e3a5f','Pengetahuan'=>'#0891b2','Keterampilan Umum'=>'#7c3aed','Keterampilan Khusus'=>'#b45309'];
                    $c = $kat_c[$p['kategori']] ?? '#666';
                ?>
                <tr>
                    <td><span class="badge rounded-pill fw-700" style="background:<?= $c ?>22;color:<?= $c ?>"><?= htmlspecialchars($p['kode']) ?></span></td>
                    <td><span class="badge rounded-pill" style="background:<?= $c ?>15;color:<?= $c ?>;font-size:0.7rem"><?= $p['kategori'] ?></span></td>
                    <td style="font-size:0.83rem"><?= htmlspecialchars($p['deskripsi']) ?></td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function loadMkInfo(mkId) {
    const sel = document.getElementById('mkSelect');
    const opt = sel.options[sel.selectedIndex];
    const box = document.getElementById('mkInfoBox');

    if (!mkId) { box.style.display='none'; return; }

    document.getElementById('mkSksInfo').textContent = opt.dataset.sks + ' SKS';
    document.getElementById('mkSmtInfo').textContent = 'Semester ' + opt.dataset.smt;
    document.getElementById('mkDescInfo').textContent = opt.dataset.desc || '';
    box.style.display = 'block';

    // Auto-fill deskripsi dari data MK
    const deskEl = document.getElementById('deskripsiMK');
    if (opt.dataset.desc && !deskEl.value) {
        deskEl.value = opt.dataset.desc;
    }
}

// Trigger jika ada preselect
document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('mkSelect');
    if (sel.value) loadMkInfo(sel.value);
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

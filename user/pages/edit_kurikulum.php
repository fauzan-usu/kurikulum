<?php
require_once __DIR__ . '/../../config/database.php';
requireLogin();
if (isAdmin()) redirect(APP_URL . '/admin/index.php');

$db  = getDB();
$uid = $_SESSION['user_id'];
$kid = (int)($_GET['id'] ?? 0);
$step = (int)($_GET['step'] ?? 1);

if (!$kid) redirect(APP_URL . '/user/pages/kurikulum.php');

// Ambil kurikulum — pastikan milik user ini
$kur = $db->query("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, mk.semester
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id=mk.id
    WHERE k.id=$kid AND k.dosen_id=$uid
")->fetch_assoc();

if (!$kur) { setFlash('danger','Kurikulum tidak ditemukan atau bukan milik Anda.'); redirect(APP_URL.'/user/pages/kurikulum.php'); }

$page_title = 'Edit Kurikulum — ' . $kur['kode_mk'];
$all_plos = $db->query("SELECT * FROM plo ORDER BY kode");

// ── PROSES POST ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    // UPDATE INFO DASAR
    if ($act === 'update_info') {
        $deskripsi_mk = clean($_POST['deskripsi_mk'] ?? '');
        $tujuan_mk    = clean($_POST['tujuan_mk'] ?? '');
        $metode       = clean($_POST['metode_pembelajaran'] ?? '');
        $media        = clean($_POST['media_pembelajaran'] ?? '');
        $referensi    = clean($_POST['referensi'] ?? '');
        $ta           = clean($_POST['tahun_akademik'] ?? '');
        $smt_ak       = clean($_POST['semester_akademik'] ?? '');
        $db->query("UPDATE kurikulum SET
            deskripsi_mk='$deskripsi_mk', tujuan_mk='$tujuan_mk',
            metode_pembelajaran='$metode', media_pembelajaran='$media',
            referensi='$referensi', tahun_akademik='$ta', semester_akademik='$smt_ak'
            WHERE id=$kid AND dosen_id=$uid");
        setFlash('success','Informasi dasar berhasil disimpan.');
        redirect(APP_URL."/user/pages/edit_kurikulum.php?id=$kid&step=2");
    }

    // SIMPAN CLO
    if ($act === 'simpan_clo') {
        $kode_clo    = $_POST['kode_clo'] ?? [];
        $desk_clo    = $_POST['deskripsi_clo'] ?? [];
        $bloom_clo   = $_POST['bloom_clo'] ?? [];
        $bobot_clo   = $_POST['bobot_clo'] ?? [];
        $clo_ids_up  = $_POST['clo_id'] ?? []; // id untuk update, 0 untuk baru

        $total_bobot = array_sum(array_map('floatval', $bobot_clo));

        if (count($kode_clo) === 0) {
            setFlash('danger','Minimal harus ada 1 CLO.');
        } else {
            // Hapus CLO yang sudah ada, lalu insert ulang
            $db->query("DELETE FROM clo WHERE kurikulum_id=$kid");
            foreach ($kode_clo as $i => $kode) {
                $kode  = $db->real_escape_string(trim($kode));
                $desk  = $db->real_escape_string(trim($desk_clo[$i] ?? ''));
                $bloom = $db->real_escape_string($bloom_clo[$i] ?? 'C2-Memahami');
                $bobot = (float)($bobot_clo[$i] ?? 0);
                if ($kode && $desk) {
                    $db->query("INSERT INTO clo (kurikulum_id,kode,deskripsi,tingkat_bloom,bobot_penilaian)
                        VALUES ($kid,'$kode','$desk','$bloom',$bobot)");
                }
            }
            setFlash('success','CLO berhasil disimpan.');
            redirect(APP_URL."/user/pages/edit_kurikulum.php?id=$kid&step=3");
        }
    }

    // SIMPAN PEMETAAN CLO-PLO
    if ($act === 'simpan_pemetaan') {
        // Hapus semua pemetaan CLO milik kurikulum ini
        $db->query("DELETE m FROM pemetaan_clo_plo m
            JOIN clo c ON m.clo_id=c.id WHERE c.kurikulum_id=$kid");

        $mappings = $_POST['mapping'] ?? []; // format: mapping[clo_id][plo_id] = level
        foreach ($mappings as $clo_id => $plo_map) {
            $clo_id = (int)$clo_id;
            foreach ($plo_map as $plo_id => $level) {
                $plo_id = (int)$plo_id;
                $level  = $db->real_escape_string($level);
                if ($level && $clo_id && $plo_id) {
                    $db->query("INSERT IGNORE INTO pemetaan_clo_plo (clo_id,plo_id,level_kontribusi)
                        VALUES ($clo_id,$plo_id,'$level')");
                }
            }
        }
        setFlash('success','Pemetaan CLO-PLO berhasil disimpan.');
        redirect(APP_URL."/user/pages/edit_kurikulum.php?id=$kid&step=4");
    }

    // SIMPAN RPS
    if ($act === 'simpan_rps') {
        $db->query("DELETE FROM rps WHERE kurikulum_id=$kid");
        $prtm    = $_POST['pertemuan_ke'] ?? [];
        $kemamp  = $_POST['kemampuan_akhir'] ?? [];
        $bahan   = $_POST['bahan_kajian'] ?? [];
        $metode  = $_POST['metode_rps'] ?? [];
        $waktu   = $_POST['waktu_menit'] ?? [];
        $bobot_r = $_POST['bobot_rps'] ?? [];
        $pengal  = $_POST['pengalaman_belajar'] ?? [];

        foreach ($prtm as $i => $p) {
            $p  = (int)$p;
            $ka = $db->real_escape_string($kemamp[$i] ?? '');
            $bk = $db->real_escape_string($bahan[$i] ?? '');
            $mt = $db->real_escape_string($metode[$i] ?? '');
            $wk = (int)($waktu[$i] ?? 150);
            $bv = (float)($bobot_r[$i] ?? 0);
            $pb = $db->real_escape_string($pengal[$i] ?? '');
            if ($p && $ka) {
                $db->query("INSERT INTO rps (kurikulum_id,pertemuan_ke,kemampuan_akhir,bahan_kajian,metode,waktu_menit,bobot_nilai,pengalaman_belajar)
                    VALUES ($kid,$p,'$ka','$bk','$mt',$wk,$bv,'$pb')");
            }
        }
        setFlash('success','RPS berhasil disimpan.');
        redirect(APP_URL."/user/pages/edit_kurikulum.php?id=$kid&step=5");
    }

    // SIMPAN KOMPONEN PENILAIAN
    if ($act === 'simpan_komponen') {
        $db->query("DELETE FROM komponen_penilaian WHERE kurikulum_id=$kid");
        $nama_k  = $_POST['nama_komponen'] ?? [];
        $jenis_k = $_POST['jenis_komponen'] ?? [];
        $bobot_k = $_POST['bobot_komponen'] ?? [];
        $clo_k   = $_POST['clo_komponen'] ?? [];

        foreach ($nama_k as $i => $nm) {
            $nm  = $db->real_escape_string(trim($nm));
            $jn  = $db->real_escape_string($jenis_k[$i] ?? 'Tugas');
            $bk  = (float)($bobot_k[$i] ?? 0);
            $ck  = (int)($clo_k[$i] ?? 0);
            $ck_sql = $ck ? $ck : 'NULL';
            if ($nm) {
                $db->query("INSERT INTO komponen_penilaian (kurikulum_id,nama_komponen,jenis,bobot,clo_id)
                    VALUES ($kid,'$nm','$jn',$bk,$ck_sql)");
            }
        }
        // Ubah status jika masih Draft
        if ($kur['status'] === 'Draft') {
            $db->query("UPDATE kurikulum SET status='Draft' WHERE id=$kid");
        }
        setFlash('success','Komponen penilaian berhasil disimpan. Kurikulum siap diajukan.');
        redirect(APP_URL."/user/pages/edit_kurikulum.php?id=$kid&step=6");
    }

    // AJUKAN KE ADMIN
    if ($act === 'ajukan') {
        $db->query("UPDATE kurikulum SET status='Diajukan', updated_at=NOW() WHERE id=$kid AND dosen_id=$uid");
        // Notif ke semua admin
        $admins = $db->query("SELECT id FROM users WHERE role='admin'");
        while ($a = $admins->fetch_assoc()) {
            $db->query("INSERT INTO notifikasi (user_id,judul,pesan,link) VALUES
                ({$a['id']},'Kurikulum Baru Diajukan',
                'Kurikulum {$kur['kode_mk']} - {$kur['nama_mk']} oleh {$_SESSION['nama']} menunggu review.',
                '/admin/pages/kurikulum.php')");
        }
        setFlash('success','Kurikulum berhasil diajukan ke administrator untuk review.');
        redirect(APP_URL."/user/pages/kurikulum.php");
    }
}

// ── DATA UNTUK VIEW ───────────────────────────────────────────────────────────
$clos    = $db->query("SELECT * FROM clo WHERE kurikulum_id=$kid ORDER BY kode");
$clo_arr = [];
while ($c = $clos->fetch_assoc()) $clo_arr[] = $c;

$mapping_existing = [];
$raw_map = $db->query("SELECT m.* FROM pemetaan_clo_plo m
    JOIN clo c ON m.clo_id=c.id WHERE c.kurikulum_id=$kid");
while ($r = $raw_map->fetch_assoc()) $mapping_existing[$r['clo_id']][$r['plo_id']] = $r['level_kontribusi'];

$rps_arr = [];
$rps_res = $db->query("SELECT * FROM rps WHERE kurikulum_id=$kid ORDER BY pertemuan_ke");
while ($r = $rps_res->fetch_assoc()) $rps_arr[$r['pertemuan_ke']] = $r;

$komponen_arr = [];
$komp_res = $db->query("SELECT * FROM komponen_penilaian WHERE kurikulum_id=$kid ORDER BY id");
while ($k = $komp_res->fetch_assoc()) $komponen_arr[] = $k;

$plo_arr = [];
$all_plos->data_seek(0);
while ($p = $all_plos->fetch_assoc()) $plo_arr[] = $p;

$ta_options = ['2024/2025','2025/2026','2026/2027'];
$bloom_options = ['C1-Mengingat','C2-Memahami','C3-Menerapkan','C4-Menganalisis','C5-Mengevaluasi','C6-Mencipta'];

include __DIR__ . '/../../includes/header.php';
?>

<!-- HEADER -->
<div class="page-header">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h1><i class="bi bi-pencil-fill me-2 text-primary-custom"></i>
                Edit Kurikulum: <?= htmlspecialchars($kur['kode_mk']) ?>
            </h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/user/index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/user/pages/kurikulum.php">Kurikulum</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol></nav>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php
            $sc=['Draft'=>'status-draft','Diajukan'=>'status-diajukan','Disetujui'=>'status-disetujui','Revisi'=>'status-revisi'];
            ?>
            <span class="badge <?= $sc[$kur['status']] ?> px-3 py-2" style="font-size:0.85rem"><?= $kur['status'] ?></span>
            <a href="<?= APP_URL ?>/user/pages/kurikulum.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>
</div>

<!-- CATATAN REVISI -->
<?php if ($kur['status']==='Revisi' && $kur['catatan_admin']): ?>
<div class="alert alert-warning d-flex gap-2 mb-3">
    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
    <div>
        <strong>Catatan Admin untuk Revisi:</strong><br>
        <?= nl2br(htmlspecialchars($kur['catatan_admin'])) ?>
    </div>
</div>
<?php endif; ?>

<!-- STEP NAV (sebagai tabs) -->
<ul class="nav nav-tabs mb-3" id="stepTabs">
    <?php
    $steps = ['Info Dasar','CLO','Petakan PLO','RPS','Penilaian','Selesai'];
    foreach ($steps as $i => $s_name):
        $s_num = $i + 1;
        $active = $step === $s_num ? 'active' : '';
        $done   = $step > $s_num ? 'text-success' : '';
    ?>
    <li class="nav-item">
        <a class="nav-link <?= $active ?> <?= $done ?>" href="?id=<?= $kid ?>&step=<?= $s_num ?>">
            <?php if ($step > $s_num): ?><i class="bi bi-check-circle-fill text-success me-1"></i><?php endif; ?>
            <?= $s_name ?>
        </a>
    </li>
    <?php endforeach; ?>
</ul>

<!-- ================================================================ -->
<!-- STEP 1: INFO DASAR -->
<!-- ================================================================ -->
<?php if ($step === 1): ?>
<form method="POST">
    <input type="hidden" name="act" value="update_info">
    <div class="form-section">
        <div class="form-section-title"><i class="bi bi-info-circle-fill"></i>Informasi Dasar Mata Kuliah</div>
        <div class="card mb-2 bg-light border-0 p-3">
            <div class="row text-center g-2">
                <div class="col-4"><div class="text-muted small">Mata Kuliah</div><div class="fw-700"><?= htmlspecialchars($kur['kode_mk'].' — '.$kur['nama_mk']) ?></div></div>
                <div class="col-4"><div class="text-muted small">SKS</div><div class="fw-700"><?= $kur['sks'] ?> SKS</div></div>
                <div class="col-4"><div class="text-muted small">Semester</div><div class="fw-700">Semester <?= $kur['semester'] ?></div></div>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Tahun Akademik</label>
                <select name="tahun_akademik" class="form-select">
                    <?php foreach($ta_options as $ta): ?>
                    <option value="<?= $ta ?>" <?= $kur['tahun_akademik']==$ta?'selected':'' ?>><?= $ta ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Semester Akademik</label>
                <select name="semester_akademik" class="form-select">
                    <option value="Ganjil" <?= $kur['semester_akademik']=='Ganjil'?'selected':'' ?>>Ganjil</option>
                    <option value="Genap" <?= $kur['semester_akademik']=='Genap'?'selected':'' ?>>Genap</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Deskripsi Mata Kuliah</label>
                <textarea name="deskripsi_mk" class="form-control" rows="3"><?= htmlspecialchars($kur['deskripsi_mk'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Tujuan Mata Kuliah <span class="text-danger">*</span></label>
                <textarea name="tujuan_mk" class="form-control" rows="3" required><?= htmlspecialchars($kur['tujuan_mk'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Metode Pembelajaran</label>
                <textarea name="metode_pembelajaran" class="form-control" rows="2"><?= htmlspecialchars($kur['metode_pembelajaran'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Media Pembelajaran</label>
                <textarea name="media_pembelajaran" class="form-control" rows="2"><?= htmlspecialchars($kur['media_pembelajaran'] ?? '') ?></textarea>
            </div>
            <div class="col-12">
                <label class="form-label">Referensi (APA 7th)</label>
                <textarea name="referensi" class="form-control" rows="4"><?= htmlspecialchars($kur['referensi'] ?? '') ?></textarea>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-between">
        <a href="<?= APP_URL ?>/user/pages/kurikulum.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
        <button type="submit" class="btn btn-primary-custom">Simpan & Lanjut <i class="bi bi-arrow-right ms-1"></i></button>
    </div>
</form>

<!-- ================================================================ -->
<!-- STEP 2: CLO -->
<!-- ================================================================ -->
<?php elseif ($step === 2): ?>
<form method="POST" id="formCLO">
    <input type="hidden" name="act" value="simpan_clo">
    <div class="form-section">
        <div class="form-section-title"><i class="bi bi-bullseye"></i>Course Learning Outcomes (CLO / CPMK)</div>
        <div class="alert alert-info py-2 small mb-3">
            <i class="bi bi-info-circle me-1"></i>
            CLO adalah capaian yang harus dimiliki mahasiswa setelah menyelesaikan mata kuliah ini. Rumuskan menggunakan kata kerja Taksonomi Bloom yang terukur. Total bobot seluruh CLO harus = 100%.
        </div>

        <div id="cloContainer">
            <?php
            if (empty($clo_arr)) {
                // Default 4 CLO kosong
                for ($ci=1; $ci<=4; $ci++) {
                    $clo_arr[] = ['id'=>0,'kode'=>"CLO-$ci",'deskripsi'=>'','tingkat_bloom'=>'C3-Menerapkan','bobot_penilaian'=>25];
                }
            }
            foreach ($clo_arr as $ci => $c):
            ?>
            <div class="clo-row row g-2 align-items-start mb-3 p-3 rounded border" style="background:#f8fafc">
                <div class="col-md-2">
                    <label class="form-label small">Kode CLO</label>
                    <input type="text" name="kode_clo[]" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($c['kode']) ?>" placeholder="CLO-1" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small">Deskripsi CLO <span class="text-danger">*</span></label>
                    <textarea name="deskripsi_clo[]" class="form-control form-control-sm" rows="2" required
                              placeholder="Mahasiswa mampu..."><?= htmlspecialchars($c['deskripsi']) ?></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Taksonomi Bloom</label>
                    <select name="bloom_clo[]" class="form-select form-select-sm">
                        <?php foreach($bloom_options as $bl): ?>
                        <option value="<?= $bl ?>" <?= $c['tingkat_bloom']==$bl?'selected':'' ?>>
                            <?= $bl ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label small">Bobot %</label>
                    <input type="number" name="bobot_clo[]" class="form-control form-control-sm text-center bobot-clo"
                           value="<?= $c['bobot_penilaian'] ?>" min="0" max="100" step="0.5">
                </div>
                <div class="col-md-1 d-flex align-items-end pb-1">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100 btn-remove-clo" title="Hapus CLO ini">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddClo">
                <i class="bi bi-plus-circle me-1"></i>Tambah CLO
            </button>
            <div>Total Bobot: <strong id="totalBobot" class="text-danger">0</strong>%
                <span id="bobotWarning" class="text-danger small ms-1" style="display:none">⚠ Harus tepat 100%</span>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-between">
        <a href="?id=<?= $kid ?>&step=1" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Sebelumnya</a>
        <button type="submit" class="btn btn-primary-custom">Simpan & Lanjut <i class="bi bi-arrow-right ms-1"></i></button>
    </div>
</form>

<script>
let cloCount = <?= count($clo_arr) ?>;

function calcBobot() {
    let total = 0;
    document.querySelectorAll('.bobot-clo').forEach(el => total += parseFloat(el.value||0));
    total = Math.round(total*10)/10;
    document.getElementById('totalBobot').textContent = total;
    document.getElementById('totalBobot').className = total==100 ? 'text-success fw-700' : 'text-danger fw-700';
    document.getElementById('bobotWarning').style.display = total!=100 ? 'inline' : 'none';
}

document.getElementById('btnAddClo').addEventListener('click', function(){
    cloCount++;
    const div = document.createElement('div');
    div.className = 'clo-row row g-2 align-items-start mb-3 p-3 rounded border';
    div.style.background = '#f8fafc';
    div.innerHTML = `
    <div class="col-md-2"><label class="form-label small">Kode CLO</label>
        <input type="text" name="kode_clo[]" class="form-control form-control-sm" value="CLO-${cloCount}" required></div>
    <div class="col-md-5"><label class="form-label small">Deskripsi CLO <span class="text-danger">*</span></label>
        <textarea name="deskripsi_clo[]" class="form-control form-control-sm" rows="2" required placeholder="Mahasiswa mampu..."></textarea></div>
    <div class="col-md-3"><label class="form-label small">Taksonomi Bloom</label>
        <select name="bloom_clo[]" class="form-select form-select-sm">
            ${<?= json_encode($bloom_options) ?>.map(b => `<option value="${b}">${b}</option>`).join('')}
        </select></div>
    <div class="col-md-1"><label class="form-label small">Bobot %</label>
        <input type="number" name="bobot_clo[]" class="form-control form-control-sm text-center bobot-clo" value="0" min="0" max="100" step="0.5"></div>
    <div class="col-md-1 d-flex align-items-end pb-1">
        <button type="button" class="btn btn-outline-danger btn-sm w-100 btn-remove-clo"><i class="bi bi-trash"></i></button></div>`;
    document.getElementById('cloContainer').appendChild(div);
    div.querySelector('.bobot-clo').addEventListener('input', calcBobot);
    div.querySelector('.btn-remove-clo').addEventListener('click', function(){ div.remove(); calcBobot(); });
    calcBobot();
});

document.querySelectorAll('.bobot-clo').forEach(el => el.addEventListener('input', calcBobot));
document.querySelectorAll('.btn-remove-clo').forEach(btn => btn.addEventListener('click', function(){
    btn.closest('.clo-row').remove(); calcBobot();
}));
calcBobot();
</script>

<!-- ================================================================ -->
<!-- STEP 3: PEMETAAN CLO-PLO -->
<!-- ================================================================ -->
<?php elseif ($step === 3): ?>
<form method="POST">
    <input type="hidden" name="act" value="simpan_pemetaan">
    <div class="form-section">
        <div class="form-section-title"><i class="bi bi-diagram-3-fill"></i>Pemetaan CLO — PLO</div>
        <div class="alert alert-info py-2 small mb-3">
            <i class="bi bi-info-circle me-1"></i>
            Pilih tingkat kontribusi setiap CLO terhadap PLO program. <strong>1 = Rendah, 2 = Sedang, 3 = Tinggi</strong>. Kosongkan jika tidak ada hubungan.
        </div>

        <?php if (empty($clo_arr)): ?>
        <div class="alert alert-warning">Anda belum membuat CLO. <a href="?id=<?= $kid ?>&step=2">Buat CLO terlebih dahulu.</a></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table plo-matrix table-bordered" style="min-width:700px">
                <thead>
                    <tr>
                        <th style="background:var(--primary);color:#fff;min-width:110px">CLO \ PLO</th>
                        <?php foreach($plo_arr as $p): ?>
                        <th style="background:var(--primary);color:#fff;font-size:0.7rem;text-align:center;white-space:nowrap"
                            data-bs-toggle="tooltip" title="<?= htmlspecialchars($p['deskripsi']) ?>">
                            <?= htmlspecialchars($p['kode']) ?>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($clo_arr as $c): ?>
                <tr>
                    <td class="fw-600 text-primary-custom" style="font-size:0.82rem">
                        <?= htmlspecialchars($c['kode']) ?>
                        <div class="text-muted fw-400" style="font-size:0.7rem;max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"
                             title="<?= htmlspecialchars($c['deskripsi']) ?>">
                            <?= htmlspecialchars(substr($c['deskripsi'],0,40)) ?>...
                        </div>
                    </td>
                    <?php foreach($plo_arr as $p):
                        $current = $mapping_existing[$c['id']][$p['id']] ?? '';
                    ?>
                    <td style="text-align:center;padding:4px">
                        <select name="mapping[<?= $c['id'] ?>][<?= $p['id'] ?>]"
                                class="form-select form-select-sm text-center mapping-sel"
                                style="min-width:65px;font-size:0.75rem;padding:2px;border-radius:6px"
                                onchange="updateCell(this)">
                            <option value="">—</option>
                            <option value="1-Rendah"  <?= $current=='1-Rendah'?'selected':'' ?>>1</option>
                            <option value="2-Sedang"  <?= $current=='2-Sedang'?'selected':'' ?>>2</option>
                            <option value="3-Tinggi"  <?= $current=='3-Tinggi'?'selected':'' ?>>3</option>
                        </select>
                    </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="mt-2 text-muted small">
            <strong>Keterangan:</strong>
            <span class="badge matrix-cell-high ms-2">3 = Tinggi</span>
            <span class="badge matrix-cell-med ms-1">2 = Sedang</span>
            <span class="badge matrix-cell-low ms-1">1 = Rendah</span>
            <span class="ms-1">— = Tidak terkait</span>
        </div>
        <?php endif; ?>
    </div>
    <div class="d-flex justify-content-between">
        <a href="?id=<?= $kid ?>&step=2" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Sebelumnya</a>
        <button type="submit" class="btn btn-primary-custom">Simpan & Lanjut <i class="bi bi-arrow-right ms-1"></i></button>
    </div>
</form>

<script>
function updateCell(sel) {
    const v = sel.value;
    if (v==='3-Tinggi')     { sel.style.background='#1e3a5f'; sel.style.color='#fff'; }
    else if (v==='2-Sedang'){ sel.style.background='#3b6cb7'; sel.style.color='#fff'; }
    else if (v==='1-Rendah'){ sel.style.background='#bfd1e8'; sel.style.color='#1e3a5f'; }
    else                    { sel.style.background=''; sel.style.color=''; }
}
document.querySelectorAll('.mapping-sel').forEach(updateCell);
</script>

<!-- ================================================================ -->
<!-- STEP 4: RPS -->
<!-- ================================================================ -->
<?php elseif ($step === 4): ?>
<form method="POST">
    <input type="hidden" name="act" value="simpan_rps">
    <div class="form-section">
        <div class="form-section-title"><i class="bi bi-calendar3-week"></i>Rencana Pembelajaran Semester (RPS) — 16 Pertemuan</div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:0.8rem">
                <thead style="position:sticky;top:0">
                    <tr style="background:var(--primary);color:#fff">
                        <th style="min-width:50px">Prtm</th>
                        <th style="min-width:200px">Kemampuan Akhir yang Diharapkan</th>
                        <th style="min-width:180px">Bahan Kajian</th>
                        <th style="min-width:120px">Metode</th>
                        <th style="min-width:70px">Waktu (mnt)</th>
                        <th style="min-width:70px">Bobot %</th>
                    </tr>
                </thead>
                <tbody>
                <?php for ($p=1; $p<=16; $p++):
                    $r = $rps_arr[$p] ?? [];
                    $is_ujian = in_array($p,[8,16]);
                    $bg = $is_ujian ? 'background:#fff7ed' : '';
                ?>
                <tr style="<?= $bg ?>">
                    <td class="text-center fw-700">
                        <input type="hidden" name="pertemuan_ke[]" value="<?= $p ?>">
                        <span class="badge <?= $is_ujian?'bg-warning text-dark':'bg-secondary' ?>"><?= $p ?></span>
                        <?php if ($is_ujian): ?><div style="font-size:0.65rem;color:#9a6700"><?= $p==8?'UTS':'UAS' ?></div><?php endif; ?>
                    </td>
                    <td>
                        <textarea name="kemampuan_akhir[]" class="form-control form-control-sm border-0 bg-transparent"
                                  rows="2" placeholder="Mahasiswa mampu..." style="resize:none"
                                  <?= $is_ujian?'':'required' ?>><?= htmlspecialchars($r['kemampuan_akhir'] ?? ($is_ujian?($p==8?'UJIAN TENGAH SEMESTER':'UJIAN AKHIR SEMESTER'):'')) ?></textarea>
                    </td>
                    <td>
                        <textarea name="bahan_kajian[]" class="form-control form-control-sm border-0 bg-transparent"
                                  rows="2" placeholder="Topik/materi..." style="resize:none"><?= htmlspecialchars($r['bahan_kajian'] ?? ($is_ujian?($p==8?'Materi pertemuan 1–7':'Materi pertemuan 9–15'):'')) ?></textarea>
                    </td>
                    <td>
                        <input type="text" name="metode_rps[]" class="form-control form-control-sm border-0 bg-transparent"
                               value="<?= htmlspecialchars($r['metode'] ?? ($is_ujian?'Ujian tertulis':'Ceramah, praktikum')) ?>"
                               placeholder="Metode...">
                    </td>
                    <td>
                        <input type="number" name="waktu_menit[]" class="form-control form-control-sm border-0 bg-transparent text-center"
                               value="<?= $r['waktu_menit'] ?? 150 ?>" min="50" max="300">
                    </td>
                    <td>
                        <input type="number" name="bobot_rps[]" class="form-control form-control-sm border-0 bg-transparent text-center"
                               value="<?= $r['bobot_nilai'] ?? 0 ?>" min="0" max="100" step="0.5">
                    </td>
                </tr>
                <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="d-flex justify-content-between">
        <a href="?id=<?= $kid ?>&step=3" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Sebelumnya</a>
        <button type="submit" class="btn btn-primary-custom">Simpan & Lanjut <i class="bi bi-arrow-right ms-1"></i></button>
    </div>
</form>

<!-- ================================================================ -->
<!-- STEP 5: KOMPONEN PENILAIAN -->
<!-- ================================================================ -->
<?php elseif ($step === 5): ?>
<form method="POST" id="formKomponen">
    <input type="hidden" name="act" value="simpan_komponen">
    <div class="form-section">
        <div class="form-section-title"><i class="bi bi-clipboard2-check"></i>Komponen Penilaian</div>

        <div id="komponenContainer">
            <?php
            if (empty($komponen_arr)) {
                $default_komp = [
                    ['Tugas dan Praktikum','Tugas',20,0],
                    ['Quiz','Quiz',10,0],
                    ['Ujian Tengah Semester','UTS',30,0],
                    ['Ujian Akhir Semester','UAS',30,0],
                    ['Proyek Akhir','Proyek',10,0],
                ];
                foreach ($default_komp as $dk) {
                    $komponen_arr[] = ['nama_komponen'=>$dk[0],'jenis'=>$dk[1],'bobot'=>$dk[2],'clo_id'=>$dk[3]];
                }
            }
            foreach ($komponen_arr as $ki => $kp):
            ?>
            <div class="komp-row row g-2 align-items-end mb-2">
                <div class="col-md-4">
                    <label class="form-label small">Nama Komponen</label>
                    <input type="text" name="nama_komponen[]" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($kp['nama_komponen']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Jenis</label>
                    <select name="jenis_komponen[]" class="form-select form-select-sm">
                        <?php foreach(['Tugas','Quiz','UTS','UAS','Praktikum','Proyek'] as $jk): ?>
                        <option value="<?= $jk ?>" <?= $kp['jenis']==$jk?'selected':'' ?>><?= $jk ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Bobot %</label>
                    <input type="number" name="bobot_komponen[]" class="form-control form-control-sm bobot-komp"
                           value="<?= $kp['bobot'] ?>" min="0" max="100" step="0.5">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Terkait CLO</label>
                    <select name="clo_komponen[]" class="form-select form-select-sm">
                        <option value="">Umum</option>
                        <?php foreach($clo_arr as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $kp['clo_id']==$c['id']?'selected':'' ?>>
                            <?= htmlspecialchars($c['kode']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-danger btn-sm btn-remove-komp"><i class="bi bi-trash"></i></button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between mt-2">
            <button type="button" class="btn btn-outline-primary btn-sm" id="btnAddKomp">
                <i class="bi bi-plus-circle me-1"></i>Tambah Komponen
            </button>
            <div>Total: <strong id="totalKomp">0</strong>%</div>
        </div>
    </div>
    <div class="d-flex justify-content-between">
        <a href="?id=<?= $kid ?>&step=4" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Sebelumnya</a>
        <button type="submit" class="btn btn-primary-custom">Simpan & Selesai <i class="bi bi-arrow-right ms-1"></i></button>
    </div>
</form>

<script>
function calcKomp() {
    let total = 0;
    document.querySelectorAll('.bobot-komp').forEach(el => total += parseFloat(el.value||0));
    total = Math.round(total*10)/10;
    const el = document.getElementById('totalKomp');
    el.textContent = total;
    el.className = total==100 ? 'text-success fw-700' : 'text-danger fw-700';
}
document.querySelectorAll('.bobot-komp').forEach(el => el.addEventListener('input', calcKomp));
document.querySelectorAll('.btn-remove-komp').forEach(btn => btn.addEventListener('click', function(){
    btn.closest('.komp-row').remove(); calcKomp();
}));
document.getElementById('btnAddKomp').addEventListener('click', function(){
    const cloOptions = `<option value="">Umum</option>` +
        <?= json_encode(array_map(fn($c)=>"<option value='{$c['id']}'>{$c['kode']}</option>", $clo_arr)) ?>.join('');
    const div = document.createElement('div');
    div.className = 'komp-row row g-2 align-items-end mb-2';
    div.innerHTML = `
    <div class="col-md-4"><label class="form-label small">Nama Komponen</label>
        <input type="text" name="nama_komponen[]" class="form-control form-control-sm" required></div>
    <div class="col-md-2"><label class="form-label small">Jenis</label>
        <select name="jenis_komponen[]" class="form-select form-select-sm">
            ${['Tugas','Quiz','UTS','UAS','Praktikum','Proyek'].map(j=>`<option>${j}</option>`).join('')}
        </select></div>
    <div class="col-md-2"><label class="form-label small">Bobot %</label>
        <input type="number" name="bobot_komponen[]" class="form-control form-control-sm bobot-komp" value="0" min="0" max="100" step="0.5"></div>
    <div class="col-md-3"><label class="form-label small">Terkait CLO</label>
        <select name="clo_komponen[]" class="form-select form-select-sm">${cloOptions}</select></div>
    <div class="col-md-1"><button type="button" class="btn btn-outline-danger btn-sm btn-remove-komp"><i class="bi bi-trash"></i></button></div>`;
    document.getElementById('komponenContainer').appendChild(div);
    div.querySelector('.bobot-komp').addEventListener('input', calcKomp);
    div.querySelector('.btn-remove-komp').addEventListener('click', function(){ div.remove(); calcKomp(); });
    calcKomp();
});
calcKomp();
</script>

<!-- ================================================================ -->
<!-- STEP 6: SELESAI & AJUKAN -->
<!-- ================================================================ -->
<?php elseif ($step === 6): ?>
<div class="card mb-3">
    <div class="card-body text-center py-5">
        <div style="width:80px;height:80px;border-radius:50%;background:#f0fdf4;border:3px solid #22c55e;
                    display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:2rem;color:#22c55e">
            <i class="bi bi-check2-circle"></i>
        </div>
        <h4 class="fw-700 mb-2">Kurikulum Siap Diajukan!</h4>
        <p class="text-muted mb-4">Pastikan semua bagian sudah lengkap sebelum mengajukan ke administrator.</p>

        <!-- Checklist kelengkapan -->
        <?php
        $total_clo   = count($clo_arr);
        $total_map   = array_sum(array_map('count',$mapping_existing));
        $total_rps   = count($rps_arr);
        $total_komp  = count($komponen_arr);
        $checks = [
            [$kur['tujuan_mk']?true:false, 'Informasi dasar dan tujuan MK'],
            [$total_clo>=1, "$total_clo CLO sudah dibuat"],
            [$total_map>=1, "$total_map pemetaan CLO-PLO sudah dikonfigurasi"],
            [$total_rps>=1, "$total_rps pertemuan RPS sudah diisi"],
            [$total_komp>=1, "$total_komp komponen penilaian sudah dibuat"],
        ];
        $all_ok = array_product(array_column($checks,0));
        ?>
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="text-start mb-4">
                    <?php foreach($checks as [$ok,$lbl]): ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="bi <?= $ok?'bi-check-circle-fill text-success':'bi-x-circle-fill text-danger' ?>"></i>
                        <span class="<?= $ok?'':'text-danger' ?>"><?= $lbl ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($kur['status'] !== 'Disetujui'): ?>
                <?php if ($all_ok): ?>
                <form method="POST">
                    <input type="hidden" name="act" value="ajukan">
                    <button type="submit" class="btn btn-success btn-lg px-5"
                            data-confirm="Ajukan kurikulum ke administrator untuk review?">
                        <i class="bi bi-send-fill me-2"></i>Ajukan ke Admin
                    </button>
                </form>
                <?php else: ?>
                <div class="alert alert-warning py-2 small">
                    <i class="bi bi-exclamation-triangle me-1"></i>
                    Lengkapi semua bagian yang bertanda merah sebelum mengajukan.
                </div>
                <a href="?id=<?= $kid ?>&step=2" class="btn btn-warning">
                    <i class="bi bi-arrow-left me-1"></i>Kembali Lengkapi
                </a>
                <?php endif; ?>
                <?php else: ?>
                <div class="alert alert-success py-2">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    Kurikulum ini sudah disetujui administrator.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

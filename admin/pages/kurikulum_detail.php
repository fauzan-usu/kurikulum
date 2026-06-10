<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$kid = (int)($_GET['id'] ?? 0);
if (!$kid) redirect(APP_URL . '/admin/pages/kurikulum.php');

$kur = $db->query("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks, mk.semester,
           u.nama_lengkap AS dosen_nama, u.nidn, u.email AS dosen_email
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id=mk.id
    JOIN users u ON k.dosen_id=u.id
    WHERE k.id=$kid
")->fetch_assoc();

if (!$kur) { setFlash('danger','Kurikulum tidak ditemukan.'); redirect(APP_URL.'/admin/pages/kurikulum.php'); }

$clos = $db->query("SELECT c.*, GROUP_CONCAT(p.kode ORDER BY p.kode SEPARATOR ', ') AS plo_kodes
    FROM clo c
    LEFT JOIN pemetaan_clo_plo m ON c.id=m.clo_id
    LEFT JOIN plo p ON m.plo_id=p.id
    WHERE c.kurikulum_id=$kid
    GROUP BY c.id ORDER BY c.kode");

$rps_list = $db->query("SELECT * FROM rps WHERE kurikulum_id=$kid ORDER BY pertemuan_ke");
$komponen = $db->query("SELECT kp.*, c.kode AS clo_kode FROM komponen_penilaian kp
    LEFT JOIN clo c ON kp.clo_id=c.id WHERE kp.kurikulum_id=$kid ORDER BY kp.jenis");

// Matriks CLO-PLO
$all_plo = $db->query("SELECT * FROM plo ORDER BY kode");
$mapping  = [];
$raw = $db->query("SELECT m.clo_id, m.plo_id, m.level_kontribusi FROM pemetaan_clo_plo m
    JOIN clo c ON m.clo_id=c.id WHERE c.kurikulum_id=$kid");
while ($r = $raw->fetch_assoc()) $mapping[$r['clo_id']][$r['plo_id']] = $r['level_kontribusi'];

$page_title = 'Detail Kurikulum — ' . $kur['kode_mk'];
include __DIR__ . '/../../includes/header.php';
?>

<!-- HEADER -->
<div class="page-header">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h1><i class="bi bi-file-earmark-text-fill me-2 text-primary-custom"></i>
                Detail Kurikulum: <?= htmlspecialchars($kur['kode_mk']) ?>
            </h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/pages/kurikulum.php">Kurikulum</a></li>
                <li class="breadcrumb-item active"><?= htmlspecialchars($kur['kode_mk']) ?></li>
            </ol></nav>
        </div>
        <div class="d-flex gap-2">
            <?php
            $sc = ['Draft'=>'status-draft','Diajukan'=>'status-diajukan','Disetujui'=>'status-disetujui','Revisi'=>'status-revisi'];
            $ic = ['Draft'=>'bi-pencil','Diajukan'=>'bi-send','Disetujui'=>'bi-check-circle','Revisi'=>'bi-arrow-counterclockwise'];
            ?>
            <span class="badge <?= $sc[$kur['status']] ?> rounded-pill px-3 py-2 d-flex align-items-center gap-1" style="font-size:0.85rem">
                <i class="bi <?= $ic[$kur['status']] ?>"></i><?= $kur['status'] ?>
            </span>
            <a href="<?= APP_URL ?>/admin/pages/kurikulum.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>
</div>

<!-- INFO KURIKULUM -->
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Informasi Mata Kuliah</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="text-muted small mb-1">Kode & Nama MK</div>
                        <div class="fw-700"><?= htmlspecialchars($kur['kode_mk']) ?> — <?= htmlspecialchars($kur['nama_mk']) ?></div>
                    </div>
                    <div class="col-sm-3">
                        <div class="text-muted small mb-1">SKS</div>
                        <span class="badge badge-sks"><?= $kur['sks'] ?> SKS</span>
                    </div>
                    <div class="col-sm-3">
                        <div class="text-muted small mb-1">Semester</div>
                        <span class="badge badge-semester">Semester <?= $kur['semester'] ?></span>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small mb-1">Dosen Pengampu</div>
                        <div class="fw-600"><?= htmlspecialchars($kur['dosen_nama']) ?></div>
                        <div class="text-muted small"><?= htmlspecialchars($kur['nidn'] ?? '') ?> • <?= htmlspecialchars($kur['dosen_email']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <div class="text-muted small mb-1">Tahun Akademik</div>
                        <div class="fw-600"><?= htmlspecialchars($kur['tahun_akademik']) ?> — <?= $kur['semester_akademik'] ?></div>
                    </div>
                    <?php if ($kur['tujuan_mk']): ?>
                    <div class="col-12">
                        <div class="text-muted small mb-1">Tujuan Mata Kuliah</div>
                        <div style="line-height:1.6"><?= nl2br(htmlspecialchars($kur['tujuan_mk'])) ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if ($kur['catatan_admin'] && $kur['status']==='Revisi'): ?>
                    <div class="col-12">
                        <div class="alert alert-warning mb-0 py-2">
                            <strong><i class="bi bi-exclamation-triangle me-1"></i>Catatan Admin:</strong>
                            <?= nl2br(htmlspecialchars($kur['catatan_admin'])) ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-journal-text me-2"></i>Referensi & Metode</div>
            <div class="card-body" style="font-size:0.85rem">
                <?php if ($kur['metode_pembelajaran']): ?>
                <div class="mb-3">
                    <div class="fw-600 text-muted small mb-1">Metode Pembelajaran</div>
                    <div><?= nl2br(htmlspecialchars($kur['metode_pembelajaran'])) ?></div>
                </div>
                <?php endif; ?>
                <?php if ($kur['referensi']): ?>
                <div>
                    <div class="fw-600 text-muted small mb-1">Referensi</div>
                    <div style="white-space:pre-line"><?= htmlspecialchars($kur['referensi']) ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- CLO -->
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-bullseye me-2 text-primary-custom"></i>Course Learning Outcomes (CLO/CPMK)</div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr><th>Kode</th><th>Deskripsi CLO</th><th>Taksonomi Bloom</th><th>Bobot (%)</th><th>Dipetakan ke PLO</th></tr></thead>
            <tbody>
            <?php while ($c=$clos->fetch_assoc()):
                $bl_class = ['C1-Mengingat'=>'bloom-c1','C2-Memahami'=>'bloom-c2','C3-Menerapkan'=>'bloom-c3',
                             'C4-Menganalisis'=>'bloom-c4','C5-Mengevaluasi'=>'bloom-c5','C6-Mencipta'=>'bloom-c6'];
            ?>
            <tr>
                <td><span class="badge bg-primary rounded-pill"><?= htmlspecialchars($c['kode']) ?></span></td>
                <td><?= htmlspecialchars($c['deskripsi']) ?></td>
                <td><span class="badge <?= $bl_class[$c['tingkat_bloom']]??'' ?> rounded-pill"><?= $c['tingkat_bloom'] ?></span></td>
                <td class="text-center fw-600"><?= $c['bobot_penilaian'] ?>%</td>
                <td>
                    <?php if ($c['plo_kodes']): ?>
                    <?php foreach(explode(', ',$c['plo_kodes']) as $pk): ?>
                    <span class="badge bg-warning text-dark rounded-pill me-1" style="font-size:0.7rem"><?= htmlspecialchars($pk) ?></span>
                    <?php endforeach; ?>
                    <?php else: echo '<span class="text-muted small">Belum dipetakan</span>'; endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MATRIKS CLO-PLO -->
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-diagram-3-fill me-2 text-primary-custom"></i>Matriks Pemetaan CLO — PLO</div>
    <div class="card-body p-0 overflow-auto">
        <?php
        $clos->data_seek(0);
        $clo_arr  = [];
        while ($c = $clos->fetch_assoc()) $clo_arr[] = $c;
        $plo_arr  = [];
        $all_plo->data_seek(0);
        while ($p = $all_plo->fetch_assoc()) $plo_arr[] = $p;
        ?>
        <table class="table plo-matrix mb-0" style="min-width:700px">
            <thead>
                <tr>
                    <th class="text-start ps-3" style="background:var(--primary);color:#fff;min-width:100px">CLO \ PLO</th>
                    <?php foreach($plo_arr as $p): ?>
                    <th style="background:var(--primary);color:#fff;font-size:0.7rem;white-space:nowrap">
                        <?= htmlspecialchars($p['kode']) ?>
                    </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($clo_arr as $c): ?>
            <tr>
                <td class="fw-600 text-start ps-3 text-primary-custom"><?= htmlspecialchars($c['kode']) ?></td>
                <?php foreach($plo_arr as $p):
                    $lv = $mapping[$c['id']][$p['id']] ?? null;
                    if ($lv) {
                        $num = substr($lv,0,1);
                        $cls = $num=='3'?'matrix-cell-high':($num=='2'?'matrix-cell-med':'matrix-cell-low');
                        echo "<td><span class='$cls px-2 py-1 d-inline-block' style='min-width:28px'>$num</span></td>";
                    } else {
                        echo "<td><span class='matrix-cell-none'>—</span></td>";
                    }
                endforeach; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="px-3 pb-3 pt-2" style="font-size:0.75rem;color:var(--text-muted)">
            <strong>Keterangan:</strong>
            <span class="badge matrix-cell-high ms-2">3 = Tinggi</span>
            <span class="badge matrix-cell-med ms-1">2 = Sedang</span>
            <span class="badge matrix-cell-low ms-1">1 = Rendah</span>
        </div>
    </div>
</div>

<!-- RPS -->
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar3-week me-2 text-primary-custom"></i>Rencana Pembelajaran Semester (RPS)</span>
        <span class="badge bg-secondary"><?= $rps_list->num_rows ?> / 16 pertemuan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom mb-0" style="font-size:0.8rem">
            <thead><tr>
                <th>Prtm</th><th>Kemampuan Akhir</th><th>Bahan Kajian</th>
                <th>Metode</th><th>Waktu</th><th>Bobot</th>
            </tr></thead>
            <tbody>
            <?php while ($r=$rps_list->fetch_assoc()):
                $is_ujian = in_array($r['pertemuan_ke'],[8,16]);
            ?>
            <tr <?= $is_ujian ? 'style="background:#fff7ed"' : '' ?>>
                <td class="text-center fw-700">
                    <span class="badge <?= $is_ujian?'bg-warning text-dark':'bg-light text-muted' ?>">
                        <?= $r['pertemuan_ke'] ?>
                    </span>
                </td>
                <td style="max-width:220px"><?= htmlspecialchars($r['kemampuan_akhir']) ?></td>
                <td style="max-width:200px"><?= htmlspecialchars($r['bahan_kajian']) ?></td>
                <td><?= htmlspecialchars($r['metode']) ?></td>
                <td class="text-center"><?= $r['waktu_menit'] ?> mnt</td>
                <td class="text-center fw-600"><?= $r['bobot_nilai'] > 0 ? $r['bobot_nilai'].'%' : '—' ?></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- KOMPONEN PENILAIAN -->
<div class="card">
    <div class="card-header"><i class="bi bi-clipboard2-check me-2 text-primary-custom"></i>Komponen Penilaian</div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr><th>Komponen</th><th>Jenis</th><th>Bobot (%)</th><th>Terkait CLO</th></tr></thead>
            <tbody>
            <?php
            $total_bobot = 0;
            while ($kp=$komponen->fetch_assoc()):
                $total_bobot += $kp['bobot'];
            ?>
            <tr>
                <td class="fw-600"><?= htmlspecialchars($kp['nama_komponen']) ?></td>
                <td><span class="badge bg-secondary"><?= $kp['jenis'] ?></span></td>
                <td class="text-center fw-600"><?= $kp['bobot'] ?>%</td>
                <td>
                    <?php if ($kp['clo_kode']): ?>
                    <span class="badge bg-primary rounded-pill"><?= htmlspecialchars($kp['clo_kode']) ?></span>
                    <?php else: echo '<span class="text-muted small">Umum</span>'; endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            <tr class="table-light fw-700">
                <td colspan="2" class="text-end">Total Bobot:</td>
                <td class="text-center <?= $total_bobot==100?'text-success':'text-danger' ?>"><?= $total_bobot ?>%</td>
                <td></td>
            </tr>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

<?php
require_once __DIR__ . '/../config/database.php';
requireLogin();
if (isAdmin()) redirect(APP_URL . '/admin/index.php');

$db  = getDB();
$uid = $_SESSION['user_id'];
$page_title = 'Dashboard Dosen';

// Statistik dosen
$total_mk   = $db->query("SELECT COUNT(*) c FROM dosen_mk WHERE dosen_id=$uid")->fetch_assoc()['c'];
$total_kur  = $db->query("SELECT COUNT(*) c FROM kurikulum WHERE dosen_id=$uid")->fetch_assoc()['c'];
$kur_ok     = $db->query("SELECT COUNT(*) c FROM kurikulum WHERE dosen_id=$uid AND status='Disetujui'")->fetch_assoc()['c'];
$kur_revisi = $db->query("SELECT COUNT(*) c FROM kurikulum WHERE dosen_id=$uid AND status='Revisi'")->fetch_assoc()['c'];

// MK yang diampu (belum ada kurikulum untuk TA ini)
$mk_belum = $db->query("
    SELECT mk.* FROM dosen_mk dm
    JOIN mata_kuliah mk ON dm.mk_id=mk.id
    WHERE dm.dosen_id=$uid
    AND NOT EXISTS (
        SELECT 1 FROM kurikulum k
        WHERE k.mk_id=dm.mk_id AND k.dosen_id=$uid AND k.tahun_akademik=dm.tahun_akademik
    )
    ORDER BY mk.semester, mk.kode_mk
");

// Kurikulum terbaru
$my_kur = $db->query("
    SELECT k.*, mk.kode_mk, mk.nama_mk, mk.sks
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id=mk.id
    WHERE k.dosen_id=$uid
    ORDER BY k.updated_at DESC LIMIT 5
");

// Notifikasi belum dibaca
$notifs = $db->query("SELECT * FROM notifikasi WHERE user_id=$uid AND is_read=0 ORDER BY created_at DESC LIMIT 3");

include __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h1><i class="bi bi-grid-fill me-2 text-primary-custom"></i>Dashboard Dosen</h1>
            <p class="text-muted mb-0">Selamat datang, <strong><?= htmlspecialchars($_SESSION['nama']) ?></strong></p>
        </div>
        <div class="text-end text-muted small">
            <i class="bi bi-calendar3 me-1"></i><?= date('l, d F Y') ?>
        </div>
    </div>
</div>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon mb-2" style="background:#e8f4f8;color:#0c6291;"><i class="bi bi-book-fill"></i></div>
            <div class="stat-value"><?= $total_mk ?></div>
            <div class="stat-label">MK Diampu</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon mb-2" style="background:#eff6ff;color:#1d4ed8;"><i class="bi bi-file-earmark-text-fill"></i></div>
            <div class="stat-value"><?= $total_kur ?></div>
            <div class="stat-label">Kurikulum Dibuat</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon mb-2" style="background:#f0fdf4;color:#15803d;"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-value"><?= $kur_ok ?></div>
            <div class="stat-label">Disetujui</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon mb-2" style="background:#fff7ed;color:#c2410c;"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-value"><?= $kur_revisi ?></div>
            <div class="stat-label">Perlu Revisi</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- MK Belum Ada Kurikulum -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-exclamation-circle me-2 text-warning"></i>MK Belum Ada Kurikulum</span>
                <span class="badge bg-warning text-dark"><?= $mk_belum->num_rows ?></span>
            </div>
            <div class="card-body p-0">
                <?php if ($mk_belum->num_rows === 0): ?>
                <div class="empty-state py-4">
                    <i class="bi bi-check-circle text-success"></i>
                    <p class="text-success">Semua mata kuliah sudah memiliki kurikulum!</p>
                </div>
                <?php else: ?>
                <?php while ($mk=$mk_belum->fetch_assoc()): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div>
                        <span class="badge bg-dark rounded-pill"><?= htmlspecialchars($mk['kode_mk']) ?></span>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-600 small"><?= htmlspecialchars($mk['nama_mk']) ?></div>
                        <div class="text-muted" style="font-size:0.72rem"><?= $mk['sks'] ?> SKS • Sem <?= $mk['semester'] ?></div>
                    </div>
                    <a href="<?= APP_URL ?>/user/pages/buat_kurikulum.php?mk_id=<?= $mk['id'] ?>"
                       class="btn btn-sm btn-primary-custom">
                        <i class="bi bi-plus"></i> Buat
                    </a>
                </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kurikulum Terbaru + Notif -->
    <div class="col-lg-7">
        <?php if ($notifs->num_rows > 0): ?>
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-bell-fill me-2 text-primary-custom"></i>Notifikasi Terbaru</div>
            <div class="card-body p-0">
                <?php while ($n=$notifs->fetch_assoc()): ?>
                <div class="d-flex gap-2 px-3 py-2 border-bottom notif-unread">
                    <i class="bi bi-info-circle-fill text-primary mt-1 flex-shrink-0"></i>
                    <div>
                        <div class="fw-600 small"><?= htmlspecialchars($n['judul']) ?></div>
                        <div class="text-muted" style="font-size:0.78rem"><?= htmlspecialchars($n['pesan']) ?></div>
                        <div class="text-muted" style="font-size:0.7rem"><?= date('d/m/Y H:i',strtotime($n['created_at'])) ?></div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-2 text-primary-custom"></i>Kurikulum Saya</span>
                <a href="<?= APP_URL ?>/user/pages/kurikulum.php" class="btn btn-sm btn-outline-primary">Semua</a>
            </div>
            <div class="card-body p-0">
                <?php if ($my_kur->num_rows === 0): ?>
                <div class="empty-state py-4">
                    <i class="bi bi-file-earmark-plus"></i>
                    <p>Belum ada kurikulum. <a href="<?= APP_URL ?>/user/pages/buat_kurikulum.php">Buat sekarang</a></p>
                </div>
                <?php else: ?>
                <?php while ($k=$my_kur->fetch_assoc()):
                    $sc=['Draft'=>'status-draft','Diajukan'=>'status-diajukan','Disetujui'=>'status-disetujui','Revisi'=>'status-revisi'];
                    $ic=['Draft'=>'bi-pencil','Diajukan'=>'bi-send','Disetujui'=>'bi-check-circle','Revisi'=>'bi-arrow-counterclockwise'];
                ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div>
                        <span class="badge bg-dark rounded-pill" style="font-size:0.7rem"><?= htmlspecialchars($k['kode_mk']) ?></span>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-600 small"><?= htmlspecialchars($k['nama_mk']) ?></div>
                        <div class="text-muted" style="font-size:0.72rem"><?= htmlspecialchars($k['tahun_akademik']) ?></div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge <?= $sc[$k['status']] ?> rounded-pill" style="font-size:0.7rem">
                            <i class="bi <?= $ic[$k['status']] ?> me-1"></i><?= $k['status'] ?>
                        </span>
                        <a href="<?= APP_URL ?>/user/pages/edit_kurikulum.php?id=<?= $k['id'] ?>"
                           class="btn btn-sm btn-outline-primary p-1 px-2">
                            <i class="bi bi-pencil" style="font-size:0.75rem"></i>
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- PANDUAN CEPAT -->
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-map me-2 text-primary-custom"></i>Panduan Cepat — Alur Pembuatan Kurikulum OBE</div>
    <div class="card-body">
        <div class="row g-3 text-center">
            <?php
            $steps = [
                ['bi-book','#1e3a5f','1. Pilih MK','Pilih mata kuliah yang Anda ampu dari daftar tersedia'],
                ['bi-bullseye','#0891b2','2. Isi Informasi Dasar','Deskripsi, tujuan, metode, media, dan referensi MK'],
                ['bi-list-stars','#7c3aed','3. Buat CLO','Tentukan Capaian Pembelajaran Mata Kuliah sesuai Taksonomi Bloom'],
                ['bi-diagram-3','#b45309','4. Petakan CLO-PLO','Hubungkan setiap CLO dengan PLO yang relevan'],
                ['bi-calendar3','#15803d','5. Susun RPS','Rancang 16 pertemuan sesuai CLO dan bahan kajian'],
                ['bi-send','#dc3545','6. Ajukan','Kirim kurikulum ke admin untuk review dan persetujuan'],
            ];
            foreach ($steps as [$ic, $c, $ttl, $desc]):
            ?>
            <div class="col-6 col-md-4 col-lg-2">
                <div style="border:1px solid <?= $c ?>22;border-radius:10px;padding:16px;background:<?= $c ?>08">
                    <div style="width:40px;height:40px;border-radius:10px;background:<?= $c ?>22;color:<?= $c ?>;
                                display:flex;align-items:center;justify-content:center;margin:0 auto 8px;font-size:1.1rem">
                        <i class="bi <?= $ic ?>"></i>
                    </div>
                    <div class="fw-700 small" style="color:<?= $c ?>"><?= $ttl ?></div>
                    <div class="text-muted" style="font-size:0.72rem;margin-top:4px;line-height:1.4"><?= $desc ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

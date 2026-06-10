<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'Matriks PLO-CLO';

// Filter kurikulum
$filter_kur = (int)($_GET['kurikulum_id'] ?? 0);
$all_kurs = $db->query("
    SELECT k.id, mk.kode_mk, mk.nama_mk, u.nama_lengkap, k.tahun_akademik
    FROM kurikulum k
    JOIN mata_kuliah mk ON k.mk_id=mk.id
    JOIN users u ON k.dosen_id=u.id
    WHERE k.status='Disetujui'
    ORDER BY mk.semester, mk.kode_mk
");

// PLO semua
$all_plos = $db->query("SELECT * FROM plo ORDER BY kode");
$plo_arr = [];
while ($p=$all_plos->fetch_assoc()) $plo_arr[] = $p;

// Jika filter kurikulum tertentu
$matrix_data = [];
if ($filter_kur) {
    $clos = $db->query("SELECT c.* FROM clo c WHERE c.kurikulum_id=$filter_kur ORDER BY c.kode");
    $clo_arr = [];
    while ($c=$clos->fetch_assoc()) $clo_arr[] = $c;

    $raw_map = $db->query("SELECT m.* FROM pemetaan_clo_plo m
        JOIN clo c ON m.clo_id=c.id WHERE c.kurikulum_id=$filter_kur");
    while ($r=$raw_map->fetch_assoc()) $matrix_data[$r['clo_id']][$r['plo_id']] = $r['level_kontribusi'];
} else {
    // Matriks agregat: semua kurikulum disetujui
    $clo_arr = [];
    $raw_all = $db->query("
        SELECT c.*, k.mk_id, mk.kode_mk
        FROM clo c
        JOIN kurikulum k ON c.kurikulum_id=k.id
        JOIN mata_kuliah mk ON k.mk_id=mk.id
        WHERE k.status='Disetujui'
        ORDER BY mk.semester, mk.kode_mk, c.kode
    ");
    while ($c=$raw_all->fetch_assoc()) $clo_arr[] = $c;

    $raw_map = $db->query("
        SELECT m.* FROM pemetaan_clo_plo m
        JOIN clo c ON m.clo_id=c.id
        JOIN kurikulum k ON c.kurikulum_id=k.id
        WHERE k.status='Disetujui'
    ");
    while ($r=$raw_map->fetch_assoc()) $matrix_data[$r['clo_id']][$r['plo_id']] = $r['level_kontribusi'];
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-diagram-3-fill me-2 text-primary-custom"></i>Matriks Pemetaan CLO — PLO</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Matriks PLO-CLO</li>
            </ol></nav>
        </div>
    </div>
</div>

<!-- FILTER KURIKULUM -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
            <label class="form-label mb-0 small fw-600">Filter Kurikulum:</label>
            <select name="kurikulum_id" class="form-select" style="max-width:420px;" onchange="this.form.submit()">
                <option value="">Semua Kurikulum Disetujui (Agregat)</option>
                <?php while ($k=$all_kurs->fetch_assoc()): ?>
                <option value="<?= $k['id'] ?>" <?= $filter_kur==$k['id']?'selected':'' ?>>
                    <?= htmlspecialchars($k['kode_mk'].' — '.$k['nama_mk'].' ('.$k['tahun_akademik'].')') ?>
                </option>
                <?php endwhile; ?>
            </select>
            <?php if ($filter_kur): ?>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- INFO -->
<?php if (!$filter_kur): ?>
<div class="alert alert-info py-2 small mb-3">
    <i class="bi bi-info-circle me-1"></i>
    Matriks ini menampilkan pemetaan agregat dari <strong>semua kurikulum yang telah disetujui</strong>.
    Pilih kurikulum tertentu di atas untuk melihat matriks spesifik per mata kuliah.
</div>
<?php endif; ?>

<!-- MATRIKS -->
<?php if (empty($clo_arr)): ?>
<div class="card"><div class="card-body">
    <div class="empty-state">
        <i class="bi bi-diagram-3"></i>
        <p>Belum ada data CLO<?= $filter_kur ? ' untuk kurikulum ini' : ' dari kurikulum yang disetujui' ?>.</p>
    </div>
</div></div>
<?php else: ?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Matriks Pemetaan <?= count($clo_arr) ?> CLO × <?= count($plo_arr) ?> PLO</span>
        <div class="d-flex gap-2" style="font-size:0.75rem">
            <span class="badge matrix-cell-high px-2">3 = Tinggi</span>
            <span class="badge matrix-cell-med px-2">2 = Sedang</span>
            <span class="badge matrix-cell-low px-2">1 = Rendah</span>
        </div>
    </div>
    <div class="card-body p-0 overflow-auto">
        <table class="table plo-matrix mb-0 table-bordered" style="min-width:700px;font-size:0.78rem">
            <thead>
                <tr>
                    <th style="background:var(--primary);color:#fff;min-width:130px" class="text-start ps-3">
                        CLO \ PLO
                    </th>
                    <?php foreach($plo_arr as $p):
                        $kat_c=['Sikap'=>'#1e3a5f','Pengetahuan'=>'#0891b2','Keterampilan Umum'=>'#7c3aed','Keterampilan Khusus'=>'#b45309'];
                        $c = $kat_c[$p['kategori']] ?? '#1e3a5f';
                    ?>
                    <th style="background:<?= $c ?>;color:#fff;text-align:center;white-space:nowrap;min-width:60px"
                        data-bs-toggle="tooltip" title="<?= htmlspecialchars($p['deskripsi']) ?>">
                        <?= htmlspecialchars($p['kode']) ?>
                    </th>
                    <?php endforeach; ?>
                    <th style="background:#334155;color:#fff;text-align:center">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $last_mk = '';
            foreach ($clo_arr as $c):
                $mk_label = isset($c['kode_mk']) ? $c['kode_mk'] . ' — ' : '';
                if ($mk_label && $mk_label !== $last_mk) {
                    $last_mk = $mk_label;
                    echo '<tr style="background:#f0f4f8">
                        <td colspan="' . (count($plo_arr)+2) . '" class="fw-700 text-primary-custom ps-3 py-1" style="font-size:0.75rem">
                            <i class="bi bi-book-fill me-1"></i>' . htmlspecialchars($mk_label) . '
                        </td></tr>';
                }
                $row_total = 0;
            ?>
            <tr>
                <td class="fw-600 text-primary-custom ps-3" style="white-space:nowrap">
                    <?= htmlspecialchars($c['kode']) ?>
                    <div class="fw-400 text-muted text-truncate" style="font-size:0.68rem;max-width:120px"
                         title="<?= htmlspecialchars($c['deskripsi']) ?>">
                        <?= htmlspecialchars(substr($c['deskripsi'],0,35)) ?>...
                    </div>
                </td>
                <?php foreach($plo_arr as $p):
                    $lv = $matrix_data[$c['id']][$p['id']] ?? null;
                    if ($lv) {
                        $num = (int)substr($lv,0,1);
                        $row_total += $num;
                        $cls = $num==3?'matrix-cell-high':($num==2?'matrix-cell-med':'matrix-cell-low');
                        echo "<td style='text-align:center;padding:6px'><span class='$cls d-inline-block px-2 py-1' style='min-width:24px;border-radius:4px'>$num</span></td>";
                    } else {
                        echo "<td style='text-align:center;padding:6px'><span class='matrix-cell-none'>—</span></td>";
                    }
                endforeach; ?>
                <td class="text-center fw-700" style="background:#f8fafc"><?= $row_total ?></td>
            </tr>
            <?php endforeach; ?>
            <!-- TOTAL PER PLO (kolom) -->
            <tr style="background:#f0f4f8;border-top:2px solid var(--border-color)">
                <td class="fw-700 ps-3 small">Total per PLO</td>
                <?php
                $plo_totals = [];
                foreach ($plo_arr as $p) {
                    $col_total = 0;
                    foreach ($clo_arr as $c) {
                        $lv = $matrix_data[$c['id']][$p['id']] ?? null;
                        if ($lv) $col_total += (int)substr($lv,0,1);
                    }
                    $plo_totals[] = $col_total;
                    $bg = $col_total>0 ? 'background:rgba(30,58,95,0.1);' : '';
                    echo "<td style='text-align:center;$bg'><span class='fw-700'>" . $col_total . "</span></td>";
                }
                ?>
                <td class="text-center fw-700" style="background:#e2e8f0"><?= array_sum($plo_totals) ?></td>
            </tr>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- KETERANGAN PLO -->
<div class="card mt-3">
    <div class="card-header"><i class="bi bi-list-check me-2 text-primary-custom"></i>Keterangan PLO</div>
    <div class="table-responsive">
        <table class="table table-custom mb-0" style="font-size:0.82rem">
            <thead><tr><th>Kode</th><th>Kategori</th><th>Deskripsi</th></tr></thead>
            <tbody>
            <?php
            $kat_c=['Sikap'=>'#1e3a5f','Pengetahuan'=>'#0891b2','Keterampilan Umum'=>'#7c3aed','Keterampilan Khusus'=>'#b45309'];
            foreach ($plo_arr as $p):
                $c = $kat_c[$p['kategori']] ?? '#666';
            ?>
            <tr>
                <td><span class="badge rounded-pill fw-700" style="background:<?= $c ?>22;color:<?= $c ?>"><?= htmlspecialchars($p['kode']) ?></span></td>
                <td><span class="badge rounded-pill" style="background:<?= $c ?>15;color:<?= $c ?>;font-size:0.7rem"><?= htmlspecialchars($p['kategori']) ?></span></td>
                <td><?= htmlspecialchars($p['deskripsi']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

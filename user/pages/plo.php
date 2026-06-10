<?php
// user/pages/plo.php
require_once __DIR__ . '/../../config/database.php';
requireLogin();
if (isAdmin()) redirect(APP_URL . '/admin/index.php');

$db  = getDB();
$page_title = 'PLO Program';

$plos = $db->query("SELECT p.*,
    (SELECT COUNT(*) FROM pemetaan_clo_plo m WHERE m.plo_id=p.id) AS total_mapping
    FROM plo p ORDER BY p.kategori, p.kode");

$per_kat = $db->query("SELECT kategori, COUNT(*) cnt FROM plo GROUP BY kategori ORDER BY FIELD(kategori,'Sikap','Pengetahuan','Keterampilan Umum','Keterampilan Khusus')");

$kat_colors = [
    'Sikap'               => '#1e3a5f',
    'Pengetahuan'         => '#0891b2',
    'Keterampilan Umum'   => '#7c3aed',
    'Keterampilan Khusus' => '#b45309',
];
$kat_icons = [
    'Sikap'               => 'bi-heart-fill',
    'Pengetahuan'         => 'bi-lightbulb-fill',
    'Keterampilan Umum'   => 'bi-people-fill',
    'Keterampilan Khusus' => 'bi-gear-fill',
];

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-trophy-fill me-2 text-primary-custom"></i>Program Learning Outcomes (PLO / CPL)</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/user/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">PLO Program</li>
            </ol></nav>
        </div>
    </div>
</div>

<!-- INFO SINGKAT -->
<div class="card mb-4" style="border-left:4px solid var(--primary)">
    <div class="card-body py-3">
        <div class="d-flex gap-3 align-items-start">
            <div style="width:40px;height:40px;border-radius:10px;background:rgba(30,58,95,0.1);
                        color:var(--primary);display:flex;align-items:center;justify-content:center;
                        font-size:1.2rem;flex-shrink:0">
                <i class="bi bi-info-circle-fill"></i>
            </div>
            <div>
                <div class="fw-700 mb-1">Tentang PLO (Program Learning Outcomes / Capaian Pembelajaran Lulusan)</div>
                <div class="text-muted small" style="line-height:1.7">
                    PLO adalah pernyataan yang mendeskripsikan kompetensi yang diharapkan dimiliki lulusan program studi.
                    Dalam kerangka OBE, setiap mata kuliah wajib memetakan CLO-nya terhadap PLO yang relevan
                    untuk memastikan seluruh kompetensi lulusan terpenuhi secara sistematis.
                    PLO program ini disusun mengacu pada <strong>KKNI</strong> dan <strong>SN-Dikti</strong>.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RINGKASAN PER KATEGORI -->
<div class="row g-3 mb-4">
<?php while ($r = $per_kat->fetch_assoc()):
    $c  = $kat_colors[$r['kategori']] ?? '#666';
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

<!-- DAFTAR PLO PER KATEGORI -->
<?php
$plos->data_seek(0);
$plo_by_kat = [];
while ($p = $plos->fetch_assoc()) $plo_by_kat[$p['kategori']][] = $p;

foreach ($plo_by_kat as $kat => $items):
    $c  = $kat_colors[$kat] ?? '#666';
    $ic = $kat_icons[$kat] ?? 'bi-star';
?>
<div class="card mb-3">
    <div class="card-header d-flex align-items-center gap-2" style="background:<?= $c ?>0d;border-bottom:1px solid <?= $c ?>22">
        <div style="width:32px;height:32px;border-radius:8px;background:<?= $c ?>22;color:<?= $c ?>;
                    display:flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0">
            <i class="bi <?= $ic ?>"></i>
        </div>
        <span class="fw-700" style="color:<?= $c ?>"><?= htmlspecialchars($kat) ?></span>
        <span class="badge rounded-pill ms-auto" style="background:<?= $c ?>22;color:<?= $c ?>">
            <?= count($items) ?> PLO
        </span>
    </div>
    <div class="card-body p-0">
        <?php foreach ($items as $idx => $p): ?>
        <div class="d-flex gap-3 px-4 py-3 <?= $idx < count($items)-1 ? 'border-bottom' : '' ?>">
            <div class="flex-shrink-0 mt-1">
                <span class="badge fw-700 rounded-pill px-3 py-2"
                      style="background:<?= $c ?>22;color:<?= $c ?>;font-size:0.8rem;min-width:72px;text-align:center">
                    <?= htmlspecialchars($p['kode']) ?>
                </span>
            </div>
            <div class="flex-grow-1">
                <div style="line-height:1.65;font-size:0.9rem"><?= htmlspecialchars($p['deskripsi']) ?></div>
            </div>
            <div class="flex-shrink-0 text-end" style="min-width:80px">
                <?php if ($p['total_mapping'] > 0): ?>
                <span class="badge bg-success rounded-pill">
                    <i class="bi bi-link-45deg me-1"></i><?= $p['total_mapping'] ?> CLO
                </span>
                <?php else: ?>
                <span class="badge bg-light text-muted rounded-pill">Belum dipetakan</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<!-- PANDUAN TAKSONOMI BLOOM -->
<div class="card mt-2">
    <div class="card-header"><i class="bi bi-diagram-2-fill me-2 text-primary-custom"></i>Referensi Taksonomi Bloom untuk Penulisan CLO</div>
    <div class="card-body">
        <div class="row g-3">
            <?php
            $bloom_guide = [
                ['C1','Mengingat','#94a3b8','Menyebutkan, mendefinisikan, mengenali, mendaftar, menamakan','Sebutkan 5 algoritma pencarian yang umum digunakan'],
                ['C2','Memahami','#60a5fa','Menjelaskan, merangkum, mengklasifikasikan, membedakan','Jelaskan perbedaan antara BFS dan DFS'],
                ['C3','Menerapkan','#34d399','Mengimplementasikan, menggunakan, menjalankan, menghitung','Implementasikan algoritma sorting dalam Python'],
                ['C4','Menganalisis','#f472b6','Menganalisis, membandingkan, menguji, memeriksa','Analisis kompleksitas waktu dan ruang algoritma'],
                ['C5','Mengevaluasi','#a78bfa','Mengevaluasi, menilai, memutuskan, memvalidasi','Evaluasi performa model ML menggunakan metrik yang tepat'],
                ['C6','Mencipta','#fb923c','Merancang, membangun, mengembangkan, merumuskan','Rancang arsitektur sistem AI untuk deteksi fraud'],
            ];
            foreach ($bloom_guide as [$level,$name,$color,$verbs,$example]):
            ?>
            <div class="col-md-4">
                <div class="p-3 rounded h-100" style="background:<?= $color ?>18;border:1px solid <?= $color ?>44">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge fw-700" style="background:<?= $color ?>;color:#fff;font-size:0.8rem"><?= $level ?></span>
                        <span class="fw-700" style="color:<?= $color ?>"><?= $name ?></span>
                    </div>
                    <div class="text-muted small mb-1"><strong>Kata kerja:</strong> <?= $verbs ?></div>
                    <div class="text-muted small"><strong>Contoh:</strong> "<?= $example ?>"</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

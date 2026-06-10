<?php
// Profil dapat diakses admin maupun dosen
// Admin: admin/pages/profil.php  — Dosen: user/pages/profil.php
// Keduanya include file ini setelah menentukan base path

require_once __DIR__ . '/../../config/database.php';
requireLogin();

$db  = getDB();
$uid = $_SESSION['user_id'];
$page_title = 'Profil Saya';

// PROSES UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'update_profil') {
        $nama  = clean($_POST['nama_lengkap'] ?? '');
        $nidn  = clean($_POST['nidn'] ?? '');
        $email = clean($_POST['email'] ?? '');

        if (empty($nama) || empty($email)) {
            setFlash('danger', 'Nama dan email tidak boleh kosong.');
        } else {
            $db->query("UPDATE users SET nama_lengkap='$nama', nidn='$nidn', email='$email' WHERE id=$uid");
            $_SESSION['nama'] = $nama;
            $_SESSION['email'] = $email;
            setFlash('success', 'Profil berhasil diperbarui.');
        }
        redirect(isAdmin()
            ? APP_URL . '/admin/pages/profil.php'
            : APP_URL . '/user/pages/profil.php');
    }

    if ($act === 'ganti_password') {
        $old_pwd  = $_POST['old_password'] ?? '';
        $new_pwd  = $_POST['new_password'] ?? '';
        $new_pwd2 = $_POST['new_password2'] ?? '';

        $user = $db->query("SELECT password FROM users WHERE id=$uid")->fetch_assoc();

        if (!password_verify($old_pwd, $user['password'])) {
            setFlash('danger', 'Password lama tidak sesuai.');
        } elseif (strlen($new_pwd) < 6) {
            setFlash('danger', 'Password baru minimal 6 karakter.');
        } elseif ($new_pwd !== $new_pwd2) {
            setFlash('danger', 'Konfirmasi password baru tidak sesuai.');
        } else {
            $hash = password_hash($new_pwd, PASSWORD_DEFAULT);
            $db->query("UPDATE users SET password='$hash' WHERE id=$uid");
            setFlash('success', 'Password berhasil diubah.');
        }
        redirect(isAdmin()
            ? APP_URL . '/admin/pages/profil.php'
            : APP_URL . '/user/pages/profil.php');
    }
}

// AMBIL DATA USER
$user = $db->query("SELECT * FROM users WHERE id=$uid")->fetch_assoc();

// Statistik user
if (isAdmin()) {
    $stats = [
        'Total Dosen'   => $db->query("SELECT COUNT(*) c FROM users WHERE role='dosen'")->fetch_assoc()['c'],
        'Total MK'      => $db->query("SELECT COUNT(*) c FROM mata_kuliah")->fetch_assoc()['c'],
        'Total PLO'     => $db->query("SELECT COUNT(*) c FROM plo")->fetch_assoc()['c'],
        'Total Kurikulum' => $db->query("SELECT COUNT(*) c FROM kurikulum")->fetch_assoc()['c'],
    ];
} else {
    $stats = [
        'MK Diampu'     => $db->query("SELECT COUNT(DISTINCT mk_id) c FROM dosen_mk WHERE dosen_id=$uid")->fetch_assoc()['c'],
        'Kurikulum'     => $db->query("SELECT COUNT(*) c FROM kurikulum WHERE dosen_id=$uid")->fetch_assoc()['c'],
        'Disetujui'     => $db->query("SELECT COUNT(*) c FROM kurikulum WHERE dosen_id=$uid AND status='Disetujui'")->fetch_assoc()['c'],
        'Total CLO'     => $db->query("SELECT COUNT(*) c FROM clo c2 JOIN kurikulum k ON c2.kurikulum_id=k.id WHERE k.dosen_id=$uid")->fetch_assoc()['c'],
    ];
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1><i class="bi bi-person-circle me-2 text-primary-custom"></i>Profil Saya</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= APP_URL ?>/<?= isAdmin()?'admin':'user' ?>/index.php">Dashboard</a></li>
            <li class="breadcrumb-item active">Profil</li>
        </ol></nav>
    </div>
</div>

<div class="row g-3">
    <!-- KARTU PROFIL -->
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body py-4">
                <!-- Avatar besar -->
                <div style="width:88px;height:88px;border-radius:50%;background:var(--primary);
                            color:#fff;display:flex;align-items:center;justify-content:center;
                            font-size:2.2rem;font-weight:800;margin:0 auto 16px;
                            border:4px solid rgba(30,58,95,0.15)">
                    <?= strtoupper(substr($user['nama_lengkap'],0,1)) ?>
                </div>
                <h5 class="fw-700 mb-1"><?= htmlspecialchars($user['nama_lengkap']) ?></h5>
                <div class="mb-2">
                    <?php if ($user['role']==='admin'): ?>
                    <span class="badge bg-dark rounded-pill px-3"><i class="bi bi-shield-fill me-1"></i>Administrator</span>
                    <?php else: ?>
                    <span class="badge bg-primary rounded-pill px-3"><i class="bi bi-person-badge me-1"></i>Dosen</span>
                    <?php endif; ?>
                </div>
                <?php if ($user['nidn']): ?>
                <div class="text-muted small mb-1"><i class="bi bi-id-card me-1"></i>NIDN: <?= htmlspecialchars($user['nidn']) ?></div>
                <?php endif; ?>
                <div class="text-muted small mb-1"><i class="bi bi-envelope me-1"></i><?= htmlspecialchars($user['email']) ?></div>
                <div class="text-muted small mb-3"><i class="bi bi-person me-1"></i>@<?= htmlspecialchars($user['username']) ?></div>
                <div class="text-muted small">
                    <i class="bi bi-clock-history me-1"></i>
                    Login terakhir: <?= $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Belum pernah' ?>
                </div>
            </div>
        </div>

        <!-- Statistik -->
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-bar-chart-fill me-2 text-primary-custom"></i>Statistik</div>
            <div class="card-body p-0">
                <?php foreach ($stats as $label => $val): ?>
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <span class="text-muted small"><?= $label ?></span>
                    <span class="badge bg-primary rounded-pill"><?= $val ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- FORM PROFIL + GANTI PASSWORD -->
    <div class="col-md-8">
        <!-- Update Profil -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-pencil-fill me-2 text-primary-custom"></i>Perbarui Informasi Profil</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="act" value="update_profil">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control"
                                   value="<?= htmlspecialchars($user['nama_lengkap']) ?>" required
                                   placeholder="Nama lengkap beserta gelar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">NIDN</label>
                            <input type="text" name="nidn" class="form-control"
                                   value="<?= htmlspecialchars($user['nidn'] ?? '') ?>"
                                   placeholder="Nomor Induk Dosen Nasional">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control bg-light"
                                   value="<?= htmlspecialchars($user['username']) ?>" readonly>
                            <div class="form-text">Username tidak dapat diubah.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control bg-light"
                                   value="<?= ucfirst($user['role']) ?>" readonly>
                        </div>
                    </div>
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-primary-custom">
                            <i class="bi bi-save me-1"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Ganti Password -->
        <div class="card">
            <div class="card-header"><i class="bi bi-lock-fill me-2 text-primary-custom"></i>Ganti Password</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="act" value="ganti_password">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Password Lama <span class="text-danger">*</span></label>
                            <input type="password" name="old_password" class="form-control" required
                                   placeholder="Masukkan password saat ini">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                            <input type="password" name="new_password" id="newPwd" class="form-control" required
                                   placeholder="Minimal 6 karakter" minlength="6">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <input type="password" name="new_password2" id="newPwd2" class="form-control" required
                                   placeholder="Ulangi password baru">
                        </div>
                        <div class="col-12">
                            <div id="pwdMatch" class="form-text" style="display:none"></div>
                        </div>
                    </div>
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="bi bi-lock me-1"></i>Ubah Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Realtime password match check
document.getElementById('newPwd2').addEventListener('input', function() {
    const pwd  = document.getElementById('newPwd').value;
    const pwd2 = this.value;
    const el   = document.getElementById('pwdMatch');
    el.style.display = pwd2 ? 'block' : 'none';
    if (pwd === pwd2) {
        el.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i><span class="text-success">Password cocok</span>';
    } else {
        el.innerHTML = '<i class="bi bi-x-circle-fill text-danger me-1"></i><span class="text-danger">Password tidak cocok</span>';
    }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

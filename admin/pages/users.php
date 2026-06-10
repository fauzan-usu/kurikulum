<?php
require_once __DIR__ . '/../../config/database.php';
requireAdmin();

$db = getDB();
$page_title = 'Manajemen User';
$action = $_GET['action'] ?? 'list';
$edit_id = (int)($_GET['id'] ?? 0);

// ── PROSES FORM ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['act'] ?? '';

    if ($act === 'simpan') {
        $nama     = clean($_POST['nama_lengkap'] ?? '');
        $email    = clean($_POST['email'] ?? '');
        $username = clean($_POST['username'] ?? '');
        $nidn     = clean($_POST['nidn'] ?? '');
        $role     = in_array($_POST['role'], ['admin','dosen']) ? $_POST['role'] : 'dosen';
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $id_edit   = (int)($_POST['id'] ?? 0);

        if (empty($nama) || empty($email) || empty($username)) {
            setFlash('danger', 'Nama, email, dan username wajib diisi.');
        } else {
            if ($id_edit) {
                // UPDATE
                $pwd_sql = '';
                if (!empty($_POST['password'])) {
                    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
                    $pwd_sql = ", password='$hash'";
                }
                $db->query("UPDATE users SET
                    nama_lengkap='$nama', email='$email', username='$username',
                    nidn='$nidn', role='$role', is_active=$is_active $pwd_sql
                    WHERE id=$id_edit");
                setFlash('success', 'Data user berhasil diperbarui.');
            } else {
                // INSERT
                $password = $_POST['password'] ?? 'password';
                $hash = password_hash($password, PASSWORD_DEFAULT);
                // Cek duplikasi
                $cek = $db->query("SELECT id FROM users WHERE username='$username' OR email='$email'");
                if ($cek->num_rows > 0) {
                    setFlash('danger', 'Username atau email sudah digunakan.');
                } else {
                    $db->query("INSERT INTO users (nama_lengkap, email, username, password, nidn, role, is_active)
                        VALUES ('$nama','$email','$username','$hash','$nidn','$role',$is_active)");
                    $new_id = $db->insert_id;
                    // Kirim notifikasi ke user baru
                    $db->query("INSERT INTO notifikasi (user_id, judul, pesan) VALUES
                        ($new_id, 'Selamat Datang!', 'Akun Anda telah dibuat oleh administrator. Silakan mulai menggunakan sistem.')");
                    setFlash('success', 'User baru berhasil ditambahkan.');
                }
            }
        }
        redirect(APP_URL . '/admin/pages/users.php');
    }

    if ($act === 'hapus') {
        $id_del = (int)($_POST['id'] ?? 0);
        // Jangan hapus akun sendiri
        if ($id_del == $_SESSION['user_id']) {
            setFlash('danger', 'Tidak dapat menghapus akun sendiri.');
        } else {
            $db->query("DELETE FROM users WHERE id=$id_del AND role!='admin'");
            setFlash('success', 'User berhasil dihapus.');
        }
        redirect(APP_URL . '/admin/pages/users.php');
    }

    if ($act === 'toggle_active') {
        $id_tog = (int)($_POST['id'] ?? 0);
        $db->query("UPDATE users SET is_active = 1 - is_active WHERE id=$id_tog");
        setFlash('success', 'Status user diperbarui.');
        redirect(APP_URL . '/admin/pages/users.php');
    }
}

// ── DATA UNTUK FORM EDIT ──────────────────────────────────────────────────────
$edit_user = null;
if (($action === 'edit' || $action === 'tambah') && $edit_id) {
    $edit_user = $db->query("SELECT * FROM users WHERE id=$edit_id")->fetch_assoc();
    if (!$edit_user) redirect(APP_URL . '/admin/pages/users.php');
}

// ── LIST USER ─────────────────────────────────────────────────────────────────
$search = clean($_GET['q'] ?? '');
$where  = $search ? "WHERE nama_lengkap LIKE '%$search%' OR username LIKE '%$search%' OR email LIKE '%$search%'" : '';
$users  = $db->query("SELECT u.*, (SELECT COUNT(*) FROM kurikulum k WHERE k.dosen_id=u.id) AS total_kur
    FROM users u $where ORDER BY u.role ASC, u.nama_lengkap ASC");

include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h1><i class="bi bi-people-fill me-2 text-primary-custom"></i>Manajemen User</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/admin/index.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Manajemen User</li>
            </ol></nav>
        </div>
        <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#modalUser"
                onclick="prepareAdd()">
            <i class="bi bi-person-plus-fill me-1"></i>Tambah User
        </button>
    </div>
</div>

<!-- SEARCH & FILTER -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 align-items-center flex-wrap">
            <div class="input-group" style="max-width:320px;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" class="form-control border-start-0 ps-0"
                       placeholder="Cari nama, username, email..."
                       value="<?= htmlspecialchars($search) ?>">
            </div>
            <button class="btn btn-outline-primary btn-sm">Cari</button>
            <?php if ($search): ?>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- TABEL USER -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Daftar User Sistem</span>
        <span class="badge bg-secondary"><?= $users->num_rows ?> user</span>
    </div>
    <div class="table-responsive">
        <table class="table table-custom mb-0">
            <thead><tr>
                <th>#</th>
                <th>Nama Lengkap</th>
                <th>Username / Email</th>
                <th>NIDN</th>
                <th>Role</th>
                <th>Kurikulum</th>
                <th>Status</th>
                <th>Login Terakhir</th>
                <th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php $no = 1; while ($u = $users->fetch_assoc()): ?>
            <tr>
                <td class="text-muted small"><?= $no++ ?></td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar-sm flex-shrink-0"><?= strtoupper(substr($u['nama_lengkap'],0,1)) ?></div>
                        <div>
                            <div class="fw-600"><?= htmlspecialchars($u['nama_lengkap']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($u['prodi'] ?? '-') ?></div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="fw-500"><?= htmlspecialchars($u['username']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($u['email']) ?></div>
                </td>
                <td class="small"><?= htmlspecialchars($u['nidn'] ?? '-') ?></td>
                <td>
                    <?php if ($u['role'] === 'admin'): ?>
                    <span class="badge bg-dark rounded-pill"><i class="bi bi-shield-fill me-1"></i>Admin</span>
                    <?php else: ?>
                    <span class="badge bg-primary rounded-pill"><i class="bi bi-person-badge me-1"></i>Dosen</span>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark"><?= $u['total_kur'] ?></span>
                </td>
                <td>
                    <span class="badge <?= $u['is_active'] ? 'bg-success' : 'bg-secondary' ?> rounded-pill">
                        <?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                    </span>
                </td>
                <td class="small text-muted">
                    <?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : 'Belum pernah' ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-outline-primary" title="Edit"
                                onclick="prepareEdit(<?= htmlspecialchars(json_encode($u)) ?>)"
                                data-bs-toggle="modal" data-bs-target="#modalUser">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="act" value="toggle_active">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>"
                                    title="<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>"
                                    data-confirm="<?= $u['is_active'] ? 'Nonaktifkan user ini?' : 'Aktifkan user ini?' ?>">
                                <i class="bi bi-<?= $u['is_active'] ? 'pause-circle' : 'play-circle' ?>"></i>
                            </button>
                        </form>
                        <?php if ($u['role'] !== 'admin'): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="act" value="hapus">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                    data-confirm="Yakin hapus user ini? Semua kurikulum terkait akan ikut terhapus.">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php if ($users->num_rows === 0): ?>
            <tr><td colspan="9">
                <div class="empty-state">
                    <i class="bi bi-people"></i>
                    <p>Belum ada user yang terdaftar.</p>
                </div>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH/EDIT USER -->
<div class="modal fade" id="modalUser" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff;">
                <h5 class="modal-title" id="modalUserTitle">
                    <i class="bi bi-person-plus me-2"></i>Tambah User Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="act" value="simpan">
                <input type="hidden" name="id" id="formId" value="">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" id="formNama" class="form-control" required
                                   placeholder="Nama lengkap beserta gelar">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">NIDN</label>
                            <input type="text" name="nidn" id="formNidn" class="form-control"
                                   placeholder="Nomor Induk Dosen Nasional">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="formEmail" class="form-control" required
                                   placeholder="email@usu.ac.id">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="formUsername" class="form-control" required
                                   placeholder="username untuk login">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" id="pwdLabel">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" id="formPassword" class="form-control"
                                   placeholder="Minimal 6 karakter">
                            <div class="form-text" id="pwdHint"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="role" id="formRole" class="form-select" required>
                                <option value="dosen">Dosen</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_active" id="formActive" value="1" checked>
                                <label class="form-check-label" for="formActive">Akun Aktif</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-custom">
                        <i class="bi bi-save me-1"></i>Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function prepareAdd() {
    document.getElementById('modalUserTitle').innerHTML = '<i class="bi bi-person-plus me-2"></i>Tambah User Baru';
    document.getElementById('formId').value = '';
    document.getElementById('formNama').value = '';
    document.getElementById('formNidn').value = '';
    document.getElementById('formEmail').value = '';
    document.getElementById('formUsername').value = '';
    document.getElementById('formPassword').value = '';
    document.getElementById('formPassword').required = true;
    document.getElementById('formRole').value = 'dosen';
    document.getElementById('formActive').checked = true;
    document.getElementById('pwdLabel').innerHTML = 'Password <span class="text-danger">*</span>';
    document.getElementById('pwdHint').textContent = '';
}

function prepareEdit(u) {
    document.getElementById('modalUserTitle').innerHTML = '<i class="bi bi-pencil me-2"></i>Edit User';
    document.getElementById('formId').value = u.id;
    document.getElementById('formNama').value = u.nama_lengkap;
    document.getElementById('formNidn').value = u.nidn || '';
    document.getElementById('formEmail').value = u.email;
    document.getElementById('formUsername').value = u.username;
    document.getElementById('formPassword').value = '';
    document.getElementById('formPassword').required = false;
    document.getElementById('formRole').value = u.role;
    document.getElementById('formActive').checked = u.is_active == 1;
    document.getElementById('pwdLabel').innerHTML = 'Password Baru';
    document.getElementById('pwdHint').textContent = 'Kosongkan jika tidak ingin mengubah password.';
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

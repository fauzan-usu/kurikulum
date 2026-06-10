<?php
require_once __DIR__ . '/config/database.php';

if (isLoggedIn()) {
    redirect(APP_URL . '/' . ($_SESSION['role'] === 'admin' ? 'admin' : 'user') . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password tidak boleh kosong.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, nama_lengkap, email, username, password, role, is_active FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && $user['is_active'] == 1 && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['nama']     = $user['nama_lengkap'];
            $_SESSION['email']    = $user['email'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            // Update last login
            $db->query("UPDATE users SET last_login=NOW() WHERE id=" . $user['id']);

            setFlash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');
            redirect(APP_URL . '/' . ($user['role'] === 'admin' ? 'admin' : 'user') . '/index.php');
        } else {
            if ($user && $user['is_active'] == 0) {
                $error = 'Akun Anda tidak aktif. Hubungi administrator.';
            } else {
                $error = 'Username atau password salah.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary:#1e3a5f; --accent:#f6a623; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            background: var(--primary);
        }
        .login-left {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 40px;
            color: #fff;
            background: linear-gradient(135deg, #1e3a5f 0%, #2d5282 50%, #1e3a5f 100%);
            position: relative;
            overflow: hidden;
        }
        .login-left::before {
            content: '';
            position: absolute;
            width: 500px; height: 500px;
            background: rgba(246,166,35,0.08);
            border-radius: 50%;
            top: -100px; right: -150px;
        }
        .login-left::after {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            background: rgba(255,255,255,0.04);
            border-radius: 50%;
            bottom: -80px; left: -80px;
        }
        .login-right {
            width: 480px;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 48px 40px;
        }
        .login-logo {
            width: 72px; height: 72px;
            background: var(--accent);
            border-radius: 18px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2rem; color: var(--primary);
            margin-bottom: 24px;
        }
        .app-tagline { font-size: 0.95rem; color: rgba(255,255,255,0.7); max-width: 340px; text-align: center; line-height: 1.6; margin-top: 8px; }
        .obe-feature { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; font-size: 0.9rem; color: rgba(255,255,255,0.85); }
        .obe-feature i { color: var(--accent); font-size: 1rem; }
        .form-control {
            border: 1.5px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 0.9rem;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
        }
        .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(30,58,95,0.12); }
        .btn-login {
            background: var(--primary); color: #fff;
            border: none; border-radius: 10px;
            padding: 12px; font-size: 0.95rem; font-weight: 700;
            width: 100%; cursor: pointer;
            transition: all 0.2s;
        }
        .btn-login:hover { background: #2d5282; transform: translateY(-1px); box-shadow: 0 4px 12px rgba(30,58,95,0.3); }
        .input-group-text { background: #f1f5f9; border: 1.5px solid #e2e8f0; border-right: none; border-radius: 10px 0 0 10px; color: #718096; }
        .input-group .form-control { border-left: none; border-radius: 0 10px 10px 0; }
        .input-group .form-control:focus { border-color: var(--primary); }
        .input-group:focus-within .input-group-text { border-color: var(--primary); }
        .demo-box { background: #f0f4ff; border: 1px solid #c7d2fe; border-radius: 10px; padding: 14px; margin-top: 20px; font-size: 0.8rem; }
        @media (max-width: 768px) {
            .login-left { display: none; }
            .login-right { width: 100%; }
        }
    </style>
</head>
<body>
    <!-- KIRI: Branding -->
    <div class="login-left">
        <div style="position:relative;z-index:1;text-align:center;">
            <div class="login-logo mx-auto">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <h2 style="font-size:1.8rem;font-weight:800;margin-bottom:8px;"><?= APP_NAME ?></h2>
            <p class="app-tagline">Sistem Manajemen Kurikulum Berbasis Outcome-Based Education untuk Program Studi Ilmu Komputer</p>

            <div style="margin-top:36px;text-align:left;max-width:320px;">
                <div class="obe-feature"><i class="bi bi-check-circle-fill"></i>Pengelolaan PLO dan CLO terintegrasi</div>
                <div class="obe-feature"><i class="bi bi-check-circle-fill"></i>Matriks pemetaan CLO-PLO otomatis</div>
                <div class="obe-feature"><i class="bi bi-check-circle-fill"></i>Pembuatan RPS berbasis capaian</div>
                <div class="obe-feature"><i class="bi bi-check-circle-fill"></i>Alur persetujuan kurikulum</div>
                <div class="obe-feature"><i class="bi bi-check-circle-fill"></i>Laporan dan statistik kurikulum</div>
            </div>

            <div style="margin-top:40px;color:rgba(255,255,255,0.45);font-size:0.75rem;">
                <?= APP_FAKULTAS ?> • v<?= APP_VERSION ?>
            </div>
        </div>
    </div>

    <!-- KANAN: Form Login -->
    <div class="login-right">
        <div style="margin-bottom:32px;">
            <h3 style="font-size:1.4rem;font-weight:800;color:#1a202c;margin-bottom:4px;">Masuk ke Sistem</h3>
            <p style="color:#718096;font-size:0.875rem;">Gunakan kredensial akun Anda untuk mengakses sistem.</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2" style="border-radius:10px;font-size:0.875rem;">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="d-block mb-1" style="font-size:0.82rem;font-weight:600;color:#374151;">Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control"
                           placeholder="Masukkan username..."
                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="d-block mb-1" style="font-size:0.82rem;font-weight:600;color:#374151;">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" id="passwordInput"
                           placeholder="Masukkan password..." required>
                    <button type="button" class="btn btn-outline-secondary" style="border-radius:0 10px 10px 0;border-left:none;"
                            onclick="togglePwd()">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Sekarang
            </button>
        </form>

        <!-- Demo credentials -->
        <div class="demo-box">
            <div style="font-weight:700;color:#1a202c;margin-bottom:8px;"><i class="bi bi-info-circle me-1 text-primary"></i>Akun Demo</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;color:#4a5568;">
                <div><span style="color:#718096">Admin:</span> <code onclick="fillLogin('admin','password')" style="cursor:pointer;background:#e0e7ff;padding:1px 5px;border-radius:4px;">admin / password</code></div>
                <div><span style="color:#718096">Dosen:</span> <code onclick="fillLogin('fauzan','password')" style="cursor:pointer;background:#e0e7ff;padding:1px 5px;border-radius:4px;">fauzan / password</code></div>
            </div>
            <div style="margin-top:6px;color:#9ca3af;font-size:0.72rem;">Klik kode di atas untuk mengisi otomatis.</div>
        </div>

        <div style="margin-top:24px;text-align:center;color:#9ca3af;font-size:0.75rem;">
            <?= APP_PRODI ?> • <?= APP_FAKULTAS ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function togglePwd() {
        const inp = document.getElementById('passwordInput');
        const ico = document.getElementById('eyeIcon');
        if (inp.type === 'password') {
            inp.type = 'text';
            ico.className = 'bi bi-eye-slash';
        } else {
            inp.type = 'password';
            ico.className = 'bi bi-eye';
        }
    }
    function fillLogin(user, pass) {
        document.querySelector('[name=username]').value = user;
        document.getElementById('passwordInput').value = pass;
    }
    </script>
</body>
</html>

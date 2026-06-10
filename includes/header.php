<?php
// includes/header.php
// Pastikan config sudah di-include sebelum memanggil file ini
$flash = getFlash();
$unread_notif = isLoggedIn() ? getUnreadNotif($_SESSION['user_id']) : 0;
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' — ' : '' ?><?= APP_NAME ?></title>
    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- NAVBAR TOP -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary-custom fixed-top shadow-sm" id="mainNavbar">
    <div class="container-fluid px-3">
        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= APP_URL ?>/<?= isAdmin() ? 'admin' : 'user' ?>/index.php">
            <div class="brand-icon">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <div class="brand-text">
                <span class="brand-name"><?= APP_NAME ?></span>
                <span class="brand-sub d-none d-md-block">Outcome-Based Education</span>
            </div>
        </a>

        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarCollapse">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1">
                <!-- Notifikasi -->
                <li class="nav-item dropdown">
                    <a class="nav-link notif-btn position-relative" href="#" data-bs-toggle="dropdown">
                        <i class="bi bi-bell-fill fs-5"></i>
                        <?php if ($unread_notif > 0): ?>
                        <span class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill notif-badge"><?= $unread_notif ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end notif-dropdown shadow border-0">
                        <div class="notif-header d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong class="small">Notifikasi</strong>
                            <?php if ($unread_notif > 0): ?>
                            <a href="<?= APP_URL ?>/ajax/notif.php?action=read_all" class="text-primary small text-decoration-none">Tandai semua dibaca</a>
                            <?php endif; ?>
                        </div>
                        <div id="notifList" style="max-height:300px;overflow-y:auto;">
                            <div class="text-center py-3 text-muted small"><i class="bi bi-hourglass-split"></i> Memuat...</div>
                        </div>
                    </div>
                </li>

                <!-- User Dropdown -->
                <li class="nav-item dropdown">
                    <a class="nav-link user-btn d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                        <div class="user-avatar-sm">
                            <?= strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1)) ?>
                        </div>
                        <div class="d-none d-lg-block text-start">
                            <div class="user-name-nav"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></div>
                            <div class="user-role-nav"><?= ucfirst($_SESSION['role'] ?? '') ?></div>
                        </div>
                        <i class="bi bi-chevron-down small ms-1"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-1">
                        <li><h6 class="dropdown-header"><?= htmlspecialchars($_SESSION['nama'] ?? '') ?></h6></li>
                        <li><a class="dropdown-item" href="<?= APP_URL ?>/<?= isAdmin() ? 'admin' : 'user' ?>/pages/profil.php"><i class="bi bi-person me-2 text-primary"></i>Profil Saya</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Keluar</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- WRAPPER LAYOUT -->
<div class="app-wrapper">
    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-inner">
            <?php if (isAdmin()): ?>
            <!-- MENU ADMIN -->
            <nav class="sidebar-nav">
                <div class="nav-section-label">MENU UTAMA</div>
                <a href="<?= APP_URL ?>/admin/index.php" class="nav-link-item <?= $current_page=='index.php'&&$current_dir=='admin'?'active':'' ?>">
                    <i class="bi bi-grid-fill"></i><span>Dashboard</span>
                </a>
                <a href="<?= APP_URL ?>/admin/pages/users.php" class="nav-link-item <?= $current_page=='users.php'?'active':'' ?>">
                    <i class="bi bi-people-fill"></i><span>Manajemen User</span>
                </a>
                <a href="<?= APP_URL ?>/admin/pages/mata_kuliah.php" class="nav-link-item <?= $current_page=='mata_kuliah.php'?'active':'' ?>">
                    <i class="bi bi-book-fill"></i><span>Mata Kuliah</span>
                </a>
                <a href="<?= APP_URL ?>/admin/pages/plo.php" class="nav-link-item <?= $current_page=='plo.php'?'active':'' ?>">
                    <i class="bi bi-trophy-fill"></i><span>PLO / CPL Program</span>
                </a>
                <a href="<?= APP_URL ?>/admin/pages/pengampu.php" class="nav-link-item <?= $current_page=='pengampu.php'?'active':'' ?>">
                    <i class="bi bi-person-badge-fill"></i><span>Pengampu MK</span>
                </a>

                <div class="nav-section-label mt-3">KURIKULUM</div>
                <a href="<?= APP_URL ?>/admin/pages/kurikulum.php" class="nav-link-item <?= $current_page=='kurikulum.php'?'active':'' ?>">
                    <i class="bi bi-file-earmark-text-fill"></i><span>Semua Kurikulum</span>
                </a>
                <a href="<?= APP_URL ?>/admin/pages/pemetaan.php" class="nav-link-item <?= $current_page=='pemetaan.php'?'active':'' ?>">
                    <i class="bi bi-diagram-3-fill"></i><span>Matriks PLO-CLO</span>
                </a>
                <a href="<?= APP_URL ?>/admin/pages/laporan.php" class="nav-link-item <?= $current_page=='laporan.php'?'active':'' ?>">
                    <i class="bi bi-bar-chart-fill"></i><span>Laporan & Statistik</span>
                </a>
            </nav>
            <?php else: ?>
            <!-- MENU DOSEN -->
            <nav class="sidebar-nav">
                <div class="nav-section-label">MENU UTAMA</div>
                <a href="<?= APP_URL ?>/user/index.php" class="nav-link-item <?= $current_page=='index.php'&&$current_dir=='user'?'active':'' ?>">
                    <i class="bi bi-grid-fill"></i><span>Dashboard</span>
                </a>
                <a href="<?= APP_URL ?>/user/pages/mk_saya.php" class="nav-link-item <?= $current_page=='mk_saya.php'?'active':'' ?>">
                    <i class="bi bi-book-fill"></i><span>Mata Kuliah Saya</span>
                </a>

                <div class="nav-section-label mt-3">KURIKULUM OBE</div>
                <a href="<?= APP_URL ?>/user/pages/kurikulum.php" class="nav-link-item <?= $current_page=='kurikulum.php'?'active':'' ?>">
                    <i class="bi bi-file-earmark-text-fill"></i><span>Kurikulum Saya</span>
                </a>
                <a href="<?= APP_URL ?>/user/pages/buat_kurikulum.php" class="nav-link-item <?= $current_page=='buat_kurikulum.php'?'active':'' ?>">
                    <i class="bi bi-plus-circle-fill"></i><span>Buat Kurikulum Baru</span>
                </a>

                <div class="nav-section-label mt-3">REFERENSI</div>
                <a href="<?= APP_URL ?>/user/pages/plo.php" class="nav-link-item <?= $current_page=='plo.php'?'active':'' ?>">
                    <i class="bi bi-trophy-fill"></i><span>PLO Program</span>
                </a>
                <a href="<?= APP_URL ?>/user/pages/semua_mk.php" class="nav-link-item <?= $current_page=='semua_mk.php'?'active':'' ?>">
                    <i class="bi bi-collection-fill"></i><span>Katalog Mata Kuliah</span>
                </a>
            </nav>
            <?php endif; ?>

            <!-- Footer Sidebar -->
            <div class="sidebar-footer">
                <div class="text-muted small"><?= APP_FAKULTAS ?></div>
            </div>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <main class="main-content" id="mainContent">
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'danger' ? 'danger' : 'warning') ?> alert-dismissible fade show mx-3 mt-3 mb-0 shadow-sm" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'exclamation-triangle-fill' ?> me-2"></i>
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

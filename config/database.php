<?php
// =====================================================
// KONFIGURASI DATABASE
// OBE Kurikulum - Ilmu Komputer S1 USU
// =====================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'obe_kurikulum');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'OBE Kurikulum IK-S1');
define('APP_SUBTITLE', 'Sistem Manajemen Kurikulum OBE Ilmu Komputer');
define('APP_PRODI', 'Program Studi Ilmu Komputer');
define('APP_FAKULTAS', 'FASILKOMTI - Universitas Sumatera Utara');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/obe_kurikulum');

// Fungsi koneksi database
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('<div style="font-family:sans-serif;background:#fee;padding:20px;border:1px solid red;margin:20px;">
                <h3>❌ Koneksi Database Gagal</h3>
                <p>Error: ' . htmlspecialchars($conn->connect_error) . '</p>
                <p>Pastikan XAMPP berjalan dan database <strong>obe_kurikulum</strong> sudah diimport.</p>
            </div>');
        }
        $conn->set_charset(DB_CHARSET);
    }
    return $conn;
}

// Mulai session jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_name('OBE_SESSION');
    session_start();
}

// Fungsi sanitasi input
function clean($data) {
    $db = getDB();
    return $db->real_escape_string(htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8'));
}

// Fungsi redirect
function redirect($url) {
    header("Location: $url");
    exit;
}

// Cek login
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Cek role
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isDosen() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'dosen';
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        redirect(APP_URL . '/login.php');
    }
}

// Require admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        redirect(APP_URL . '/user/index.php');
    }
}

// Hitung notifikasi belum dibaca
function getUnreadNotif($user_id) {
    $db = getDB();
    $uid = (int)$user_id;
    $result = $db->query("SELECT COUNT(*) as total FROM notifikasi WHERE user_id=$uid AND is_read=0");
    $row = $result->fetch_assoc();
    return $row['total'];
}

// Flash message
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>

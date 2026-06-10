<?php
require_once __DIR__ . '/../config/database.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode([]);
    exit;
}

header('Content-Type: application/json');

$db  = getDB();
$uid = (int)$_SESSION['user_id'];
$act = $_GET['action'] ?? 'get';

if ($act === 'get') {
    $notifs = $db->query("SELECT id, judul, pesan, is_read, link, created_at
        FROM notifikasi WHERE user_id=$uid
        ORDER BY created_at DESC LIMIT 10");

    $result = [];
    while ($n = $notifs->fetch_assoc()) {
        $dt = new DateTime($n['created_at']);
        $now = new DateTime();
        $diff = $now->diff($dt);

        if ($diff->days > 0) {
            $waktu = $diff->days . ' hari lalu';
        } elseif ($diff->h > 0) {
            $waktu = $diff->h . ' jam lalu';
        } elseif ($diff->i > 0) {
            $waktu = $diff->i . ' menit lalu';
        } else {
            $waktu = 'Baru saja';
        }

        // Tambahkan APP_URL ke link
        $link = $n['link'] ? APP_URL . $n['link'] : '#';

        $result[] = [
            'id'       => $n['id'],
            'judul'    => $n['judul'],
            'pesan'    => strlen($n['pesan']) > 80 ? substr($n['pesan'],0,80).'...' : $n['pesan'],
            'is_read'  => $n['is_read'],
            'link'     => $link,
            'waktu'    => $waktu,
        ];
    }
    echo json_encode($result);

    // Tandai semua sebagai sudah dibaca
    $db->query("UPDATE notifikasi SET is_read=1 WHERE user_id=$uid");
    exit;
}

if ($act === 'read_all') {
    $db->query("UPDATE notifikasi SET is_read=1 WHERE user_id=$uid");
    $redirect = isAdmin()
        ? APP_URL . '/admin/index.php'
        : APP_URL . '/user/index.php';
    header("Location: $redirect");
    exit;
}

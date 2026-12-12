<?php
// File ini mengakhiri sesi Admin dan menghapus tanda masuk dari peramban.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/session_config.php';

// Keluar hanya menerima tindakan yang berasal dari tombol pada halaman.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak didukung.', 'data' => null]);
    exit();
}

// Menghapus catatan Admin dari sesi yang sedang dipakai.
$_SESSION = [];
$cookie = session_get_cookie_params();
if (ini_get('session.use_cookies')) {
    setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
}
// Mengakhiri sesi agar halaman lain meminta Admin masuk kembali.
session_destroy();

echo json_encode(['status' => 'success', 'message' => 'Logout berhasil.', 'data' => null]);
?>

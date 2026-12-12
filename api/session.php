<?php
// File ini memberi tahu halaman apakah Admin masih dalam keadaan masuk.
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/session_config.php';

// Halaman hanya meminta kabar sesi; tidak ada data yang diubah di sini.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak didukung.', 'data' => null]);
    exit();
}

// Mengambil nama Admin jika masih tercatat masuk.
$user = $_SESSION['stockwise_user'] ?? null;
if (!is_array($user) || empty($user['id']) || ($user['role'] ?? '') !== 'admin') {
    echo json_encode(['status' => 'success', 'message' => 'Belum login.', 'data' => null]);
    exit();
}

echo json_encode([
    'status' => 'success',
    'message' => 'Sesi Admin aktif.',
    'data' => [
        'id' => (int)$user['id'],
        'username' => (string)$user['username'],
        'role' => 'Admin'
    ]
], JSON_UNESCAPED_UNICODE);
?>

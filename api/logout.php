<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/session_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Metode request tidak didukung.', 'data' => null]);
    exit();
}

$_SESSION = [];
$cookie = session_get_cookie_params();
if (ini_get('session.use_cookies')) {
    setcookie(session_name(), '', time() - 42000, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
}
session_destroy();

echo json_encode(['status' => 'success', 'message' => 'Logout berhasil.', 'data' => null]);
?>

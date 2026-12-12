<?php
// Menyiapkan sesi masuk yang aman dan tetap bisa diakhiri walau database sedang mati.
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
$sessionSecure = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
session_name('STOCKWISESESSID');
// Mengatur tanda masuk agar tetap terlindungi saat dikirim oleh peramban.
if (PHP_VERSION_ID >= 70300) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $sessionSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
} else {
    session_set_cookie_params(0, '/; samesite=Lax', '', $sessionSecure, true);
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>

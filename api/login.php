<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', null, 405);
}

// 2. Tangkap variabel $_POST dari form login Hilmiyeh/Salwa
$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

// 3. Validasi input kosong
if (empty($username) || empty($password)) {
    stockwiseJsonResponse('error', 'Username dan Password wajib diisi!', null, 422);
}

// 4. Cek akun ke tabel users di MariaDB
$stmt = mysqli_prepare($conn, "SELECT id, username, PASSWORD AS password FROM users WHERE username = ? ORDER BY id ASC LIMIT 1");
if (!$stmt) {
    stockwiseJsonResponse('error', 'Gagal menyiapkan query login.', null, 500);
}

mysqli_stmt_bind_param($stmt, "s", $username);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    stockwiseJsonResponse('error', 'Gagal memeriksa akun.', null, 500);
}

mysqli_stmt_bind_result($stmt, $user_id, $user_name, $user_password);
$found = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 5. Verifikasi password & kembalikan respon JSON baku
if (!$found) {
    stockwiseJsonResponse('error', 'Username atau password salah.', null, 401);
}

$passwordInfo = password_get_info((string)$user_password);
$isPasswordHash = !empty($passwordInfo['algo']);
$passwordValid = $isPasswordHash
    ? password_verify($password, (string)$user_password)
    : hash_equals((string)$user_password, $password);

if (!$passwordValid) {
    stockwiseJsonResponse('error', 'Username atau password salah.', null, 401);
}

// Akun demo versi lama menyimpan password teks. Ganti dengan hash setelah login sukses.
if (!$isPasswordHash) {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash) {
        $upgradeStmt = mysqli_prepare($conn, 'UPDATE users SET PASSWORD = ? WHERE id = ?');
        if ($upgradeStmt) {
            mysqli_stmt_bind_param($upgradeStmt, 'si', $passwordHash, $user_id);
            mysqli_stmt_execute($upgradeStmt);
            mysqli_stmt_close($upgradeStmt);
        }
    }
}

session_regenerate_id(true);
$_SESSION['stockwise_user'] = [
    'id' => (int)$user_id,
    'username' => (string)$user_name,
    'role' => 'admin'
];

echo json_encode([
    'status' => 'success',
    'message' => 'Login berhasil.',
    'data' => [
        'id' => (int)$user_id,
        'username' => (string)$user_name,
        'role' => 'Admin'
    ]
], JSON_UNESCAPED_UNICODE);
?>

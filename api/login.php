<?php
// File ini memeriksa nama dan kata sandi, lalu membuat sesi Admin jika cocok.
// 1. Menyiapkan sambungan ke daftar akun Admin.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', null, 405);
}

// 2. Membaca nama akun dan kata sandi dari formulir masuk.
$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

// 3. Meminta kedua isian dilengkapi sebelum diperiksa.
if (empty($username) || empty($password)) {
    stockwiseJsonResponse('error', 'Username dan Password wajib diisi!', null, 422);
}

// 4. Mencari akun yang namanya cocok dengan isian.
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

// 5. Mencocokkan kata sandi, lalu memberi kabar jika berhasil atau gagal.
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

// Jika akun lama masih menyimpan kata sandi biasa, ubah ke bentuk simpan yang lebih terlindung.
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

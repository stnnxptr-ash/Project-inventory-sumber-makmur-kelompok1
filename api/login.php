<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once __DIR__ . '/config.php';

// 2. Tangkap variabel $_POST dari form login Hilmiyeh/Salwa
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

// 3. Validasi input kosong
if (empty($username) || empty($password)) {
    echo json_encode([
        "status"  => "error",
        "message" => "Username dan Password wajib diisi!",
        "data"    => null
    ]);
    exit();
}

// 4. Cek akun ke tabel users di MariaDB
$stmt = mysqli_prepare($conn, "SELECT id, username, PASSWORD AS password FROM users WHERE username = ? LIMIT 1");
if (!$stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyiapkan query login: " . mysqli_error($conn),
        "data"    => null
    ]);
    exit();
}

mysqli_stmt_bind_param($stmt, "s", $username);
if (!mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal memeriksa akun: " . mysqli_stmt_error($stmt),
        "data"    => null
    ]);
    mysqli_stmt_close($stmt);
    exit();
}

mysqli_stmt_bind_result($stmt, $user_id, $user_name, $user_password);
$found = mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// 5. Verifikasi password & kembalikan respon JSON baku
if ($found && $password === $user_password) {
    echo json_encode([
        "status"  => "success",
        "message" => "Login berhasil",
        "data"    => [
            "id"       => (int)$user_id,
            "username" => $user_name
        ]
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Username atau password salah.",
        "data"    => null
    ]);
}
?>

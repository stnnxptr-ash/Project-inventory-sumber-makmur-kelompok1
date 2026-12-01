<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once 'config.php';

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
$query  = "SELECT id, username, password, nama, role FROM users WHERE username = '$username' LIMIT 1";
$result = mysqli_query($conn, $query);
$user   = mysqli_fetch_assoc($result);

// 5. Verifikasi password & kembalikan respon JSON baku
if ($user && $password === $user['password']) {
    echo json_encode([
        "status"  => "success",
        "message" => "Login berhasil",
        "data"    => [
            "nama" => $user['nama'],
            "role" => $user['role']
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
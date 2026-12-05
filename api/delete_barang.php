<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

stockwiseRequireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', null, 405);
}

// 2. Tangkap kode_barang dari $_POST
$kode_barang = trim($_POST['kode_barang'] ?? '');

// 3. Validasi: Pastikan kode_barang tidak kosong
if (empty($kode_barang)) {
    echo json_encode([
        "status"  => "error",
        "message" => "Kode barang wajib dikirim!"
    ]);
    exit();
}

// 4. Jalankan query DELETE berdasarkan kode_barang
$stmt = mysqli_prepare($conn, "DELETE FROM barang WHERE kode_barang = ?");
if (!$stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyiapkan penghapusan barang: " . mysqli_error($conn)
    ]);
    exit();
}
mysqli_stmt_bind_param($stmt, "s", $kode_barang);
$executed = mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

// 5. Cek apakah ada baris data yang terhapus
if ($executed && $affected > 0) {
    echo json_encode([
        "status"  => "success",
        "message" => "Barang berhasil dihapus"
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menghapus barang / data tidak ditemukan"
    ]);
}
?>

<?php
// File ini menghapus satu barang yang dipilih Admin.
// 1. Menyiapkan sambungan ke tempat penyimpanan barang.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

stockwiseRequireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', null, 405);
}

// 2. Membaca kode barang yang dipilih Admin.
$kode_barang = trim($_POST['kode_barang'] ?? '');

// 3. Memastikan kode barang dikirim sebelum penghapusan dilakukan.
if (empty($kode_barang)) {
    echo json_encode([
        "status"  => "error",
        "message" => "Kode barang wajib dikirim!"
    ]);
    exit();
}

// 4. Menghapus barang yang kodenya cocok dengan pilihan Admin.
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

// 5. Memberi tahu apakah barang berhasil ditemukan dan dihapus.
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

<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once 'config.php';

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
$query  = "DELETE FROM barang WHERE kode_barang = '$kode_barang'";
$result = mysqli_query($conn, $query);

// 5. Cek apakah ada baris data yang terhapus
if ($result && mysqli_affected_rows($conn) > 0) {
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

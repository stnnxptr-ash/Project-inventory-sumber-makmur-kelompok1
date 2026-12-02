<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once 'config.php';

// 2. Tangkap data $_POST dari form modal edit Hilmiyeh/Salwa
$kode_barang  = trim($_POST['kode_barang'] ?? '');
$nama_barang  = trim($_POST['nama_barang'] ?? '');
$kategori_id  = $_POST['kategori'] ?? '';
$stok         = $_POST['stok'] ?? '';
$stok_minimum = $_POST['stok_minimum'] ?? '';

// 3. Validasi 1: Pastikan semua field terisi
if (empty($kode_barang) || empty($nama_barang) || empty($kategori_id) || $stok === '' || $stok_minimum === '') {
    echo json_encode([
        "status"  => "error",
        "message" => "Semua field wajib diisi!"
    ]);
    exit();
}

// 4. Validasi 2: Stok dan Stok Minimum harus berupa angka integer >= 0
if (!is_numeric($stok) || (int)$stok < 0 || !is_numeric($stok_minimum) || (int)$stok_minimum < 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Nilai stok dan stok minimum harus angka integer >= 0!"
    ]);
    exit();
}

// 5. Update data barang di MariaDB berdasarkan kode_barang
$query = "UPDATE barang 
          SET nama_barang  = '$nama_barang', 
              kategori_id  = '$kategori_id', 
              stok         = '$stok', 
              stok_minimum = '$stok_minimum' 
          WHERE kode_barang = '$kode_barang'";

if (mysqli_query($conn, $query)) {
    echo json_encode([
        "status"  => "success",
        "message" => "Data barang berhasil diperbarui"
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal mengupdate barang: " . mysqli_error($conn)
    ]);
}
?>
<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once 'config.php';

// 2. Tangkap parameter opsional untuk filter & pencarian
$kategori = $_GET['kategori'] ?? '';
$cari     = $_GET['cari'] ?? '';

// 3. Query SQL gabungan tabel barang dan kategori
$sql = "SELECT b.id, b.kode_barang, b.nama_barang, b.stok, b.stok_minimum, k.nama_kategori 
        FROM barang b 
        JOIN kategori k ON b.kategori_id = k.id 
        WHERE 1=1";

if (!empty($cari)) {
    $cari_clean = mysqli_real_escape_string($conn, $cari);
    $sql .= " AND (b.nama_barang LIKE '%$cari_clean%' OR b.kode_barang LIKE '%$cari_clean%')";
}

if (!empty($kategori)) {
    $kat_clean = mysqli_real_escape_string($conn, $kategori);
    $sql .= " AND k.nama_kategori = '$kat_clean'";
}

$sql .= " ORDER BY b.id DESC";
$result = mysqli_query($conn, $sql);

$data_barang = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $data_barang[] = $row;
    }
}

// 4. Kirim respon JSON baku
echo json_encode([
    "status"  => "success",
    "message" => "Berhasil mengambil data barang",
    "data"    => $data_barang
]);
?>
<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once 'config.php';

// 2. Tangkap data $_POST dari form modal Hilmiyeh/Salwa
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

// 4. Validasi 2: Stok dan Stok Minimum harus berupa angka integer >= 0 (tidak boleh minus/teks)
if (!is_numeric($stok) || (int)$stok < 0 || !is_numeric($stok_minimum) || (int)$stok_minimum < 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Nilai stok dan stok minimum harus angka integer >= 0!"
    ]);
    exit();
}

// 5. Validasi 3: Cek proteksi kode barang agar tidak duplikat di MariaDB
$check_query  = "SELECT id FROM barang WHERE kode_barang = '$kode_barang' LIMIT 1";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Kode barang sudah terdaftar! Gunakan kode barang lain."
    ]);
    exit();
}

// 6. Simpan data baru ke tabel barang
$query = "INSERT INTO barang (kode_barang, nama_barang, kategori_id, stok, stok_minimum) 
          VALUES ('$kode_barang', '$nama_barang', '$kategori_id', '$stok', '$stok_minimum')";

if (mysqli_query($conn, $query)) {
    echo json_encode([
        "status"  => "success",
        "message" => "Barang berhasil ditambahkan"
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyimpan barang: " . mysqli_error($conn)
    ]);
}
?>
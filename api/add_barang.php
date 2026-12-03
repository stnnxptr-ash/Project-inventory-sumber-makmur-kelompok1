<?php
// 1. Panggil koneksi MariaDB & header JSON baku
require_once __DIR__ . '/config.php';

// 2. Tangkap data $_POST dari form modal Hilmiyeh/Salwa
$kode_barang   = trim($_POST['kode_barang'] ?? '');
$nama_barang   = trim($_POST['nama_barang'] ?? '');
$nama_kategori = trim($_POST['kategori'] ?? '');
$stok          = trim((string)($_POST['stok'] ?? ''));
$stok_minimum  = trim((string)($_POST['stok_minimum'] ?? ''));

// 3. Validasi 1: Pastikan semua field terisi
if ($kode_barang === '' || $nama_barang === '' || $nama_kategori === '' || $stok === '' || $stok_minimum === '') {
    echo json_encode([
        "status"  => "error",
        "message" => "Semua field wajib diisi!"
    ]);
    exit();
}

// 4. Validasi 2: Stok dan Stok Minimum harus berupa angka integer >= 0 (tidak boleh minus/teks/desimal)
$stok_valid     = filter_var($stok, FILTER_VALIDATE_INT);
$stok_min_valid = filter_var($stok_minimum, FILTER_VALIDATE_INT);
if ($stok_valid === false || $stok_valid < 0 || $stok_min_valid === false || $stok_min_valid < 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Nilai stok dan stok minimum harus angka integer >= 0!"
    ]);
    exit();
}

// 5. Cari kategori_id berdasarkan nama_kategori dari tabel kategori
$kat_stmt = mysqli_prepare($conn, "SELECT id FROM kategori WHERE nama_kategori = ? LIMIT 1");
if (!$kat_stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal memeriksa kategori: " . mysqli_error($conn)
    ]);
    exit();
}
mysqli_stmt_bind_param($kat_stmt, "s", $nama_kategori);
mysqli_stmt_execute($kat_stmt);
mysqli_stmt_bind_result($kat_stmt, $kategori_id);
$kat_found = mysqli_stmt_fetch($kat_stmt);
mysqli_stmt_close($kat_stmt);

if (!$kat_found) {
    echo json_encode([
        "status"  => "error",
        "message" => "Kategori tidak valid atau belum terdaftar!"
    ]);
    exit();
}

// 6. Validasi 3: Cek proteksi kode barang agar tidak duplikat di MariaDB
$check_stmt = mysqli_prepare($conn, "SELECT id FROM barang WHERE kode_barang = ? LIMIT 1");
if (!$check_stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal memeriksa kode barang: " . mysqli_error($conn)
    ]);
    exit();
}
mysqli_stmt_bind_param($check_stmt, "s", $kode_barang);
mysqli_stmt_execute($check_stmt);
mysqli_stmt_store_result($check_stmt);
$kode_exists = mysqli_stmt_num_rows($check_stmt) > 0;
mysqli_stmt_close($check_stmt);

if ($kode_exists) {
    echo json_encode([
        "status"  => "error",
        "message" => "Kode barang sudah terdaftar! Gunakan kode barang lain."
    ]);
    exit();
}

// 7. Simpan data baru ke tabel barang
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO barang (kode_barang, nama_barang, kategori_id, stok, stok_minimum) VALUES (?, ?, ?, ?, ?)"
);
if (!$stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyiapkan penyimpanan barang: " . mysqli_error($conn)
    ]);
    exit();
}
mysqli_stmt_bind_param($stmt, "ssiii", $kode_barang, $nama_barang, $kategori_id, $stok_valid, $stok_min_valid);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "status"  => "success",
        "message" => "Barang berhasil ditambahkan"
    ]);
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyimpan barang: " . mysqli_stmt_error($stmt)
    ]);
}
mysqli_stmt_close($stmt);
?>

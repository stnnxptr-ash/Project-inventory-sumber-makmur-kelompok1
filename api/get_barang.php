<?php
// File ini mengirim daftar barang, termasuk hasil pencarian dan pilihan kategori.
// 1. Menyiapkan sambungan ke daftar barang.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

stockwiseRequireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', [], 405);
}

// 2. Membaca kata pencarian dan jenis barang yang dipilih, jika ada.
$kategori = trim($_GET['kategori'] ?? '');
$cari     = trim($_GET['cari'] ?? '');

// 3. Mengambil nama barang beserta jenisnya dari daftar penyimpanan.
$sql = "SELECT b.id, b.kode_barang, b.nama_barang, b.stok, b.stok_minimum, k.nama_kategori 
        FROM barang b 
        JOIN kategori k ON b.kategori_id = k.id 
        WHERE 1=1";

$types  = "";
$params = [];

if ($cari !== '') {
    $sql .= " AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ?)";
    $cari_like = "%" . $cari . "%";
    $types    .= "ss";
    $params[]  = $cari_like;
    $params[]  = $cari_like;
}

if ($kategori !== '') {
    $sql .= " AND k.nama_kategori = ?";
    $types   .= "s";
    $params[] = $kategori;
}

$sql .= " ORDER BY b.id DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyiapkan query barang: " . mysqli_error($conn),
        "data"    => []
    ]);
    exit();
}

if ($types !== "") {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

if (!mysqli_stmt_execute($stmt)) {
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal mengambil data barang: " . mysqli_stmt_error($stmt),
        "data"    => []
    ]);
    mysqli_stmt_close($stmt);
    exit();
}

mysqli_stmt_bind_result($stmt, $id, $kode_barang, $nama_barang, $stok, $stok_minimum, $nama_kategori);

$data_barang = [];
while (mysqli_stmt_fetch($stmt)) {
    $data_barang[] = [
        "id"            => $id,
        "kode_barang"   => $kode_barang,
        "nama_barang"   => $nama_barang,
        "stok"          => $stok,
        "stok_minimum"  => $stok_minimum,
        "nama_kategori" => $nama_kategori
    ];
}

mysqli_stmt_close($stmt);

// 4. Mengirim daftar barang agar halaman bisa menampilkannya.
echo json_encode([
    "status"  => "success",
    "message" => "Berhasil mengambil data barang",
    "data"    => $data_barang
]);
?>

<?php
// File ini menerima barang baru, memeriksa isian, lalu menyimpan stok awalnya.
// 1. Menyiapkan sambungan ke database untuk memeriksa dan menyimpan barang.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$authenticatedUser = stockwiseRequireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', null, 405);
}

// 2. Membaca nilai yang Admin isi pada formulir barang baru.
$kode_barang   = trim($_POST['kode_barang'] ?? '');
$nama_barang   = trim($_POST['nama_barang'] ?? '');
$nama_kategori = trim($_POST['kategori'] ?? '');
$stok          = trim((string)($_POST['stok'] ?? ''));
$stok_minimum  = trim((string)($_POST['stok_minimum'] ?? ''));

// 3. Memastikan nama, kategori, dan jumlah barang sudah diisi.
if ($kode_barang === '' || $nama_barang === '' || $nama_kategori === '' || $stok === '' || $stok_minimum === '') {
    echo json_encode([
        "status"  => "error",
        "message" => "Semua field wajib diisi!"
    ]);
    exit();
}

// 4. Memastikan jumlah stok berupa bilangan utuh dan tidak kurang dari nol.
$stok_valid     = filter_var($stok, FILTER_VALIDATE_INT);
$stok_min_valid = filter_var($stok_minimum, FILTER_VALIDATE_INT);
if ($stok_valid === false || $stok_valid < 0 || $stok_min_valid === false || $stok_min_valid < 0) {
    echo json_encode([
        "status"  => "error",
        "message" => "Nilai stok dan stok minimum harus angka integer >= 0!"
    ]);
    exit();
}

// 5. Mencari jenis barang yang dipilih agar tersimpan pada kelompok yang benar.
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

// 6. Memastikan kode barang belum pernah dipakai.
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

// 7. Menyimpan barang dan membuat catatan jumlah awal agar laporan tetap lengkap.
if (!mysqli_begin_transaction($conn)) {
    echo json_encode(["status" => "error", "message" => "Tidak dapat memulai penyimpanan barang."]);
    exit();
}
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO barang (kode_barang, nama_barang, kategori_id, stok, stok_minimum) VALUES (?, ?, ?, ?, ?)"
);
if (!$stmt) {
    mysqli_rollback($conn);
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyiapkan penyimpanan barang: " . mysqli_error($conn)
    ]);
    exit();
}
mysqli_stmt_bind_param($stmt, "ssiii", $kode_barang, $nama_barang, $kategori_id, $stok_valid, $stok_min_valid);

if (mysqli_stmt_execute($stmt)) {
    $barang_id = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    if ($stok_valid > 0) {
        $stok_awal_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO barang_masuk (barang_id, user_id, jumlah, tanggal, note) VALUES (?, ?, ?, CURRENT_TIMESTAMP, ?)"
        );
        if (!$stok_awal_stmt) {
            mysqli_rollback($conn);
            echo json_encode([
                "status"  => "error",
                "message" => "Gagal menyiapkan pencatatan stok awal: " . mysqli_error($conn)
            ]);
            exit();
        }
        $catatan_stok_awal = "Stok awal barang";
        $user_id = (int)$authenticatedUser['id'];
        mysqli_stmt_bind_param($stok_awal_stmt, "iiis", $barang_id, $user_id, $stok_valid, $catatan_stok_awal);
        if (!mysqli_stmt_execute($stok_awal_stmt)) {
            $error = mysqli_stmt_error($stok_awal_stmt);
            mysqli_stmt_close($stok_awal_stmt);
            mysqli_rollback($conn);
            echo json_encode([
                "status"  => "error",
                "message" => "Gagal mencatat stok awal: " . $error
            ]);
            exit();
        }
        mysqli_stmt_close($stok_awal_stmt);
    }

    if (!mysqli_commit($conn)) {
        mysqli_rollback($conn);
        echo json_encode(["status" => "error", "message" => "Penyimpanan barang tidak dapat diselesaikan."]);
        exit();
    }
    echo json_encode([
        "status"  => "success",
        "message" => "Barang berhasil ditambahkan"
    ]);
} else {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    mysqli_rollback($conn);
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyimpan barang: " . $error
    ]);
}
?>

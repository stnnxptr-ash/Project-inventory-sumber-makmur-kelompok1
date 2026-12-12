<?php
// File ini menyimpan perubahan nama, kategori, atau jumlah stok barang.
// 1. Menyiapkan sambungan ke daftar barang.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

$authenticatedUser = stockwiseRequireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', null, 405);
}

// 2. Membaca perubahan yang Admin isi pada formulir edit.
$kode_barang   = trim($_POST['kode_barang'] ?? '');
$nama_barang   = trim($_POST['nama_barang'] ?? '');
$nama_kategori = trim($_POST['kategori'] ?? '');
$stok          = trim((string)($_POST['stok'] ?? ''));
$stok_minimum  = trim((string)($_POST['stok_minimum'] ?? ''));

// 3. Memastikan nama, jenis, dan jumlah stok sudah diisi.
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

// 5. Mencari jenis barang yang dipilih agar perubahan tersimpan dengan benar.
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

// Memperbarui barang dan mencatat perubahan stok sebagai satu pekerjaan bersama.
if (!mysqli_begin_transaction($conn)) {
    echo json_encode(["status" => "error", "message" => "Tidak dapat memulai perubahan barang."]);
    exit();
}
$check_stmt = mysqli_prepare($conn, "SELECT id, stok FROM barang WHERE kode_barang = ? LIMIT 1 FOR UPDATE");
if (!$check_stmt) {
    mysqli_rollback($conn);
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal memeriksa data barang: " . mysqli_error($conn)
    ]);
    exit();
}
mysqli_stmt_bind_param($check_stmt, "s", $kode_barang);
mysqli_stmt_execute($check_stmt);
mysqli_stmt_bind_result($check_stmt, $barang_id, $stok_lama);
$barang_exists = mysqli_stmt_fetch($check_stmt);
mysqli_stmt_close($check_stmt);

if (!$barang_exists) {
    mysqli_rollback($conn);
    echo json_encode([
        "status"  => "error",
        "message" => "Data barang tidak ditemukan!"
    ]);
    exit();
}

$stmt = mysqli_prepare(
    $conn,
    "UPDATE barang SET nama_barang = ?, kategori_id = ?, stok = ?, stok_minimum = ? WHERE kode_barang = ?"
);
if (!$stmt) {
    mysqli_rollback($conn);
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal menyiapkan update barang: " . mysqli_error($conn)
    ]);
    exit();
}
mysqli_stmt_bind_param($stmt, "siiis", $nama_barang, $kategori_id, $stok_valid, $stok_min_valid, $kode_barang);

if (mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    $perubahan_stok = $stok_valid - (int)$stok_lama;

    if ($perubahan_stok !== 0) {
        $table_transaksi = $perubahan_stok > 0 ? "barang_masuk" : "barang_keluar";
        $jumlah_perubahan = abs($perubahan_stok);
        $catatan_penyesuaian = "Penyesuaian stok melalui edit barang";
        $log_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO {$table_transaksi} (barang_id, user_id, jumlah, tanggal, note) VALUES (?, ?, ?, CURRENT_TIMESTAMP, ?)"
        );
        if (!$log_stmt) {
            mysqli_rollback($conn);
            echo json_encode([
                "status"  => "error",
                "message" => "Gagal menyiapkan pencatatan penyesuaian stok: " . mysqli_error($conn)
            ]);
            exit();
        }
        $user_id = (int)$authenticatedUser['id'];
        mysqli_stmt_bind_param($log_stmt, "iiis", $barang_id, $user_id, $jumlah_perubahan, $catatan_penyesuaian);
        if (!mysqli_stmt_execute($log_stmt)) {
            $error = mysqli_stmt_error($log_stmt);
            mysqli_stmt_close($log_stmt);
            mysqli_rollback($conn);
            echo json_encode([
                "status"  => "error",
                "message" => "Gagal mencatat penyesuaian stok: " . $error
            ]);
            exit();
        }
        mysqli_stmt_close($log_stmt);
    }

    if (!mysqli_commit($conn)) {
        mysqli_rollback($conn);
        echo json_encode(["status" => "error", "message" => "Perubahan barang tidak dapat diselesaikan."]);
        exit();
    }
    echo json_encode([
        "status"  => "success",
        "message" => "Data barang berhasil diperbarui"
    ]);
} else {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    mysqli_rollback($conn);
    echo json_encode([
        "status"  => "error",
        "message" => "Gagal mengupdate barang: " . $error
    ]);
}
?>

<?php
// File ini merangkum jumlah barang masuk dan keluar untuk grafik tujuh hari terakhir.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

stockwiseRequireAdmin();
// Dashboard hanya meminta ringkasan; halaman ini tidak mengubah data.
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', null, 405);
}

$timezone = new DateTimeZone('Asia/Jakarta');
$today = new DateTimeImmutable('today', $timezone);
$start = $today->modify('-6 days');
// Mengambil rentang tujuh hari penuh, termasuk hari ini.
$startValue = $start->format('Y-m-d 00:00:00');
$endValue = $today->modify('+1 day')->format('Y-m-d 00:00:00');

// Mengumpulkan jumlah masuk dan keluar per hari dari catatan transaksi.
$sql = "SELECT DATE(mutasi.tanggal),
               COALESCE(SUM(CASE WHEN mutasi.jenis = 'masuk' THEN mutasi.jumlah ELSE 0 END), 0),
               COALESCE(SUM(CASE WHEN mutasi.jenis = 'keluar' THEN mutasi.jumlah ELSE 0 END), 0)
        FROM (
            SELECT tanggal, jumlah, 'masuk' AS jenis FROM barang_masuk WHERE tanggal >= ? AND tanggal < ?
            UNION ALL
            SELECT tanggal, jumlah, 'keluar' AS jenis FROM barang_keluar WHERE tanggal >= ? AND tanggal < ?
        ) mutasi
        GROUP BY DATE(mutasi.tanggal)
        ORDER BY DATE(mutasi.tanggal) ASC";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    stockwiseJsonResponse('error', 'Gagal menyiapkan data dashboard.', null, 500);
}
mysqli_stmt_bind_param($stmt, 'ssss', $startValue, $endValue, $startValue, $endValue);
if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    stockwiseJsonResponse('error', 'Gagal mengambil data mutasi dashboard.', null, 500);
}

mysqli_stmt_bind_result($stmt, $tanggal, $masuk, $keluar);
$mutasiPerHari = [];
while (mysqli_stmt_fetch($stmt)) {
    $mutasiPerHari[$tanggal] = ['masuk' => (int)$masuk, 'keluar' => (int)$keluar];
}
mysqli_stmt_close($stmt);

$mutasi = [];
// Menambahkan tanggal yang belum punya transaksi agar grafik tetap menampilkan tujuh hari.
for ($hari = $start; $hari <= $today; $hari = $hari->modify('+1 day')) {
    $tanggalHari = $hari->format('Y-m-d');
    $mutasi[] = [
        'tanggal' => $tanggalHari,
        'masuk' => $mutasiPerHari[$tanggalHari]['masuk'] ?? 0,
        'keluar' => $mutasiPerHari[$tanggalHari]['keluar'] ?? 0
    ];
}

echo json_encode([
    'status' => 'success',
    'message' => 'Data dashboard berhasil diambil.',
    'data' => ['mutasi' => $mutasi]
], JSON_UNESCAPED_UNICODE);
?>

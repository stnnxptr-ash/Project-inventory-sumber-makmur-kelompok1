<?php
// File ini menghitung persediaan awal, perubahan stok, dan saldo akhir untuk laporan.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

stockwiseRequireAdmin();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    stockwiseJsonResponse('error', 'Metode request tidak didukung.', [], 405);
}

// Menyusun satu jawaban laporan agar formatnya selalu sama.
function laporanJson($status, $message, $data = null, $extra = [])
{
    $payload = [
        'status' => $status,
        'message' => $message,
        'data' => $data
    ];
    echo json_encode(array_merge($payload, $extra), JSON_UNESCAPED_UNICODE);
    exit();
}

// Memastikan tanggal yang dipilih benar-benar ada dan ditulis tahun-bulan-hari.
function laporanTanggalValid($tanggal)
{
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);
    return $date && $date->format('Y-m-d') === $tanggal;
}

// Menghitung berapa kali dan berapa banyak barang masuk/keluar pada pilihan pengguna.
function laporanRingkasan($conn, $table, $tanggalMulai, $tanggalAkhir, $kategori)
{
    $filterKategori = $kategori !== '' ? ' AND k.nama_kategori = ?' : '';
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*), COALESCE(SUM(t.jumlah), 0)
         FROM {$table} t
         INNER JOIN barang b ON b.id = t.barang_id
         INNER JOIN kategori k ON k.id = b.kategori_id
         WHERE t.tanggal >= ? AND t.tanggal < DATE_ADD(?, INTERVAL 1 DAY){$filterKategori}"
    );
    if (!$stmt) {
        laporanJson('error', 'Gagal menyiapkan ringkasan laporan: ' . mysqli_error($conn), null);
    }

    if ($kategori !== '') {
        mysqli_stmt_bind_param($stmt, 'sss', $tanggalMulai, $tanggalAkhir, $kategori);
    } else {
        mysqli_stmt_bind_param($stmt, 'ss', $tanggalMulai, $tanggalAkhir);
    }
    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        laporanJson('error', 'Gagal menghitung ringkasan laporan: ' . $error, null);
    }

    mysqli_stmt_bind_result($stmt, $jumlahTransaksi, $totalUnit);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    return [
        'transaksi' => (int)$jumlahTransaksi,
        'total_unit' => (int)$totalUnit
    ];
}

$timezone = new DateTimeZone('Asia/Jakarta');
$today = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');
$defaultStart = substr($today, 0, 7) . '-01';
$tanggalMulai = trim($_GET['tanggal_mulai'] ?? $defaultStart);
$tanggalAkhir = trim($_GET['tanggal_akhir'] ?? $today);
$kategori = trim($_GET['kategori'] ?? '');

// Menolak tanggal kosong, tanggal yang terbalik, atau tanggal di masa depan.
if (!laporanTanggalValid($tanggalMulai) || !laporanTanggalValid($tanggalAkhir)) {
    laporanJson('error', 'Tanggal laporan tidak valid.', []);
}
if ($tanggalMulai > $tanggalAkhir) {
    laporanJson('error', 'Tanggal mulai tidak boleh melewati tanggal akhir.', []);
}
if ($tanggalAkhir > $today) {
    laporanJson('error', 'Tanggal akhir tidak boleh di masa depan.', []);
}

$filterKategori = $kategori !== '' ? ' AND k.nama_kategori = ?' : '';
// Menghitung jumlah pada awal periode, barang masuk, dan barang keluar untuk tiap barang.
$sql = "SELECT
            b.kode_barang,
            b.nama_barang,
            k.nama_kategori,
            b.stok_minimum,
            b.stok
                - COALESCE((SELECT SUM(mi.jumlah) FROM barang_masuk mi WHERE mi.barang_id = b.id AND mi.tanggal >= ?), 0)
                + COALESCE((SELECT SUM(mk.jumlah) FROM barang_keluar mk WHERE mk.barang_id = b.id AND mk.tanggal >= ?), 0) AS stok_awal,
            COALESCE((SELECT SUM(mi2.jumlah) FROM barang_masuk mi2 WHERE mi2.barang_id = b.id AND mi2.tanggal >= ? AND mi2.tanggal < DATE_ADD(?, INTERVAL 1 DAY)), 0) AS jumlah_masuk,
            COALESCE((SELECT SUM(mk2.jumlah) FROM barang_keluar mk2 WHERE mk2.barang_id = b.id AND mk2.tanggal >= ? AND mk2.tanggal < DATE_ADD(?, INTERVAL 1 DAY)), 0) AS jumlah_keluar
        FROM barang b
        INNER JOIN kategori k ON k.id = b.kategori_id
        WHERE 1=1{$filterKategori}
        ORDER BY b.nama_barang ASC";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    laporanJson('error', 'Gagal menyiapkan data laporan: ' . mysqli_error($conn), []);
}

$params = [$tanggalMulai, $tanggalMulai, $tanggalMulai, $tanggalAkhir, $tanggalMulai, $tanggalAkhir];
$types = 'ssssss';
if ($kategori !== '') {
    $params[] = $kategori;
    $types .= 's';
}
mysqli_stmt_bind_param($stmt, $types, ...$params);

if (!mysqli_stmt_execute($stmt)) {
    $error = mysqli_stmt_error($stmt);
    mysqli_stmt_close($stmt);
    laporanJson('error', 'Gagal mengambil data laporan: ' . $error, []);
}

mysqli_stmt_bind_result($stmt, $kodeBarang, $namaBarang, $namaKategori, $stokMinimum, $stokAwal, $jumlahMasuk, $jumlahKeluar);
$rows = [];
// Menghitung sisa stok dan memberi nama keadaan stok untuk setiap barang.
while (mysqli_stmt_fetch($stmt)) {
    $stokAkhir = (int)$stokAwal + (int)$jumlahMasuk - (int)$jumlahKeluar;
    if ($stokAkhir <= 0) {
        $status = ['label' => 'Habis', 'kelas' => 'status-habis'];
    } elseif ($stokAkhir <= (int)$stokMinimum) {
        $status = ['label' => 'Menipis', 'kelas' => 'status-menipis'];
    } else {
        $status = ['label' => 'Tersedia', 'kelas' => 'status-tersedia'];
    }

    $rows[] = [
        'kode_barang' => $kodeBarang,
        'nama_barang' => $namaBarang,
        'nama_kategori' => $namaKategori,
        'stok_awal' => (int)$stokAwal,
        'masuk' => (int)$jumlahMasuk,
        'keluar' => (int)$jumlahKeluar,
        'stok_akhir' => $stokAkhir,
        'status' => $status
    ];
}
mysqli_stmt_close($stmt);

// Menyiapkan jumlah keseluruhan transaksi pada periode yang dipilih.
$summary = [
    'masuk' => laporanRingkasan($conn, 'barang_masuk', $tanggalMulai, $tanggalAkhir, $kategori),
    'keluar' => laporanRingkasan($conn, 'barang_keluar', $tanggalMulai, $tanggalAkhir, $kategori)
];

laporanJson('success', 'Laporan berhasil diambil.', $rows, [
    'filter' => [
        'tanggal_mulai' => $tanggalMulai,
        'tanggal_akhir' => $tanggalAkhir,
        'kategori' => $kategori
    ],
    'summary' => $summary
]);
?>

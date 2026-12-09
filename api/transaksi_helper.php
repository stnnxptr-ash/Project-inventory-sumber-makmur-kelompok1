<?php
function transaksiJson($status, $message, $data = null, $extra = [])
{
    $payload = [
        'status' => $status,
        'message' => $message,
        'data' => $data
    ];
    echo json_encode(array_merge($payload, $extra), JSON_UNESCAPED_UNICODE);
    exit();
}

function tanggalValid($tanggal)
{
    $date = DateTime::createFromFormat('!Y-m-d', $tanggal);
    return $date && $date->format('Y-m-d') === $tanggal;
}

function transaksiHariIni()
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
}

function handleTransaksiBarang($conn, $jenis)
{
    // Jenis transaksi menentukan tabel riwayat dan label respons; nilainya ditetapkan oleh endpoint.
    $table = $jenis === 'masuk' ? 'barang_masuk' : 'barang_keluar';
    $label = $jenis === 'masuk' ? 'Barang masuk' : 'Barang keluar';

    // GET hanya membaca riwayat transaksi beserta informasi barang dan ringkasan periodenya.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT t.id, DATE_FORMAT(t.tanggal, '%Y-%m-%d'), b.kode_barang, b.nama_barang, t.jumlah, COALESCE(t.note, '')
             FROM {$table} t
             INNER JOIN barang b ON b.id = t.barang_id
             ORDER BY t.tanggal DESC, t.id DESC"
        );
        if (!$stmt || !mysqli_stmt_execute($stmt)) {
            transaksiJson('error', 'Gagal mengambil riwayat transaksi: ' . mysqli_error($conn), []);
        }

        mysqli_stmt_bind_result($stmt, $id, $tanggal, $kodeBarang, $namaBarang, $jumlah, $catatan);
        $rows = [];
        while (mysqli_stmt_fetch($stmt)) {
            $rows[] = [
                'id' => (int)$id,
                'tanggal' => $tanggal,
                'kode_barang' => $kodeBarang,
                'nama_barang' => $namaBarang,
                'jumlah' => (int)$jumlah,
                'catatan' => $catatan
            ];
        }
        mysqli_stmt_close($stmt);

        $today = transaksiHariIni();
        $monthStart = substr($today, 0, 7) . '-01';
        $summaryStmt = mysqli_prepare(
            $conn,
            "SELECT
                COALESCE(SUM(CASE WHEN t.tanggal >= ? AND t.tanggal < DATE_ADD(?, INTERVAL 1 DAY) THEN 1 ELSE 0 END), 0),
                COALESCE(SUM(CASE WHEN t.tanggal >= ? AND t.tanggal < DATE_ADD(?, INTERVAL 1 DAY) THEN t.jumlah ELSE 0 END), 0),
                COALESCE(SUM(CASE WHEN t.tanggal >= ? AND t.tanggal < DATE_ADD(?, INTERVAL 1 DAY) THEN 1 ELSE 0 END), 0)
             FROM {$table} t"
        );
        if (!$summaryStmt) {
            transaksiJson('error', 'Gagal menghitung ringkasan transaksi: ' . mysqli_error($conn), []);
        }
        mysqli_stmt_bind_param($summaryStmt, 'ssssss', $monthStart, $today, $monthStart, $today, $today, $today);
        mysqli_stmt_execute($summaryStmt);
        mysqli_stmt_bind_result($summaryStmt, $transactionsMonth, $unitsMonth, $transactionsToday);
        mysqli_stmt_fetch($summaryStmt);
        mysqli_stmt_close($summaryStmt);

        transaksiJson('success', 'Riwayat transaksi berhasil diambil.', $rows, [
            'summary' => [
                'transaksi_bulan' => (int)$transactionsMonth,
                'total_unit_bulan' => (int)$unitsMonth,
                'transaksi_hari' => (int)$transactionsToday
            ]
        ]);
    }

    // Selain GET, penulisan data hanya menerima POST.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        transaksiJson('error', 'Metode request tidak didukung.', null);
    }

    $kodeBarang = trim($_POST['kode_barang'] ?? '');
    $jumlahRaw = trim((string)($_POST['jumlah'] ?? ''));
    $tanggal = trim($_POST['tanggal'] ?? '');
    $catatan = trim($_POST['catatan'] ?? '');
    $jumlah = filter_var($jumlahRaw, FILTER_VALIDATE_INT);

    // Jumlah harus bilangan bulat minimal satu dan tanggal harus berformat YYYY-MM-DD yang valid.
    if ($kodeBarang === '' || $jumlah === false || $jumlah < 1 || !tanggalValid($tanggal)) {
        transaksiJson('error', 'Barang, jumlah minimal 1, dan tanggal transaksi yang valid wajib diisi.', null);
    }
    // Tanggal transaksi di masa depan ditolak; tanggal hari ini mengikuti zona waktu Jakarta.
    if ($tanggal > transaksiHariIni()) {
        transaksiJson('error', 'Tanggal transaksi tidak boleh di masa depan.', null);
    }
    $user = $_SESSION['stockwise_user'] ?? null;
    $userId = is_array($user) ? (int)($user['id'] ?? 0) : 0;
    if ($userId < 1) {
        transaksiJson('error', 'Sesi Admin berakhir. Silakan login kembali.', null);
    }

    $userStmt = mysqli_prepare($conn, 'SELECT id FROM users WHERE id = ? LIMIT 1');
    if (!$userStmt) {
        transaksiJson('error', 'Gagal memeriksa pengguna: ' . mysqli_error($conn), null);
    }
    mysqli_stmt_bind_param($userStmt, 'i', $userId);
    mysqli_stmt_execute($userStmt);
    mysqli_stmt_store_result($userStmt);
    $userExists = mysqli_stmt_num_rows($userStmt) > 0;
    mysqli_stmt_close($userStmt);
    if (!$userExists) {
        transaksiJson('error', 'Pengguna tidak terdaftar. Silakan login kembali.', null);
    }

    if (!mysqli_begin_transaction($conn)) {
        transaksiJson('error', 'Tidak dapat memulai transaksi stok.', null);
    }

    // Kunci baris barang sampai transaksi selesai supaya request bersamaan tidak memakai saldo stok lama.
    $barangStmt = mysqli_prepare($conn, 'SELECT id, stok FROM barang WHERE kode_barang = ? LIMIT 1 FOR UPDATE');
    if (!$barangStmt) {
        mysqli_rollback($conn);
        transaksiJson('error', 'Gagal memeriksa barang: ' . mysqli_error($conn), null);
    }
    mysqli_stmt_bind_param($barangStmt, 's', $kodeBarang);
    mysqli_stmt_execute($barangStmt);
    mysqli_stmt_bind_result($barangStmt, $barangId, $stokSaatIni);
    $barangAda = mysqli_stmt_fetch($barangStmt);
    mysqli_stmt_close($barangStmt);

    if (!$barangAda) {
        mysqli_rollback($conn);
        transaksiJson('error', 'Barang tidak ditemukan.', null);
    }
    if ($jenis === 'keluar' && $jumlah > (int)$stokSaatIni) {
        mysqli_rollback($conn);
        transaksiJson('error', 'Jumlah barang keluar melebihi stok tersedia (' . (int)$stokSaatIni . ' unit).', null);
    }

    // Simpan buku mutasi sebelum mengubah saldo; jika salah satu langkah gagal, keduanya di-rollback.
    $insertStmt = mysqli_prepare(
        $conn,
        "INSERT INTO {$table} (barang_id, user_id, jumlah, tanggal, note) VALUES (?, ?, ?, ?, ?)"
    );
    if (!$insertStmt) {
        mysqli_rollback($conn);
        transaksiJson('error', 'Gagal menyiapkan penyimpanan transaksi: ' . mysqli_error($conn), null);
    }
    $tanggalSql = $tanggal . ' 00:00:00';
    mysqli_stmt_bind_param($insertStmt, 'iiiss', $barangId, $userId, $jumlah, $tanggalSql, $catatan);
    if (!mysqli_stmt_execute($insertStmt)) {
        $error = mysqli_stmt_error($insertStmt);
        mysqli_stmt_close($insertStmt);
        mysqli_rollback($conn);
        transaksiJson('error', 'Gagal menyimpan transaksi: ' . $error, null);
    }
    mysqli_stmt_close($insertStmt);

    // Barang masuk menambah saldo; jenis keluar menguranginya.
    $deltaStok = $jenis === 'masuk' ? $jumlah : -$jumlah;
    $updateStmt = mysqli_prepare($conn, 'UPDATE barang SET stok = stok + ? WHERE id = ?');
    if (!$updateStmt) {
        mysqli_rollback($conn);
        transaksiJson('error', 'Gagal menyiapkan pembaruan stok: ' . mysqli_error($conn), null);
    }
    mysqli_stmt_bind_param($updateStmt, 'ii', $deltaStok, $barangId);
    if (!mysqli_stmt_execute($updateStmt)) {
        $error = mysqli_stmt_error($updateStmt);
        mysqli_stmt_close($updateStmt);
        mysqli_rollback($conn);
        transaksiJson('error', 'Gagal memperbarui stok: ' . $error, null);
    }
    mysqli_stmt_close($updateStmt);

    // Commit membuat catatan mutasi dan saldo baru berlaku bersama-sama.
    if (!mysqli_commit($conn)) {
        mysqli_rollback($conn);
        transaksiJson('error', 'Transaksi tidak dapat diselesaikan.', null);
    }

    transaksiJson('success', $label . ' berhasil disimpan dan stok diperbarui.', [
        'kode_barang' => $kodeBarang,
        'stok' => (int)$stokSaatIni + $deltaStok
    ]);
}
?>

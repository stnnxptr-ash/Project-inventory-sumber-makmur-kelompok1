<?php
// File ini membuka layanan untuk melihat riwayat dan mencatat barang masuk.
// File bantuan menyiapkan sambungan dan aturan untuk memperbarui jumlah barang.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/transaksi_helper.php';

// Hanya Admin yang boleh melihat atau mencatat barang masuk.
stockwiseRequireAdmin();
// Pilihan 'masuk' membuat catatan penerimaan dan menambah jumlah tersedia.
handleTransaksiBarang($conn, 'masuk');
?>

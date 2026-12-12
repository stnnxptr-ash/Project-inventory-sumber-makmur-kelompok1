<?php
// File ini membuka layanan untuk melihat riwayat dan mencatat barang keluar.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/transaksi_helper.php';

stockwiseRequireAdmin();
handleTransaksiBarang($conn, 'keluar');
?>

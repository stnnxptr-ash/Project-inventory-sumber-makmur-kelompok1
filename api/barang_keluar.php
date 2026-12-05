<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/transaksi_helper.php';

stockwiseRequireAdmin();
handleTransaksiBarang($conn, 'keluar');
?>

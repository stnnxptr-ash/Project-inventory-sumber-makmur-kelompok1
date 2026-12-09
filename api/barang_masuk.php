<?php
// Endpoint ini menyiapkan koneksi DB, sesi, dan fungsi transaksi yang dipakai bersama.
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/transaksi_helper.php';

// Hanya sesi Admin yang boleh membaca riwayat atau menambah transaksi.
stockwiseRequireAdmin();
// Jenis 'masuk' memilih tabel barang_masuk dan menambah saldo stok di helper.
handleTransaksiBarang($conn, 'masuk');
?>

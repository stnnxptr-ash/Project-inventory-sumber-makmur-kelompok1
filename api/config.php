<?php
// ini tuh untuk menandakan bahwa ini bukan file php biasa tapi ada json nya juga gaar javascript dapat mengelola datanya dan ga ngenngep ini hanya halamn html biasa aja
header('Content-Type: application/json; charset=utf-8');

// Nonaktifkan lemparan exception mysqli default di PHP 8.1+ agar error query tetap mengembalikan JSON
mysqli_report(MYSQLI_REPORT_OFF);

// konfigurasi ke server laragon
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_inventori";

// Membuat koneksi ke database
$conn = mysqli_connect($host, $user, $pass, $db);

// mengecek kondisi jika gagal dan menampilkan pesan dalam bentuk json
if (!$conn) {
    echo json_encode([
        "status"  => "error",
        "message" => "Koneksi database gagal: " . mysqli_connect_error(),
        "data"    => null
    ]);
    exit();
}

mysqli_set_charset($conn, 'utf8mb4');
?>
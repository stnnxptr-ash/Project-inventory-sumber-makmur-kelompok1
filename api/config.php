<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/session_config.php';

if (!function_exists('mysqli_connect')) {
    echo json_encode([
        "status"  => "error",
        "message" => "Ekstensi PHP mysqli belum aktif. Aktifkan mysqli lalu restart Apache.",
        "data"    => null
    ]);
    exit();
}

// Matikan exception mysqli agar semua kegagalan koneksi tetap dikirim sebagai JSON.
mysqli_report(MYSQLI_REPORT_OFF);

// Nilai bawaan cocok untuk instalasi Laragon/XAMPP yang umum. Sesuaikan secara lokal
// melalui api/config.local.php tanpa mengubah file yang dibagikan lewat Git.
$dbConfig = [
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'user'     => 'root',
    'password' => '',
    'database' => 'db_inventori'
];

$localConfigPath = __DIR__ . '/config.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (!is_array($localConfig)) {
        echo json_encode([
            "status"  => "error",
            "message" => "Isi api/config.local.php harus berupa array konfigurasi.",
            "data"    => null
        ]);
        exit();
    }

    $dbConfig = array_replace($dbConfig, $localConfig);
}

$conn = @mysqli_connect(
    (string)$dbConfig['host'],
    (string)$dbConfig['user'],
    (string)$dbConfig['password'],
    (string)$dbConfig['database'],
    (int)$dbConfig['port']
);

if (!$conn) {
    echo json_encode([
        "status"  => "error",
        "message" => "Koneksi database gagal: " . mysqli_connect_error(),
        "data"    => null
    ]);
    exit();
}

mysqli_set_charset($conn, 'utf8mb4');
mysqli_query($conn, "SET time_zone = '+07:00'");
?>

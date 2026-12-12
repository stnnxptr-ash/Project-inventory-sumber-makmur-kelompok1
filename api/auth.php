<?php
// Bantuan bersama untuk membalas halaman dan memastikan hanya Admin yang bisa masuk.
// Mengirim pesan beserta hasil agar halaman tahu apakah pekerjaannya berhasil.
function stockwiseJsonResponse($status, $message, $data = null, $httpStatus = 200)
{
    http_response_code($httpStatus);
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Menghentikan permintaan jika pengunjung belum masuk sebagai Admin.
function stockwiseRequireAdmin()
{
    // Catatan masuk menyimpan nama dan tingkat akses orang yang sedang memakai aplikasi.
    $user = $_SESSION['stockwise_user'] ?? null;
    // Jika catatan masuk tidak menunjukkan Admin, data tidak diberikan.
    if (!is_array($user) || empty($user['id']) || ($user['role'] ?? '') !== 'admin') {
        stockwiseJsonResponse('error', 'Sesi Admin berakhir. Silakan login kembali.', null, 401);
    }
    return $user;
}
?>

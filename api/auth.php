<?php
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

function stockwiseRequireAdmin()
{
    // Sesi login menyimpan identitas dan role pengguna; endpoint memanggil fungsi ini sebelum mengakses data.
    $user = $_SESSION['stockwise_user'] ?? null;
    // Tanpa ID sesi yang valid atau role Admin, request dihentikan dengan HTTP 401.
    if (!is_array($user) || empty($user['id']) || ($user['role'] ?? '') !== 'admin') {
        stockwiseJsonResponse('error', 'Sesi Admin berakhir. Silakan login kembali.', null, 401);
    }
    return $user;
}
?>

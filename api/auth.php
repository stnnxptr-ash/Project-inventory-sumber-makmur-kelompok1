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
    $user = $_SESSION['stockwise_user'] ?? null;
    if (!is_array($user) || empty($user['id']) || ($user['role'] ?? '') !== 'admin') {
        stockwiseJsonResponse('error', 'Sesi Admin berakhir. Silakan login kembali.', null, 401);
    }
    return $user;
}
?>

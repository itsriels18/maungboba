<?php
require_once __DIR__ . '/../../config/customer_session.php';
require_once __DIR__ . '/../../config/koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['antrian'])) {

    echo json_encode([
        'status' => 'tidak_ada'
    ]);

    exit;
}

$nomor = (int) $_SESSION['antrian']['nomor'];

$q = mysqli_query(
    $conn,
    "SELECT status_pesanan, status_pembayaran
     FROM pesanan
     WHERE id_pesanan='$nomor'
     LIMIT 1"
);

if (!$q) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Status pesanan gagal diperiksa'
    ]);
    exit;
}

if (mysqli_num_rows($q) === 0) {

    unset($_SESSION['antrian']);

    echo json_encode([
        'status' => 'tidak_ada'
    ]);

    exit;
}

$data = mysqli_fetch_assoc($q);
$status = $data['status_pesanan'];
if (in_array($status, ['selesai', 'dibatalkan'], true)) {
    unset($_SESSION['antrian']);
} else {
    $_SESSION['antrian']['status'] = $status;
}

echo json_encode([
    'status' => $status,
    'payment_status' => $data['status_pembayaran']
]);
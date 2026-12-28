<?php

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../config/koneksi.php';

if (
    !adminIsAuthenticated()
    || !in_array(strtolower(trim((string) ($_SESSION['role'] ?? ''))), ['admin', 'kasir', 'dapur'], true)
) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$q = mysqli_query($conn, "
    SELECT COALESCE(MAX(id_pesanan), 0) AS latest_id
    FROM pesanan
");

if (!$q) {
    http_response_code(500);
    echo json_encode(['error' => 'Pesanan gagal diperiksa']);
    exit;
}

$data = mysqli_fetch_assoc($q);

echo json_encode(['latest_id' => (int) $data['latest_id']]);
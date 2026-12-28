<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireRole(['admin', 'kasir', 'dapur']);
requireAdminPostAndCsrf();

$orderId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$statusInput = $_POST['status'] ?? '';
$filterInput = $_POST['filter'] ?? 'semua';
$status = is_string($statusInput) ? $statusInput : '';
$filter = is_string($filterInput) ? $filterInput : 'semua';
$validFilters = ['semua', 'menunggu', 'diproses', 'selesai', 'dibatalkan'];

if (!in_array($filter, $validFilters, true)) {
    $filter = 'semua';
}

$previousStatus = [
    'diproses' => 'menunggu',
    'selesai' => 'diproses'
];
if ($orderId === false || $orderId < 1 || !isset($previousStatus[$status])) {
    header('Location: ../admin/pesanan.php?status=' . rawurlencode($filter) . '&error=status');
    exit;
}

$expectedStatus = $previousStatus[$status];
$query = mysqli_prepare(
    $conn,
    "UPDATE pesanan
     SET status_pesanan = ?
     WHERE id_pesanan = ? AND status_pesanan = ?
       AND status_pembayaran = 'dibayar'"
);
if (!$query) {
    error_log('Order status update could not be prepared: ' . mysqli_error($conn));
    header('Location: ../admin/pesanan.php?status=' . rawurlencode($filter) . '&error=status');
    exit;
}

mysqli_stmt_bind_param($query, 'sis', $status, $orderId, $expectedStatus);
$updated = mysqli_stmt_execute($query);
$affectedRows = mysqli_stmt_affected_rows($query);
if (!$updated) {
    error_log('Order status update failed: ' . mysqli_stmt_error($query));
}
mysqli_stmt_close($query);

$result = $updated && $affectedRows === 1 ? 'success=status' : 'error=status';
header('Location: ../admin/pesanan.php?status=' . rawurlencode($filter) . '&' . $result);
exit;

<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireRole(['admin', 'kasir']);
requireAdminPostAndCsrf();

$orderId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';
if ($orderId === false || $orderId < 1 || !is_string($action)) {
    header('Location: ../admin/pesanan.php?error=payment');
    exit;
}

if ($action === 'paid') {
    $query = mysqli_prepare(
        $conn,
        "UPDATE pesanan
         SET status_pembayaran = 'dibayar', dibayar_pada = NOW(), dibayar_oleh = ?
         WHERE id_pesanan = ? AND status_pembayaran = 'menunggu_verifikasi'
           AND status_pesanan <> 'dibatalkan'"
    );
    if (!$query) {
        error_log('Payment update could not be prepared: ' . mysqli_error($conn));
        header('Location: ../admin/pesanan.php?error=payment');
        exit;
    }
    $userId = (int) ($_SESSION['id_user'] ?? 0);
    mysqli_stmt_bind_param($query, 'ii', $userId, $orderId);
} elseif ($action === 'refund') {
    $query = mysqli_prepare(
        $conn,
        "UPDATE pesanan
         SET status_pembayaran = 'dikembalikan', refund_pada = NOW(), refund_oleh = ?
         WHERE id_pesanan = ? AND status_pesanan = 'dibatalkan'
           AND status_pembayaran = 'perlu_refund'"
    );
    if (!$query) {
        error_log('Refund update could not be prepared: ' . mysqli_error($conn));
        header('Location: ../admin/pesanan.php?error=payment');
        exit;
    }
    $userId = (int) ($_SESSION['id_user'] ?? 0);
    mysqli_stmt_bind_param($query, 'ii', $userId, $orderId);
} else {
    header('Location: ../admin/pesanan.php?error=payment');
    exit;
}

$updated = mysqli_stmt_execute($query);
$affectedRows = mysqli_stmt_affected_rows($query);
mysqli_stmt_close($query);

if (!$updated) {
    error_log('Payment status update failed for order ' . $orderId . ': ' . mysqli_error($conn));
    header('Location: ../admin/pesanan.php?error=payment');
    exit;
}

header('Location: ../admin/pesanan.php?' . ($affectedRows === 1 ? 'success=payment' : 'error=payment'));
exit;

<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireRole(['admin', 'kasir']);
requireAdminPostAndCsrf();

$orderId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
$reasonInput = $_POST['reason'] ?? '';
$reason = is_string($reasonInput) ? trim($reasonInput) : '';
if ($orderId === false || $orderId < 1 || strlen($reason) > 255) {
    header('Location: ../admin/pesanan.php?error=cancel');
    exit;
}

if (!mysqli_begin_transaction($conn)) {
    error_log('Order cancellation could not start a transaction: ' . mysqli_error($conn));
    header('Location: ../admin/pesanan.php?error=cancel');
    exit;
}

try {
    $orderQuery = mysqli_prepare(
        $conn,
        "SELECT status_pesanan, status_pembayaran, kode_promo
         FROM pesanan WHERE id_pesanan = ? FOR UPDATE"
    );
    if (!$orderQuery) {
        throw new RuntimeException('Pesanan gagal diperiksa.');
    }
    mysqli_stmt_bind_param($orderQuery, 'i', $orderId);
    if (!mysqli_stmt_execute($orderQuery)) {
        mysqli_stmt_close($orderQuery);
        throw new RuntimeException('Pesanan gagal diperiksa.');
    }
    mysqli_stmt_bind_result($orderQuery, $orderStatus, $paymentStatus, $promoCode);
    $orderExists = mysqli_stmt_fetch($orderQuery);
    mysqli_stmt_close($orderQuery);

    if (!$orderExists) {
        throw new DomainException('Pesanan tidak ditemukan.');
    }
    if (in_array($orderStatus, ['selesai', 'dibatalkan'], true)) {
        throw new DomainException('Pesanan selesai atau sudah dibatalkan.');
    }

    $detailQuery = mysqli_prepare(
        $conn,
        'SELECT id_menu, qty FROM detail_pesanan WHERE id_pesanan = ?'
    );
    if (!$detailQuery) {
        throw new RuntimeException('Detail pesanan gagal diperiksa.');
    }
    mysqli_stmt_bind_param($detailQuery, 'i', $orderId);
    if (!mysqli_stmt_execute($detailQuery)) {
        mysqli_stmt_close($detailQuery);
        throw new RuntimeException('Detail pesanan gagal diperiksa.');
    }
    mysqli_stmt_bind_result($detailQuery, $menuId, $quantity);
    $stockChanges = [];
    while (mysqli_stmt_fetch($detailQuery)) {
        $stockChanges[] = [(int) $menuId, (int) $quantity];
    }
    mysqli_stmt_close($detailQuery);

    $restoreStock = mysqli_prepare(
        $conn,
        'UPDATE menu SET stok = stok + ? WHERE id_menu = ?'
    );
    if (!$restoreStock) {
        throw new RuntimeException('Stok gagal dipulihkan.');
    }
    foreach ($stockChanges as [$menuId, $quantity]) {
        mysqli_stmt_bind_param($restoreStock, 'ii', $quantity, $menuId);
        if (!mysqli_stmt_execute($restoreStock) || mysqli_stmt_affected_rows($restoreStock) !== 1) {
            mysqli_stmt_close($restoreStock);
            throw new RuntimeException('Stok gagal dipulihkan.');
        }
    }
    mysqli_stmt_close($restoreStock);

    $cancelledPaymentStatus = $paymentStatus === 'dibayar' ? 'perlu_refund' : 'dibatalkan';
    $cancel = mysqli_prepare(
        $conn,
        "UPDATE pesanan
         SET status_pesanan = 'dibatalkan',
             status_pembayaran = ?,
             dibatalkan_pada = NOW(),
             alasan_pembatalan = ?
         WHERE id_pesanan = ?"
    );
    if (!$cancel) {
        throw new RuntimeException('Pembatalan pesanan gagal disimpan.');
    }
    mysqli_stmt_bind_param($cancel, 'ssi', $cancelledPaymentStatus, $reason, $orderId);
    if (!mysqli_stmt_execute($cancel)) {
        mysqli_stmt_close($cancel);
        throw new RuntimeException('Pembatalan pesanan gagal disimpan.');
    }
    mysqli_stmt_close($cancel);

    if (is_string($promoCode) && $promoCode !== '') {
        $releasePromo = mysqli_prepare(
            $conn,
            'UPDATE promo SET jumlah_penggunaan = GREATEST(jumlah_penggunaan - 1, 0) WHERE kode = ?'
        );
        if (!$releasePromo) {
            throw new RuntimeException('Penggunaan kode promo gagal diperbarui.');
        }
        mysqli_stmt_bind_param($releasePromo, 's', $promoCode);
        if (!mysqli_stmt_execute($releasePromo)) {
            mysqli_stmt_close($releasePromo);
            throw new RuntimeException('Penggunaan kode promo gagal diperbarui.');
        }
        mysqli_stmt_close($releasePromo);
    }

    if (!mysqli_commit($conn)) {
        throw new RuntimeException('Pembatalan pesanan gagal diselesaikan.');
    }

    header('Location: ../admin/pesanan.php?success=cancel');
    exit;
} catch (DomainException $exception) {
    mysqli_rollback($conn);
    $_SESSION['order_error_message'] = $exception->getMessage();
    header('Location: ../admin/pesanan.php?error=cancel');
    exit;
} catch (Throwable $exception) {
    mysqli_rollback($conn);
    error_log('Order cancellation failed for order ' . $orderId . ': ' . $exception->getMessage());
    $_SESSION['order_error_message'] = 'Pembatalan gagal karena kesalahan sistem. Silakan coba lagi.';
    header('Location: ../admin/pesanan.php?error=cancel');
    exit;
}

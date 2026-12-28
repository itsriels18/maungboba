<?php

require_once __DIR__ . '/../config/customer_session.php';
require_once __DIR__ . '/../config/koneksi.php';

$order = $_SESSION['antrian'] ?? null;
$orderId = is_array($order) ? (int) ($order['nomor'] ?? 0) : 0;

if ($orderId < 1) {
    header('Location: index.php');
    exit;
}

$orderQuery = mysqli_prepare(
    $conn,
    'SELECT nomor_antrian, nama_pemesan, total_harga, status_pesanan, metode_pembayaran
     FROM pesanan WHERE id_pesanan = ? LIMIT 1'
);
if (!$orderQuery) {
    error_log('Cash order confirmation query could not be prepared: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Konfirmasi pesanan gagal diperiksa. Silakan kembali dan coba lagi.');
}

mysqli_stmt_bind_param($orderQuery, 'i', $orderId);
if (!mysqli_stmt_execute($orderQuery)) {
    error_log('Cash order confirmation query failed: ' . mysqli_stmt_error($orderQuery));
    mysqli_stmt_close($orderQuery);
    http_response_code(500);
    exit('Konfirmasi pesanan gagal diperiksa. Silakan kembali dan coba lagi.');
}
mysqli_stmt_bind_result(
    $orderQuery,
    $queueNumber,
    $orderName,
    $orderTotal,
    $orderStatus,
    $paymentMethod
);
$orderFound = mysqli_stmt_fetch($orderQuery);
mysqli_stmt_close($orderQuery);

if (!$orderFound || strtolower($paymentMethod) !== 'cash') {
    header('Location: index.php');
    exit;
}

$queueNumber = (int) $queueNumber;
if ($queueNumber < 1) {
    http_response_code(500);
    exit('Nomor antrean pesanan tidak valid. Silakan hubungi kasir.');
}

require_once __DIR__ . '/header.php';
?>

<main class="container py-5" style="max-width:560px;">
    <section class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5 text-center">
            <div class="mb-3" style="font-size:2.5rem;color:#654936;">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            </div>
            <h1 class="h3 fw-bold">Pesanan berhasil dibuat</h1>
            <p class="text-secondary mb-4">
                Tunjukkan nomor antrean ini kepada kasir saat melakukan pembayaran.
            </p>

            <div class="bg-light rounded-3 p-3 mb-4">
                <div class="d-flex justify-content-between gap-3">
                    <span>Nomor antrean</span>
                    <strong><?= sprintf('%03d', $queueNumber); ?></strong>
                </div>
                <div class="d-flex justify-content-between gap-3 mt-2">
                    <span>Nama</span>
                    <strong><?= htmlspecialchars($orderName, ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
                <div class="d-flex justify-content-between gap-3 mt-2">
                    <span>Total pembayaran</span>
                    <strong>Rp <?= number_format((int) $orderTotal, 0, ',', '.'); ?></strong>
                </div>
                <div class="d-flex justify-content-between gap-3 mt-2">
                    <span>Status pesanan</span>
                    <strong><?= htmlspecialchars(ucfirst($orderStatus), ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            </div>

            <a href="index.php" class="btn w-100" style="background:#654936;color:#fff;">
                Kembali ke menu
            </a>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/footer.php'; ?>

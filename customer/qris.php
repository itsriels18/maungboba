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
    'SELECT metode_pembayaran, total_harga, status_pesanan, status_pembayaran, nomor_antrian
     FROM pesanan WHERE id_pesanan = ? LIMIT 1'
);
if (!$orderQuery) {
    error_log('QRIS order query could not be prepared: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Pesanan gagal diperiksa. Silakan kembali dan coba lagi.');
}

mysqli_stmt_bind_param($orderQuery, 'i', $orderId);
if (!mysqli_stmt_execute($orderQuery)) {
    error_log('QRIS order query failed: ' . mysqli_stmt_error($orderQuery));
    mysqli_stmt_close($orderQuery);
    http_response_code(500);
    exit('Pesanan gagal diperiksa. Silakan kembali dan coba lagi.');
}
mysqli_stmt_bind_result($orderQuery, $orderPaymentMethod, $orderTotal, $orderStatus, $paymentStatus, $queueNumber);
$orderFound = mysqli_stmt_fetch($orderQuery);
mysqli_stmt_close($orderQuery);
if (!$orderFound || strtolower($orderPaymentMethod) !== 'qris') {
    header('Location: index.php');
    exit;
}

$queueNumber = (int) $queueNumber;
if ($queueNumber < 1) {
    http_response_code(500);
    exit('Nomor antrean pesanan tidak valid. Silakan hubungi kasir.');
}
$orderName = (string) ($order['nama'] ?? '');
$orderTotal = (int) $orderTotal;

require_once __DIR__ . '/header.php';
?>

<main class="container py-5" style="max-width:560px;">
    <section class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4 p-md-5 text-center">
            <div class="mb-3 text-success" style="font-size:2.5rem;">
                <i class="bi bi-qr-code"></i>
            </div>
            <h1 class="h3 fw-bold">Pembayaran QRIS</h1>
            <p class="text-secondary mb-4">
                Pesanan berhasil dibuat. Pindai QRIS berikut untuk menyelesaikan pembayaran.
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
                    <strong>Rp <?= number_format($orderTotal, 0, ',', '.'); ?></strong>
                </div>
                <div class="d-flex justify-content-between gap-3 mt-2">
                    <span>Status pesanan</span>
                    <strong id="orderStatus"><?= htmlspecialchars(ucfirst($orderStatus), ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
                <div class="d-flex justify-content-between gap-3 mt-2">
                    <span>Status pembayaran</span>
                    <strong id="paymentStatus">Menunggu verifikasi kasir</strong>
                </div>
            </div>

            <div class="d-flex justify-content-center mb-3">
                <img
                    src="../assets/img/Pembayaran.jpeg"
                    alt="Kode QRIS pembayaran"
                    class="img-fluid rounded-4 shadow-sm"
                    style="max-width:300px;width:100%;"
                >
            </div>
            <p class="small text-secondary">
                Pastikan nominal pembayaran sesuai. Simpan bukti pembayaran untuk ditunjukkan kepada kasir.
            </p>

            <button
                type="button"
                class="btn btn-success w-100 mb-2"
                data-bs-toggle="modal"
                data-bs-target="#paidConfirmation">
                Saya sudah membayar
            </button>
            <a href="index.php" class="btn btn-outline-secondary w-100">Keluar</a>
        </div>
    </section>
</main>

<div class="modal fade" id="paidConfirmation" tabindex="-1" aria-labelledby="paidConfirmationTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="paidConfirmationTitle">Konfirmasi pembayaran</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                Apakah Anda sudah menyelesaikan pembayaran QRIS? Tunjukkan bukti pembayaran kepada kasir.
                Pembayaran tetap perlu diverifikasi oleh kasir.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Belum</button>
                <button type="button" class="btn btn-success" id="confirmPaidButton">Ya, sudah membayar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="paidNotice" tabindex="-1" aria-labelledby="paidNoticeTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 text-center">
            <div class="modal-body p-4">
                <i class="bi bi-check-circle-fill text-success" style="font-size:2.5rem;"></i>
                <h2 class="h5 mt-3" id="paidNoticeTitle">Silakan tunjukkan bukti pembayaran</h2>
                <p class="text-secondary mb-0">
                    Konfirmasi ini belum memverifikasi pembayaran secara otomatis. Kasir akan memeriksa bukti pembayaran Anda.
                </p>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0">
                <button type="button" class="btn btn-success" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.getElementById('confirmPaidButton').addEventListener('click', function () {
    const confirmationElement = document.getElementById('paidConfirmation');
    const confirmationModal = bootstrap.Modal.getOrCreateInstance(confirmationElement);
    confirmationElement.addEventListener('hidden.bs.modal', function () {
        bootstrap.Modal.getOrCreateInstance(document.getElementById('paidNotice')).show();
    }, { once: true });
    confirmationModal.hide();
});

let previousOrderStatus = <?= json_encode(strtolower($orderStatus)); ?>;
let completionHandled = false;
let statusPolling;

function finishQrisOrder() {
    if (completionHandled) {
        return;
    }

    completionHandled = true;
    clearInterval(statusPolling);

    const redirectToMenu = () => window.location.replace('index.php');
    const redirectTimer = setTimeout(redirectToMenu, 5000);

    if (typeof Swal === 'undefined') {
        return;
    }

    Swal.fire({
        icon: 'success',
        title: 'Pesanan Selesai!',
        text: 'Pesanan sudah diselesaikan. Anda akan kembali ke halaman menu.',
        confirmButtonText: 'Kembali ke Menu',
        timer: 5000,
        timerProgressBar: true
    }).then(() => {
        clearTimeout(redirectTimer);
        redirectToMenu();
    });
}

function checkQrisOrderStatus() {
    fetch('ajax/cek_status.php?t=' + Date.now(), { cache: 'no-store' })
        .then(response => {
            if (!response.ok) {
                throw new Error('Status pesanan gagal diperiksa');
            }
            return response.json();
        })
        .then(data => {
            if (data.status === 'error') {
                throw new Error(data.message || 'Status pesanan gagal diperiksa');
            }

            if (!['menunggu', 'diproses', 'selesai', 'dibatalkan'].includes(data.status)) {
                return;
            }

            const currentStatus = data.status;
            document.getElementById('orderStatus').textContent =
                currentStatus.charAt(0).toUpperCase() + currentStatus.slice(1);
            const paymentStatusLabels = {
                menunggu_verifikasi: 'Menunggu verifikasi kasir',
                dibayar: 'Dibayar',
                dibatalkan: 'Dibatalkan',
                perlu_refund: 'Menunggu pengembalian dana',
                dikembalikan: 'Dana dikembalikan'
            };
            document.getElementById('paymentStatus').textContent =
                paymentStatusLabels[data.payment_status] || 'Status tidak diketahui';

            if (currentStatus === 'dibatalkan') {
                completionHandled = true;
                clearInterval(statusPolling);
                Swal.fire({
                    icon: 'warning',
                    title: 'Pesanan dibatalkan',
                    text: data.payment_status === 'perlu_refund'
                        ? 'Kasir perlu memproses pengembalian dana.'
                        : 'Pesanan sudah dibatalkan.',
                    confirmButtonText: 'Kembali ke Menu'
                }).then(() => window.location.replace('index.php'));
                return;
            }

            if (currentStatus === 'selesai') {
                finishQrisOrder();
                return;
            }

            if (currentStatus === 'diproses' && previousOrderStatus === 'menunggu') {
                Swal.fire({
                    icon: 'info',
                    title: 'Pesanan Diproses',
                    text: 'Pesanan kamu sedang dibuat.'
                });
            }

            previousOrderStatus = currentStatus;
        })
        .catch(error => console.error(error));
}

if (previousOrderStatus === 'selesai') {
    finishQrisOrder();
} else {
    statusPolling = setInterval(checkQrisOrderStatus, 3000);
    checkQrisOrderStatus();
}

</script>

<?php require_once __DIR__ . '/footer.php'; ?>

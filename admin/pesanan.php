<?php

require_once __DIR__ . '/auth.php';

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/menu_image.php';
$rupiahThousandsSeparator = strtolower((string) ($_SESSION['role'] ?? '')) === 'admin' ? '.' : ',';



/* FILTER */
$cariInput = $_GET['cari'] ?? '';
$cari = is_string($cariInput) ? trim($cariInput) : '';
$cariEscaped = mysqli_real_escape_string($conn, $cari);
$statusInput = $_GET['status'] ?? 'semua';
$status = is_string($statusInput) ? $statusInput : 'semua';
$validStatuses = ['semua', 'menunggu', 'diproses', 'selesai', 'dibatalkan'];
if (!in_array($status, $validStatuses, true)) {
    $status = 'semua';
}
$paymentInput = $_GET['pembayaran'] ?? 'semua';
$paymentFilter = is_string($paymentInput) ? $paymentInput : 'semua';
$validPaymentFilters = ['semua', 'menunggu_verifikasi', 'dibayar', 'perlu_refund', 'dikembalikan', 'dibatalkan'];
if (!in_array($paymentFilter, $validPaymentFilters, true)) {
    $paymentFilter = 'semua';
}

$pageSize = 15;
$pageInput = filter_var($_GET['halaman'] ?? 1, FILTER_VALIDATE_INT);
$currentPage = $pageInput === false || $pageInput < 1 ? 1 : $pageInput;
$offset = ($currentPage - 1) * $pageSize;

$summaryQuery = mysqli_query($conn, "
    SELECT COUNT(*) AS total,
        SUM(status_pesanan = 'menunggu') AS menunggu,
        SUM(status_pesanan = 'diproses') AS diproses,
        SUM(status_pesanan = 'selesai') AS selesai
    FROM pesanan
");
if (!$summaryQuery) {
    error_log('Order summary query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Ringkasan pesanan gagal dimuat.');
}
$summary = mysqli_fetch_assoc($summaryQuery);
$totalSemua = (int) ($summary['total'] ?? 0);
$totalMenunggu = (int) ($summary['menunggu'] ?? 0);
$totalDiproses = (int) ($summary['diproses'] ?? 0);
$totalSelesai = (int) ($summary['selesai'] ?? 0);

$latestPesananQuery = mysqli_query($conn, "
SELECT COALESCE(MAX(id_pesanan), 0) AS latest_id
FROM pesanan
");
if (!$latestPesananQuery) {
    http_response_code(500);
    exit('Notifikasi pesanan gagal dimuat.');
}
$latestPesananData = mysqli_fetch_assoc($latestPesananQuery);
$latestPesananId = (int) ($latestPesananData['latest_id'] ?? 0);

$where = "(nama_pemesan LIKE '%$cariEscaped%' OR id_pesanan LIKE '%$cariEscaped%')";
if ($status !== 'semua') {
    $where .= " AND status_pesanan='" . mysqli_real_escape_string($conn, $status) . "'";
}
if ($paymentFilter !== 'semua') {
    $where .= " AND status_pembayaran='" . mysqli_real_escape_string($conn, $paymentFilter) . "'";
}

$countQuery = mysqli_query($conn, "SELECT COUNT(*) AS total FROM pesanan WHERE $where");
if (!$countQuery) {
    error_log('Order count query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Jumlah pesanan gagal dimuat.');
}
$totalFiltered = (int) (mysqli_fetch_assoc($countQuery)['total'] ?? 0);
$totalPages = max(1, (int) ceil($totalFiltered / $pageSize));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $pageSize;

$ordersQuery = mysqli_query($conn, "
    SELECT *
    FROM pesanan
    WHERE $where
    ORDER BY id_pesanan DESC
    LIMIT $pageSize OFFSET $offset
");
if (!$ordersQuery) {
    error_log('Order list query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Daftar pesanan gagal dimuat.');
}

$pesanan = [];
$orderIds = [];
while ($orderRow = mysqli_fetch_assoc($ordersQuery)) {
    $pesanan[] = $orderRow;
    $orderIds[] = (int) $orderRow['id_pesanan'];
}

$detailByOrder = [];
$itemCountByOrder = [];
$orderErrorMessage = is_string($_SESSION['order_error_message'] ?? null)
    ? $_SESSION['order_error_message']
    : '';
unset($_SESSION['order_error_message']);
if (count($orderIds) > 0) {
    $idList = implode(',', $orderIds);
    $detailQuery = mysqli_query($conn, "
        SELECT dp.id_pesanan, dp.qty, dp.subtotal, dp.catatan, m.nama_menu, m.gambar
        FROM detail_pesanan dp
        JOIN menu m ON dp.id_menu = m.id_menu
        WHERE dp.id_pesanan IN ($idList)
        ORDER BY dp.id_pesanan
    ");
    if (!$detailQuery) {
        error_log('Order detail batch query failed: ' . mysqli_error($conn));
        http_response_code(500);
        exit('Detail pesanan gagal dimuat.');
    }
    while ($detailRow = mysqli_fetch_assoc($detailQuery)) {
        $detailOrderId = (int) $detailRow['id_pesanan'];
        $detailByOrder[$detailOrderId][] = $detailRow;
        $itemCountByOrder[$detailOrderId] = ($itemCountByOrder[$detailOrderId] ?? 0) + (int) $detailRow['qty'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Pesanan</title>

<link
href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
rel="stylesheet">

<link
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
rel="stylesheet">

<link
rel="stylesheet"
href="../assets/css/admin.css">
<link rel="stylesheet" href="../assets/css/admin-theme.css?v=6">

</head>


<body class="<?php echo strtolower((string) ($_SESSION['role'] ?? '')) === 'admin' ? 'admin-role' : ''; ?>">

<!-- MAIN -->

<div class="main-content">
<?php include 'layout/sidebar.php'; ?>
<!-- TOPBAR -->

<div class="mobile-topbar">

<button id="menuToggle">

<i class="bi bi-list"></i>

</button>

<h2>Pesanan</h2>

<div class="notif-icon">

<i class="bi bi-bell"></i>

<?php
$notif = mysqli_num_rows(
mysqli_query($conn,"
SELECT * FROM pesanan
WHERE status_pesanan='menunggu'
")
);
?>

<span><?php echo $notif; ?></span>

</div>

</div>

<!-- HEADER -->

<div class="welcome-box">

<h2>Pesanan</h2>

<p>
Kelola seluruh pesanan pelanggan
</p>

</div>
<?php if ($orderErrorMessage !== '') { ?>
<div class="alert alert-danger" role="alert">
    <?= htmlspecialchars($orderErrorMessage, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php } ?>
<div class="summary-grid">

<div class="summary-card">

<p>Total</p>

<h3>

<?php echo $totalSemua; ?>

</h3>

</div>

<div class="summary-card waiting-card">

<p>Menunggu</p>

<h3>

<?php echo $totalMenunggu; ?>

</h3>

</div>

<div class="summary-card process-card">

<p>Diproses</p>

<h3>

<?php echo $totalDiproses; ?>

</h3>

</div>

<div class="summary-card done-card">

<p>Selesai</p>

<h3>

<?php echo $totalSelesai; ?>

</h3>

</div>

</div>
<!-- SEARCH -->

<form method="GET" class="modern-search">

<i class="bi bi-search"></i>

<input
type="text"
name="cari"
placeholder="Cari pelanggan..."
value="<?php echo htmlspecialchars($_GET['cari'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

</form>
<div class="stock-filter-card">

<div class="filter-tabs">

<a
href="?status=semua"
class="<?php echo $status=='semua' ? 'active-filter' : ''; ?>">

Semua

</a>

<a
href="?status=menunggu"
class="<?php echo $status=='menunggu' ? 'active-filter' : ''; ?>">

Menunggu

</a>

<a
href="?status=diproses"
class="<?php echo $status=='diproses' ? 'active-filter' : ''; ?>">

Diproses

</a>

<a
href="?status=selesai"
class="<?php echo $status=='selesai' ? 'active-filter' : ''; ?>">

Selesai

</a>
<a href="?status=dibatalkan" class="<?php echo $status=='dibatalkan' ? 'active-filter' : ''; ?>">
Dibatalkan
</a>

</div>

</div>
<form method="GET" class="d-flex gap-2 my-3">
    <input type="hidden" name="cari" value="<?php echo htmlspecialchars($cari, ENT_QUOTES, 'UTF-8'); ?>">
    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
    <label class="visually-hidden" for="paymentFilter">Filter pembayaran</label>
    <select class="form-select" id="paymentFilter" name="pembayaran" onchange="this.form.submit()">
        <?php foreach ($validPaymentFilters as $filterOption) { ?>
            <option value="<?= htmlspecialchars($filterOption, ENT_QUOTES, 'UTF-8'); ?>" <?= $paymentFilter === $filterOption ? 'selected' : ''; ?>>
                <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $filterOption)), ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php } ?>
    </select>
</form>
<!-- ORDER -->

<div class="order-list" id="orderList">

<?php
if(count($pesanan) === 0){
?>
<div class="empty-order">
<i class="bi bi-inbox"></i>
<h3>Tidak Ada Pesanan</h3>
<p>Belum ada data yang sesuai pencarian</p>
</div>
<?php
}
?>

<?php foreach($pesanan as $p){ ?>

<div class="order-card">

<div class="order-top">

<h4>

#ORD00<?php
echo $p['id_pesanan'];
?>

</h4>

<?php

$class = 'waiting';

if($p['status_pesanan'] == 'diproses'){
$class = 'process';
}

if($p['status_pesanan'] == 'selesai'){
$class = 'done';
}
if($p['status_pesanan'] == 'dibatalkan'){
$class = 'cancelled';
}

?>

<span class="status <?php echo $class; ?>">

<?php
echo ucfirst(
$p['status_pesanan']
);
?>

</span>

</div>

<h5>

<?php echo htmlspecialchars($p['nama_pemesan'], ENT_QUOTES, 'UTF-8'); ?>

</h5>

<div class="order-total">

Rp <?php
echo number_format(
$p['total_harga'],
0,
',',
$rupiahThousandsSeparator
);
?>

</div>
<?php if ((int) ($p['diskon_harga'] ?? 0) > 0) { ?>
<div class="order-detail">
    <span>Subtotal sebelum diskon</span>
    <span>Rp <?= number_format((int) $p['subtotal_harga'], 0, ',', $rupiahThousandsSeparator); ?></span>
</div>
<div class="order-detail">
    <span>Diskon voucher <?= htmlspecialchars((string) ($p['kode_promo'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
    <span>- Rp <?= number_format((int) $p['diskon_harga'], 0, ',', $rupiahThousandsSeparator); ?></span>
</div>
<?php } ?>

<div class="order-detail">

<span>Tanggal</span>

<span>

<?php
echo date(
'd M Y H:i',
strtotime($p['tanggal'])
);
?>

</span>

</div>

<div class="order-detail">

<span>Metode Pembayaran</span>

<span>

<?php
$method = strtolower($p['metode_pembayaran'] ?? 'cash');
if($method === 'qris'){
    echo 'QRIS';
} else {
    echo 'Cash';
}
?>

</span>

</div>

<div class="order-detail">
    <span>Pembayaran</span>
    <span>
        <?php
        $paymentLabels = [
            'menunggu_verifikasi' => 'Menunggu verifikasi',
            'dibayar' => 'Dibayar',
            'dibatalkan' => 'Dibatalkan',
            'perlu_refund' => 'Perlu pengembalian dana',
            'dikembalikan' => 'Dana dikembalikan'
        ];
        $paymentStatusClasses = [
            'menunggu_verifikasi' => 'is-waiting',
            'dibayar' => 'is-active',
            'dibatalkan' => 'is-inactive',
            'perlu_refund' => 'is-warning',
            'dikembalikan' => 'is-active'
        ];
        $orderPaymentStatus = (string) ($p['status_pembayaran'] ?? 'menunggu_verifikasi');
        ?>
        <span class="admin-status <?= $paymentStatusClasses[$orderPaymentStatus] ?? 'is-neutral'; ?>">
            <?= htmlspecialchars($paymentLabels[$orderPaymentStatus] ?? 'Tidak diketahui', ENT_QUOTES, 'UTF-8'); ?>
        </span>
    </span>
</div>

<?php
$orderId = (int) $p['id_pesanan'];
$orderDetails = $detailByOrder[$orderId] ?? [];
$totalItem = (int) ($itemCountByOrder[$orderId] ?? 0);
?>

<div class="order-detail">

<span>Jumlah Item</span>

<span>

<?php echo $totalItem; ?> Item

</span>

</div>
<div class="order-items">

<?php foreach($orderDetails as $d){ ?>

<div class="item-row">

<div class="item-left">

<img
src="../assets/img/<?php echo rawurlencode(menuImageFile($d['gambar'])); ?>"
onerror="this.src='../assets/img/no-image.png'">

<div>

<h6>

<?php echo htmlspecialchars($d['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>

</h6>

<p>

Qty:
<?php
echo $d['qty'];
?>

</p>

<?php if($d['catatan'] != ''){ ?>

<small>

<?php echo htmlspecialchars($d['catatan'], ENT_QUOTES, 'UTF-8'); ?>

</small>

<?php } ?>

</div>

</div>

<div class="item-price">

Rp <?php
echo number_format(
$d['subtotal'],
0,
',',
$rupiahThousandsSeparator
);
?>

</div>

</div>

<?php } ?>

</div>

<div class="order-action">

<?php if($orderPaymentStatus === 'menunggu_verifikasi' && in_array($_SESSION['role'], ['admin', 'kasir'], true)){ ?>
<form action="../process/update_payment.php" method="POST" class="payment-form">
<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
<input type="hidden" name="id" value="<?php echo $orderId; ?>">
<input type="hidden" name="action" value="paid">
<button type="submit" class="btn-process">Konfirmasi pembayaran</button>
</form>
<?php } ?>

<?php if($orderPaymentStatus === 'perlu_refund' && in_array($_SESSION['role'], ['admin', 'kasir'], true)){ ?>
<form action="../process/update_payment.php" method="POST" class="payment-form">
<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
<input type="hidden" name="id" value="<?php echo $orderId; ?>">
<input type="hidden" name="action" value="refund">
<button type="submit" class="btn-done">Tandai dana dikembalikan</button>
</form>
<?php } ?>

<?php if($p['status_pesanan'] == 'menunggu' && $orderPaymentStatus === 'dibayar'){ ?>
<form action="../process/update_status.php" method="POST" class="status-form">
<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
<input type="hidden" name="id" value="<?php echo $orderId; ?>">
<input type="hidden" name="status" value="diproses">
<input type="hidden" name="filter" value="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
<button type="submit" class="btn-process -status">
<i class="bi bi-arrow-repeat" aria-hidden="true"></i>
<span>Diproses</span>
</button>
</form>
<?php }elseif($p['status_pesanan'] == 'diproses' && $orderPaymentStatus === 'dibayar'){ ?>
<form action="../process/update_status.php" method="POST" class="status-form">
<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
<input type="hidden" name="id" value="<?php echo $orderId; ?>">
<input type="hidden" name="status" value="selesai">
<input type="hidden" name="filter" value="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
<button type="submit" class="btn-done -status">
<i class="bi bi-check2-circle" aria-hidden="true"></i>
<span>Selesai</span>
</button>
</form>
<?php } ?>

<?php if(!in_array($p['status_pesanan'], ['selesai', 'dibatalkan'], true) && in_array($_SESSION['role'], ['admin', 'kasir'], true)){ ?>
<form action="../process/cancel_order.php" method="POST" class="cancel-form">
<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
<input type="hidden" name="id" value="<?php echo $orderId; ?>">
<input type="hidden" name="reason" value="Dibatalkan oleh staf">
<button type="submit" class="btn btn-outline-danger">Batalkan</button>
</form>
<?php } ?>

</div>

</div>

<?php } ?>

</div>

<?php if ($totalPages > 1) { ?>
<nav class="d-flex justify-content-center align-items-center gap-3 my-4" aria-label="Halaman pesanan">
    <?php if ($currentPage > 1) { ?>
        <a class="btn btn-outline-secondary" href="?<?= htmlspecialchars(http_build_query(['cari' => $cari, 'status' => $status, 'pembayaran' => $paymentFilter, 'halaman' => $currentPage - 1]), ENT_QUOTES, 'UTF-8'); ?>">Sebelumnya</a>
    <?php } ?>
    <span>Halaman <?= (int) $currentPage; ?> / <?= (int) $totalPages; ?></span>
    <?php if ($currentPage < $totalPages) { ?>
        <a class="btn btn-outline-secondary" href="?<?= htmlspecialchars(http_build_query(['cari' => $cari, 'status' => $status, 'pembayaran' => $paymentFilter, 'halaman' => $currentPage + 1]), ENT_QUOTES, 'UTF-8'); ?>">Berikutnya</a>
    <?php } ?>
</nav>
<?php } ?>

</div>

<!-- BOTTOM NAV -->

<div class="bottom-navbar">

<?php if (in_array($_SESSION['role'], ['admin', 'kasir'], true)) { ?>
<a href="index.php">

<i class="bi bi-house-door"></i>

<span>Dashboard</span>

</a>
<?php } ?>

<a
href="pesanan.php"
class="active">

<i class="bi bi-receipt"></i>

<span>Pesanan</span>

</a>

<?php if ($_SESSION['role'] === 'admin') { ?>
<a href="menu.php">

<i class="bi bi-cup-straw"></i>

<span>Menu</span>

</a>
<?php } ?>

<?php if (in_array($_SESSION['role'], ['admin', 'kasir'], true)) { ?>
<a href="laporan.php">

<i class="bi bi-grid"></i>

<span>Lainnya</span>

</a>
<?php } ?>

</div>

<script>

const menuToggle =
document.getElementById(
'menuToggle'
);

const sidebar =
document.getElementById(
'sidebar'
);

const closeSidebar =
document.getElementById(
'closeSidebar'
);

menuToggle.onclick = () => {

sidebar.classList.add(
'active'
);

}

closeSidebar.onclick = () => {

sidebar.classList.remove(
'active'
);

}

</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

const statusForms =
document.querySelectorAll(
'.status-form'
);

statusForms.forEach(form => {

form.addEventListener(
'submit',
function(e){

e.preventDefault();
const actionLabel = form.querySelector('button').innerText.trim();

Swal.fire({
title: 'Konfirmasi perubahan status',
text: 'Pesanan akan ditandai sebagai "' + actionLabel + '".',
icon: 'question',
showCancelButton: true,
confirmButtonText: 'Ya, lanjutkan',
cancelButtonText: 'Batal',
confirmButtonColor: '#8a5536'
}).then((result) => {

if(result.isConfirmed){
form.submit();
}

});

}
);

});

document.querySelectorAll('.payment-form, .cancel-form').forEach(form => {
    form.addEventListener('submit', function(event) {
        event.preventDefault();
        const isCancellation = form.classList.contains('cancel-form');
        Swal.fire({
            title: isCancellation ? 'Batalkan pesanan?' : 'Konfirmasi pembayaran?',
            text: isCancellation
                ? 'Stok pesanan akan dikembalikan. Pembayaran yang sudah diterima perlu direfund.'
                : 'Pastikan pembayaran sudah diterima sebelum mengonfirmasi.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#8a5536'
        }).then(result => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
});

</script>

<?php if(isset($_GET['success'])){ ?>

<script>

Swal.fire({
icon:'success',
title:'Berhasil',
text:'Perubahan pesanan berhasil disimpan.',
confirmButtonColor:'#8a5536'
});

</script>

<?php } ?>
<?php if(isset($_GET['error'])){ ?>
<script>
Swal.fire({
icon:'error',
title:'Perubahan gagal',
text:<?php echo json_encode($orderErrorMessage !== '' ? $orderErrorMessage : 'Pesanan mungkin sudah berubah atau tidak dapat diproses. Muat ulang halaman lalu coba lagi.', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>,
confirmButtonColor:'#8a5536'
});
</script>
<?php } ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

document.getElementById('btnLogout').addEventListener('click', function(e){

    e.preventDefault();

    Swal.fire({
        title: 'Logout?',
        text: 'Apakah Anda yakin ingin keluar dari sistem?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#111827',
        cancelButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Logout',
        cancelButtonText: 'Batal'
    }).then((result) => {

        if(result.isConfirmed){

            window.location.href = 'logout.php';

        }

    });

});

</script>

<audio id="notifPesanan" preload="auto" loop>
    <source src="../audio/orderan-masuk.mp3" type="audio/mpeg">
</audio>

<script>

let latestPesananId = <?php echo $latestPesananId; ?>;
let notifAktif = false;

function cekPesananBaru(){

    if(notifAktif || document.hidden){
        return;
    }

    fetch('ajax/cek_pesanan.php?t=' + Date.now(), { cache: 'no-store' })

    .then(response => {
        if(!response.ok){
            throw new Error('Gagal memeriksa pesanan baru');
        }
        return response.json();
    })

    .then(data => {

        const latestId = Number(data.latest_id);

        if(Number.isFinite(latestId) && latestId > latestPesananId){

            notifAktif = true;

            latestPesananId = latestId;

            const audio =
            document.getElementById('notifPesanan');

            if(audio){

                audio.pause();
                audio.currentTime = 0;

                audio.play()
                .then(() => {

                    console.log(
                    'Audio notifikasi diputar'
                    );

                })
                .catch(error => {

                    console.log(
                    'Audio gagal diputar:',
                    error
                    );

                });

            }

            Swal.fire({

                title: '🔔 PESANAN BARU',

                html: `
                    <b>Ada pesanan baru masuk!</b>
                    <br><br>
                    Silakan cek dan proses pesanan pelanggan.
                `,

                icon: 'warning',

                allowOutsideClick: false,
                allowEscapeKey: false,
                allowEnterKey: false,

                showCancelButton: false,

                confirmButtonText: 'Terima Pesanan',

                confirmButtonColor: '#8a5536'

            }).then((result) => {

                if(result.isConfirmed){

                    if(audio){

                        audio.pause();
                        audio.currentTime = 0;

                    }

                    notifAktif = false;

                    location.reload();

                }

            });

        }

    })

    .catch(error => {

        console.log(
        'Gagal cek pesanan:',
        error
        );

    });

}

setInterval(
    cekPesananBaru,
    10000
);

</script>
</body>
</html>
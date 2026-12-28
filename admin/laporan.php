<?php

require_once __DIR__ . '/auth.php';

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/report_period.php';

$rupiahThousandsSeparator = strtolower((string) ($_SESSION['role'] ?? '')) === 'admin' ? '.' : ',';

/* FILTER */

$period = getReportPeriod();
$filter = $period['filter'];
$where = $period['where'];
$label = $period['label'];
$tgl_awal = $period['start'];
$tgl_akhir = $period['end'];
$paymentStatusInput = $_GET['pembayaran'] ?? 'semua';
$paymentStatus = is_string($paymentStatusInput) ? $paymentStatusInput : 'semua';
$validPaymentStatuses = ['semua', 'dibayar', 'menunggu_verifikasi', 'perlu_refund', 'dikembalikan', 'dibatalkan'];
if (!in_array($paymentStatus, $validPaymentStatuses, true)) {
    $paymentStatus = 'semua';
}
$paymentMethodInput = $_GET['metode'] ?? 'semua';
$paymentMethod = is_string($paymentMethodInput) ? $paymentMethodInput : 'semua';
if (!in_array($paymentMethod, ['semua', 'cash', 'qris'], true)) {
    $paymentMethod = 'semua';
}
$filterWhere = $where;
$paymentSummaryWhere = $where;
if ($paymentStatus !== 'semua') {
    $filterWhere .= " AND status_pembayaran='" . mysqli_real_escape_string($conn, $paymentStatus) . "'";
}
if ($paymentMethod !== 'semua') {
    $methodCondition = " AND metode_pembayaran='" . mysqli_real_escape_string($conn, $paymentMethod) . "'";
    $filterWhere .= $methodCondition;
    $paymentSummaryWhere .= $methodCondition;
}
$exportParams = ['filter' => $filter];
if ($tgl_awal !== '' && $tgl_akhir !== '') {
    $exportParams['tgl_awal'] = $tgl_awal;
    $exportParams['tgl_akhir'] = $tgl_akhir;
}
if ($paymentStatus !== 'semua') {
    $exportParams['pembayaran'] = $paymentStatus;
}
if ($paymentMethod !== 'semua') {
    $exportParams['metode'] = $paymentMethod;
}
$exportQuery = http_build_query($exportParams);
$reportQuery = static function (string $sql) use ($conn) {
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        error_log('Report query failed: ' . mysqli_error($conn));
        http_response_code(500);
        exit('Laporan gagal dimuat. Silakan coba lagi.');
    }

    return $result;
};

/* TOTAL PESANAN */

$qPesanan = $reportQuery("SELECT COUNT(*) AS total FROM pesanan WHERE $filterWhere");
if (!$qPesanan) {
    error_log('Report order-count query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Ringkasan laporan gagal dimuat.');
}
$totalPesanan = (int) (mysqli_fetch_assoc($qPesanan)['total'] ?? 0);

$paymentSummary = mysqli_fetch_assoc($reportQuery("
    SELECT
        SUM(status_pembayaran = 'menunggu_verifikasi') AS menunggu,
        SUM(status_pembayaran = 'perlu_refund') AS refund,
        COALESCE(SUM(
            CASE WHEN status_pembayaran = 'dibayar' AND status_pesanan <> 'dibatalkan'
                 THEN diskon_harga ELSE 0 END
        ), 0) AS total_diskon
    FROM pesanan
    WHERE $paymentSummaryWhere
"));
$pendingPayments = (int) ($paymentSummary['menunggu'] ?? 0);
$pendingRefunds = (int) ($paymentSummary['refund'] ?? 0);
$totalDiskon = (int) ($paymentSummary['total_diskon'] ?? 0);

$pesananSelesai = mysqli_fetch_assoc($reportQuery("
SELECT COUNT(*) AS total
FROM pesanan
WHERE status_pembayaran='dibayar'
AND status_pesanan <> 'dibatalkan'
AND $filterWhere
"));
$jumlahPesananSelesai = (int) ($pesananSelesai['total'] ?? 0);

/* TOTAL PENDAPATAN */

$totalPendapatan = mysqli_fetch_assoc(
$reportQuery("
SELECT
COALESCE(SUM(total_harga),0) AS total
FROM pesanan
WHERE status_pembayaran='dibayar'
AND status_pesanan <> 'dibatalkan'
AND $filterWhere
")
);

/* TOTAL MENU */

$totalMenu = mysqli_fetch_assoc(
$reportQuery("
SELECT
COALESCE(SUM(qty),0) AS total
FROM detail_pesanan dp
JOIN pesanan p
ON dp.id_pesanan = p.id_pesanan
WHERE p.status_pembayaran='dibayar'
AND p.status_pesanan <> 'dibatalkan'
AND $filterWhere
")
);

/* RATA RATA */

$rata = 0;

if($jumlahPesananSelesai > 0){

    $rata =
    $totalPendapatan['total']
    /
    $jumlahPesananSelesai;

}

/* MENU TERLARIS */
/* SUDAH MENGIKUTI FILTER */

$terlaris = $reportQuery("
SELECT
menu.nama_menu,
SUM(detail_pesanan.qty) AS total
FROM detail_pesanan
JOIN menu
ON detail_pesanan.id_menu = menu.id_menu
JOIN pesanan
ON detail_pesanan.id_pesanan = pesanan.id_pesanan
WHERE pesanan.status_pembayaran='dibayar'
AND pesanan.status_pesanan <> 'dibatalkan'
AND $filterWhere
GROUP BY detail_pesanan.id_menu
ORDER BY total DESC
LIMIT 5
");

/* JAM TERPADAT */
/* SUDAH MENGIKUTI FILTER */

$jamRamai = mysqli_fetch_assoc(
$reportQuery("
SELECT
HOUR(tanggal) AS jam,
COUNT(*) AS total
FROM pesanan
WHERE $filterWhere
GROUP BY HOUR(tanggal)
ORDER BY total DESC
LIMIT 1
")
);

/* CHART */

if(!empty($tgl_awal) && !empty($tgl_akhir)){

    $chart = $reportQuery("
    SELECT
    DATE(tanggal) AS label_chart,
    SUM(total_harga) AS total
    FROM pesanan
    WHERE status_pembayaran='dibayar'
    AND status_pesanan <> 'dibatalkan'
    AND $filterWhere
    GROUP BY DATE(tanggal)
    ORDER BY DATE(tanggal)
    ");

}
elseif($filter == 'hari'){

    $chart = $reportQuery("
    SELECT
    HOUR(tanggal) AS label_chart,
    SUM(total_harga) AS total
    FROM pesanan
    WHERE status_pembayaran='dibayar'
    AND status_pesanan <> 'dibatalkan'
    AND $filterWhere
    GROUP BY HOUR(tanggal)
    ORDER BY HOUR(tanggal)
    ");

}
elseif($filter == 'minggu'){

    $chart = $reportQuery("
    SELECT
    DAYNAME(tanggal) AS label_chart,
    SUM(total_harga) AS total
    FROM pesanan
    WHERE status_pembayaran='dibayar'
    AND status_pesanan <> 'dibatalkan'
    AND $filterWhere
    GROUP BY DAY(tanggal)
    ORDER BY DAY(tanggal)
    ");

}
elseif($filter == 'bulan'){

    $chart = $reportQuery("
    SELECT
    DAY(tanggal) AS label_chart,
    SUM(total_harga) AS total
    FROM pesanan
    WHERE status_pembayaran='dibayar'
    AND status_pesanan <> 'dibatalkan'
    AND $filterWhere
    GROUP BY DAY(tanggal)
    ORDER BY DAY(tanggal)
    ");

}
else{

    $chart = $reportQuery("
    SELECT
    MONTH(tanggal) AS label_chart,
    SUM(total_harga) AS total
    FROM pesanan
    WHERE status_pembayaran='dibayar'
    AND status_pesanan <> 'dibatalkan'
    AND $filterWhere
    GROUP BY MONTH(tanggal)
    ORDER BY MONTH(tanggal)
    ");

}

$jamData = [];
$totalData = [];

$detailLaporan = $reportQuery("
SELECT *
FROM pesanan
WHERE $filterWhere
ORDER BY tanggal DESC
");

while($c = mysqli_fetch_assoc($chart)){

    $jamData[] = $c['label_chart'];
    $totalData[] = $c['total'];

}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Laporan</title>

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

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body class="<?php echo strtolower((string) ($_SESSION['role'] ?? '')) === 'admin' ? 'admin-role' : ''; ?>">

<!-- MAIN -->

<div class="main-content">
<?php include 'layout/sidebar.php'; ?>
<!-- MOBILE TOPBAR -->

<div class="mobile-topbar">

<button id="menuToggle">

<i class="bi bi-list"></i>

</button>

<h2>Laporan</h2>

<div class="notif-icon">

<i class="bi bi-bell"></i>

</div>

</div>

<!-- HEADER -->

<div class="welcome-box">

<h2>Laporan Penjualan</h2>

<p>
Ringkasan laporan kedai Maung Boba
</p>

</div>

<!-- STATUS -->

<div class="business-status">

<div class="status-dot"></div>

<p>

Pendapatan hanya menghitung pesanan yang pembayarannya sudah terverifikasi.

</p>

</div>
<form method="GET" class="filter-form">
<input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter, ENT_QUOTES, 'UTF-8'); ?>">

<div class="date-group">

<input
type="date"
name="tgl_awal"
value="<?php echo htmlspecialchars($tgl_awal, ENT_QUOTES, 'UTF-8'); ?>">

<input
type="date"
name="tgl_akhir"
value="<?php echo htmlspecialchars($tgl_akhir, ENT_QUOTES, 'UTF-8'); ?>">

</div>
<div class="date-group">
    <select name="pembayaran" aria-label="Filter status pembayaran">
        <?php foreach ($validPaymentStatuses as $paymentOption) { ?>
            <option value="<?= htmlspecialchars($paymentOption, ENT_QUOTES, 'UTF-8'); ?>" <?= $paymentStatus === $paymentOption ? 'selected' : ''; ?>>
                <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $paymentOption)), ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php } ?>
    </select>
    <select name="metode" aria-label="Filter metode pembayaran">
        <?php foreach (['semua', 'cash', 'qris'] as $methodOption) { ?>
            <option value="<?= htmlspecialchars($methodOption, ENT_QUOTES, 'UTF-8'); ?>" <?= $paymentMethod === $methodOption ? 'selected' : ''; ?>>
                <?= htmlspecialchars(strtoupper($methodOption), ENT_QUOTES, 'UTF-8'); ?>
            </option>
        <?php } ?>
    </select>
</div>

<div class="filter-action">

<button
type="button"
onclick="cekTanggal()"
class="btn-filter">

<i class="bi bi-search"></i>
Tampilkan Laporan

</button>

<a
href="laporan_pdf.php?<?php echo htmlspecialchars($exportQuery, ENT_QUOTES, 'UTF-8'); ?>"
class="btn-pdf">

<i class="bi bi-file-earmark-pdf"></i>
PDF

</a>

<a
href="laporan_excel.php?<?php echo htmlspecialchars($exportQuery, ENT_QUOTES, 'UTF-8'); ?>"
class="btn-excel">

<i class="bi bi-file-earmark-excel"></i>
Excel

</a>

</div>

</form>
<?php if($period['error'] !== ''){ ?>
<div class="alert alert-warning" role="alert">
<?php echo htmlspecialchars($period['error'], ENT_QUOTES, 'UTF-8'); ?>. Pilih rentang tanggal yang benar.
</div>
<?php } ?>
<!-- FILTER -->

<div class="report-topbar">

<div class="filter-tabs">

<a
href="?<?php echo htmlspecialchars(http_build_query(['filter' => 'hari', 'pembayaran' => $paymentStatus, 'metode' => $paymentMethod]), ENT_QUOTES, 'UTF-8'); ?>"
class="<?php
echo $filter == 'hari'
? 'active-filter'
: '';
?>">

Hari Ini

</a>

<a
href="?<?php echo htmlspecialchars(http_build_query(['filter' => 'minggu', 'pembayaran' => $paymentStatus, 'metode' => $paymentMethod]), ENT_QUOTES, 'UTF-8'); ?>"
class="<?php
echo $filter == 'minggu'
? 'active-filter'
: '';
?>">

Minggu Ini

</a>

<a
href="?<?php echo htmlspecialchars(http_build_query(['filter' => 'bulan', 'pembayaran' => $paymentStatus, 'metode' => $paymentMethod]), ENT_QUOTES, 'UTF-8'); ?>"
class="<?php
echo $filter == 'bulan'
? 'active-filter'
: '';
?>">

Bulan Ini

</a>

<a
href="?<?php echo htmlspecialchars(http_build_query(['filter' => 'tahun', 'pembayaran' => $paymentStatus, 'metode' => $paymentMethod]), ENT_QUOTES, 'UTF-8'); ?>"
class="<?php
echo $filter == 'tahun'
? 'active-filter'
: '';
?>">

Tahun Ini

</a>

</div>

</div>

<!-- SUMMARY -->

<div class="summary-grid">

<div class="summary-card">

<p>Total Penjualan</p>

<h3>

Rp <?php echo number_format((int) ($totalPendapatan['total'] ?? 0), 0, ',', $rupiahThousandsSeparator); ?>

</h3>

</div>

<div class="summary-card">

<p>Total Pesanan</p>

<h3>

<?php echo $totalPesanan; ?>

</h3>

</div>

<div class="summary-card">

<p>Total Menu Terjual</p>

<h3>

<?php
echo $totalMenu['total'] ?? 0;
?>

</h3>

</div>

<div class="summary-card">

<p>Rata-rata Pesanan</p>

<h3>

Rp <?php echo number_format((int) round($rata), 0, ',', $rupiahThousandsSeparator); ?>

</h3>

</div>

<div class="summary-card">
<p>Total Diskon Voucher</p>
<h3>Rp <?php echo number_format($totalDiskon, 0, ',', $rupiahThousandsSeparator); ?></h3>
</div>

<div class="summary-card waiting-card">
<p>Menunggu Verifikasi</p>
<h3><?php echo $pendingPayments; ?></h3>
</div>

<div class="summary-card waiting-card">
<p>Perlu Refund</p>
<h3><?php echo $pendingRefunds; ?></h3>
</div>

<div class="summary-card waiting-card">

<p>Jam Terpadat</p>

<h3>

<?php
echo isset($jamRamai['jam'])
? $jamRamai['jam'].':00'
: '-';
?>

</h3>

</div>

</div>

<!-- MENU TERLARIS -->

<div class="best-menu-card">

<div class="section-title">

<h3>Menu Terlaris</h3>

</div>

<?php while($m = mysqli_fetch_array($terlaris)){ ?>

<div class="best-menu-item">

<div>

<h4>

<?php echo htmlspecialchars($m['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>

</h4>

<p>
Menu favorit pelanggan
</p>

</div>

<span>

<?php echo $m['total']; ?>x

</span>

</div>

<?php } ?>
<?php if (strtolower((string) ($_SESSION['role'] ?? '')) === 'admin' && mysqli_num_rows($terlaris) === 0) { ?>
<p class="admin-empty-note">Belum ada transaksi terverifikasi pada periode ini.</p>
<?php } ?>

</div>

<!-- CHART -->

<div class="report-chart-card">

<div class="chart-header">

<div>

<h3>Grafik Penjualan</h3>

<p>

<?php echo $label; ?>

</p>

</div>

</div>

<canvas id="salesChart"></canvas>

</div>

<div style="height:24px;"></div>

<div class="report-chart-card">

<div class="section-title">
<h3>Detail Transaksi</h3>

</div>

<div class="table-wrapper">
<table class="report-table">

<tr>

<th>ID</th>

<th>Pemesan</th>

<th>Tanggal</th>

<th>Total</th>

<th>Status Pesanan</th>
<th>Status Pembayaran</th>

</tr>

<?php if (strtolower((string) ($_SESSION['role'] ?? '')) === 'admin' && mysqli_num_rows($detailLaporan) === 0) { ?>
<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada transaksi pada periode yang dipilih.</td></tr>
<?php } ?>

<?php while($d = mysqli_fetch_array($detailLaporan)){ ?>

<tr>

<td>
#<?php echo $d['id_pesanan']; ?>
</td>

<td>
<?php echo htmlspecialchars($d['nama_pemesan'], ENT_QUOTES, 'UTF-8'); ?>
</td>

<td>
<?php
echo date(
'd-m-Y H:i',
strtotime($d['tanggal'])
);
?>
</td>

<td>
Rp <?php echo number_format((int) $d['total_harga'], 0, ',', $rupiahThousandsSeparator); ?>
</td>

<td>

<?php
$reportOrderStatus = (string) $d['status_pesanan'];
$orderStatusClasses = [
    'menunggu' => 'is-waiting',
    'diproses' => 'is-process',
    'selesai' => 'is-active',
    'dibatalkan' => 'is-inactive'
];
?>
<span class="admin-status <?= $orderStatusClasses[$reportOrderStatus] ?? 'is-neutral'; ?>">
    <?= htmlspecialchars(ucfirst($reportOrderStatus), ENT_QUOTES, 'UTF-8'); ?>
</span>

</td>
<td>
<?php
$detailPaymentStatus = (string) ($d['status_pembayaran'] ?? 'menunggu_verifikasi');
$paymentLabels = [
    'menunggu_verifikasi' => 'Menunggu verifikasi',
    'dibayar' => 'Dibayar',
    'dibatalkan' => 'Dibatalkan',
    'perlu_refund' => 'Perlu refund',
    'dikembalikan' => 'Dikembalikan'
];
$paymentStatusClasses = [
    'menunggu_verifikasi' => 'is-waiting',
    'dibayar' => 'is-active',
    'dibatalkan' => 'is-inactive',
    'perlu_refund' => 'is-warning',
    'dikembalikan' => 'is-active'
];
?>
<span class="admin-status <?= $paymentStatusClasses[$detailPaymentStatus] ?? 'is-neutral'; ?>">
    <?= htmlspecialchars($paymentLabels[$detailPaymentStatus] ?? 'Tidak diketahui', ENT_QUOTES, 'UTF-8'); ?>
</span>
</td>

</tr>

<?php } ?>
</table>
</div>

</div>

</div>

<!-- BOTTOM NAV -->


<div class="bottom-navbar">

<a href="index.php">

<i class="bi bi-house-door"></i>

<span>Dashboard</span>

</a>

<a href="pesanan.php">

<i class="bi bi-receipt"></i>

<span>Pesanan</span>

</a>

<a href="menu.php">

<i class="bi bi-cup-straw"></i>

<span>Menu</span>

</a>

<a
href="laporan.php"
class="active">

<i class="bi bi-grid"></i>

<span>Lainnya</span>

</a>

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

/* CHART */

const ctx =
document.getElementById(
'salesChart'
);

new Chart(ctx,{

type:'line',

data:{

labels:
<?php
echo json_encode(
$jamData
);
?>,

datasets:[{

data:
<?php
echo json_encode(
$totalData
);
?>,

borderColor:'#8a5536',

backgroundColor:'rgba(138,85,54,.08)',

hoverBorderWidth:5,

tension:.45,

fill:true,

hoverBackgroundColor:'rgba(138,85,54,.15)',

pointRadius:5,

pointHoverRadius:7,

pointBackgroundColor:'#8a5536',

pointBorderColor:'#fff',

pointBorderWidth:3

}]

},

options:{

responsive:true,

plugins:{

legend:{
display:false
},

tooltip:{

backgroundColor:'#111827',

titleColor:'#fff',

bodyColor:'#fff',

padding:14,

displayColors:false

}

},

scales:{

y:{

beginAtZero:true,

ticks:{
stepSize:5000
},

grid:{
color:'rgba(0,0,0,.05)'
}

},

x:{

grid:{
display:false
}

}

}

}

});

</script>
<script>

function cekTanggal(){

let awal =
document.querySelector(
'input[name="tgl_awal"]'
).value;

let akhir =
document.querySelector(
'input[name="tgl_akhir"]'
).value;

if(
awal == '' ||
akhir == ''
){

Swal.fire({
icon:'warning',
title:'Tanggal Belum Dipilih',
text:'Silakan pilih tanggal awal dan tanggal akhir terlebih dahulu'
});

return;
}

document.querySelector(
'.filter-form'
).submit();

}

</script>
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
</body>
</html>
<?php

require_once __DIR__ . '/auth.php';

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/report_period.php';

$period = getReportPeriod();
$where = $period['where'];
$periode = $period['label'];
if ($period['error'] !== '') {
    header('Location: laporan.php?error=tanggal');
    exit;
}
$paymentStatusInput = $_GET['pembayaran'] ?? 'semua';
$paymentStatus = is_string($paymentStatusInput) ? $paymentStatusInput : 'semua';
if (!in_array($paymentStatus, ['semua', 'dibayar', 'menunggu_verifikasi', 'perlu_refund', 'dikembalikan', 'dibatalkan'], true)) {
    $paymentStatus = 'semua';
}
$paymentMethodInput = $_GET['metode'] ?? 'semua';
$paymentMethod = is_string($paymentMethodInput) ? $paymentMethodInput : 'semua';
if (!in_array($paymentMethod, ['semua', 'cash', 'qris'], true)) {
    $paymentMethod = 'semua';
}
if ($paymentStatus !== 'semua') {
    $where .= " AND status_pembayaran='" . mysqli_real_escape_string($conn, $paymentStatus) . "'";
}
if ($paymentMethod !== 'semua') {
    $where .= " AND metode_pembayaran='" . mysqli_real_escape_string($conn, $paymentMethod) . "'";
}

$query = mysqli_query($conn,"
SELECT *
FROM pesanan
WHERE $where
ORDER BY tanggal DESC
");

$total = mysqli_query($conn,"
SELECT COALESCE(SUM(total_harga), 0) as total
FROM pesanan
WHERE $where
AND status_pembayaran='dibayar'
AND status_pesanan <> 'dibatalkan'
");
if (!$query || !$total) {
    error_log('Excel report query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Laporan gagal diekspor. Silakan coba lagi.');
}

$totalPendapatan =
mysqli_fetch_assoc($total);
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Kedai_Maung_Boba.xls");
?>

<html>
<head>
<meta charset="UTF-8">
</head>

<body>

<table border="0">

<tr>
<td colspan="8" align="center">
<h2>KEDAI MAUNG BOBA</h2>
</td>
</tr>

<tr>
<td colspan="8" align="center">
Laporan Penjualan <?php echo $periode; ?>
</td>
</tr>

<tr>
<td colspan="8" align="center">
Tanggal Cetak :
<?php echo date('d-m-Y H:i'); ?>
</td>
</tr>

<tr><td colspan="8"></td></tr>

<tr>
<td colspan="6">
<b>Total Pendapatan</b>
</td>

<td colspan="2">
<b>
Rp <?php echo number_format($totalPendapatan['total']); ?>
</b>
</td>
</tr>

<tr><td colspan="8"></td></tr>

</table>

<table border="1">

<tr style="background:#D9EAD3;">

<th>No</th>
<th>ID Pesanan</th>
<th>Nama Pemesan</th>
<th>Tanggal</th>
<th>Total Harga</th>
<th>Status Pesanan</th>
<th>Metode Pembayaran</th>
<th>Status Pembayaran</th>

</tr>

<?php

$no = 1;

while($row = mysqli_fetch_assoc($query)){

?>

<tr>

<td align="center">
<?php echo $no++; ?>
</td>

<td align="center">
#<?php echo $row['id_pesanan']; ?>
</td>

<td>
<?php
$exportName = (string) $row['nama_pemesan'];
if (preg_match('/^\s*[=+\-@]/', $exportName) === 1) {
    $exportName = "'" . $exportName;
}
echo htmlspecialchars($exportName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
</td>

<td>
<?php echo date(
'd-m-Y H:i',
strtotime($row['tanggal'])
); ?>
</td>

<td>
Rp <?php echo number_format(
$row['total_harga']
); ?>
</td>

<td align="center">
<?php echo ucfirst(
$row['status_pesanan']
); ?>
</td>
<td align="center">
<?php echo strtoupper((string) $row['metode_pembayaran']); ?>
</td>
<td align="center">
<?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', (string) $row['status_pembayaran'])), ENT_QUOTES, 'UTF-8'); ?>
</td>

</tr>

<?php } ?>

</table>

</body>
</html>
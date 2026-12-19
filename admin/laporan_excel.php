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

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Kedai_Maung_Boba.xls");

$query = mysqli_query($conn,"
SELECT *
FROM pesanan
WHERE $where
ORDER BY tanggal DESC
");

$total = mysqli_query($conn,"
SELECT SUM(total_harga) as total
FROM pesanan
WHERE $where
AND status_pesanan='selesai'
");

$totalPendapatan =
mysqli_fetch_assoc($total);
?>

<html>
<head>
<meta charset="UTF-8">
</head>

<body>

<table border="0">

<tr>
<td colspan="6" align="center">
<h2>KEDAI MAUNG BOBA</h2>
</td>
</tr>

<tr>
<td colspan="6" align="center">
Laporan Penjualan <?php echo $periode; ?>
</td>
</tr>

<tr>
<td colspan="6" align="center">
Tanggal Cetak :
<?php echo date('d-m-Y H:i'); ?>
</td>
</tr>

<tr><td colspan="6"></td></tr>

<tr>
<td colspan="4">
<b>Total Pendapatan</b>
</td>

<td colspan="2">
<b>
Rp <?php echo number_format($totalPendapatan['total']); ?>
</b>
</td>
</tr>

<tr><td colspan="6"></td></tr>

</table>

<table border="1">

<tr style="background:#D9EAD3;">

<th>No</th>
<th>ID Pesanan</th>
<th>Nama Pemesan</th>
<th>Tanggal</th>
<th>Total Harga</th>
<th>Status</th>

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

</tr>

<?php } ?>

</table>

</body>
</html>
<?php

require_once __DIR__ . '/auth.php';

include '../config/koneksi.php';
require('../library/fpdf/fpdf.php');
require_once __DIR__ . '/report_period.php';

$period = getReportPeriod();
$where = $period['where'];
$judul = 'Laporan ' . $period['label'];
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

$totalQuery = mysqli_query($conn,"
SELECT COALESCE(SUM(total_harga), 0) as total
FROM pesanan
WHERE $where
AND status_pembayaran='dibayar'
AND status_pesanan <> 'dibatalkan'
");
if (!$query || !$totalQuery) {
    error_log('PDF report query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Laporan gagal diekspor. Silakan coba lagi.');
}

$totalData = mysqli_fetch_assoc($totalQuery);

$pdf = new FPDF('L','mm','A4');

$pdf->AddPage();

/* HEADER */

$pdf->SetFont('Arial','B',18);

$pdf->Cell(
0,
10,
'KEDAI MAUNG BOBA',
0,
1,
'C'
);

$pdf->SetFont('Arial','',12);

$pdf->Cell(
0,
8,
$judul,
0,
1,
'C'
);

$pdf->Cell(
0,
8,
'Tanggal Cetak : '.date('d-m-Y H:i:s'),
0,
1,
'C'
);

$pdf->Ln(5);

/* TOTAL */

$pdf->SetFont('Arial','B',11);

$pdf->Cell(
0,
8,
'Total Pendapatan : Rp '.number_format($totalData['total']),
0,
1
);

$pdf->Ln(3);

/* HEADER TABEL */

$pdf->SetFont('Arial','B',10);

$pdf->Cell(12,8,'No',1,0,'C');
$pdf->Cell(20,8,'ID',1,0,'C');
$pdf->Cell(48,8,'Nama Pemesan',1,0,'C');
$pdf->Cell(45,8,'Tanggal',1,0,'C');
$pdf->Cell(35,8,'Total',1,0,'C');
$pdf->Cell(35,8,'Status Pesanan',1,0,'C');
$pdf->Cell(28,8,'Metode',1,0,'C');
$pdf->Cell(45,8,'Status Bayar',1,1,'C');

/* DATA */

$pdf->SetFont('Arial','',10);

$no = 1;

while($row = mysqli_fetch_assoc($query)){

    $pdf->Cell(
        12,
        8,
        $no++,
        1,
        0,
        'C'
    );

    $pdf->Cell(
        20,
        8,
        '#'.$row['id_pesanan'],
        1
    );

    $pdf->Cell(
        48,
        8,
        $row['nama_pemesan'],
        1
    );

    $pdf->Cell(
        45,
        8,
        date(
            'd-m-Y H:i',
            strtotime($row['tanggal'])
        ),
        1
    );

    $pdf->Cell(
        35,
        8,
        'Rp '.number_format(
            $row['total_harga']
        ),
        1,
        0,
        'R'
    );

    $pdf->Cell(
        35,
        8,
        ucfirst((string) $row['status_pesanan']),
        1,
        0,
        'C'
    );

    $pdf->Cell(
        28,
        8,
        strtoupper((string) $row['metode_pembayaran']),
        1,
        0,
        'C'
    );

    $paymentLabels = [
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'dibayar' => 'Dibayar',
        'dibatalkan' => 'Dibatalkan',
        'perlu_refund' => 'Perlu refund',
        'dikembalikan' => 'Dikembalikan'
    ];
    $pdf->Cell(
        45,
        8,
        $paymentLabels[$row['status_pembayaran']] ?? 'Tidak diketahui',
        1,
        1,
        'C'
    );

}

/*
DOWNLOAD LANGSUNG
*/

$pdf->Output(
'D',
'Laporan_Kedai_Maung_Boba.pdf'
);

exit;

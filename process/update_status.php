<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireAdminPostAndCsrf();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$statusInput = $_POST['status'] ?? '';
$filterInput = $_POST['filter'] ?? 'semua';
$status = is_string($statusInput) ? $statusInput : '';
$filter = is_string($filterInput) ? $filterInput : 'semua';
$validFilters = ['semua', 'menunggu', 'diproses', 'selesai'];

if (!in_array($filter, $validFilters, true)) {
    $filter = 'semua';
}

$previousStatus = [
    'diproses' => 'menunggu',
    'selesai' => 'diproses'
];

if ($id < 1 || !isset($previousStatus[$status])) {
    header("Location: ../admin/pesanan.php?status=$filter&error=1");
    exit;
}

$expectedStatus = $previousStatus[$status];
$updated = mysqli_query($conn, "
    UPDATE pesanan
    SET status_pesanan='$status'
    WHERE id_pesanan='$id'
    AND status_pesanan='$expectedStatus'
");

if ($updated && mysqli_affected_rows($conn) === 1) {
    header("Location: ../admin/pesanan.php?status=$filter&success=1");
    exit;
}

header("Location: ../admin/pesanan.php?status=$filter&error=1");
exit;

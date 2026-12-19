<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireAdminPostAndCsrf();

$idInput = $_POST['id'] ?? null;
$id = is_string($idInput) ? filter_var($idInput, FILTER_VALIDATE_INT) : false;
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id === false || $id < 1) {
    header('Location: ../admin/menu.php?error=hapus');
    exit;
}

$usageQuery = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM detail_pesanan
    WHERE id_menu='$id'
");

if (!$usageQuery) {
    header('Location: ../admin/menu.php?error=hapus');
    exit;
}

$usage = mysqli_fetch_assoc($usageQuery);
if ((int) $usage['total'] > 0) {
    header('Location: ../admin/menu.php?error=used');
    exit;
}

$deleted = mysqli_query($conn, "DELETE FROM menu WHERE id_menu='$id'");
if (!$deleted || mysqli_affected_rows($conn) !== 1) {
    header('Location: ../admin/menu.php?error=hapus');
    exit;
}

header('Location: ../admin/menu.php?hapus=1');
exit;

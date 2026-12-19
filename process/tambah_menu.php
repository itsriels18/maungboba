<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireAdminPostAndCsrf();

$namaInput = $_POST['nama_menu'] ?? '';
$nama = is_string($namaInput) ? trim($namaInput) : '';
$harga = filter_var($_POST['harga'] ?? null, FILTER_VALIDATE_INT);
$stok = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);
$kategori = filter_var($_POST['id_kategori'] ?? null, FILTER_VALIDATE_INT);

if ($nama === '' || $harga === false || $harga < 1 || $stok === false || $stok < 0 || $kategori === false || $kategori < 1) {
    header('Location: ../admin/tambah_menu.php?error=data');
    exit;
}

$categoryQuery = mysqli_query($conn, "SELECT id_kategori FROM kategori WHERE id_kategori='$kategori' LIMIT 1");
if (!$categoryQuery || mysqli_num_rows($categoryQuery) !== 1) {
    header('Location: ../admin/tambah_menu.php?error=kategori');
    exit;
}

if (
    !isset($_FILES['gambar'])
    || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
    || $_FILES['gambar']['size'] > 5 * 1024 * 1024
) {
    header('Location: ../admin/tambah_menu.php?error=gambar');
    exit;
}

$imageInfo = getimagesize($_FILES['gambar']['tmp_name']);
$imageMime = $imageInfo['mime'] ?? '';
$extensions = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp'
];

if (!$imageInfo || !isset($extensions[$imageMime])) {
    header('Location: ../admin/tambah_menu.php?error=gambar');
    exit;
}

$gambar = bin2hex(random_bytes(8)) . '.' . $extensions[$imageMime];
$destination = __DIR__ . '/../assets/img/' . $gambar;
if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $destination)) {
    header('Location: ../admin/tambah_menu.php?error=upload');
    exit;
}

$escapedName = mysqli_real_escape_string($conn, $nama);
$saved = mysqli_query($conn, "
    INSERT INTO menu (nama_menu, harga, stok, gambar, id_kategori)
    VALUES ('$escapedName', '$harga', '$stok', '$gambar', '$kategori')
");

if (!$saved) {
    unlink($destination);
    header('Location: ../admin/tambah_menu.php?error=simpan');
    exit;
}

header('Location: ../admin/menu.php?tambah=1');
exit;

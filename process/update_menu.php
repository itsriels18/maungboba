<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireAdminPostAndCsrf();

$id = filter_var($_POST['id_menu'] ?? null, FILTER_VALIDATE_INT);
$namaInput = $_POST['nama_menu'] ?? '';
$nama = is_string($namaInput) ? trim($namaInput) : '';
$harga = filter_var($_POST['harga'] ?? null, FILTER_VALIDATE_INT);
$stok = filter_var($_POST['stok'] ?? null, FILTER_VALIDATE_INT);
$kategori = filter_var($_POST['id_kategori'] ?? null, FILTER_VALIDATE_INT);

if ($id === false || $id < 1) {
    header('Location: ../admin/menu.php?error=menu');
    exit;
}

if ($nama === '' || $harga === false || $harga < 1 || $stok === false || $stok < 0 || $kategori === false || $kategori < 1) {
    header("Location: ../admin/edit_menu.php?id=$id&error=data");
    exit;
}

$menuQuery = mysqli_query($conn, "SELECT gambar FROM menu WHERE id_menu='$id' LIMIT 1");
$menu = $menuQuery ? mysqli_fetch_assoc($menuQuery) : null;
$categoryQuery = mysqli_query($conn, "SELECT id_kategori FROM kategori WHERE id_kategori='$kategori' LIMIT 1");
if (!$menu || !$categoryQuery || mysqli_num_rows($categoryQuery) !== 1) {
    header("Location: ../admin/edit_menu.php?id=$id&error=menu");
    exit;
}

$gambar = $menu['gambar'];
$newImagePath = null;
if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE) {
    if (
        $_FILES['gambar']['error'] !== UPLOAD_ERR_OK
        || $_FILES['gambar']['size'] > 5 * 1024 * 1024
    ) {
        header("Location: ../admin/edit_menu.php?id=$id&error=gambar");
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
        header("Location: ../admin/edit_menu.php?id=$id&error=gambar");
        exit;
    }

    $gambar = bin2hex(random_bytes(8)) . '.' . $extensions[$imageMime];
    $newImagePath = __DIR__ . '/../assets/img/' . $gambar;
    if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $newImagePath)) {
        header("Location: ../admin/edit_menu.php?id=$id&error=upload");
        exit;
    }
}

$escapedName = mysqli_real_escape_string($conn, $nama);
$updated = mysqli_query($conn, "
    UPDATE menu
    SET nama_menu='$escapedName',
        harga='$harga',
        stok='$stok',
        id_kategori='$kategori',
        gambar='$gambar'
    WHERE id_menu='$id'
");

if (!$updated) {
    if ($newImagePath !== null) {
        unlink($newImagePath);
    }
    header("Location: ../admin/edit_menu.php?id=$id&error=simpan");
    exit;
}

header('Location: ../admin/menu.php?success=1');
exit;

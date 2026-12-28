<?php

require_once __DIR__ . '/auth.php';

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/menu_image.php';

/* ID */

$id =
isset($_GET['id'])
? intval($_GET['id'])
: 0;

/* DATA MENU */

$query = mysqli_query($conn,"
SELECT *
FROM menu
WHERE id_menu='$id'
");

$m = mysqli_fetch_array($query);
if(!$m){
    header("Location: menu.php?error=menu");
    exit;
}

/* KATEGORI */

$kategori = mysqli_query($conn,"
SELECT *
FROM kategori
ORDER BY nama_kategori ASC
");

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta
name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Edit Menu</title>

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

<body class="admin-role">
<?php $adminPageTitle = 'Edit Menu'; $adminPageIcon = 'bi-cup-straw'; include __DIR__ . '/layout/standalone_start.php'; ?>

<div class="form-page">

<div class="form-card">

<div class="form-header">

<h2>Edit Menu</h2>

<p>
Perbarui data menu kedai
</p>

</div>

<?php if(isset($_GET['error'])){ ?>
<div class="alert alert-danger" role="alert">
<?php
$messages = [
    'data' => 'Periksa kembali nama, harga, stok, dan kategori.',
    'menu' => 'Menu atau kategori tidak ditemukan.',
    'gambar' => 'Pilih gambar JPG, PNG, atau WEBP maksimal 5 MB.',
    'upload' => 'Gambar gagal diunggah.',
    'simpan' => 'Perubahan menu gagal disimpan.'
];
$errorKey = is_string($_GET['error']) ? $_GET['error'] : '';
echo htmlspecialchars($messages[$errorKey] ?? 'Perubahan gagal disimpan.', ENT_QUOTES, 'UTF-8');
?>
</div>
<?php } ?>

<form
action="../process/update_menu.php"
method="POST"
enctype="multipart/form-data">

<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars(adminCsrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
<input
type="hidden"
name="id_menu"
value="<?php echo $m['id_menu']; ?>">

<!-- GAMBAR -->

<div class="image-preview">

<img
src="../assets/img/<?php echo rawurlencode(menuImageFile($m['gambar'])); ?>">

</div>

<!-- NAMA -->

<div class="form-group">

<label>Nama Menu</label>

<input
type="text"
name="nama_menu"
value="<?php echo htmlspecialchars($m['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
required>

</div>

<!-- HARGA -->

<div class="form-group">

<label>Harga</label>

<input
type="number"
name="harga"
value="<?php echo $m['harga']; ?>"
min="1"
required>

</div>

<!-- STOK -->

<div class="form-group">

<label>Stok</label>

<input
type="number"
name="stok"
value="<?php echo $m['stok']; ?>"
min="0"
required>

</div>

<!-- KATEGORI -->

<div class="form-group">

<label>Kategori</label>

<select
name="id_kategori"
required>

<?php while($k = mysqli_fetch_array($kategori)){ ?>

<option
value="<?php echo $k['id_kategori']; ?>"

<?php
if(
$k['id_kategori']
==
$m['id_kategori']
){
echo 'selected';
}
?>

>

<?php
echo $k['nama_kategori'];
?>

</option>

<?php } ?>

</select>

</div>

<!-- GAMBAR -->

<div class="form-group">

<label>Ganti Gambar</label>

<input
type="file"
name="gambar"
accept="image/jpeg,image/png,image/webp">

</div>

<!-- BUTTON -->

<div class="form-action">

<button type="submit">

Update Menu

</button>

<a href="menu.php">

Kembali

</a>

</div>

</form>

</div>

</div>
<?php include __DIR__ . '/layout/standalone_end.php'; ?>

</body>
</html>
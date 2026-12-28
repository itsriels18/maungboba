<?php

require_once __DIR__ . '/../config/customer_session.php';

// echo "<pre>";
// print_r($_SESSION);
// echo "</pre>";

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../config/menu_image.php';

$cartAvailable = true;
$cartAvailabilityMessage = '';
$unavailableCartKeys = [];
$cartMenuQuantities = [];
if (isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $key => $cartItem) {
        $idMenu = (int) ($cartItem['id_menu'] ?? 0);
        $qty = (int) ($cartItem['qty'] ?? 0);
        $cartMenuQuantities[$idMenu] = ($cartMenuQuantities[$idMenu] ?? 0) + $qty;

        $cartMenuQuery = mysqli_query($conn, "
            SELECT nama_menu, harga, gambar, stok, status
            FROM menu
            WHERE id_menu='$idMenu'
            LIMIT 1
        ");

        if (!$cartMenuQuery) {
            $cartAvailable = false;
            $cartAvailabilityMessage = 'Stok menu gagal diperiksa. Muat ulang halaman.';
            $unavailableCartKeys[$key] = true;
            continue;
        }

        $cartMenu = mysqli_fetch_assoc($cartMenuQuery);
        if (!$cartMenu || $cartMenu['status'] !== 'tersedia') {
            $cartAvailable = false;
            $cartAvailabilityMessage = 'Ada menu yang sudah tidak tersedia. Hapus menu tersebut dari keranjang.';
            $unavailableCartKeys[$key] = true;
            continue;
        }

        $_SESSION['keranjang'][$key]['nama_menu'] = $cartMenu['nama_menu'];
        $_SESSION['keranjang'][$key]['harga'] = (int) $cartMenu['harga'];
        $_SESSION['keranjang'][$key]['gambar'] = $cartMenu['gambar'];

        if ($qty < 1 || $qty > (int) $cartMenu['stok']) {
            $cartAvailable = false;
            $cartAvailabilityMessage = 'Jumlah keranjang melebihi stok. Kurangi jumlah atau hapus menu.';
            $unavailableCartKeys[$key] = true;
        }
    }

    foreach ($cartMenuQuantities as $idMenu => $qty) {
        $stockQuery = mysqli_query($conn, "
            SELECT stok
            FROM menu
            WHERE id_menu='$idMenu'
            AND status='tersedia'
            LIMIT 1
        ");
        $stock = $stockQuery ? mysqli_fetch_assoc($stockQuery) : null;
        if (!$stock || $qty > (int) $stock['stok']) {
            $cartAvailable = false;
            $cartAvailabilityMessage = 'Jumlah keranjang melebihi stok. Kurangi jumlah atau hapus menu.';
            foreach ($_SESSION['keranjang'] as $key => $cartItem) {
                if ((int) $cartItem['id_menu'] === (int) $idMenu) {
                    $unavailableCartKeys[$key] = true;
                }
            }
        }
    }
}

$search = isset($_GET['search']) && is_string($_GET['search'])
? mysqli_real_escape_string(
$conn,
$_GET['search']
)
: '';

$minuman = mysqli_query($conn,"
SELECT * FROM menu
JOIN kategori
ON menu.id_kategori = kategori.id_kategori
WHERE nama_kategori='Minuman'
AND status='tersedia'
AND nama_menu LIKE '%".$search."%'
");

$jumlah_minuman = mysqli_num_rows($minuman);

$makanan = mysqli_query($conn,"
SELECT * FROM menu
JOIN kategori
ON menu.id_kategori = kategori.id_kategori
WHERE nama_kategori='Makanan'
AND status='tersedia'
AND nama_menu LIKE '%".$search."%'
");

$jumlah_makanan = mysqli_num_rows($makanan);

$promo = mysqli_query($conn,"
SELECT * FROM menu
JOIN kategori
ON menu.id_kategori = kategori.id_kategori
WHERE nama_kategori='Promo'
AND status='tersedia'
AND nama_menu LIKE '%".$search."%'
");

$jumlah_promo = mysqli_num_rows($promo);

$activeVouchersQuery = mysqli_query($conn, "
    SELECT kode, tipe_diskon, nilai_diskon, minimal_belanja,
           maksimal_diskon, berakhir_pada
    FROM promo
    WHERE aktif = 1
      AND mulai_pada <= NOW()
      AND berakhir_pada >= NOW()
      AND (batas_penggunaan IS NULL OR jumlah_penggunaan < batas_penggunaan)
    ORDER BY berakhir_pada ASC, id_promo DESC
");
if (!$activeVouchersQuery) {
    error_log('Active customer voucher query failed: ' . mysqli_error($conn));
    http_response_code(500);
    exit('Daftar promo gagal dimuat. Silakan coba lagi.');
}
$activeVouchers = [];
while ($voucher = mysqli_fetch_assoc($activeVouchersQuery)) {
    $activeVouchers[] = $voucher;
}

$jumlah_keranjang = 0;
if (isset($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $cartItem) {
        $jumlah_keranjang += (int) $cartItem['qty'];
    }
}

$total_produk =
$jumlah_minuman + $jumlah_makanan + $jumlah_promo;
$statusPesanan = '';
$statusPembayaran = '';

if(isset($_SESSION['antrian'])){

$nomor =
$_SESSION['antrian']['nomor'];

$qStatus = mysqli_query($conn,"
SELECT status_pesanan, status_pembayaran
FROM pesanan
WHERE id_pesanan='" . (int) $nomor . "'
LIMIT 1
");

if($qStatus){
    $dataStatus = mysqli_fetch_assoc($qStatus);
    if(!$dataStatus){
        unset($_SESSION['antrian']);
    } else {
        $statusPesanan = $dataStatus['status_pesanan'];
        $statusPembayaran = $dataStatus['status_pembayaran'];
        $_SESSION['antrian']['payment_status'] = $statusPembayaran;
        if ($statusPesanan === 'dibatalkan') {
            $_SESSION['order_cancelled_notice'] = true;
            unset($_SESSION['antrian']);
        } elseif ($statusPesanan === 'selesai') {
            unset($_SESSION['antrian']);
        }
    }
} else {
    $statusPesanan = 'menunggu';
}

}
require_once __DIR__ . '/header.php';
?>
<?php if (!empty($_SESSION['order_cancelled_notice'])) { unset($_SESSION['order_cancelled_notice']); ?>
<div class="alert alert-warning m-3" role="alert">
    Pesanan sebelumnya dibatalkan. Stok telah dikembalikan; silakan hubungi kasir jika pembayaran sudah diterima.
</div>
<?php } ?>

<div class="mobile-navbar d-lg-none">

<div class="mobile-logo">

<i class="bi bi-cup-hot-fill"></i>

<h5>Kedai Boba</h5>

</div>

<button
class="mobile-cart"
type="button"
aria-label="Lihat keranjang"
data-cart-open>

<i class="bi bi-cart3"></i>

<span class="cart-count-badge" id="mobileCartCountBadge" aria-live="polite" <?php echo $jumlah_keranjang < 1 ? 'hidden' : ''; ?>>
<?php echo $jumlah_keranjang; ?>
</span>

</button>

</div>

<div class="sidebar">

<div>

<div class="brand-box">

<div class="brand-icon">

<i class="bi bi-cup-hot-fill"></i>

</div>

<div>

<h4>Kedai</h4>

<p>Maung Boba</p>

</div>

</div>

<ul class="sidebar-menu">

<li class="active-menu">

<a href="#semua" class="category-link">

<i class="bi bi-grid-fill"></i>
<span>Beranda</span>

</a>

</li>

<li>

<a href="#minuman" class="category-link">

<i class="bi bi-cup-straw"></i>
<span>Minuman</span>

</a>

</li>

<li>

<a href="#makanan" class="category-link">

<i class="bi bi-egg-fried"></i>
<span>Makanan</span>

</a>

</li>

<li>
<a href="#voucher-list" class="category-link">
<i class="bi bi-ticket-perforated-fill"></i>
<span>Voucher</span>
</a>
</li>

<?php if($jumlah_promo > 0){ ?>
<li>
<a href="#promo" class="category-link">
<i class="bi bi-tag-fill"></i>
<span>Menu Promo</span>
</a>
</li>
<?php } ?>

</ul>

<div class="sidebar-footer">

<div class="support-card">

<div class="support-icon">

<i class="bi bi-headset"></i>

</div>

<h6>Butuh Bantuan?</h6>

<p>Hubungi staff cafe</p>

<button
class="btn btn-support"
onclick="
showAlert('Staff kedai akan segera menghampiri')
">

Panggil Staff

</button>

</div>

</div>

</div>

</div>

<div class="main-wrapper">

<div class="content-area">

<div class="topbar">

<div>

<h3>Selamat Datang</h3>

<p>
Nikmati menu favorit terbaik hari ini
</p>

</div>

<div class="top-actions">

<form method="GET">

<div class="search-box">

<i class="bi bi-search"></i>

<label class="visually-hidden" for="searchInput">Cari menu</label>
<input
type="text"
name="search"
id="searchInput"
placeholder="Cari menu"
value="<?php echo htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

<button
type="button"
id="searchBtn"
class="search-btn">

Cari

</button>

</div>

</form>

<button
class="cart-button"
type="button"
aria-label="Lihat keranjang"
data-cart-open>

<i class="bi bi-cart3"></i>

<span class="cart-count-badge" id="cartCountBadge" aria-live="polite" <?php echo $jumlah_keranjang < 1 ? 'hidden' : ''; ?>>
<?php echo $jumlah_keranjang; ?>
</span>

</button>

</div>

</div>

<div class="queue-notice" role="status">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <?php if (!isset($_SESSION['antrian'])) { ?>
        <span>Nomor antrean belum tersedia. Nomor dibuat setelah checkout berhasil.</span>
    <?php } else { ?>
        <span>Pesanan Anda sudah dibuat.</span>
        <a href="<?= strtolower((string) ($_SESSION['antrian']['payment_method'] ?? 'cash')) === 'qris' ? 'qris.php' : 'order_confirmation.php'; ?>">
            Lihat konfirmasi pesanan
        </a>
    <?php } ?>
</div>

<div class="hero-banner"
id="semua">

<div class="hero-overlay"></div>

<div class="hero-content">

<h1>
Fresh Boba Drink
</h1>

<p>
Pesan langsung dari meja Anda tanpa antre.
</p>

</div>

</div>

<section class="customer-voucher-section" id="voucher-list" aria-labelledby="voucherListTitle">
    <div class="voucher-section-heading">
        <div>
            <h2 id="voucherListTitle">Promo tersedia</h2>
            <p>Pilih voucher untuk mengisi kode promo di keranjang.</p>
        </div>
        <span class="voucher-count"><?= count($activeVouchers); ?> aktif</span>
    </div>

    <?php if (count($activeVouchers) === 0) { ?>
        <div class="voucher-empty">
            Belum ada kode promo aktif. Silakan cek kembali nanti.
        </div>
    <?php } else { ?>
        <div class="voucher-grid">
            <?php foreach ($activeVouchers as $voucher) {
                $voucherIsPercent = $voucher['tipe_diskon'] === 'persen';
                $voucherValue = (int) $voucher['nilai_diskon'];
                $voucherMinimum = (int) $voucher['minimal_belanja'];
                $voucherMaximum = (int) ($voucher['maksimal_diskon'] ?? 0);
                $voucherEndDate = date('d/m/Y H:i', strtotime($voucher['berakhir_pada']));
            ?>
                <article class="voucher-card">
                    <div class="voucher-card-heading">
                        <span class="voucher-tag">Voucher</span>
                        <strong>
                            <?= $voucherIsPercent
                                ? $voucherValue . '% OFF'
                                : 'Rp ' . number_format($voucherValue, 0, ',', '.'); ?>
                        </strong>
                    </div>
                    <?php if ($voucherMaximum > 0) { ?>
                        <p class="voucher-cap">Maksimal potongan Rp <?= number_format($voucherMaximum, 0, ',', '.'); ?></p>
                    <?php } ?>
                    <div class="voucher-code-row">
                        <code><?= htmlspecialchars(strtoupper((string) $voucher['kode']), ENT_QUOTES, 'UTF-8'); ?></code>
                        <button
                            type="button"
                            class="voucher-use-button"
                            data-use-voucher="<?= htmlspecialchars((string) $voucher['kode'], ENT_QUOTES, 'UTF-8'); ?>">
                            Pakai voucher
                        </button>
                    </div>
                    <p class="voucher-terms">
                        Minimum belanja <?= $voucherMinimum > 0
                            ? 'Rp ' . number_format($voucherMinimum, 0, ',', '.')
                            : 'tanpa minimum'; ?>.
                        Berlaku sampai <?= htmlspecialchars($voucherEndDate, ENT_QUOTES, 'UTF-8'); ?>.
                    </p>
                </article>
            <?php } ?>
        </div>
    <?php } ?>
</section>

<div class="section-header mt-5"
id="minuman">

<h4>Menu Minuman</h4>

</div>

<div class="row g-4">

<?php while($d = mysqli_fetch_array($minuman)){ ?>

<div class="col-xl-3 col-lg-4 col-md-6 col-6">

<div class="product-card">

<div class="product-image">

<img src="../assets/img/<?php echo rawurlencode(menuImageFile($d['gambar'], $d['nama_kategori'])); ?>" alt="<?php echo htmlspecialchars($d['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>">

</div>

<div class="product-body">

<h6>
<?php echo htmlspecialchars($d['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>
</h6>

<p class="product-desc">
Fresh premium drink
</p>

<div class="product-footer-area">

<h5>
Rp <?php echo number_format($d['harga']); ?>
</h5>
<?php

$bolehPesan = true;

if(isset($_SESSION['antrian'])){

    if(
        $statusPesanan == 'menunggu'
        || $statusPesanan == 'diproses'
    ){
        $bolehPesan = false;
    }

}

if($d['stok'] > 0 && $bolehPesan){

?>

<small class="text-success d-block mb-2">
Stok: <?php echo $d['stok']; ?>
</small>

<button
class="add-btn"
type="button"
aria-label="Tambah <?php echo htmlspecialchars($d['nama_menu'], ENT_QUOTES, 'UTF-8'); ?> ke keranjang"
data-bs-toggle="modal"
data-bs-target="#cartModal<?php echo $d['id_menu']; ?>">
<i class="bi bi-plus-lg"></i>
</button>

<?php } else { ?>

<small class="text-danger fw-bold d-block mb-2">

<?php
if(!$bolehPesan){
echo "Pesanan Belum Selesai";
}else{
echo "Stok Habis";
}
?>

</small>

<button
class="add-btn disabled-btn"
disabled>
<i class="bi bi-lock-fill"></i>
</button>

<?php } ?>




</div>

</div>

</div>

</div>

<?php } ?>

</div>
<div class="section-header mt-5"
id="makanan">

<h4>Menu Makanan</h4>

</div>

<div class="row g-4">

<?php while($m = mysqli_fetch_array($makanan)){ ?>

<div class="col-xl-3 col-lg-4 col-md-6 col-6">

<div class="product-card">

<div class="product-image">
<img
src="../assets/img/<?php echo rawurlencode(menuImageFile($m['gambar'], $m['nama_kategori'])); ?>">

</div>

<div class="product-body">

<h6>
<?php echo htmlspecialchars($m['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>
</h6>

<p class="product-desc">
Best seller menu
</p>

<div class="product-footer-area">

<h5>
Rp <?php echo number_format($m['harga']); ?>
</h5>

<?php
$bolehPesanMakanan = true;

if(isset($_SESSION['antrian'])){

    if(
        $statusPesanan == 'menunggu'
        || $statusPesanan == 'diproses'
    ){
        $bolehPesanMakanan = false;
    }

}

if($m['stok'] > 0 && $bolehPesanMakanan){
?>

<small class="text-success d-block mb-2">

Stok:
<?php echo $m['stok']; ?>

</small>

<button
class="add-btn"
type="button"
aria-label="Tambah <?php echo htmlspecialchars($m['nama_menu'], ENT_QUOTES, 'UTF-8'); ?> ke keranjang"
data-bs-toggle="modal"
data-bs-target="#foodModal<?php echo $m['id_menu']; ?>">

<i class="bi bi-plus-lg"></i>

</button>

<?php } else { ?>

<small class="text-danger fw-bold d-block mb-2">

<?php
if(!$bolehPesanMakanan){
echo "Pesanan Belum Selesai";
}else{
echo "Stok Habis";
}
?>

</small>

<button
class="add-btn disabled-btn"
disabled>

<i class="bi bi-lock-fill"></i>

</button>

<?php } ?>



</div>

</div>

</div>

</div>

<?php } ?>

</div>

<?php if($jumlah_promo > 0){ ?>
<div class="section-header mt-5" id="promo">
<h4>Menu Promo</h4>
</div>
<div class="row g-4">
<?php while($p = mysqli_fetch_array($promo)){ ?>
<div class="col-xl-3 col-lg-4 col-md-6 col-6">
<div class="product-card">
<div class="product-image">
<img src="../assets/img/<?php echo htmlspecialchars($p['gambar'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($p['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>">
</div>
<div class="product-body">
<h6><?php echo htmlspecialchars($p['nama_menu'], ENT_QUOTES, 'UTF-8'); ?></h6>
<p class="product-desc">Menu promo</p>
<div class="product-footer-area">
<h5>Rp <?php echo number_format($p['harga']); ?></h5>
<?php if((int) $p['stok'] > 0 && (!isset($_SESSION['antrian']) || !in_array($statusPesanan, ['menunggu', 'diproses'], true))){ ?>
<small class="text-success d-block mb-2">Stok: <?php echo (int) $p['stok']; ?></small>
<button class="add-btn" type="button" aria-label="Tambah <?php echo htmlspecialchars($p['nama_menu'], ENT_QUOTES, 'UTF-8'); ?> ke keranjang" data-bs-toggle="modal" data-bs-target="#promoModal<?php echo (int) $p['id_menu']; ?>"><i class="bi bi-plus-lg"></i></button>
<?php } else { ?>
<small class="text-danger fw-bold d-block mb-2"><?php echo isset($_SESSION['antrian']) && in_array($statusPesanan, ['menunggu', 'diproses'], true) ? 'Pesanan Belum Selesai' : 'Stok Habis'; ?></small>
<button class="add-btn disabled-btn" disabled><i class="bi bi-lock-fill"></i></button>
<?php } ?>
</div>
</div>
</div>
</div>
<?php } ?>
</div>
<?php } ?>

<footer class="footer-area">

<div>

<h6>Kedai Maung Boba</h6>

<p>Sistem QR Ordering</p>

</div>

</footer>

</div>

<div class="cart-drawer-backdrop" id="cartDrawerBackdrop" hidden></div>
<aside class="cart-drawer" id="cartDrawer" role="dialog" aria-modal="true" aria-labelledby="cartDrawerTitle" aria-hidden="true" tabindex="-1">
<div class="cart-card" id="cart-area">

<div class="cart-head">

<div>
    <h2 id="cartDrawerTitle">Keranjang</h2>
    <p>Periksa pesanan sebelum checkout</p>
</div>

<span class="drawer-cart-count" id="drawerCartCount">
<?php echo $jumlah_keranjang; ?>
</span>
<button type="button" class="cart-drawer-close" data-cart-close aria-label="Tutup keranjang">
    <i class="bi bi-x-lg" aria-hidden="true"></i>
</button>

</div>

<?php
if(isset($_SESSION['keranjang'])
&& count($_SESSION['keranjang']) > 0){
?>

<div class="cart-items">

<?php

$total = 0;

foreach($_SESSION['keranjang'] as $key => $item){

$subtotal =
$item['harga'] * $item['qty'];

$total += $subtotal;
?>

<div
class="cart-item"
data-cart-item
data-cart-key="<?php echo (int) $key; ?>"
data-unit-price="<?php echo (int) $item['harga']; ?>">

<img
src="../assets/img/<?php echo rawurlencode(menuImageFile($item['gambar'], stripos($item['gambar'], 'burger') !== false ? 'Makanan' : '')); ?>"
alt="<?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>">

<div class="cart-info">

<h6>
<?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>
</h6>

<?php if(isset($unavailableCartKeys[$key])){ ?>
<small class="text-danger d-block">Menu/stok tidak tersedia</small>
<?php } ?>

<p>
Rp <?php echo number_format($item['harga']); ?>
</p>
<small class="cart-item-subtotal">
Subtotal: Rp <?php echo number_format($subtotal); ?>
</small>
<?php if(!empty($item['catatan'])){ ?>

<small class="text-secondary d-block mt-1">

Catatan:
<?php echo htmlspecialchars($item['catatan']); ?>

</small>

<?php } ?>

<button
class="btn btn-sm btn-light mt-2"
data-bs-toggle="modal"
data-bs-target="#editNoteModal<?php echo $key; ?>">

<i class="bi bi-pencil-square"></i>

Edit Catatan

</button>
<div class="cart-action">

<button
class="cart-qty-btn qty-update"
type="button"
aria-label="Kurangi jumlah <?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
data-key="<?php echo $key; ?>"
data-aksi="minus">

-

</button>

<span class="cart-qty">

<?php echo $item['qty']; ?>

</span>

<button
class="cart-qty-btn qty-update"
type="button"
aria-label="Tambah jumlah <?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
data-key="<?php echo $key; ?>"
data-aksi="plus">

+

</button>

<button
type="button"
data-key="<?php echo (int) $key; ?>"
class="delete-cart"
aria-label="Hapus <?php echo htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?> dari keranjang">

<i class="bi bi-trash3"></i>

</button>

</div>

</div>

</div>

<?php } ?>

</div>

<?php
$totalItem = 0;

foreach($_SESSION['keranjang'] as $item){
    $totalItem += $item['qty'];
}
?>

<div
class="subtotal-box"
id="subtotalBox"
data-subtotal="<?php echo $total; ?>">

<p>
<?php echo $totalItem; ?> Item
</p>

<h5 id="cartSubtotalText">
Rp <?php echo number_format($total); ?>
</h5>

</div>

<div class="mb-3 mt-3">

<label class="form-label fw-bold" for="nama_pemesan">Nama pemesan</label>
<input
type="text"
id="nama_pemesan"
class="form-control"
maxlength="100"
placeholder="Nama Pemesan"
value="<?php echo htmlspecialchars($_SESSION['nama_pemesan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">

</div>

<div class="mb-3">

<div style="margin-top:18px;margin-bottom:12px;">
    <label class="form-label fw-bold">Metode Pembayaran</label>
    <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
        <label style="display:flex;align-items:center;gap:8px;">
                <input type="radio" name="metode_pembayaran" value="cash" checked>
                Cash
            </label>
            <label style="display:flex;align-items:center;gap:8px;">
                <input type="radio" name="metode_pembayaran" value="qris">
                QRIS
            </label>
        </div>
</div>

<div class="mb-3">
    <input type="hidden" id="customerCsrfToken" value="<?php echo htmlspecialchars($_SESSION['_customer_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
    <label class="form-label fw-bold" for="kode_promo">Kode promo (opsional)</label>
    <input type="text" id="kode_promo" class="form-control" maxlength="50" autocomplete="off">
</div>

<div class="subtotal-box total mt-2">

<p>
Total Bayar
</p>

<h5 id="cartTotalText">
Rp <?php echo number_format($total); ?>
</h5>

</div>

</div>
<?php
if(
isset($_SESSION['antrian'])
&& $statusPesanan != 'selesai'
){
?>

<div class="alert alert-warning text-center mb-3">

Pesanan Anda masih
<b><?php echo ucfirst($statusPesanan); ?></b>

Silakan tunggu hingga selesai untuk memesan kembali.

</div>

<?php } ?>
<?php if(!$cartAvailable){ ?>
<div class="alert alert-danger text-center mb-3">
<?php echo htmlspecialchars($cartAvailabilityMessage, ENT_QUOTES, 'UTF-8'); ?>
</div>
<?php } ?>
<?php
if(
isset($_SESSION['antrian'])
&& $statusPesanan != 'selesai'
){
?>

<button
class="btn checkout-btn disabled w-100"
disabled>

Pesanan Masih Diproses

</button>

<?php }else{ ?>

<?php if(!$cartAvailable){ ?>
<button class="btn checkout-btn disabled w-100" disabled>
Keranjang perlu diperbarui
</button>
<?php }else{ ?>
<button
class="btn checkout-btn active"
id="checkoutBtn"
type="button">


Checkout

</button>
<?php } ?>

<?php } ?>

<?php } else { ?>

<div class="empty-cart">

<div class="empty-cart-icon">

<i class="bi bi-bag"></i>

</div>

<h6>Keranjang Kosong</h6>

<p>
Tambahkan menu favoritmu
</p>

</div>

<?php } ?>

</div>

</aside>
<?php mysqli_data_seek($minuman,0); ?>

<?php while($d = mysqli_fetch_array($minuman)){ ?>

<div class="modal fade"
id="cartModal<?php echo $d['id_menu']; ?>"
tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content custom-modal">

<div class="modal-body p-0">

<button
type="button"
class="custom-close"
data-bs-dismiss="modal">

<i class="bi bi-x-lg"></i>

</button>

<div class="row g-0">

<div class="col-lg-5">

<div class="modal-image">

<img
src="../assets/img/<?php echo rawurlencode(menuImageFile($d['gambar'], $d['nama_kategori'])); ?>">

</div>

</div>

<div class="col-lg-7">

<div class="modal-detail">

<h3>
<?php echo htmlspecialchars($d['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>
</h3>

<p class="modal-desc">
Fresh premium drink
</p>

<h4>
Rp <?php echo number_format($d['harga']); ?>
</h4>

<form
action="../process/tambah_keranjang.php"
method="POST"
class="add-cart-form">

<input
type="hidden"
name="id"
value="<?php echo $d['id_menu']; ?>">

<label class="mb-2">
Jumlah
</label>

<div class="qty-wrapper">

<button
type="button"
class="qty-btn minus">

-

</button>

<input
type="number"
name="qty"
value="1"
min="1"
max="99"
class="qty-input">

<button
type="button"
class="qty-btn plus">

+

</button>

</div>

<textarea
name="catatan"
class="form-control custom-note"
maxlength="200"
placeholder="Catatan"></textarea>

<button
type="submit"
class="btn modal-cart-btn">

Tambah ke Keranjang

</button>

</form>

</div>

</div>

</div>

</div>

</div>

</div>

</div>

<?php } ?>


<?php mysqli_data_seek($makanan,0); ?>

<?php while($m = mysqli_fetch_array($makanan)){ ?>

<div class="modal fade"
id="foodModal<?php echo $m['id_menu']; ?>"
tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content custom-modal">

<div class="modal-body p-0">

<button
type="button"
class="btn-close custom-close"
data-bs-dismiss="modal">
</button>

<div class="row g-0">

<div class="col-lg-5">

<div class="modal-image">

<img
src="../assets/img/<?php echo rawurlencode(menuImageFile($m['gambar'], $m['nama_kategori'])); ?>">

</div>

</div>

<div class="col-lg-7">

<div class="modal-detail">

<h3>
<?php echo htmlspecialchars($m['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>
</h3>

<p class="modal-desc">
Best seller menu
</p>

<h4>
Rp <?php echo number_format($m['harga']); ?>
</h4>

<form
action="../process/tambah_keranjang.php"
method="POST"
class="add-cart-form">

<input
type="hidden"
name="id"
value="<?php echo $m['id_menu']; ?>">

<label class="mb-2">
Jumlah
</label>

<div class="qty-wrapper">

<button
type="button"
class="qty-btn minus">

-

</button>

<input
type="number"
name="qty"
value="1"
min="1"
max="99"
class="qty-input">

<button
type="button"
class="qty-btn plus">

+

</button>

</div>

<textarea
name="catatan"
class="form-control custom-note"
maxlength="200"
placeholder="Catatan"></textarea>

<button
type="submit"
class="btn modal-cart-btn">

Tambah ke Keranjang

</button>

</form>

</div>

</div>

</div>

</div>

</div>

</div>

</div>

<?php } ?>

<?php mysqli_data_seek($promo, 0); ?>
<?php while($p = mysqli_fetch_array($promo)){ ?>
<div class="modal fade" id="promoModal<?php echo (int) $p['id_menu']; ?>" tabindex="-1">
<div class="modal-dialog modal-dialog-centered">
<div class="modal-content custom-modal">
<div class="modal-body p-0">
<button type="button" class="btn-close custom-close" data-bs-dismiss="modal"></button>
<div class="row g-0">
<div class="col-lg-5">
<div class="modal-image"><img src="../assets/img/<?php echo rawurlencode(menuImageFile($p['gambar'], $p['nama_kategori'])); ?>" alt="<?php echo htmlspecialchars($p['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"></div>
</div>
<div class="col-lg-7">
<div class="modal-detail">
<h3><?php echo htmlspecialchars($p['nama_menu'], ENT_QUOTES, 'UTF-8'); ?></h3>
<p class="modal-desc">Menu promo</p>
<h4>Rp <?php echo number_format($p['harga']); ?></h4>
<form action="../process/tambah_keranjang.php" method="POST" class="add-cart-form">
<input type="hidden" name="id" value="<?php echo (int) $p['id_menu']; ?>">
<label class="mb-2">Jumlah</label>
<div class="qty-wrapper">
<button type="button" class="qty-btn minus">-</button>
<input type="number" name="qty" value="1" min="1" max="99" class="qty-input">
<button type="button" class="qty-btn plus">+</button>
</div>
<textarea name="catatan" class="form-control custom-note" maxlength="200" placeholder="Catatan"></textarea>
<button type="submit" class="btn modal-cart-btn">Tambah ke Keranjang</button>
</form>
</div>
</div>
</div>
</div>
</div>
</div>
</div>
<?php } ?>
	

<?php
if($search != '' && $total_produk == 0){
?>

<div class="modal fade"
id="searchModal"
tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content border-0 rounded-4">

<div class="modal-body text-center p-5">

<i class="bi bi-search"
style="
font-size:60px;
color:#7b4f32;
"></i>

<h4 class="mt-3">
Menu Tidak Ditemukan
</h4>

<p class="text-secondary">

Menu
<b><?php echo htmlspecialchars($_GET['search'] ?? '', ENT_QUOTES, 'UTF-8'); ?></b>
tidak tersedia

</p>

<button
class="btn btn-dark px-4 rounded-4"
onclick="
window.location.href='index.php'
">

Kembali

</button>

</div>

</div>

</div>

</div>



<?php } ?>


<?php if(isset($_SESSION['alert'])){ ?>

<div class="custom-alert">

<i class="bi bi-check-circle-fill"></i>

<?php
echo $_SESSION['alert'];
unset($_SESSION['alert']);
?>

</div>

<?php } ?>

<div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg order-detail-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title" id="detailModalTitle">Detail Pesanan</h2>
                    <p class="order-detail-subtitle mb-0">Ringkasan pesanan dan pembayaran Anda</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup detail pesanan"></button>
            </div>

            <div class="modal-body">
                <div id="detailPesanan">
                <?php if (isset($_SESSION['antrian'])) {
                    $orderItems = $_SESSION['antrian']['items'] ?? [];
                    $orderStatusLabels = [
                        'menunggu' => 'Menunggu',
                        'diproses' => 'Sedang diproses',
                        'selesai' => 'Selesai',
                        'dibatalkan' => 'Dibatalkan'
                    ];
                    $orderStatusLabel = $orderStatusLabels[$statusPesanan] ?? ucfirst($statusPesanan);
                    $paymentStatusLabel = $statusPembayaran === 'dibayar'
                        ? 'Dibayar'
                        : 'Menunggu verifikasi kasir';
                    $paymentMethodLabel = strtolower($_SESSION['antrian']['payment_method'] ?? '') === 'qris'
                        ? 'QRIS'
                        : 'Tunai';
                ?>
                    <section class="order-detail-summary" aria-label="Informasi pesanan">
                        <div class="order-detail-identity">
                            <div class="order-detail-person">
                                <span class="order-detail-icon"><i class="bi bi-person" aria-hidden="true"></i></span>
                                <div>
                                    <span class="order-detail-label">Nama pemesan</span>
                                    <strong><?= htmlspecialchars($_SESSION['antrian']['nama'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                </div>
                            </div>
                            <div class="order-detail-queue">
                                <span>Nomor antrean</span>
                                <strong><?= (int) $_SESSION['antrian']['nomor']; ?></strong>
                            </div>
                        </div>

                        <div class="order-detail-status-grid">
                            <div class="order-detail-meta">
                                <span class="order-detail-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                                <div>
                                    <span class="order-detail-label">Status pesanan</span>
                                    <strong id="statusDetail"><?= htmlspecialchars($orderStatusLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                                </div>
                            </div>
                            <div class="order-detail-meta">
                                <span class="order-detail-icon"><i class="bi bi-credit-card" aria-hidden="true"></i></span>
                                <div>
                                    <span class="order-detail-label">Status pembayaran</span>
                                    <strong id="paymentStatusDetail"><?= htmlspecialchars($paymentStatusLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                                </div>
                            </div>
                            <div class="order-detail-meta order-detail-method">
                                <span class="order-detail-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                                <div>
                                    <span class="order-detail-label">Metode pembayaran</span>
                                    <strong><?= htmlspecialchars($paymentMethodLabel, ENT_QUOTES, 'UTF-8'); ?></strong>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="order-detail-items-section" aria-labelledby="orderItemsTitle">
                        <div class="order-detail-items-heading">
                            <h3 id="orderItemsTitle">Item pesanan</h3>
                            <span><?= count($orderItems); ?> item</span>
                        </div>

                        <?php if ($orderItems) { ?>
                            <div class="order-detail-items">
                            <?php foreach ($orderItems as $item) { ?>
                                <article class="detail-item">
                                    <div class="detail-left">
                                        <img
                                            src="../assets/img/<?= rawurlencode(menuImageFile($item['gambar'], stripos($item['gambar'], 'burger') !== false ? 'Makanan' : '')); ?>"
                                            alt="<?= htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?>"
                                            loading="lazy">
                                        <div class="detail-info">
                                            <strong><?= htmlspecialchars($item['nama_menu'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <span class="detail-quantity">Jumlah: <?= (int) $item['qty']; ?></span>
                                            <?php if (!empty($item['catatan'])) { ?>
                                                <span class="detail-note">
                                                    <i class="bi bi-chat-left-text" aria-hidden="true"></i>
                                                    <?= htmlspecialchars($item['catatan'], ENT_QUOTES, 'UTF-8'); ?>
                                                </span>
                                            <?php } ?>
                                        </div>
                                    </div>
                                    <strong class="detail-price">
                                        Rp <?= number_format((int) $item['harga'] * (int) $item['qty'], 0, ',', '.'); ?>
                                    </strong>
                                </article>
                            <?php } ?>
                            </div>
                        <?php } else { ?>
                            <p class="order-detail-no-items mb-0">Rincian item pesanan tidak tersedia.</p>
                        <?php } ?>
                    </section>

                    <div class="detail-total">
                        <div>
                            <span>Total pembayaran</span>
                            <small>Termasuk seluruh item pesanan</small>
                        </div>
                        <strong>Rp <?= number_format((int) $_SESSION['antrian']['total'], 0, ',', '.'); ?></strong>
                    </div>
                <?php } else { ?>
                    <div class="order-detail-empty">
                        <i class="bi bi-receipt" aria-hidden="true"></i>
                        <strong>Belum ada pesanan</strong>
                        <span>Detail pesanan akan muncul setelah checkout berhasil.</span>
                    </div>
                <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if(isset($_SESSION['antrian'])){ ?>

<button
    class="btn btn-dark position-fixed"
    style="
    bottom:20px;
    right:20px;
    z-index:1000;
    border-radius:16px;
    padding:12px 18px;
    "
    data-bs-toggle="modal"
    data-bs-target="#detailModal">

    <i class="bi bi-receipt"></i>
    Detail Pesanan

</button>

<?php } ?>


<?php
if(isset($_SESSION['keranjang'])):

foreach($_SESSION['keranjang'] as $key => $item):
?>

<div class="modal fade"
id="editNoteModal<?php echo $key; ?>"
tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content custom-modal border-0">

<div class="modal-body p-4">

<h5 class="mb-3">

Edit Catatan

</h5>

<form
action="../process/update_catatan.php"
method="POST">

<input type="hidden" name="_csrf_token" value="<?php echo htmlspecialchars($_SESSION['_customer_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
<input
type="hidden"
name="key"
value="<?php echo $key; ?>">

<textarea
name="catatan"
class="form-control custom-note"
maxlength="200"><?php
echo htmlspecialchars(
$item['catatan']
);
?></textarea>

<button
class="btn modal-cart-btn mt-3">

Simpan Catatan

</button>

</form>

</div>

</div>

</div>

</div>

<?php
endforeach;
endif;
?>
<?php
if($search != '' && $total_produk == 0){
?>



<?php } ?>


<?php if(isset($_SESSION['alert'])){ ?>



<?php
unset($_SESSION['alert']);
} ?>
<script>
const menuLinks =
document.querySelectorAll(
'.sidebar-menu .category-link'
);

menuLinks.forEach(link => {

    link.addEventListener(
    'click',
    function(){

        document
        .querySelectorAll(
        '.sidebar-menu li'
        )
        .forEach(li => {

            li.classList.remove(
            'active-menu'
            );

        });

        this.parentElement
        .classList.add(
        'active-menu'
        );

    });

});

</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<audio id="notifSelesai" preload="auto">
    <source src="../audio/pesanan-siap.mp3" type="audio/mpeg">
</audio>

<script>

let statusSebelumnya = <?= json_encode(strtolower((string) ($_SESSION['antrian']['status'] ?? ''))); ?> || null;
let completionHandled = false;

// Minta izin notifikasi browser
if ("Notification" in window) {

    Notification.requestPermission();

}

// Notifikasi Browser
function showNotif(title, body){

    if(!("Notification" in window)){
        return;
    }

    if(Notification.permission === "granted"){

        new Notification(title,{
            body: body,
            icon: "../assets/img/logo.png"
        });

    }

}

// Update tampilan status
function updateStatusUI(status){

    // Status di kartu antrian
    const queueStatus =
    document.querySelector('.queue-status');

    if(queueStatus){

        queueStatus.innerText =
        status.toUpperCase();

    }

    const queueText = document.querySelector('.queue-text');
    if(queueText && status === 'selesai'){
        queueText.textContent = 'Pesanan kamu sudah selesai. Silakan ambil di kasir.';
    }

    // Status di modal detail
    const detailStatus =
    document.getElementById('statusDetail');

    if(detailStatus){

        detailStatus.innerText =
        status.charAt(0).toUpperCase() +
        status.slice(1);

    }

}

function updatePaymentStatusUI(paymentStatus){

    const labels = {
        menunggu_verifikasi: 'Menunggu verifikasi kasir',
        dibayar: 'Dibayar',
        dibatalkan: 'Dibatalkan',
        perlu_refund: 'Menunggu pengembalian dana',
        dikembalikan: 'Dana dikembalikan'
    };
    const paymentStatusElement = document.getElementById('paymentStatusDetail');
    if(paymentStatusElement && labels[paymentStatus]){
        paymentStatusElement.textContent = labels[paymentStatus];
    }

}

// Cek status realtime
function cekStatusPesanan(){

    fetch('ajax/cek_status.php?t=' + Date.now())

    .then(res => res.json())

    .then(data => {

        let status = data.status;
        if(data.payment_status){
            updatePaymentStatusUI(data.payment_status);
        }

        console.log(
            'Status Lama:',
            statusSebelumnya,
            '| Status Baru:',
            status
        );

        if(status === 'tidak_ada'){
            return;
        }

        // Pertama kali load
        if(statusSebelumnya === null && status !== 'selesai'){

            statusSebelumnya = status;

            updateStatusUI(status);

            return;

        }

        // MENUNGGU -> DIPROSES
        if(
            statusSebelumnya === 'menunggu'
            &&
            status === 'diproses'
        ){

            Swal.fire({
                icon:'info',
                title:'👨‍🍳 Pesanan Diproses',
                text:'Pesanan kamu sedang dibuat.'
            });

            showNotif(
                '👨‍🍳 Pesanan Diproses',
                'Pesanan kamu sedang dibuat'
            );

        }

        // Tangani selesai juga saat status sesi sudah lebih dulu berubah.
        if(status === 'selesai' && !completionHandled){

            completionHandled = true;

            const audio =
            document.getElementById('notifSelesai');

            if(audio){

                audio.currentTime = 0;

                audio.play()
                .catch(()=>{});

            }

            showNotif(
                '🎉 Pesanan Siap!',
                'Silakan ambil pesanan di kasir'
            );

            Swal.fire({
                icon:'success',
                title:'🎉 Pesanan Siap!',
                html:`
                Pesanan kamu sudah selesai dibuat.<br><br>
                <b>Silakan ambil pesanan di kasir.</b>
                `,
                confirmButtonText:'Oke',
                confirmButtonColor:'#8b5a34',
                allowOutsideClick:false
            })

            .then(() => {

                const detail =
                document.getElementById('detailPesanan');

                if(detail){

                    detail.innerHTML = `
                    <div class="text-center py-4">

                        <h4 class="text-success">
                            🎉 Pesanan Selesai
                        </h4>

                        <p>
                            Terima kasih telah memesan.
                        </p>

                        <p>
                            Silakan membuat pesanan baru.
                        </p>

                    </div>
                    `;

                }

                setTimeout(() => {

                    location.reload();

                }, 1000);

            });

        }

        updateStatusUI(status);

        statusSebelumnya = status;

    })

    .catch(err => {

        console.log(err);

    });

}

// Jalankan pertama kali
cekStatusPesanan();

// Jalankan tiap 3 detik
setInterval(
    cekStatusPesanan,
    3000
);

</script>

<?php include 'footer.php'; ?>

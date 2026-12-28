<?php
require_once __DIR__ . '/../config/customer_session.php';

header('Content-Type: application/json');

require_once __DIR__ . '/../config/koneksi.php';

if (
    ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    || !customerCsrfIsValid()
) {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Sesi kedaluwarsa. Muat ulang halaman."]);
    exit;
}

/* ======================
VALIDASI ID
====================== */

if(!isset($_POST['id']) || (!is_string($_POST['id']) && !is_int($_POST['id']))){

    echo json_encode([
        "status" => "error",
        "message" => "ID menu tidak ditemukan"
    ]);

    exit;
}

$id = filter_var($_POST['id'], FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    echo json_encode([
        "status" => "error",
        "message" => "ID menu tidak valid"
    ]);
    exit;
}

/* ======================
VALIDASI QTY
====================== */

$qtyInput = $_POST['qty'] ?? '1';
$qty = (is_string($qtyInput) || is_int($qtyInput))
    ? filter_var($qtyInput, FILTER_VALIDATE_INT)
    : false;
if ($qty === false) {
    echo json_encode([
        "status" => "error",
        "message" => "Jumlah menu tidak valid"
    ]);
    exit;
}
if($qty < 1 || $qty > 99){
    echo json_encode([
        "status" => "error",
        "message" => "Jumlah menu harus antara 1 sampai 99"
    ]);
    exit;
}

/* ======================
CATATAN
====================== */

$catatanInput = $_POST['catatan'] ?? '';
if (!is_string($catatanInput)) {
    echo json_encode([
        "status" => "error",
        "message" => "Catatan menu tidak valid"
    ]);
    exit;
}
$catatan = trim($catatanInput);

if(strlen($catatan) > 200){
    $catatan = substr($catatan, 0, 200);
}

/* ======================
CEK MENU
====================== */

$query = mysqli_query($conn,"
SELECT *
FROM menu
WHERE id_menu='$id'
AND status='tersedia'
");

if(!$query){
    echo json_encode([
        "status" => "error",
        "message" => "Menu gagal diperiksa"
    ]);
    exit;
}

$data = mysqli_fetch_assoc($query);

if(!$data){

    echo json_encode([
        "status" => "error",
        "message" => "Menu tidak ditemukan"
    ]);

    exit;
}

$currentQty = 0;
$matchingItemQty = 0;
if(isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])){
    foreach($_SESSION['keranjang'] as $cartItem){
        if((int) $cartItem['id_menu'] === $id){
            $currentQty += (int) $cartItem['qty'];
            if(trim((string) ($cartItem['catatan'] ?? '')) === $catatan){
                $matchingItemQty += (int) $cartItem['qty'];
            }
        }
    }
}

if($matchingItemQty + $qty > 99){
    echo json_encode([
        "status" => "error",
        "message" => "Jumlah per menu tidak boleh melebihi 99"
    ]);
    exit;
}

if($currentQty + $qty > (int) $data['stok']){
    echo json_encode([
        "status" => "error",
        "message" => "Stok tidak mencukupi"
    ]);
    exit;
}

/* ======================
ITEM
====================== */

$item = [

    "id_menu"   => (int)$data['id_menu'],
    "nama_menu" => $data['nama_menu'],
    "harga"     => (int)$data['harga'],
    "gambar"    => $data['gambar'],
    "qty"       => $qty,
    "catatan"   => $catatan

];

/* ======================
SESSION KERANJANG
====================== */

if(!isset($_SESSION['keranjang'])){

    $_SESSION['keranjang'] = [];

}

/* ======================
CEK DUPLIKAT
====================== */

$found = false;

foreach($_SESSION['keranjang'] as $key => $value){

    if(

        $value['id_menu'] == $id
        &&
        trim($value['catatan'])
        == trim($catatan)

    ){

        $_SESSION['keranjang'][$key]['qty']
        += $qty;

        /* MAX 99 */

        $found = true;

    }

}

/* ======================
TAMBAH BARU
====================== */

if(!$found){

    $_SESSION['keranjang'][] = $item;

}

/* ======================
SUCCESS
====================== */

$cartCount = 0;
foreach ($_SESSION['keranjang'] as $cartItem) {
    $cartCount += (int) $cartItem['qty'];
}

echo json_encode([

    "status" => "success",
    "cart_count" => $cartCount

]);

exit;
?>
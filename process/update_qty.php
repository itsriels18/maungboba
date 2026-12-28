<?php
require_once __DIR__ . '/../config/customer_session.php';

require_once __DIR__ . '/../config/koneksi.php';

if (
    ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    || !customerCsrfIsValid()
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman.');
}

/* ======================
VALIDASI PARAMETER
====================== */

if (
    !isset($_POST['key'])
    || !isset($_POST['aksi'])
    || !is_string($_POST['aksi'])
) {

    header(
    "Location: ../customer/index.php"
    );

    exit;
}

$key = is_string($_POST['key']) || is_int($_POST['key'])
    ? filter_var($_POST['key'], FILTER_VALIDATE_INT)
    : false;
$key = $key === false ? -1 : $key;

$aksi = $_POST['aksi'];

/* ======================
VALIDASI AKSI
====================== */

if(
$aksi != 'plus'
&&
$aksi != 'minus'
){

    header(
    "Location: ../customer/index.php"
    );

    exit;
}

/* ======================
SESSION KERANJANG
====================== */

if(isset($_SESSION['keranjang'])){

    if(array_key_exists($key, $_SESSION['keranjang'])){
        $item = $_SESSION['keranjang'][$key];

            /* ======================
            PLUS
            ====================== */

            if($aksi == 'plus'){

                $query = mysqli_query($conn, "
                    SELECT stok
                    FROM menu
                    WHERE id_menu='" . (int) $item['id_menu'] . "'
                    AND status='tersedia'
                    LIMIT 1
                ");

                if(!$query){
                    $_SESSION['alert'] = 'Stok menu gagal diperiksa';
                } else {
                    $menu = mysqli_fetch_assoc($query);
                    $cartQty = 0;
                    foreach($_SESSION['keranjang'] as $cartItem){
                        if((int) $cartItem['id_menu'] === (int) $item['id_menu']){
                            $cartQty += (int) $cartItem['qty'];
                        }
                    }

                    if(!$menu){
                        $_SESSION['alert'] = 'Menu sudah tidak tersedia';
                    } elseif($cartQty >= (int) $menu['stok'] || (int) $item['qty'] >= 99){
                        $_SESSION['alert'] = 'Stok maksimum untuk menu ini sudah tercapai';
                    } else {
                        $_SESSION['keranjang'][$key]['qty']++;
                    }
                }
            }

            /* ======================
            MINUS
            ====================== */

            if($aksi == 'minus'){

                if(
                $_SESSION['keranjang'][$key]['qty']
                > 1
                ){

                    $_SESSION['keranjang'][$key]['qty']--;

                }

            }

    }

}

/* ======================
REDIRECT
====================== */

header(
"Location: ../customer/index.php#cart-area"
);

exit;
?>
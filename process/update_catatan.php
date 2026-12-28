<?php
require_once __DIR__ . '/../config/customer_session.php';

if (
    ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    || !customerCsrfIsValid()
) {
    http_response_code(403);
    exit('Permintaan tidak valid. Muat ulang halaman.');
}

/* ======================
VALIDASI INPUT
====================== */

if(
!isset($_POST['key'])
||
!isset($_POST['catatan'])
){

    header(
    "Location: ../customer/index.php"
    );

    exit;
}

$key = is_string($_POST['key']) ? filter_var($_POST['key'], FILTER_VALIDATE_INT) : false;
$key = $key === false ? -1 : $key;

$catatan = is_string($_POST['catatan']) ? trim($_POST['catatan']) : '';

/* ======================
BATASI PANJANG CATATAN
====================== */

if(strlen($catatan) > 200){

    $catatan =
    substr($catatan,0,200);
}

/* ======================
SESSION KERANJANG
====================== */

if(isset($_SESSION['keranjang']) && array_key_exists($key, $_SESSION['keranjang'])){
    $_SESSION['keranjang'][$key]['catatan'] = $catatan;
}

/* ======================
REDIRECT
====================== */

header(
"Location: ../customer/index.php#cart-area"
);

exit;
?>
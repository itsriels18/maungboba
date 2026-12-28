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
VALIDASI ID
====================== */

if(!isset($_POST['key']) && !isset($_POST['id'])){

    header(
    "Location: ../customer/index.php"
    );

    exit;
}

$key = isset($_POST['key']) ? (int) $_POST['key'] : null;
$id = isset($_POST['id']) ? (int) $_POST['id'] : null;

/* ======================
SESSION KERANJANG
====================== */

if(isset($_SESSION['keranjang'])){

    if($key !== null && array_key_exists($key, $_SESSION['keranjang'])){
        unset($_SESSION['keranjang'][$key]);
    } elseif($id !== null) {
        foreach($_SESSION['keranjang'] as $cartKey => $item){
            if((int) $item['id_menu'] === $id){
                unset($_SESSION['keranjang'][$cartKey]);
                break;
            }
        }
    }

    /* ======================
    RESET INDEX ARRAY
    ====================== */

    $_SESSION['keranjang'] =
    array_values(
    $_SESSION['keranjang']
    );

}

/* ======================
REDIRECT
====================== */

header(
"Location: ../customer/index.php#cart-area"
);

exit;
?>
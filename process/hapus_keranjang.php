<?php
session_start();

/* ======================
VALIDASI ID
====================== */

if(!isset($_GET['key']) && !isset($_GET['id'])){

    header(
    "Location: ../customer/index.php"
    );

    exit;
}

$key = isset($_GET['key']) ? (int) $_GET['key'] : null;
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;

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
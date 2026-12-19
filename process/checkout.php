<?php

session_start();

header('Content-Type: application/json');

require_once __DIR__ . '/../config/koneksi.php';

$respond = static function ($status, $message, $extra = []) {
    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message
    ], $extra));
    exit;
};

$namaInput = $_POST['nama'] ?? '';
$paymentMethodInput = $_POST['metode_pembayaran'] ?? $_POST['payment_method'] ?? 'cash';
$nama = is_string($namaInput) ? trim($namaInput) : '';
$payment_method = is_string($paymentMethodInput)
    ? strtolower(trim($paymentMethodInput))
    : '';

if ($nama === '') {
    $respond('error', 'Nama wajib diisi');
}

if (!in_array($payment_method, ['cash', 'qris'], true)) {
    $respond('error', 'Metode pembayaran tidak valid');
}

if (empty($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $respond('kosong', 'Keranjang masih kosong');
}

if (!empty($_SESSION['antrian']['nomor'])) {
    $activeOrderId = (int) $_SESSION['antrian']['nomor'];
    $activeOrderQuery = mysqli_query($conn, "
        SELECT status_pesanan
        FROM pesanan
        WHERE id_pesanan='$activeOrderId'
        LIMIT 1
    ");

    if (!$activeOrderQuery) {
        $respond('error', 'Status pesanan sebelumnya gagal diperiksa');
    }

    $activeOrder = mysqli_fetch_assoc($activeOrderQuery);
    if ($activeOrder && $activeOrder['status_pesanan'] !== 'selesai') {
        $respond('error', 'Selesaikan pesanan sebelumnya sebelum membuat pesanan baru');
    }

    unset($_SESSION['antrian']);
}

if (!mysqli_begin_transaction($conn)) {
    $respond('error', 'Checkout gagal dimulai. Silakan coba lagi');
}

try {
    $requestedQuantities = [];
    foreach ($_SESSION['keranjang'] as $item) {
        $id_menu = (int) ($item['id_menu'] ?? 0);
        $qty = (int) ($item['qty'] ?? 0);

        if ($id_menu < 1 || $qty < 1 || $qty > 99) {
            throw new Exception('Data keranjang tidak valid');
        }

        $requestedQuantities[$id_menu] = ($requestedQuantities[$id_menu] ?? 0) + $qty;
    }

    $menuData = [];
    foreach ($requestedQuantities as $id_menu => $qty) {
        $query = mysqli_query($conn, "
            SELECT id_menu, nama_menu, harga, stok, gambar
            FROM menu
            WHERE id_menu='$id_menu'
            AND status='tersedia'
            FOR UPDATE
        ");

        if (!$query) {
            throw new Exception('Menu gagal diperiksa');
        }

        $menu = mysqli_fetch_assoc($query);
        if (!$menu) {
            throw new Exception('Salah satu menu sudah tidak tersedia');
        }

        if ((int) $menu['stok'] < $qty) {
            throw new Exception('Stok menu ' . $menu['nama_menu'] . ' tidak mencukupi');
        }

        $menuData[$id_menu] = $menu;
    }

    $items = [];
    $subtotal_pesanan = 0;
    foreach ($_SESSION['keranjang'] as $item) {
        $id_menu = (int) $item['id_menu'];
        $qty = (int) $item['qty'];
        $menu = $menuData[$id_menu];
        $harga = (int) $menu['harga'];
        $subtotal = $harga * $qty;
        $subtotal_pesanan += $subtotal;

        $items[] = [
            'id_menu' => $id_menu,
            'nama_menu' => $menu['nama_menu'],
            'harga' => $harga,
            'gambar' => $menu['gambar'],
            'qty' => $qty,
            'catatan' => trim((string) ($item['catatan'] ?? '')),
            'subtotal' => $subtotal
        ];
    }

    $total = $subtotal_pesanan;
    $escapedName = mysqli_real_escape_string($conn, $nama);
    $kode = 'ORD' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));

    $insertPesanan = mysqli_query($conn, "
        INSERT INTO pesanan(
            kode_pesanan,
            tanggal,
            nama_pemesan,
            total_harga,
            status_pesanan,
            nomor_antrian,
            metode_pembayaran
        )
        VALUES(
            '$kode',
            NOW(),
            '$escapedName',
            '$total',
            'menunggu',
            '0',
            '$payment_method'
        )
    ");

    if (!$insertPesanan) {
        throw new Exception('Pesanan gagal disimpan');
    }

    $id_pesanan = mysqli_insert_id($conn);
    $antrian = $id_pesanan;
    if (!mysqli_query($conn, "
        UPDATE pesanan
        SET nomor_antrian='$antrian'
        WHERE id_pesanan='$id_pesanan'
    ")) {
        throw new Exception('Nomor antrian gagal dibuat');
    }

    foreach ($items as $item) {
        $id_menu = $item['id_menu'];
        $qty = $item['qty'];
        $subtotal = $item['subtotal'];
        $catatan = mysqli_real_escape_string($conn, $item['catatan']);

        $insertDetail = mysqli_query($conn, "
            INSERT INTO detail_pesanan(
                id_pesanan,
                id_menu,
                qty,
                subtotal,
                catatan
            )
            VALUES(
                '$id_pesanan',
                '$id_menu',
                '$qty',
                '$subtotal',
                '$catatan'
            )
        ");

        if (!$insertDetail) {
            throw new Exception('Detail pesanan gagal disimpan');
        }
    }

    foreach ($requestedQuantities as $id_menu => $qty) {
        $updateStock = mysqli_query($conn, "
            UPDATE menu
            SET stok=stok-'$qty'
            WHERE id_menu='$id_menu'
            AND status='tersedia'
            AND stok >= '$qty'
        ");

        if (!$updateStock || mysqli_affected_rows($conn) !== 1) {
            throw new Exception('Stok berubah saat checkout. Silakan periksa keranjang');
        }
    }

    if (!mysqli_commit($conn)) {
        throw new Exception('Pesanan gagal diselesaikan');
    }

    $_SESSION['nama_pemesan'] = $nama;
    $_SESSION['antrian'] = [
        'nomor' => $antrian,
        'nama' => $nama,
        'subtotal' => $subtotal_pesanan,
        'total' => $total,
        'payment_method' => $payment_method,
        'status' => 'Menunggu',
        'items' => $items
    ];

    unset($_SESSION['keranjang']);

    echo json_encode([
        'status' => 'success',
        'antrian' => $antrian,
        'total' => $total,
        'payment_method' => $payment_method
    ]);
} catch (Throwable $e) {
    mysqli_rollback($conn);
    $respond('error', $e->getMessage());
}

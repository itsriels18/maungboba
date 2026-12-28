<?php

require_once __DIR__ . '/../config/customer_session.php';
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/koneksi.php';

$respond = static function (string $status, string $message, int $httpStatus = 200, array $extra = []): void {
    http_response_code($httpStatus);
    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message
    ], $extra));
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    $respond('error', 'Metode permintaan tidak diizinkan.', 405);
}

if (!customerCsrfIsValid()) {
    $respond('error', 'Sesi checkout kedaluwarsa. Muat ulang halaman.', 403);
}

$namaInput = $_POST['nama'] ?? '';
$paymentMethodInput = $_POST['metode_pembayaran'] ?? '';
$promoInput = $_POST['kode_promo'] ?? '';
$nama = is_string($namaInput) ? trim($namaInput) : '';
$paymentMethod = is_string($paymentMethodInput) ? strtolower(trim($paymentMethodInput)) : '';
$promoCode = is_string($promoInput) ? strtoupper(trim($promoInput)) : '';

if ($nama === '' || strlen($nama) > 100) {
    $respond('error', 'Nama wajib diisi dan maksimal 100 karakter.');
}

if (!in_array($paymentMethod, ['cash', 'qris'], true)) {
    $respond('error', 'Metode pembayaran tidak valid.');
}

if (strlen($promoCode) > 50) {
    $respond('error', 'Kode promo tidak valid.');
}

if (empty($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $respond('kosong', 'Keranjang masih kosong.');
}

if (!empty($_SESSION['antrian']['nomor'])) {
    $activeOrderId = (int) $_SESSION['antrian']['nomor'];
    $activeOrder = mysqli_prepare(
        $conn,
        'SELECT status_pesanan FROM pesanan WHERE id_pesanan = ? LIMIT 1'
    );
    if (!$activeOrder) {
        error_log('Checkout could not prepare active-order query: ' . mysqli_error($conn));
        $respond('error', 'Status pesanan sebelumnya gagal diperiksa.', 500);
    }

    mysqli_stmt_bind_param($activeOrder, 'i', $activeOrderId);
    $activeOrderExecuted = mysqli_stmt_execute($activeOrder);
    mysqli_stmt_bind_result($activeOrder, $activeOrderStatus);
    $hasActiveOrder = $activeOrderExecuted && mysqli_stmt_fetch($activeOrder);
    mysqli_stmt_close($activeOrder);

    if (!$activeOrderExecuted) {
        error_log('Checkout could not check active order.');
        $respond('error', 'Status pesanan sebelumnya gagal diperiksa.', 500);
    }

    if ($hasActiveOrder && !in_array($activeOrderStatus, ['selesai', 'dibatalkan'], true)) {
        $respond('error', 'Selesaikan atau batalkan pesanan sebelumnya sebelum membuat pesanan baru.');
    }

    unset($_SESSION['antrian']);
}

if (!mysqli_begin_transaction($conn)) {
    error_log('Checkout could not start a database transaction: ' . mysqli_error($conn));
    $respond('error', 'Checkout gagal dimulai. Silakan coba lagi.', 500);
}

try {
    $requestedQuantities = [];
    foreach ($_SESSION['keranjang'] as $item) {
        $menuId = (int) ($item['id_menu'] ?? 0);
        $quantity = (int) ($item['qty'] ?? 0);
        if ($menuId < 1 || $quantity < 1 || $quantity > 99) {
            throw new DomainException('Keranjang memuat jumlah yang tidak valid.');
        }

        $requestedQuantities[$menuId] = ($requestedQuantities[$menuId] ?? 0) + $quantity;
        if ($requestedQuantities[$menuId] > 99) {
            throw new DomainException('Jumlah per menu tidak boleh melebihi 99.');
        }
    }

    $menuLookup = mysqli_prepare(
        $conn,
        "SELECT id_menu, nama_menu, harga, stok, gambar
         FROM menu
         WHERE id_menu = ? AND status = 'tersedia'
         FOR UPDATE"
    );
    if (!$menuLookup) {
        throw new RuntimeException('Menu gagal diperiksa.');
    }

    $menuData = [];
    foreach ($requestedQuantities as $menuId => $quantity) {
        mysqli_stmt_bind_param($menuLookup, 'i', $menuId);
        if (!mysqli_stmt_execute($menuLookup)) {
            throw new RuntimeException('Menu gagal diperiksa.');
        }

        mysqli_stmt_bind_result($menuLookup, $foundId, $menuName, $price, $stock, $image);
        if (!mysqli_stmt_fetch($menuLookup)) {
            mysqli_stmt_free_result($menuLookup);
            throw new DomainException('Salah satu menu sudah tidak tersedia.');
        }
        mysqli_stmt_free_result($menuLookup);

        if ((int) $stock < $quantity) {
            throw new DomainException('Stok menu ' . $menuName . ' tidak mencukupi.');
        }

        $menuData[$menuId] = [
            'nama_menu' => $menuName,
            'harga' => (int) $price,
            'gambar' => $image
        ];
    }
    mysqli_stmt_close($menuLookup);

    $items = [];
    $subtotal = 0;
    foreach ($_SESSION['keranjang'] as $item) {
        $menuId = (int) $item['id_menu'];
        $quantity = (int) $item['qty'];
        $menu = $menuData[$menuId];
        $itemSubtotal = $menu['harga'] * $quantity;
        $subtotal += $itemSubtotal;

        $items[] = [
            'id_menu' => $menuId,
            'nama_menu' => $menu['nama_menu'],
            'harga' => $menu['harga'],
            'gambar' => $menu['gambar'],
            'qty' => $quantity,
            'catatan' => trim((string) ($item['catatan'] ?? '')),
            'subtotal' => $itemSubtotal
        ];
    }

    $discount = 0;
    $promoId = 0;
    if ($promoCode !== '') {
        $promoLookup = mysqli_prepare(
            $conn,
            "SELECT id_promo, tipe_diskon, nilai_diskon, minimal_belanja,
                    maksimal_diskon, batas_penggunaan, jumlah_penggunaan
             FROM promo
             WHERE kode = ? AND aktif = 1
               AND mulai_pada <= NOW() AND berakhir_pada >= NOW()
             FOR UPDATE"
        );
        if (!$promoLookup) {
            throw new RuntimeException('Kode promo gagal diperiksa.');
        }

        mysqli_stmt_bind_param($promoLookup, 's', $promoCode);
        if (!mysqli_stmt_execute($promoLookup)) {
            mysqli_stmt_close($promoLookup);
            throw new RuntimeException('Kode promo gagal diperiksa.');
        }
        mysqli_stmt_bind_result(
            $promoLookup,
            $promoId,
            $discountType,
            $discountValue,
            $minimumSpend,
            $maximumDiscount,
            $usageLimit,
            $usageCount
        );
        $promoFound = mysqli_stmt_fetch($promoLookup);
        mysqli_stmt_close($promoLookup);

        if (!$promoFound) {
            throw new DomainException('Kode promo tidak aktif atau sudah kedaluwarsa.');
        }
        if ($subtotal < (int) $minimumSpend) {
            throw new DomainException('Belanja belum memenuhi minimum penggunaan promo.');
        }
        if ($usageLimit !== null && (int) $usageCount >= (int) $usageLimit) {
            throw new DomainException('Batas penggunaan kode promo sudah tercapai.');
        }

        if ($discountType === 'persen') {
            if ((int) $discountValue < 1 || (int) $discountValue > 100) {
                throw new DomainException('Pengaturan diskon promo tidak valid.');
            }
            $discount = (int) floor($subtotal * (int) $discountValue / 100);
        } else {
            $discount = min((int) $discountValue, $subtotal);
        }

        if ($maximumDiscount !== null && (int) $maximumDiscount > 0) {
            $discount = min($discount, (int) $maximumDiscount);
        }
    }

    $total = max(0, $subtotal - $discount);
    $orderCode = 'ORD' . date('ymdHis') . substr(strtoupper(bin2hex(random_bytes(3))), 0, 5);
    $orderStatus = 'menunggu';
    $paymentStatus = 'menunggu_verifikasi';
    $queueNumber = '0';
    $storedPromoCode = $promoCode === '' ? null : $promoCode;

    $insertOrder = mysqli_prepare(
        $conn,
        "INSERT INTO pesanan (
            kode_pesanan, tanggal, nama_pemesan, subtotal_harga, diskon_harga,
            total_harga, status_pesanan, nomor_antrian, metode_pembayaran,
            status_pembayaran, kode_promo
         ) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if (!$insertOrder) {
        throw new RuntimeException('Pesanan gagal disimpan.');
    }
    mysqli_stmt_bind_param(
        $insertOrder,
        'ssiiisssss',
        $orderCode,
        $nama,
        $subtotal,
        $discount,
        $total,
        $orderStatus,
        $queueNumber,
        $paymentMethod,
        $paymentStatus,
        $storedPromoCode
    );
    if (!mysqli_stmt_execute($insertOrder)) {
        mysqli_stmt_close($insertOrder);
        throw new RuntimeException('Pesanan gagal disimpan.');
    }
    $orderId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($insertOrder);

    $queueNumber = (string) $orderId;
    $updateQueue = mysqli_prepare(
        $conn,
        'UPDATE pesanan SET nomor_antrian = ? WHERE id_pesanan = ?'
    );
    if (!$updateQueue) {
        throw new RuntimeException('Nomor antrian gagal dibuat.');
    }
    mysqli_stmt_bind_param($updateQueue, 'si', $queueNumber, $orderId);
    if (!mysqli_stmt_execute($updateQueue)) {
        mysqli_stmt_close($updateQueue);
        throw new RuntimeException('Nomor antrian gagal dibuat.');
    }
    mysqli_stmt_close($updateQueue);

    $insertDetail = mysqli_prepare(
        $conn,
        'INSERT INTO detail_pesanan (id_pesanan, id_menu, qty, subtotal, catatan)
         VALUES (?, ?, ?, ?, ?)'
    );
    $updateStock = mysqli_prepare(
        $conn,
        "UPDATE menu
         SET stok = stok - ?
         WHERE id_menu = ? AND status = 'tersedia' AND stok >= ?"
    );
    if (!$insertDetail || !$updateStock) {
        throw new RuntimeException('Detail pesanan gagal disiapkan.');
    }

    foreach ($items as $item) {
        $itemMenuId = $item['id_menu'];
        $quantity = $item['qty'];
        $itemSubtotal = $item['subtotal'];
        $note = $item['catatan'];

        mysqli_stmt_bind_param($insertDetail, 'iiiis', $orderId, $itemMenuId, $quantity, $itemSubtotal, $note);
        if (!mysqli_stmt_execute($insertDetail)) {
            throw new RuntimeException('Detail pesanan gagal disimpan.');
        }
    }
    mysqli_stmt_close($insertDetail);

    foreach ($requestedQuantities as $menuId => $quantity) {
        mysqli_stmt_bind_param($updateStock, 'iii', $quantity, $menuId, $quantity);
        if (!mysqli_stmt_execute($updateStock) || mysqli_stmt_affected_rows($updateStock) !== 1) {
            throw new DomainException('Stok berubah saat checkout. Silakan periksa keranjang.');
        }
    }
    mysqli_stmt_close($updateStock);

    if ($promoId > 0) {
        $recordUsage = mysqli_prepare(
            $conn,
            'INSERT INTO promo_pemakaian (id_promo, id_pesanan) VALUES (?, ?)'
        );
        $incrementUsage = mysqli_prepare(
            $conn,
            'UPDATE promo SET jumlah_penggunaan = jumlah_penggunaan + 1 WHERE id_promo = ?'
        );
        if (!$recordUsage || !$incrementUsage) {
            throw new RuntimeException('Penggunaan promo gagal disimpan.');
        }
        mysqli_stmt_bind_param($recordUsage, 'ii', $promoId, $orderId);
        if (!mysqli_stmt_execute($recordUsage)) {
            throw new RuntimeException('Penggunaan promo gagal disimpan.');
        }
        mysqli_stmt_bind_param($incrementUsage, 'i', $promoId);
        if (!mysqli_stmt_execute($incrementUsage)) {
            throw new RuntimeException('Penggunaan promo gagal diperbarui.');
        }
        mysqli_stmt_close($recordUsage);
        mysqli_stmt_close($incrementUsage);
    }

    if (!mysqli_commit($conn)) {
        throw new RuntimeException('Pesanan gagal diselesaikan.');
    }

    $_SESSION['nama_pemesan'] = $nama;
    $_SESSION['antrian'] = [
        'nomor' => $orderId,
        'nama' => $nama,
        'subtotal' => $subtotal,
        'diskon' => $discount,
        'total' => $total,
        'payment_method' => $paymentMethod,
        'payment_status' => $paymentStatus,
        'status' => $orderStatus,
        'items' => $items
    ];
    unset($_SESSION['keranjang']);

    echo json_encode([
        'status' => 'success',
        'antrian' => $orderId,
        'subtotal' => $subtotal,
        'diskon' => $discount,
        'total' => $total,
        'payment_method' => $paymentMethod,
        'payment_status' => $paymentStatus
    ]);
} catch (DomainException $exception) {
    mysqli_rollback($conn);
    $respond('error', $exception->getMessage(), 400);
} catch (Throwable $exception) {
    mysqli_rollback($conn);
    error_log('Checkout transaction failed: ' . $exception->getMessage());
    $respond('error', 'Checkout gagal karena kesalahan sistem. Silakan coba lagi.', 500);
}

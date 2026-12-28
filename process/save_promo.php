<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireRole(['admin']);
requireAdminPostAndCsrf();

$actionInput = $_POST['action'] ?? '';
$action = is_string($actionInput) ? $actionInput : '';

if ($action === 'toggle') {
    $promoId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($promoId === false || $promoId < 1) {
        header('Location: ../admin/promos.php?error=data');
        exit;
    }

    $toggle = mysqli_prepare($conn, 'UPDATE promo SET aktif = 1 - aktif WHERE id_promo = ?');
    if (!$toggle) {
        error_log('Promo toggle query could not be prepared: ' . mysqli_error($conn));
        header('Location: ../admin/promos.php?error=save');
        exit;
    }
    mysqli_stmt_bind_param($toggle, 'i', $promoId);
    $saved = mysqli_stmt_execute($toggle);
    $affectedRows = mysqli_stmt_affected_rows($toggle);
    if (!$saved) {
        error_log('Promo toggle failed: ' . mysqli_stmt_error($toggle));
    }
    mysqli_stmt_close($toggle);

    header('Location: ../admin/promos.php?' . ($saved && $affectedRows === 1 ? 'success=1' : 'error=save'));
    exit;
}

if ($action !== 'create') {
    header('Location: ../admin/promos.php?error=data');
    exit;
}

$codeInput = $_POST['kode'] ?? '';
$typeInput = $_POST['tipe_diskon'] ?? '';
$code = is_string($codeInput) ? strtoupper(trim($codeInput)) : '';
$discountType = is_string($typeInput) ? $typeInput : '';
$discountValue = filter_var($_POST['nilai_diskon'] ?? null, FILTER_VALIDATE_INT);
$minimumSpend = filter_var($_POST['minimal_belanja'] ?? null, FILTER_VALIDATE_INT);
$maxDiscountInput = $_POST['maksimal_diskon'] ?? '';
$usageLimitInput = $_POST['batas_penggunaan'] ?? '';
$maximumDiscount = $maxDiscountInput === '' ? null : filter_var($maxDiscountInput, FILTER_VALIDATE_INT);
$usageLimit = $usageLimitInput === '' ? null : filter_var($usageLimitInput, FILTER_VALIDATE_INT);
$startInput = $_POST['mulai_pada'] ?? '';
$endInput = $_POST['berakhir_pada'] ?? '';
$start = is_string($startInput) ? DateTime::createFromFormat('!Y-m-d\TH:i', $startInput) : false;
$end = is_string($endInput) ? DateTime::createFromFormat('!Y-m-d\TH:i', $endInput) : false;

$validDiscount = $discountValue !== false
    && $discountValue > 0
    && ($discountType !== 'persen' || $discountValue <= 100)
    && in_array($discountType, ['persen', 'nominal'], true);
$validOptionalLimits = ($maximumDiscount === null || ($maximumDiscount !== false && $maximumDiscount > 0))
    && ($usageLimit === null || ($usageLimit !== false && $usageLimit > 0));
$validDates = $start instanceof DateTime
    && $end instanceof DateTime
    && $start < $end;

if (
    preg_match('/^[A-Z0-9_-]{3,50}$/D', $code) !== 1
    || !$validDiscount
    || $minimumSpend === false
    || $minimumSpend < 0
    || !$validOptionalLimits
    || !$validDates
) {
    header('Location: ../admin/promos.php?error=data');
    exit;
}

$startAt = $start->format('Y-m-d H:i:s');
$endAt = $end->format('Y-m-d H:i:s');
$createdBy = (int) ($_SESSION['id_user'] ?? 0);
$insert = mysqli_prepare(
    $conn,
    'INSERT INTO promo (
        kode, tipe_diskon, nilai_diskon, minimal_belanja, maksimal_diskon,
        mulai_pada, berakhir_pada, batas_penggunaan, dibuat_oleh
     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
if (!$insert) {
    error_log('Promo insert could not be prepared: ' . mysqli_error($conn));
    header('Location: ../admin/promos.php?error=save');
    exit;
}

mysqli_stmt_bind_param(
    $insert,
    'ssiiissii',
    $code,
    $discountType,
    $discountValue,
    $minimumSpend,
    $maximumDiscount,
    $startAt,
    $endAt,
    $usageLimit,
    $createdBy
);
$saved = mysqli_stmt_execute($insert);
$errorCode = mysqli_stmt_errno($insert);
if (!$saved) {
    error_log('Promo insert failed: ' . mysqli_stmt_error($insert));
}
mysqli_stmt_close($insert);

header('Location: ../admin/promos.php?' . ($saved ? 'success=1' : ($errorCode === 1062 ? 'error=duplicate' : 'error=save')));
exit;

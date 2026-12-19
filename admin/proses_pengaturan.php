<?php

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireAdminPostAndCsrf();

$id_user = (int) ($_SESSION['id_user'] ?? 0);
if ($id_user < 1) {
    header('Location: login.php');
    exit;
}

if (isset($_POST['simpan_profil'])) {
    $usernameInput = $_POST['username'] ?? '';
    $nameInput = $_POST['nama_lengkap'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $nama_lengkap = is_string($nameInput) ? trim($nameInput) : '';

    if ($username === '' || $nama_lengkap === '') {
        header('Location: pengaturan.php?error=profil');
        exit;
    }

    $escapedUsername = mysqli_real_escape_string($conn, $username);
    $escapedName = mysqli_real_escape_string($conn, $nama_lengkap);
    $duplicate = mysqli_query($conn, "
        SELECT id_user
        FROM users
        WHERE username='$escapedUsername'
        AND id_user<>'$id_user'
        LIMIT 1
    ");
    if (!$duplicate || mysqli_num_rows($duplicate) > 0) {
        header('Location: pengaturan.php?error=username');
        exit;
    }

    $newPhotoPath = null;
    $photoName = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if (
            $_FILES['foto']['error'] !== UPLOAD_ERR_OK
            || $_FILES['foto']['size'] > 5 * 1024 * 1024
        ) {
            header('Location: pengaturan.php?error=foto');
            exit;
        }

        $imageInfo = getimagesize($_FILES['foto']['tmp_name']);
        $imageMime = $imageInfo['mime'] ?? '';
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        if (!$imageInfo || !isset($extensions[$imageMime])) {
            header('Location: pengaturan.php?error=foto');
            exit;
        }

        $uploadDirectory = __DIR__ . '/../assets/uploads/profil';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
            header('Location: pengaturan.php?error=upload');
            exit;
        }

        $photoName = bin2hex(random_bytes(8)) . '.' . $extensions[$imageMime];
        $newPhotoPath = $uploadDirectory . '/' . $photoName;
        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $newPhotoPath)) {
            header('Location: pengaturan.php?error=upload');
            exit;
        }
    }

    $photoSql = $photoName === null ? '' : ", foto='$photoName'";
    $saved = mysqli_query($conn, "
        UPDATE users
        SET username='$escapedUsername',
            nama_lengkap='$escapedName'
            $photoSql
        WHERE id_user='$id_user'
    ");

    if (!$saved) {
        if ($newPhotoPath !== null) {
            unlink($newPhotoPath);
        }
        header('Location: pengaturan.php?error=simpan');
        exit;
    }

    $_SESSION['username'] = $username;
    $_SESSION['nama_lengkap'] = $nama_lengkap;
    header('Location: pengaturan.php?success=profil');
    exit;
}

if (isset($_POST['ubah_password'])) {
    $currentInput = $_POST['password_lama'] ?? '';
    $newInput = $_POST['password_baru'] ?? '';
    $confirmInput = $_POST['konfirmasi_password'] ?? '';
    if (
        !is_string($currentInput)
        || !is_string($newInput)
        || !is_string($confirmInput)
        || strlen($newInput) < 8
        || $newInput !== $confirmInput
    ) {
        header('Location: pengaturan.php?error=password');
        exit;
    }

    $userQuery = mysqli_prepare($conn, "
        SELECT password
        FROM users
        WHERE id_user=?
        LIMIT 1
    ");
    if (!$userQuery) {
        http_response_code(500);
        exit('Pemeriksaan password gagal. Silakan coba lagi.');
    }

    mysqli_stmt_bind_param($userQuery, 'i', $id_user);
    if (!mysqli_stmt_execute($userQuery)) {
        mysqli_stmt_close($userQuery);
        http_response_code(500);
        exit('Pemeriksaan password gagal. Silakan coba lagi.');
    }

    mysqli_stmt_bind_result($userQuery, $storedPassword);
    $userFound = mysqli_stmt_fetch($userQuery);
    mysqli_stmt_close($userQuery);

    $isLegacyHash = $userFound
        && preg_match('/^[a-f0-9]{32}$/i', $storedPassword) === 1;
    $currentPasswordIsValid = $userFound && (
        ($isLegacyHash && hash_equals(strtolower($storedPassword), md5($currentInput)))
        || (!$isLegacyHash && password_verify($currentInput, $storedPassword))
    );

    if (!$currentPasswordIsValid) {
        header('Location: pengaturan.php?error=password_lama');
        exit;
    }

    $newPassword = password_hash($newInput, PASSWORD_DEFAULT);
    if (!$newPassword) {
        http_response_code(500);
        exit('Password baru gagal diamankan. Silakan coba lagi.');
    }

    $updateQuery = mysqli_prepare($conn, "
        UPDATE users
        SET password=?
        WHERE id_user=?
    ");
    if (!$updateQuery) {
        http_response_code(500);
        exit('Password gagal diperbarui. Silakan coba lagi.');
    }

    mysqli_stmt_bind_param($updateQuery, 'si', $newPassword, $id_user);
    $updated = mysqli_stmt_execute($updateQuery);
    mysqli_stmt_close($updateQuery);

    if (!$updated) {
        header('Location: pengaturan.php?error=simpan_password');
        exit;
    }

    header('Location: pengaturan.php?success=password');
    exit;
}

header('Location: pengaturan.php?error=aksi');
exit;

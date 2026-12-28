<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

$expectedToken = $_SESSION['_login_csrf_token'] ?? '';
$submittedToken = $_POST['_csrf_token'] ?? '';
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST'
    || !is_string($expectedToken)
    || $expectedToken === ''
    || !is_string($submittedToken)
    || !hash_equals($expectedToken, $submittedToken)
    || !isset($_POST['username'], $_POST['password'])
    || !is_string($_POST['username'])
    || !is_string($_POST['password'])
) {
    header("Location: login.php?error=1");
    exit;
}

$username = trim($_POST['username']);
$password = $_POST['password'];

$query = mysqli_prepare(
    $conn,
    'SELECT id_user, username, nama_lengkap, role, password
     FROM users
     WHERE username = ?
     LIMIT 1'
);

if (!$query) {
    http_response_code(500);
    exit('Login gagal diproses. Silakan coba lagi.');
}

mysqli_stmt_bind_param($query, 's', $username);
if (!mysqli_stmt_execute($query)) {
    mysqli_stmt_close($query);
    http_response_code(500);
    exit('Login gagal diproses. Silakan coba lagi.');
}

mysqli_stmt_bind_result(
    $query,
    $userId,
    $storedUsername,
    $fullName,
    $role,
    $storedPassword
);
$userFound = mysqli_stmt_fetch($query);
mysqli_stmt_close($query);

$isLegacyHash = $userFound
    && preg_match('/^[a-f0-9]{32}$/i', $storedPassword) === 1;
$passwordIsValid = $userFound
    && is_string($role)
    && in_array(strtolower(trim($role)), ['admin', 'kasir', 'dapur'], true)
    && (
    ($isLegacyHash && hash_equals(strtolower($storedPassword), md5($password)))
    || (!$isLegacyHash && password_verify($password, $storedPassword))
    );

if (!$passwordIsValid) {
    header('Location: login.php?error=1');
    exit;
}

if ($isLegacyHash || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
    $newPasswordHash = password_hash($password, PASSWORD_DEFAULT);
    $upgrade = mysqli_prepare(
        $conn,
        'UPDATE users SET password = ? WHERE id_user = ?'
    );

    if (!$newPasswordHash || !$upgrade) {
        http_response_code(500);
        exit('Peningkatan keamanan akun gagal. Silakan hubungi administrator.');
    }

    mysqli_stmt_bind_param($upgrade, 'si', $newPasswordHash, $userId);
    $upgradeSucceeded = mysqli_stmt_execute($upgrade);
    mysqli_stmt_close($upgrade);

    if (!$upgradeSucceeded) {
        http_response_code(500);
        exit('Peningkatan keamanan akun gagal. Silakan hubungi administrator.');
    }
}

session_regenerate_id(true);
unset($_SESSION['_csrf_token']);
unset($_SESSION['_login_csrf_token']);
$_SESSION['login'] = true;
$_SESSION['id_user'] = $userId;
$_SESSION['username'] = $storedUsername;
$_SESSION['nama_lengkap'] = $fullName;
$_SESSION['role'] = strtolower(trim($role));

header('Location: ' . ($_SESSION['role'] === 'dapur' ? 'pesanan.php' : 'index.php'));
exit;
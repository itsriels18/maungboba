<?php

require_once __DIR__ . '/../admin/auth.php';
require_once __DIR__ . '/../config/koneksi.php';
requireRole(['admin']);
requireAdminPostAndCsrf();

$nameInput = $_POST['nama_lengkap'] ?? '';
$usernameInput = $_POST['username'] ?? '';
$passwordInput = $_POST['password'] ?? '';
$roleInput = $_POST['role'] ?? '';
$name = is_string($nameInput) ? trim($nameInput) : '';
$username = is_string($usernameInput) ? trim($usernameInput) : '';
$password = is_string($passwordInput) ? $passwordInput : '';
$role = is_string($roleInput) ? strtolower(trim($roleInput)) : '';

if (
    $name === ''
    || strlen($name) > 100
    || $username === ''
    || strlen($username) > 80
    || $password === ''
    || strlen($password) < 8
    || !in_array($role, ['admin', 'kasir', 'dapur'], true)
) {
    header('Location: ../admin/users.php?error=data');
    exit;
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    error_log('Unable to hash password for new user.');
    header('Location: ../admin/users.php?error=save');
    exit;
}

$query = mysqli_prepare(
    $conn,
    'INSERT INTO users (username, nama_lengkap, role, password) VALUES (?, ?, ?, ?)'
);
if (!$query) {
    error_log('User creation query could not be prepared: ' . mysqli_error($conn));
    header('Location: ../admin/users.php?error=save');
    exit;
}

mysqli_stmt_bind_param($query, 'ssss', $username, $name, $role, $passwordHash);
$saved = mysqli_stmt_execute($query);
$errorCode = mysqli_stmt_errno($query);
if (!$saved) {
    error_log('User creation failed: ' . mysqli_stmt_error($query));
}
mysqli_stmt_close($query);

if (!$saved) {
    header('Location: ../admin/users.php?error=' . ($errorCode === 1062 ? 'duplicate' : 'save'));
    exit;
}

header('Location: ../admin/users.php?success=1');
exit;

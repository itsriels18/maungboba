<?php
$appEnvironment = strtolower((string) (getenv('APP_ENV') ?: 'local'));
$dbHost = getenv('DB_HOST');
$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');
$dbName = getenv('DB_NAME');

if (
    $appEnvironment === 'production'
    && (
        $dbHost === false
        || trim($dbHost) === ''
        || $dbUser === false
        || trim($dbUser) === ''
        || $dbPassword === false
        || trim($dbPassword) === ''
        || $dbName === false
        || trim($dbName) === ''
        || strtolower(trim($dbUser)) === 'root'
    )
) {
    error_log('Database configuration is incomplete or unsafe for production.');
    http_response_code(500);
    exit('Konfigurasi database belum aman.');
}

$conn = mysqli_connect(
    $dbHost !== false && $dbHost !== '' ? $dbHost : 'localhost',
    $dbUser !== false && $dbUser !== '' ? $dbUser : 'root',
    $dbPassword !== false ? $dbPassword : '',
    $dbName !== false && $dbName !== '' ? $dbName : 'maung_boba_fiks'
);

if (!$conn) {
    error_log('Database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Koneksi database gagal.');
}

if (!mysqli_set_charset($conn, 'utf8mb4')) {
    error_log('Unable to set database connection charset to utf8mb4.');
    http_response_code(500);
    exit('Koneksi database gagal dikonfigurasi.');
}


<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'samesite' => 'Lax'
    ]);
    session_start();
}

function adminIsAuthenticated(): bool
{
    return ($_SESSION['login'] ?? false) === true
        && is_string($_SESSION['role'] ?? null)
        && in_array(strtolower(trim($_SESSION['role'])), ['admin', 'kasir', 'dapur'], true);
}

function requireAdminAuth(): void
{
    if (adminIsAuthenticated()) {
        $role = strtolower(trim((string) $_SESSION['role']));
        $pageRoles = [
            'index.php' => ['admin', 'kasir'],
            'pesanan.php' => ['admin', 'kasir', 'dapur'],
            'laporan.php' => ['admin', 'kasir'],
            'laporan_excel.php' => ['admin', 'kasir'],
            'laporan_pdf.php' => ['admin', 'kasir'],
            'cek_pesanan.php' => ['admin', 'kasir', 'dapur'],
            'update_status.php' => ['admin', 'dapur'],
            'update_payment.php' => ['admin', 'kasir'],
            'cancel_order.php' => ['admin', 'kasir'],
            'save_promo.php' => ['admin'],
            'users.php' => ['admin'],
            'save_user.php' => ['admin']
        ];
        $page = basename(str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '')));
        $allowedRoles = $pageRoles[$page] ?? ['admin'];
        if (in_array($role, $allowedRoles, true)) {
            return;
        }

        http_response_code(403);
        exit('Anda tidak memiliki akses ke halaman ini.');
    }

    header('Location: ../admin/login.php');
    exit;
}

function requireRole(array $roles): void
{
    if (!adminIsAuthenticated()) {
        http_response_code(401);
        exit('Sesi login tidak valid.');
    }

    $role = strtolower(trim((string) $_SESSION['role']));
    if (!in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk melakukan tindakan ini.');
    }
}

function adminCsrfToken(): string
{
    if (!is_string($_SESSION['_csrf_token'] ?? null) || $_SESSION['_csrf_token'] === '') {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function requireAdminPostAndCsrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Metode permintaan tidak diizinkan.');
    }

    $expectedToken = $_SESSION['_csrf_token'] ?? '';
    $submittedToken = $_POST['_csrf_token'] ?? '';
    if (
        !is_string($expectedToken)
        || $expectedToken === ''
        || !is_string($submittedToken)
        || !hash_equals($expectedToken, $submittedToken)
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

requireAdminAuth();


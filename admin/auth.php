<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function adminIsAuthenticated(): bool
{
    return ($_SESSION['login'] ?? false) === true
        && is_string($_SESSION['role'] ?? null)
        && strtolower(trim($_SESSION['role'])) === 'admin';
}

function requireAdminAuth(): void
{
    if (adminIsAuthenticated()) {
        return;
    }

    header('Location: ../admin/login.php');
    exit;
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


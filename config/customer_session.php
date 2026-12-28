<?php

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'samesite' => 'Lax'
    ]);
    session_start();
}

function customerCsrfToken(): string
{
    if (!is_string($_SESSION['_customer_csrf_token'] ?? null) || $_SESSION['_customer_csrf_token'] === '') {
        $_SESSION['_customer_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_customer_csrf_token'];
}

function customerCsrfIsValid(): bool
{
    $expectedToken = $_SESSION['_customer_csrf_token'] ?? '';
    $submittedToken = $_POST['_csrf_token'] ?? '';
    return is_string($expectedToken)
        && $expectedToken !== ''
        && is_string($submittedToken)
        && hash_equals($expectedToken, $submittedToken);
}

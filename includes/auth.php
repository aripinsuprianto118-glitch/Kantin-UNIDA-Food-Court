<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrf_token(), (string)$token)) {
        http_response_code(403);
        die('Permintaan tidak valid (CSRF token tidak cocok). Silakan muat ulang halaman.');
    }
}

function require_login(string $loginPath = '../index.php'): void
{
    if (empty($_SESSION['user_id']) || empty($_SESSION['role'])) {
        header('Location: ' . $loginPath);
        exit;
    }
}

function require_role(string $expectedRole, string $loginPath = '../index.php'): void
{
    require_login($loginPath);
    if ($_SESSION['role'] !== $expectedRole) {
        $target = $_SESSION['role'] === 'admin'
            ? '../admin/dashboard.php'
            : '../kasir/dashboard.php';
        header('Location: ' . $target);
        exit;
    }
}

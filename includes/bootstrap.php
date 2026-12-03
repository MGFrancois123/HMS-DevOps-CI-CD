<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function hms_escape(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function hms_csrf_token(): string
{
    if (empty($_SESSION['hms_csrf'])) {
        $_SESSION['hms_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['hms_csrf'];
}

function hms_verify_csrf(): void
{
    $token = (string) ($_POST['csrf_token'] ?? '');
    if ($token === '' || !hash_equals(hms_csrf_token(), $token)) {
        http_response_code(400);
        exit('Invalid form token. Reload the page and try again.');
    }
}

function hms_require_login(): void
{
    if (empty($_SESSION['hms_admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function hms_flash(string $type, string $message): void
{
    $_SESSION['hms_flash'] = ['type' => $type, 'message' => $message];
}

function hms_take_flash(): ?array
{
    $flash = $_SESSION['hms_flash'] ?? null;
    unset($_SESSION['hms_flash']);
    return is_array($flash) ? $flash : null;
}

function hms_positive_int(mixed $value): ?int
{
    $validated = filter_var($value, FILTER_VALIDATE_INT);
    return $validated !== false && $validated > 0 ? $validated : null;
}

function hms_is_expired(?string $date): bool
{
    return $date !== null && $date !== '' && $date < date('Y-m-d');
}

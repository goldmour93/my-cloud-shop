<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_name('MYSHOPSESSID');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

function admin_expired(array $proof, int $now): bool
{
    $last = (int)($proof['last'] ?? 0);
    return $last <= 0 || $now < $last || $now - $last >= 900;
}

// Background tracking polls must not keep an unattended administrator signed in.
unset($_SESSION['shop_admin']);
if (isset($_SESSION['admin_proof']) && admin_expired($_SESSION['admin_proof'], time())) {
    $_SESSION = [];
    session_regenerate_id(true);
    security_event('admin_idle_timeout');
    message('Administrator session expired. Please sign in again.');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        security_event('csrf_rejected');
        http_response_code(403);
        exit('Invalid or expired form token.');
    }
}

function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function message(string $text): void
{
    $_SESSION['shop_message'] = $text;
}

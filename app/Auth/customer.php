<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

/* Accounts created via Google OIDC can have a NULL password_hash.
 */
function normalize_email(string $email): string
{
    return strtolower(trim($email));
}

function customer(): ?array
{
    $id = (int) ($_SESSION['customer_id'] ?? 0);
    if ($id < 1 || !($_SESSION['customer_authenticated'] ?? false)) {
        return null;
    }
    $result = rows(sql(
        'SELECT id, name, email, password_hash, google_subject, mfa_enabled, mfa_secret,
                mfa_last_counter, login_failures,
                CASE WHEN locked_until > SYSUTCDATETIME() THEN 1 ELSE 0 END AS is_locked
         FROM dbo.customer_accounts WHERE id = ?', [$id]
    ));
    if (!$result) {
        unset($_SESSION['customer_id'], $_SESSION['customer_authenticated']);
        return null;
    }
    return $result[0];
}

function require_customer(): array
{
    $user = customer();
    if ($user === null) {
        message('Sign in to access your account, wishlist and orders.');
        redirect_to('login.php');
    }
    return $user;
}

function complete_customer_login(int $id): void
{
    unset($_SESSION['admin_proof'], $_SESSION['google_oauth'], $_SESSION['csrf_token'],
          $_SESSION['mfa_setup_secret'], $_SESSION['mfa_setup_at'], $_SESSION['replacement_seed']);
    $oldKey = cart_key();
    session_regenerate_id(true);
    $_SESSION['customer_id'] = $id;
    $_SESSION['customer_authenticated'] = true;
    unset($_SESSION['pending_customer_id'], $_SESSION['pending_customer_at'], $_SESSION['mfa_failures']);
    $_SESSION['customer_authenticated_at'] = time();
    // Keep the basket across the session-ID regeneration, if it existed.
    $newKey = cart_key();
    if ($oldKey !== $newKey) {
        sql('UPDATE dbo.cart_items SET session_key = ? WHERE session_key = ?', [$newKey, $oldKey]);
    }
    sql('UPDATE dbo.customer_accounts SET login_failures = 0, locked_until = NULL WHERE id = ?', [$id]);
    finish_privacy_login($id, time());
    record_reader_event($id, 'signed_in');
    security_event('reader_signed_in');
}

function logout_customer(): void
{
    if (isset($_SESSION['admin_proof'])) security_event('admin_signed_out');
    $_SESSION = [];
    session_regenerate_id(true);
}

function safe_return(string $candidate): string
{
    return in_array($candidate, ['catalog.php','wishlist.php','orders.php','checkout.php'], true)
        ? $candidate : 'catalog.php';
}

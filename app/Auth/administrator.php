<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

// Called after primary authentication AND a successful, non-replayed TOTP.
function begin_admin_session(int $id, string $verifiedSeed): void
{
    $grant = admin_grant($id);
    if (!$grant || !hash_equals($verifiedSeed, (string)$grant['mfa_secret'])) return;
    audit_admin($id, 'admin_login');
    $_SESSION['admin_proof'] = [
        'id' => $id, 'grant' => $grant['grant_id'],
        'seed' => hash('sha256', $verifiedSeed), 'last' => time(),
    ];
}

function admin_grant(int $id): ?array
{
    return rows(sql('SELECT a.customer_id, CONVERT(varchar(36), a.grant_id) AS grant_id, c.mfa_secret
        FROM dbo.shop_administrators a JOIN dbo.customer_accounts c ON c.id=a.customer_id
        WHERE a.customer_id=? AND c.mfa_enabled=1 AND c.mfa_secret IS NOT NULL
          AND (c.locked_until IS NULL OR c.locked_until <= SYSUTCDATETIME())', [$id]))[0] ?? null;
}

function valid_admin_proof(array $proof, ?array $grant, int $id, int $now): bool
{
    return $grant !== null && $id > 0 && $id === (int)$grant['customer_id']
        && ($proof['id'] ?? null) === $id
        && ($proof['grant'] ?? null) === $grant['grant_id']
        && ($proof['seed'] ?? null) === hash('sha256', (string)$grant['mfa_secret'])
        && !admin_expired($proof, $now);
}

function require_admin(): int
{
    $id = (int)($_SESSION['customer_id'] ?? 0);
    if ($id < 1 || empty($_SESSION['customer_authenticated'])) {
        message('Sign in with your administrator account and authenticator to open Book admin.');
        redirect_to('login.php');
    }
    try {
        $valid = valid_admin_proof($_SESSION['admin_proof'] ?? [], admin_grant($id), $id, time());
    } catch (Throwable $error) {
        unavailable($error);
    }
    if (!$valid) {
        unset($_SESSION['admin_proof']);
        security_event('admin_access_denied');
        http_response_code(403);
        page_header('Administrator access required');
        echo '<p>Only authorised readers who signed in with an authenticator can use these tools. If access was just granted, sign out and back in.</p><a href="account.php">My account</a>';
        page_footer();
        exit;
    }
    $_SESSION['admin_proof']['last'] = time();
    return $id;
}

function audit_admin(int $id, string $event, ?int $target = null): void
{
    sql('INSERT INTO dbo.admin_audit(actor_id,event_name,target_id) VALUES(?,?,?)', [$id,$event,$target]);
}

function fresh_recovery_codes(): array
{
    $codes = [];
    for ($i=0; $i<8; $i++) {
        $codes[] = bin2hex(random_bytes(16));
    }
    return $codes;
}

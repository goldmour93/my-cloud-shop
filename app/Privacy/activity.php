<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

const READER_EVENTS = [
    'signed_in' => 'Signed in',
    'signed_out' => 'Signed out',
    'mfa_enabled' => 'Authenticator enabled',
    'mfa_disabled' => 'Authenticator disabled',
    'google_linked' => 'Google sign-in linked',
    'export_created' => 'Account export created',
];

// Best effort, outside the caller’s transaction. Never log request data or credentials.
function record_reader_event(int $id, string $event): void
{
    if ($id < 1 || !isset(READER_EVENTS[$event])) return;
    $started = false;
    try {
        if (!sqlsrv_begin_transaction(db())) throw new RuntimeException();
        $started = true;
        sql('INSERT INTO dbo.reader_activity(customer_id,event_name) VALUES(?,?)', [$id,$event]);
        sql('DELETE FROM dbo.reader_activity WHERE customer_id=? AND id NOT IN
             (SELECT TOP (20) id FROM dbo.reader_activity WHERE customer_id=? ORDER BY id DESC)', [$id,$id]);
        if (!sqlsrv_commit(db())) throw new RuntimeException();
    } catch (Throwable $e) {
        if ($started) sqlsrv_rollback(db());
        security_event('reader_activity_unavailable');
    }
}

function privacy_window(?array $ticket, int $id, int $now): bool
{
    $start = $ticket['time'] ?? null;
    return $id > 0 && ($ticket['id'] ?? null) === $id && is_int($start)
        && $start <= $now && $now - $start < 300;
}

function finish_privacy_login(int $id, int $now): void
{
    $pending = $_SESSION['privacy_pending'] ?? null;
    unset($_SESSION['privacy_pending'], $_SESSION['privacy_verified']);
    if (privacy_window($pending, $id, $now)) {
        $_SESSION['privacy_verified'] = ['id'=>$id, 'time'=>$now];
    }
}

function reader_destination(): string
{
    return isset($_SESSION['privacy_verified']) ? 'privacy_center.php' : 'account.php';
}

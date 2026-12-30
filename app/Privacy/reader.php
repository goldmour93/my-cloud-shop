<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

function reader_history(int $id): array
{
    return rows(sql('SELECT TOP (20) event_name, CONVERT(varchar(19),occurred_at,126) AS time_utc
        FROM dbo.reader_activity WHERE customer_id=? ORDER BY id DESC', [$id]));
}

// Every query is scoped to the authenticated account or the current basket.
// Explicit projections exclude authentication material, order access tokens and session keys.
function privacy_export(int $id): array
{
    require_privacy_proof($id, time());
    $queries = [
        'profile' => 'SELECT id,name,email,created_at,mfa_enabled,
            CASE WHEN google_subject IS NULL THEN 0 ELSE 1 END AS google_linked
            FROM dbo.customer_accounts WHERE id=?',
        'wishlist' => 'SELECT w.product_id,p.name,p.author,w.created_at FROM dbo.wishlist_items w
            JOIN dbo.products p ON p.id=w.product_id WHERE w.customer_id=?',
        'orders' => 'SELECT id,customer_name,customer_email,shipping_address,total,status,
            payment_method,payment_status,created_at FROM dbo.orders WHERE customer_id=?',
        'items' => 'SELECT i.order_id,i.product_id,i.sku,i.name,i.author,i.quantity,i.unit_price,i.line_total
            FROM dbo.order_items i JOIN dbo.orders o ON o.id=i.order_id WHERE o.customer_id=?',
        'tracking' => 'SELECT e.order_id,e.status,e.note,e.changed_at FROM dbo.order_status_events e
            JOIN dbo.orders o ON o.id=e.order_id WHERE o.customer_id=? ORDER BY e.id',
        'simulated_payments' => 'SELECT order_id,method,outcome,amount,created_at
            FROM dbo.payment_attempts WHERE customer_id=?',
    ];
    $data = ['exported_at'=>gmdate('c')];
    foreach ($queries as $key=>$query) {
        $data[$key] = rows(sql($query, [$id]));
    }
    if (count($data['profile']) !== 1) throw new RuntimeException();
    $data['profile'] = $data['profile'][0];
    $data['current_basket'] = rows(sql('SELECT c.product_id,p.name,c.quantity,c.updated_at FROM dbo.cart_items c
        JOIN dbo.products p ON p.id=c.product_id WHERE c.session_key=?', [cart_key()]));
    $data['security_activity'] = reader_history($id);
    array_walk_recursive($data, static function (&$value): void {
        if ($value instanceof DateTimeInterface) $value = $value->format('Y-m-d H:i:s.u');
    });
    return $data;
}

function require_privacy_proof(int $id, int $now): void
{
    if (empty($_SESSION['customer_authenticated']) || (int)($_SESSION['customer_id'] ?? 0) !== $id
        || !privacy_window($_SESSION['privacy_verified'] ?? null, $id, $now)) {
        throw new DomainException('Sign in again from Privacy centre to continue.');
    }
}

function erase_reader(int $id, string $confirmation): void
{
    require_privacy_proof($id, time());
    if ($confirmation !== 'DELETE') throw new DomainException('Type DELETE to confirm.');
    if (!sqlsrv_begin_transaction(db())) throw new RuntimeException();
    try {
        // Serialize changes with checkout and concurrent role grants. Never remove an administrator.
        $eligible = rows(sql('SELECT id FROM dbo.customer_accounts WITH (XLOCK,HOLDLOCK)
            WHERE id=? AND (locked_until IS NULL OR locked_until<=SYSUTCDATETIME())
              AND NOT EXISTS (SELECT 1 FROM dbo.shop_administrators WITH (UPDLOCK,HOLDLOCK)
                              WHERE customer_id=customer_accounts.id)', [$id]));
        if (count($eligible) !== 1) throw new DomainException('This account cannot be deleted here.');
        // Lock all owned orders first, including those without a tracking event.
        rows(sql('SELECT id FROM dbo.orders WITH (XLOCK,HOLDLOCK) WHERE customer_id=?', [$id]));
        sql("UPDATE e SET note=N'' FROM dbo.order_status_events e
             JOIN dbo.orders o WITH (UPDLOCK,HOLDLOCK) ON o.id=e.order_id WHERE o.customer_id=?", [$id]);
        sql("UPDATE dbo.orders SET customer_id=NULL, customer_name=N'Deleted reader',
             customer_email=N'', shipping_address=N'', public_token=CONVERT(char(32),CRYPT_GEN_RANDOM(16),2)
             WHERE customer_id=?", [$id]);
        sql('DELETE FROM dbo.payment_attempts WHERE customer_id=?', [$id]);
        sql('DELETE FROM dbo.cart_items WHERE session_key=?', [cart_key()]);
        // Foreign keys cascade to wishlist_items and reader_activity.
        $deleted = sql('DELETE FROM dbo.customer_accounts WHERE id=?', [$id]);
        if (sqlsrv_rows_affected($deleted) !== 1 || !sqlsrv_commit(db())) throw new RuntimeException();
    } catch (Throwable $e) {
        sqlsrv_rollback(db());
        throw $e;
    }
}

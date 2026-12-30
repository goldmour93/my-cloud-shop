<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once APP_ROOT . '/Auth/administrator.php';
$actor = require_admin();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_post_csrf();
    $id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $next = (string) ($_POST['status'] ?? '');
    $note = trim((string) ($_POST['note'] ?? ''));
    if ($id === false || $id === null || strlen($note) > 250) {
        message('Invalid order change or note.');
        redirect_to('admin_orders.php');
    }
    $started = false;
    try {
        if (!sqlsrv_begin_transaction(db())) throw new RuntimeException('Could not start status change.');
        $started = true;
        $rows = rows(sql('SELECT status, customer_id FROM dbo.orders WITH (UPDLOCK, HOLDLOCK) WHERE id = ?', [$id]));
        if (!$rows || !in_array($next, status_next((string)$rows[0]['status']), true)) {
            throw new DomainException('Only the next valid delivery status is permitted.');
        }
        $stmt = sql('UPDATE dbo.orders SET status = ? WHERE id = ? AND status = ?',
                    [$next,$id,$rows[0]['status']]);
        $changed = sqlsrv_rows_affected($stmt);
        sqlsrv_free_stmt($stmt);
        if ($changed !== 1) throw new DomainException('Order changed; refresh and try again.');
        sql('INSERT INTO dbo.order_status_events(order_id,status,note) VALUES(?,?,?)',
            [$id,$next,$rows[0]['customer_id'] !== null && $note !== '' ? $note : 'Updated by book administrator']);
        audit_admin($actor, 'order_' . $next, (int)$id);
        if (!sqlsrv_commit(db())) throw new RuntimeException('Could not save delivery status.');
        $started = false;
        message('Order tracking status updated.');
    } catch (Throwable $e) {
        if ($started) sqlsrv_rollback(db());
        if ($e instanceof DomainException) message($e->getMessage());
        else {
            error_log('Admin delivery tracking error: ' . $e->getMessage());
            message('Order could not be updated.');
        }
    }
    redirect_to('admin_orders.php');
}
try {
    $orders = rows(sql('SELECT TOP (100) id, customer_name, customer_email, total, status,
                              payment_status, created_at FROM dbo.orders ORDER BY id DESC'));
} catch (Throwable $e) {
    unavailable($e);
}

require APP_ROOT . '/Views/Admin/admin_orders.php';

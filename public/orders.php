<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
$user = require_customer();
$requestedToken = (string) ($_GET['order'] ?? '');
try {
    if ($requestedToken !== '') {
        $orders = rows(sql(
            'SELECT id, public_token, customer_name, customer_email, shipping_address,
                    total, status, payment_status, payment_method, created_at
             FROM dbo.orders WHERE public_token = ? AND customer_id = ?',
            [$requestedToken, (int) $user['id']]
        ));
        $order = $orders[0] ?? null;
        $items = $order ? rows(sql(
            'SELECT sku, name, author, quantity, unit_price, line_total
             FROM dbo.order_items WHERE order_id = ? ORDER BY id', [(int)$order['id']]
        )) : [];
        $events = $order ? rows(sql(
            'SELECT status, note, changed_at FROM dbo.order_status_events
             WHERE order_id = ? ORDER BY changed_at, id', [(int)$order['id']]
        )) : [];
    } else {
        $orders = rows(sql(
            'SELECT TOP (100) id, public_token, total, status,
                    payment_status, payment_method, created_at
             FROM dbo.orders WHERE customer_id = ? ORDER BY created_at DESC, id DESC',
            [(int)$user['id']]
        ));
    }
} catch (Throwable $e) {
    unavailable($e);
}
if ($requestedToken !== '' && !$order) http_response_code(404);

require APP_ROOT . '/Views/Store/orders.php';

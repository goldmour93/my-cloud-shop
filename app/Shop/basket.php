<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

function cart_lines(): array
{
    return rows(sql(
        'SELECT c.product_id, c.quantity, p.sku, p.name, p.author, p.genre, p.book_format, p.price, p.stock, p.is_active
         FROM dbo.cart_items AS c
         INNER JOIN dbo.products AS p ON p.id = c.product_id
         WHERE c.session_key = ? ORDER BY p.name',
        [cart_key()]
    ));
}

function cart_key(): string
{
    return hash('sha256', session_id());
}

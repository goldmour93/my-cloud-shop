<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    try {
        if ($productId === false || !in_array($action, ['add', 'update', 'remove'], true)) {
            throw new DomainException('Invalid cart request.');
        }
        if ($action === 'remove') {
            sql('DELETE FROM dbo.cart_items WHERE session_key = ? AND product_id = ?', [cart_key(), $productId]);
            message('Item removed from your cart.');
        } else {
            $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
            if ($quantity === false) {
                throw new DomainException('Quantity must be between 1 and 1,000.');
            }
            $products = rows(sql('SELECT id, stock, is_active FROM dbo.products WHERE id = ?', [$productId]));
            if (!$products || !(bool) $products[0]['is_active']) {
                throw new DomainException('This product is no longer available.');
            }
            $existing = rows(sql('SELECT quantity FROM dbo.cart_items WHERE session_key = ? AND product_id = ?', [cart_key(), $productId]));
            $current = $existing ? (int) $existing[0]['quantity'] : 0;
            $desired = $action === 'add' ? $current + $quantity : $quantity;
            if ($desired > (int) $products[0]['stock'] || $desired > 1000) {
                throw new DomainException('Not enough copies available for that quantity.');
            }
            if ($existing) {
                sql('UPDATE dbo.cart_items SET quantity = ?, updated_at = SYSUTCDATETIME() WHERE session_key = ? AND product_id = ?', [$desired, cart_key(), $productId]);
            } else {
                sql('INSERT INTO dbo.cart_items (session_key, product_id, quantity) VALUES (?, ?, ?)', [cart_key(), $productId, $desired]);
            }
            message('Cart updated.');
        }
    } catch (DomainException $e) {
        message($e->getMessage());
    } catch (Throwable $e) {
        error_log('MyShop cart: ' . $e->getMessage());
        message('Could not update your cart. Check the database configuration and try again.');
    }
    redirect_to('cart.php');
}

try {
    $items = cart_lines();
} catch (Throwable $e) {
    unavailable($e);
}
$total = 0;

require APP_ROOT . '/Views/Store/cart.php';

<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
$user = require_customer();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_post_csrf();
    $productId = filter_var($_POST['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = (string) ($_POST['action'] ?? '');
    $return = safe_return((string) ($_POST['return_to'] ?? 'wishlist.php'));
    if ($productId === false || !in_array($action, ['save','remove'], true)) {
        message('Invalid wishlist request.');
        redirect_to($return);
    }
    try {
        if ($action === 'remove') {
            sql('DELETE FROM dbo.wishlist_items WHERE customer_id = ? AND product_id = ?',
                [(int) $user['id'], $productId]);
            message('Removed from your wishlist.');
        } else {
            $product = rows(sql('SELECT id FROM dbo.products WHERE id = ? AND is_active = 1', [$productId]));
            if (!$product) {
                throw new DomainException('This book is not available to save.');
            }
            sql('IF NOT EXISTS(SELECT 1 FROM dbo.wishlist_items WHERE customer_id=? AND product_id=?)
                 INSERT INTO dbo.wishlist_items(customer_id,product_id) VALUES(?,?)',
                [(int) $user['id'],$productId,(int) $user['id'],$productId]);
            message('Book saved to your wishlist.');
        }
    } catch (DomainException $e) {
        message($e->getMessage());
    } catch (Throwable $e) {
        error_log('Wishlist error: ' . $e->getMessage());
        message('Wishlist could not be updated. Verify the Azure SQL migration.');
    }
    redirect_to($return);
}
try {
    $books = rows(sql('SELECT p.id, p.name, p.author, p.genre, p.cover_url, p.price,
                            p.stock, p.is_active
                       FROM dbo.wishlist_items w JOIN dbo.products p ON p.id = w.product_id
                       WHERE w.customer_id = ? ORDER BY w.created_at DESC', [(int) $user['id']]));
} catch (Throwable $e) {
    unavailable($e);
}

require APP_ROOT . '/Views/Account/wishlist.php';

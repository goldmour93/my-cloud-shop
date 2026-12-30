<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('Your book basket');
?>
<?php if (!$items): ?>
    <p>Your basket is empty.</p>
    <p><a class="btn" href="catalog.php">Browse more books</a></p>
<?php else: ?>
<div class="table-wrap">
<table>
<thead><tr><th>Product</th><th>Unit price</th><th>Quantity</th><th>Subtotal</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($items as $item):
    $unit = price_cents((string) $item['price']) ?? 0;
    $subtotal = $unit * (int) $item['quantity'];
    $total += $subtotal;
?>
<tr>
    <td><strong><?= h($item['name']) ?></strong><br><span class="muted">by <?= h($item['author']) ?> · <?= h($item['book_format']) ?> · <?= h($item['sku']) ?></span>
    <?php if (!(bool) $item['is_active'] || (int) $item['quantity'] > (int) $item['stock']): ?>
        <p class="error">Unavailable or insufficient stock. Update or remove this item.</p>
    <?php endif; ?>
    </td>
    <td><?= h(pounds($unit)) ?></td>
    <td><?= (int) $item['quantity'] ?></td>
    <td><?= h(pounds($subtotal)) ?></td>
    <td>
      <div class="row">
       <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
        <label class="muted" for="qty-<?= (int) $item['product_id'] ?>">Qty</label>
        <input id="qty-<?= (int) $item['product_id'] ?>" type="number" min="1" max="1000" name="quantity" value="<?= (int) $item['quantity'] ?>" required>
        <button type="submit">Update</button>
       </form>
       <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="remove">
        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
        <button type="submit" class="danger">Remove</button>
       </form>
      </div>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<p class="total">Total: <?= h(pounds($total)) ?></p>
<p class="row"><a class="btn secondary" href="catalog.php">Browse more books</a> <a class="btn" href="checkout.php">Checkout books</a></p>
<?php endif; ?>
<?php page_footer(); ?>

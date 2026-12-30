<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('My orders and delivery tracking');
?>
<p class="muted">Order tracking is a classroom simulation. Delivery states are changed by the book administrator,
   not by a real shipping company. Only your signed-in reader account can view its orders.</p>
<?php if ($requestedToken !== ''): ?>
  <?php if (!$order): ?>
    <p>Order not found for this account.</p>
  <?php else: ?>
    <section class="panel" id="order-tracking" data-order-token="<?= h($requestedToken) ?>">
      <h2>Order #<?= (int)$order['id'] ?></h2>
      <p>Recipient: <?= h($order['customer_name']) ?></p>
      <p>Fictional delivery address: <?= nl2br(h($order['shipping_address'])) ?></p>
      <p>Status: <strong id="order-status-live"><?= h(ucfirst((string)$order['status'])) ?></strong>
         · Payment: <strong><?= h((string)$order['payment_status']) ?></strong>
         · Method: <?= h(demo_payment_label((string)($order['payment_method'] ?? ''))) ?></p>
      <p class="total">Total: <?= h(pounds(price_cents((string)$order['total']) ?? 0)) ?></p>
      <div class="table-wrap"><table>
        <thead><tr><th>Book</th><th>Qty</th><th>Unit</th><th>Line total</th></tr></thead>
        <tbody><?php foreach ($items as $item): ?>
          <tr><td><?= h($item['name']) ?> — <?= h($item['author']) ?></td>
          <td><?= (int)$item['quantity'] ?></td>
          <td><?= h(pounds(price_cents((string)$item['unit_price']) ?? 0)) ?></td>
          <td><?= h(pounds(price_cents((string)$item['line_total']) ?? 0)) ?></td></tr>
        <?php endforeach; ?></tbody>
      </table></div>
      <h3>Order tracking timeline</h3>
      <p id="tracking-last-checked" class="muted">Checking for tracking updates…</p>
      <?php if (!$events): ?><p>Legacy order: initial status only.</p>
      <?php else: ?><ol id="tracking-list" class="timeline">
        <?php foreach ($events as $event): ?>
          <li><strong><?= h(ucfirst((string)$event['status'])) ?></strong>
            — <?= h((string)$event['note']) ?>
            <?php if ($event['changed_at'] instanceof DateTimeInterface): ?>
              <small><?= h($event['changed_at']->format('d M Y H:i')) ?> UTC</small>
            <?php endif; ?></li>
        <?php endforeach; ?>
      </ol><?php endif; ?>
    </section>
  <?php endif; ?>
<?php else: ?>
  <?php if (!$orders): ?>
    <div class="empty-state"><h2>No account orders yet</h2>
      <p>Previous guest-session demonstration orders are not automatically linked to reader accounts.</p>
      <a class="btn" href="catalog.php">Browse books</a></div>
  <?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Order</th><th>Total</th><th>Delivery</th><th>Payment</th><th>Track</th></tr></thead>
      <tbody><?php foreach ($orders as $o): ?>
        <tr><td>#<?= (int)$o['id'] ?></td>
        <td><?= h(pounds(price_cents((string)$o['total']) ?? 0)) ?></td>
        <td><?= h(ucfirst((string)$o['status'])) ?></td>
        <td><?= h((string)$o['payment_status']) ?></td>
        <td><a href="orders.php?order=<?= rawurlencode((string)$o['public_token']) ?>">View timeline</a></td></tr>
      <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
<?php endif; ?>
<p><a href="orders.php">Back to my orders</a></p>
<?php if ($requestedToken !== '' && !empty($order)): ?>
  <script defer src="assets/order_tracking.js"></script>
<?php endif; ?>
<?php page_footer(); ?>

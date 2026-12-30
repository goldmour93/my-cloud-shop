<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('Simulated checkout');
?>
<?php if (!$items): ?>
  <p>Your basket is empty. <a href="catalog.php">Browse books</a>.</p>
<?php else: ?>
<section class="panel form-width">
  <h2>Review your order</h2>
  <?php foreach ($items as $item): ?>
    <p><strong><?= h($item['name']) ?></strong> × <?= (int)$item['quantity'] ?>
       — <?= h(pounds((price_cents((string)$item['price']) ?? 0) * (int)$item['quantity'])) ?></p>
  <?php endforeach; ?>
  <p class="total">Total: <?= h(pounds($total)) ?></p>
  <p class="notice"><strong>Coursework simulation only.</strong> No money changes hands and nothing ships. Use fictional details only. Never enter a real address, card number or bank details.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label for="customer_name">Fictional recipient name</label>
    <input id="customer_name" name="customer_name" required maxlength="120" autocomplete="off" placeholder="Alex Reader">
    <p>Receipt account: <strong><?= h($user['email']) ?></strong></p>
    <label for="shipping_address">Fictional shipping address</label>
    <textarea id="shipping_address" name="shipping_address" rows="3" autocomplete="off" maxlength="500" required placeholder="123 Demo Street, Test City"></textarea>
    <label for="payment_method">Virtual payment method</label>
    <select id="payment_method" name="payment_method" required>
      <option value="demo_card">Simulated card</option>
      <option value="demo_wallet">Simulated digital wallet</option>
      <option value="demo_bank">Simulated bank transfer</option>
    </select>
    <label for="demo_outcome">Simulation outcome</label>
    <select id="demo_outcome" name="demo_outcome" required>
      <option value="approved">Approve virtual payment and place order</option>
      <option value="declined">Decline virtual payment (no order; stock unchanged)</option>
    </select>
    <button type="submit">Run checkout simulation</button>
  </form>
</section>
<?php endif; ?>
<?php page_footer(); ?>

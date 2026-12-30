<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('Manage simulated deliveries');
?>
<p><a href="admin.php">Back to book inventory</a></p>
<p class="notice">These delivery transitions are simulated and do not trigger shipping or real payment refunds.</p>
<div class="table-wrap"><table>
<thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th>Update</th></tr></thead>
<tbody><?php foreach ($orders as $order): ?>
<tr>
 <td>#<?= (int)$order['id'] ?></td>
 <td><?= h($order['customer_name']) ?><br><small><?= h($order['customer_email']) ?></small></td>
 <td><?= h(pounds(price_cents((string)$order['total']) ?? 0)) ?></td>
 <td><strong><?= h((string)$order['status']) ?></strong><br><small><?= h((string)$order['payment_status']) ?></small></td>
 <td>
 <?php $nextStates = status_next((string)$order['status']); ?>
 <?php if (!$nextStates): ?><span class="muted">Final state</span>
 <?php else: ?>
  <form method="post" class="admin-status-form">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
    <label for="state-<?= (int)$order['id'] ?>">Next status</label>
    <select id="state-<?= (int)$order['id'] ?>" name="status">
      <?php foreach ($nextStates as $candidate): ?>
        <option value="<?= h($candidate) ?>"><?= h(ucfirst($candidate)) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="note-<?= (int)$order['id'] ?>">Optional tracking note</label>
    <input id="note-<?= (int)$order['id'] ?>" name="note" maxlength="250">
    <button type="submit">Update order</button>
  </form>
 <?php endif; ?>
 </td>
</tr>
<?php endforeach; ?></tbody>
</table></div>
<?php page_footer(); ?>

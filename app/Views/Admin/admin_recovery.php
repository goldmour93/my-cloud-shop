<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('Administrator recovery codes');
?>
<section class="panel form-width">
<?php if ($codes): ?>
  <h2>Save these codes now</h2>
  <p>Store them privately offline. Each works once after your normal password or Google sign-in. Previous codes have expired. Leaving this page hides this list.</p>
  <ul><?php foreach ($codes as $value): ?><li><code><?= h($value) ?></code></li><?php endforeach; ?></ul>
<?php else: ?>
  <p>Replace all previous recovery codes. Wait until your authenticator displays a new code after sign-in.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label for="code">Fresh Starbound Books authenticator code</label>
    <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
    <button type="submit">Generate eight new recovery codes</button>
  </form>
<?php endif; ?>
<p><a href="admin.php">Back to inventory</a></p>
</section>
<?php page_footer(); ?>

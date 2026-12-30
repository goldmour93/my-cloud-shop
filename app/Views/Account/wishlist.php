<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('My favourite books');
?>
<p>Saved books belong to your reader account and are available when you sign in again.</p>
<?php if (!$books): ?><div class="empty-state">
    <h2>No favourites yet</h2><p>Browse the books and add some to your wishlist.</p>
    <a class="btn" href="catalog.php">Browse books</a></div>
<?php else: ?>
<div class="book-grid">
<?php foreach ($books as $book): ?>
<article class="panel wishlist-card">
    <?php $cover = open_library_cover($book['cover_url'] ?? null); ?>
    <div class="wishlist-art">
      <span aria-hidden="true">✦</span>
      <?php if ($cover !== ''): ?>
      <img class="wishlist-cover" src="<?= h($cover) ?>" alt="Cover of <?= h($book['name']) ?>" loading="lazy">
      <?php endif; ?>
    </div>
    <h2><?= h($book['name']) ?></h2>
    <p>by <?= h($book['author']) ?> · <?= h($book['genre']) ?></p>
    <p><?= h(pounds(price_cents((string) $book['price']) ?? 0)) ?>
       · <?= (bool) $book['is_active'] && (int) $book['stock'] > 0 ? 'In stock' : 'Unavailable' ?></p>
    <form action="wishlist.php" method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="remove">
      <input type="hidden" name="product_id" value="<?= (int) $book['id'] ?>">
      <input type="hidden" name="return_to" value="wishlist.php">
      <button type="submit" class="secondary">Remove favourite</button>
    </form>
    <a href="catalog.php?q=<?= rawurlencode((string) $book['name']) ?>">View this book</a>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<script defer src="assets/cover-fallback.js"></script>
<?php page_footer(); ?>

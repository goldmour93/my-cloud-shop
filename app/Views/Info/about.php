<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('About Starbound Books');
?>
<article class="panel project-info">
  <p>Starbound Books is an independent student project for DAT6007 Cloud Computing Deployment at Cardiff Metropolitan University. It demonstrates a fictional bookshop hosted on Microsoft Azure.</p>
  <h2>What can I try?</h2>
  <p>Browse the <a href="catalog.php">catalogue</a> without signing in. The books are real, but the prices, stock, orders, payments and deliveries are simulated. Recommendations rank available titles by stock.</p>
  <h2>Testing the shop</h2>
  <p>Use a fictional name, an example email address and a unique test password. Never enter a university password or bank details. You can try both an approved and a declined checkout without spending money.</p>
  <p>Only the project administrator should use Book admin. For questions or data removal, contact the student who shared this demo through your course channel.</p>
  <a href="privacy.php">Read the privacy notice</a>
</article>
<?php page_footer(); ?>

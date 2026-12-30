<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function page_header(string $title): void
{
    $safeTitle = h($title);
    $notice = $_SESSION['shop_message'] ?? '';
    unset($_SESSION['shop_message']);
    echo <<<HTML
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>$safeTitle · Starbound Books</title>
<link rel="stylesheet" href="assets/shop.css?v=3">
<link rel="stylesheet" href="assets/recommendations.css">
</head>
<body>
<header class="site-header"><div class="wrap topbar">
<a class="brand" href="index.php">Starbound Books</a>
<nav aria-label="Main navigation"><a href="catalog.php">All books</a><a href="catalog.php?genre=Science+Fiction">Sci-fi</a><a href="catalog.php?genre=Fantasy">Fantasy</a><a href="cart.php">Basket</a><a href="wishlist.php">Wishlist</a><a href="orders.php">Orders</a><a href="login.php">Sign in</a><a href="account.php">My account</a><a href="admin.php">Book admin</a></nav>
</div></header>
<aside class="demo-strip" aria-label="About this demonstration">
  <div class="wrap"><span><strong>University coursework demo</strong> · No real purchases or deliveries. Use fictional details.</span>
    <span><a href="about.php">About the project</a> · <a href="privacy.php">Privacy</a></span>
  </div>
</aside>
<main class="wrap"><h1>$safeTitle</h1>
HTML;
    if ($notice !== '') {
        echo '<p class="notice" role="status">' . h($notice) . '</p>';
    }
}

function page_footer(): void
{
    echo '</main><footer class="site-footer"><div class="wrap">Starbound Books · CloudCart coursework demo · Covers via Open Library · <a href="about.php">About</a> · <a href="privacy.php">Privacy notice</a></div></footer></body></html>';
}

function unavailable(Throwable $error): never
{
    error_log('Starbound Books shop unavailable: ' . get_class($error));
    http_response_code(503);
    page_header('Shop temporarily unavailable');
    echo '<p>The shop database is not ready. Check the Azure SQL setup and try again.</p>';
    page_footer();
    exit;
}

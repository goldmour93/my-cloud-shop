<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_name('MYSHOPSESSID');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

function admin_expired(array $proof, int $now): bool
{
    $last = (int)($proof['last'] ?? 0);
    return $last <= 0 || $now < $last || $now - $last >= 900;
}

// Background tracking polls must not keep an unattended administrator signed in.
unset($_SESSION['shop_admin']);
if (isset($_SESSION['admin_proof']) && admin_expired($_SESSION['admin_proof'], time())) {
    $_SESSION = [];
    session_regenerate_id(true);
    security_event('admin_idle_timeout');
    message('Administrator session expired. Please sign in again.');
}

function shop_security_headers(): array
{
    // Open Library redirects ISBN thumbnails through archive.org before reaching its image subdomains.
    return [
        "Content-Security-Policy: default-src 'none'; base-uri 'none'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; script-src 'self'; connect-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' https://covers.openlibrary.org https://archive.org https://*.archive.org",
        'X-Content-Type-Options: nosniff',
        'X-Frame-Options: DENY',
        'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()',
        'Referrer-Policy: no-referrer',
        'Cache-Control: private, no-store',
    ];
}

if (PHP_SAPI !== 'cli') {
    foreach (shop_security_headers() as $securityHeader) {
        header($securityHeader);
    }
}

// Only pass constant event names. Never include form data, tokens or identifiers.
function security_event(string $event): void
{
    error_log('Starbound security ' . json_encode(['event' => $event, 'utc' => gmdate('c')]));
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function price_cents(string $value): ?int
{
    $value = trim($value);
    if (!preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', $value)) {
        return null;
    }
    [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
    return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
}

function pounds(int $cents): string
{
    return '£' . number_format($cents / 100, 2, '.', ',');
}

function decimal(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}

/**
 * Whitelist Open Library book-cover thumbnail URLs.
 * We never use arbitrary external URLs from SQL as an image source.
 */
function open_library_cover(?string $value): string
{
    $value = trim((string) $value);
    return preg_match('~\Ahttps://covers\.openlibrary\.org/b/isbn/[0-9]{13}-[SML]\.jpg(?:\?default=false)?\z~D', $value)
        ? $value
        : '';
}

function db(): mixed
{
    static $connection = null;
    if ($connection !== null) {
        return $connection;
    }
    if (!function_exists('sqlsrv_connect')) {
        throw new RuntimeException('The PHP sqlsrv extension is missing.');
    }
    $user = getenv('DB_USER');
    $password = getenv('DB_PASSWORD');
    if (!$user || !$password) {
        throw new RuntimeException('Azure SQL credentials are not configured.');
    }
    $connection = sqlsrv_connect(
        getenv('DB_SERVER') ?: 'tcp:callum-sql-italy.database.windows.net,1433',
        [
            'Database' => getenv('DB_NAME') ?: 'callumitaly',
            'UID' => $user,
            'PWD' => $password,
            'Encrypt' => true,
            'TrustServerCertificate' => false,
            'CharacterSet' => 'UTF-8',
        ]
    );
    if ($connection === false) {
        throw new RuntimeException('Could not connect to Azure SQL.');
    }
    return $connection;
}

function sql(string $statement, array $params = []): mixed
{
    $result = sqlsrv_query(db(), $statement, $params);
    if ($result === false) {
        $errors = function_exists('sqlsrv_errors') ? sqlsrv_errors(SQLSRV_ERR_ERRORS) : [];
        foreach (is_array($errors) ? $errors : [] as $error) {
            error_log('Starbound Books SQL error code: ' . ($error['code'] ?? 'unknown'));
        }
        throw new RuntimeException('Database operation failed.');
    }
    return $result;
}

function rows(mixed $statement): array
{
    $result = [];
    while ($row = sqlsrv_fetch_array($statement, SQLSRV_FETCH_ASSOC)) {
        $result[] = $row;
    }
    sqlsrv_free_stmt($statement);
    return $result;
}

function cart_lines(): array
{
    return rows(sql(
        'SELECT c.product_id, c.quantity, p.sku, p.name, p.author, p.genre, p.book_format, p.price, p.stock, p.is_active
         FROM dbo.cart_items AS c
         INNER JOIN dbo.products AS p ON p.id = c.product_id
         WHERE c.session_key = ? ORDER BY p.name',
        [cart_key()]
    ));
}

function cart_key(): string
{
    return hash('sha256', session_id());
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        security_event('csrf_rejected');
        http_response_code(403);
        exit('Invalid or expired form token.');
    }
}

function redirect_to(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function message(string $text): void
{
    $_SESSION['shop_message'] = $text;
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

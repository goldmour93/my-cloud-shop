<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../public/_bootstrap.php';

function assert_same(mixed $expected, mixed $actual, string $description): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($description . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

assert_same(1299, price_cents('12.99'), 'book price in pence');
assert_same(1200, price_cents('12'), 'whole-pound price');
assert_same(1200, price_cents('12.0'), 'one decimal');
assert_same(null, price_cents('12.999'), 'reject excessive precision');
assert_same(null, price_cents('-1'), 'reject negative price');
assert_same(null, price_cents('2e4'), 'reject scientific notation');
assert_same('12.99', decimal(1299), 'decimal formatting');
assert_same('&lt;script&gt;', h('<script>'), 'HTML escaping');
assert_same(64, strlen(cart_key()), 'hashed session cart key');
assert_same(64, strlen(csrf_token()), 'CSRF token length');
assert_same(csrf_token(), csrf_token(), 'CSRF stable within request');
assert_same('https://covers.openlibrary.org/b/isbn/9781250318541-M.jpg?default=false', open_library_cover('https://covers.openlibrary.org/b/isbn/9781250318541-M.jpg?default=false'), 'valid Open Library cover');
assert_same('', open_library_cover('javascript:alert(1)'), 'reject JavaScript cover URL');
assert_same('', open_library_cover('https://example.com/image.jpg'), 'reject untrusted cover host');
$headers = implode("\n", shop_security_headers());
foreach (["default-src 'none'", "script-src 'self'", "form-action 'self'", "frame-ancestors 'none'",
          "connect-src 'self'", "https://covers.openlibrary.org", "Referrer-Policy: no-referrer",
          "X-Content-Type-Options: nosniff", "Cache-Control: private, no-store"] as $expected) {
    assert_same(true, str_contains($headers, $expected), $expected);
}
assert_same(false, str_contains($headers, 'unsafe-inline'), 'no inline code exception');

// Only the browser may follow Archive redirects. SQL still needs an Open Library ISBN.
assert_same('', open_library_cover('https://ia601601.us.archive.org/cover.jpg'), 'reject direct archive URL');
assert_same(1, preg_match("~img-src 'self' https://covers\\.openlibrary\\.org https://archive\\.org https://\\*\\.archive\\.org$~m", $headers), 'cover redirect policy');
assert_same(2, substr_count($headers, 'archive.org'), 'archive access only for images');
foreach (['catalog.php', 'wishlist.php'] as $page) {
    $source = file_get_contents(APP_ROOT . '/Views/' . ($page === 'catalog.php' ? 'Store/' : 'Account/') . $page);
    assert_same(true, str_contains($source, 'assets/cover-fallback.js'), 'external fallback on ' . $page);
    assert_same(false, str_contains($source, 'onerror='), 'no blocked inline handler on ' . $page);
}

// Render public pages without a database or access to any live accounts.
foreach (['index.php' => 'assets/recommendations.js', 'login.php' => 'Starbound Books test password',
          'register.php' => 'example.com', 'admin.php' => null, 'admin_orders.php' => null,
          'admin_audit.php' => null, 'admin_recovery.php' => null,
          'about.php' => 'DAT6007', 'privacy.php' => 'Retention and requests'] as $page => $expected) {
    // Isolate entry points that exit after rendering (e.g. the admin login).
    $entry = var_export(__DIR__ . '/../public/' . $page, true);
    $code = '$_SERVER["REQUEST_METHOD"]="GET"; ';
    if ($expected === null) {
        $code .= 'register_shutdown_function(function(){ echo "status=" . http_response_code(); }); ';
    }
    $code .= 'require ' . $entry . ';';
    $lines = [];
    exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code), $lines, $status);
    assert_same(0, $status, $page . ' exits successfully');
    $html = implode("\n", $lines);
    if ($expected === null) {
        assert_same('status=303', $html, $page . ' redirects guests without disclosing data');
        continue;
    }
    foreach ([$expected, 'University coursework demo', 'href="privacy.php"', 'href="about.php"'] as $needle) {
        assert_same(true, str_contains($html, $needle), $page . ' renders ' . $needle);
    }
    assert_same(0, preg_match('/<form[^>]+action="https?:/i', $html), 'forms stay local');
}

echo "Starbound Books helper tests: OK\n";

<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

// Local servers use public/ as document root. Azure packages the runtime alongside it.
define('APP_ROOT', is_dir(__DIR__ . '/_app') ? __DIR__ . '/_app' : dirname(__DIR__) . '/app');

require_once APP_ROOT . '/Infrastructure/database.php';
require_once APP_ROOT . '/Infrastructure/performance.php';
require_once APP_ROOT . '/Http/security.php';
require_once APP_ROOT . '/Shop/catalogue.php';
require_once APP_ROOT . '/Shop/basket.php';
require_once APP_ROOT . '/Shop/orders.php';
require_once APP_ROOT . '/Views/layout.php';
require_once APP_ROOT . '/Privacy/activity.php';
require_once APP_ROOT . '/Auth/customer.php';
require_once APP_ROOT . '/Auth/totp.php';
require_once APP_ROOT . '/Http/session.php';

if (PHP_SAPI !== 'cli') {
    foreach (shop_security_headers() as $securityHeader) {
        header($securityHeader);
    }
}

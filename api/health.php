<?php
declare(strict_types=1);

// Liveness only. Polling should never wake a sleeping database or create a session.
// The separate catalogue smoke test exercises the actual database read path.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"status":"method_not_allowed"}';
    exit;
}
echo '{"status":"ok"}';

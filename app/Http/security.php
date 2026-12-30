<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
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

// Only pass constant event names. Never include form data, tokens or identifiers.
function security_event(string $event): void
{
    error_log('Starbound security ' . json_encode(['event' => $event, 'utc' => gmdate('c')]));
}

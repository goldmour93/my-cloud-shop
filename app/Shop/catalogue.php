<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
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

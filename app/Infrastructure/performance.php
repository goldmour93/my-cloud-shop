<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

// Public read paths only. Never pass query text, credentials or request values to headers.
function measure_public_call(string $metric, callable $operation): mixed
{
    if (!in_array($metric, ['db_connect', 'catalogue_sql', 'recommendations'], true)) {
        throw new InvalidArgumentException('Unknown public timing');
    }
    $started = hrtime(true);
    try {
        return $operation();
    } finally {
        $ms = (hrtime(true) - $started) / 1e6;
        if (!headers_sent()) header(sprintf('Server-Timing: %s;dur=%.2F', $metric, $ms), false);
    }
}

function catalogue_records(string $query, array $params): array
{
    measure_public_call('db_connect', 'db');
    return measure_public_call('catalogue_sql', static fn() => rows(sql($query, $params)));
}

<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

function validate_demo_payment(string $method, string $outcome): bool
{
    return in_array($method, ['demo_card','demo_wallet','demo_bank'], true)
        && in_array($outcome, ['approved','declined'], true);
}

function demo_payment_label(string $method): string
{
    return match ($method) {
        'demo_card' => 'Simulated card',
        'demo_wallet' => 'Simulated digital wallet',
        'demo_bank' => 'Simulated bank transfer',
        default => 'Unknown demonstration method',
    };
}

function status_next(string $current): array
{
    return match ($current) {
        'placed' => ['processing', 'cancelled'],
        'processing' => ['dispatched', 'cancelled'],
        'dispatched' => ['delivered'],
        default => [],
    };
}

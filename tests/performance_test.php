<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
define('APP_ROOT', dirname(__DIR__) . '/app');
require_once APP_ROOT . '/Infrastructure/performance.php';

function db(): bool { return true; }
function sql(string $query, array $params): array { return [$query, $params]; }
function rows(array $stmt): array { return $stmt; }

if (catalogue_records('test', ['Fantasy']) !== ['test', ['Fantasy']]) throw new RuntimeException();
if (measure_public_call('recommendations', fn()=>false) !== false) throw new RuntimeException();
try {
    measure_public_call('unexpected', fn()=>null);
    throw new RuntimeException('Unrecognised timing accepted');
} catch (InvalidArgumentException $e) {}
try {
    measure_public_call('db_connect', fn()=>throw new DomainException());
    throw new RuntimeException('Failure swallowed');
} catch (DomainException $e) {}
echo "Public timing tests passed\n";

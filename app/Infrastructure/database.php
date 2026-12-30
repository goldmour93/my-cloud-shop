<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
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

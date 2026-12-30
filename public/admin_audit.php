<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once APP_ROOT . '/Auth/administrator.php';
require_admin();
try {
    $events = rows(sql('SELECT TOP (100) actor_id,event_name,target_id,occurred_at
                       FROM dbo.admin_audit ORDER BY id DESC'));
} catch (Throwable $error) {
    unavailable($error);
}

require APP_ROOT . '/Views/Admin/admin_audit.php';

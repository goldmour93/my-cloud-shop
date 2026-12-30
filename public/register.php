<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
if (customer() !== null) redirect_to('account.php');

require APP_ROOT . '/Views/Auth/register.php';

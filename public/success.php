<?php
declare(strict_types=1);
// Preserve old registration bookmarks without maintaining a second welcome page.
require_once __DIR__ . '/_bootstrap.php';
redirect_to(customer() ? 'account.php' : 'register.php');

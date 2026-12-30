<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_post_csrf();
if (isset($_SESSION['customer_id']) && !empty($_SESSION['customer_authenticated'])) {
    record_reader_event((int)$_SESSION['customer_id'], 'signed_out');
}
logout_customer();
message('You have signed out.');
redirect_to('login.php');

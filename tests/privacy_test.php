<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../public/_bootstrap.php';
require_once APP_ROOT . '/Privacy/reader.php';

function privacy_check(bool $ok, string $what): void
{
    if (!$ok) throw new RuntimeException('Privacy test failed: ' . $what);
}

function expect_privacy_denial(callable $action): void
{
    try {
        $action();
    } catch (DomainException $e) {
        return;
    }
    throw new RuntimeException('Privacy operation should have been denied');
}

$ticket = ['id'=>7, 'time'=>1000];
privacy_check(privacy_window($ticket,7,1299), 'valid proof');
privacy_check(!privacy_window($ticket,7,1300), 'expiry boundary');
privacy_check(!privacy_window($ticket,7,999), 'future proof');
privacy_check(!privacy_window($ticket,8,1000), 'different reader');
privacy_check(!privacy_window(null,7,1000), 'missing ticket');
$_SESSION = ['privacy_pending'=>$ticket];
finish_privacy_login(8,1010);
privacy_check(reader_destination() === 'account.php', 'other reader cannot verify');
$_SESSION = ['privacy_pending'=>$ticket];
finish_privacy_login(7,1010);
privacy_check(reader_destination() === 'privacy_center.php', 'verified reader returns');
finish_privacy_login(7,1011);
privacy_check(reader_destination() === 'account.php', 'old proof cleared on login');
$_SESSION = ['customer_authenticated'=>true, 'customer_id'=>7];
expect_privacy_denial(fn()=>privacy_export(7));
expect_privacy_denial(fn()=>erase_reader(7,'DELETE'));
$_SESSION['privacy_verified'] = ['id'=>7, 'time'=>time()];
expect_privacy_denial(fn()=>privacy_export(8));
expect_privacy_denial(fn()=>erase_reader(8,'DELETE'));
expect_privacy_denial(fn()=>erase_reader(7,'delete'));
require_privacy_proof(7,time());
logout_customer();
expect_privacy_denial(fn()=>require_privacy_proof(7,time()));
require __DIR__ . '/privacy_database_test.php';

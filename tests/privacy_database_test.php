<?php
declare(strict_types=1);
// CLI-only in-memory fixture. Never connect these destructive tests to Azure.
if (PHP_SAPI !== 'cli' || !function_exists('privacy_check')) exit;
if (function_exists('sqlsrv_connect') || !extension_loaded('pdo_sqlite')) {
    if (getenv("PRIVACY_FIXTURE_REQUIRED")) throw new RuntimeException("Privacy tests require pdo_sqlite without sqlsrv.");
    echo "Privacy fixture skipped: use PHP with pdo_sqlite and without sqlsrv.\n";
    return;
} else {
    define('SQLSRV_FETCH_ASSOC', 2);
    function sqlsrv_connect($host, $options) { return new PDO('sqlite::memory:'); }
    function sqlsrv_begin_transaction($db) { return $db->beginTransaction(); }
    function sqlsrv_commit($db) { return $db->commit(); }
    function sqlsrv_rollback($db) { return $db->rollBack(); }
    function sqlsrv_rows_affected($stmt) { return $stmt->rowCount(); }
    function sqlsrv_free_stmt($stmt) { $stmt->closeCursor(); }
    function sqlsrv_fetch_array($stmt, $mode) { return $stmt->fetch(PDO::FETCH_ASSOC) ?: null; }
    function sqlsrv_query($db, $sql, $params) {
        // Translate only dialect differences. Keep the application's ownership predicates.
        $sql = preg_replace('/ WITH \\([A-Z,]+\\)/', '', $sql);
        $sql = str_replace([
            'dbo.', 'SYSUTCDATETIME()', "N'", 'CONVERT(varchar(19),occurred_at,126)',
            'CONVERT(char(32),CRYPT_GEN_RANDOM(16),2)', 'TOP (20) ',
        ], ['', 'CURRENT_TIMESTAMP', "'", 'occurred_at', 'hex(randomblob(16))', ''], $sql);
        $sql = str_replace('ORDER BY id DESC', 'ORDER BY id DESC LIMIT 20', $sql);
        $sql = preg_replace('/UPDATE e SET note=\x27\x27 FROM order_status_events e\s+JOIN orders o ON o.id=e.order_id WHERE/',
            "UPDATE order_status_events AS e SET note='' FROM orders o WHERE o.id=e.order_id AND", $sql);
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}
require_once __DIR__ . '/../public/_bootstrap.php';
require_once APP_ROOT . '/Privacy/reader.php';
putenv('DB_USER=fixture');
putenv('DB_PASSWORD=fixture');
$db = db();
if (!$db instanceof PDO || $db->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'sqlite') throw new LogicException();
$db->exec(<<<'SQL'
PRAGMA foreign_keys=ON;
CREATE TABLE customer_accounts(id INTEGER PRIMARY KEY,name,email,created_at,mfa_enabled,google_subject,password_hash,locked_until);
CREATE TABLE shop_administrators(customer_id INTEGER);
CREATE TABLE products(id INTEGER PRIMARY KEY,name,author);
CREATE TABLE orders(id INTEGER PRIMARY KEY,customer_id INTEGER REFERENCES customer_accounts,customer_name,customer_email,shipping_address,total,status,payment_method,payment_status,created_at,public_token);
CREATE TABLE order_items(order_id INTEGER,product_id INTEGER,sku,name,author,quantity,unit_price,line_total);
CREATE TABLE order_status_events(id INTEGER PRIMARY KEY,order_id INTEGER,status,note,changed_at);
CREATE TABLE payment_attempts(customer_id INTEGER REFERENCES customer_accounts,order_id INTEGER,method,outcome,amount,created_at);
CREATE TABLE cart_items(session_key,product_id INTEGER,quantity,updated_at);
CREATE TABLE wishlist_items(customer_id INTEGER REFERENCES customer_accounts ON DELETE CASCADE,product_id INTEGER,created_at);
CREATE TABLE reader_activity(id INTEGER PRIMARY KEY,customer_id INTEGER REFERENCES customer_accounts ON DELETE CASCADE,event_name,occurred_at DEFAULT CURRENT_TIMESTAMP);
INSERT INTO products VALUES(1,'Story','Writer'),(2,'other-reader','Writer');
INSERT INTO customer_accounts VALUES(7,'Test','a@example.test',1,0,'hidden-value','hidden-value',NULL),(8,'other-reader','b@example.test',1,0,NULL,'hidden-value',NULL);
INSERT INTO orders VALUES(10,7,'Test','a@example.test','Address',5,'placed','card','approved',1,'hidden-value'),(11,8,'other-reader','b@example.test','Other',7,'placed','card','approved',1,'other-reader');
INSERT INTO order_items VALUES(10,1,'A','Story','Writer',1,5,5),(11,2,'B','other-reader','Writer',1,7,7);
INSERT INTO order_status_events VALUES(1,10,'placed','Private',1),(2,11,'placed','other-reader',1);
INSERT INTO payment_attempts VALUES(7,10,'card','approved',5,1),(7,NULL,'card','declined',5,2),(8,11,'other-reader','approved',7,1);
INSERT INTO wishlist_items VALUES(7,1,1),(8,2,1);
INSERT INTO cart_items VALUES('other-reader',2,1,1);
SQL);
sql('INSERT INTO dbo.cart_items VALUES(?,1,2,1)', [cart_key()]);
$_SESSION = ['customer_id'=>7,'customer_authenticated'=>true,'privacy_verified'=>['id'=>7,'time'=>time()]];
for ($i=0; $i<22; ++$i) record_reader_event(7,'signed_in');
record_reader_event(8,'google_linked');
$export = privacy_export(7);
$json = json_encode($export, JSON_THROW_ON_ERROR);
privacy_check(!str_contains($json,'hidden-value') && !str_contains($json,'other-reader')
    && !str_contains($json,cart_key()), 'export isolation');
foreach (['orders','items','tracking','wishlist','current_basket'] as $section) {
    privacy_check(count($export[$section])===1, $section);
}
privacy_check(count($export['simulated_payments'])===2 && count($export['security_activity'])===20, 'history');
$db->exec('INSERT INTO shop_administrators VALUES(7)');
expect_privacy_denial(fn()=>erase_reader(7,'DELETE'));
$db->exec("DELETE FROM shop_administrators;
    CREATE TRIGGER fail_last BEFORE DELETE ON customer_accounts BEGIN SELECT RAISE(ABORT,'forced failure'); END;");
try {
    erase_reader(7,'DELETE');
    throw new LogicException('Expected a failed deletion');
} catch (PDOException $error) {
    privacy_check(str_contains($error->getMessage(),'forced failure'), 'expected database failure');
}
$after = privacy_export(7);
unset($after['exported_at'],$export['exported_at']);
privacy_check($after===$export, 'all prior changes rolled back');
$db->exec('DROP TRIGGER fail_last');
erase_reader(7,'DELETE');
foreach (['customer_accounts','cart_items','wishlist_items','payment_attempts','reader_activity'] as $table) {
    privacy_check((int)$db->query("SELECT COUNT(*) FROM $table")->fetchColumn()===1, 'only second reader remains in '.$table);
}
privacy_check((int)$db->query("SELECT COUNT(*) FROM orders WHERE id=10 AND customer_id IS NULL
    AND customer_email='' AND shipping_address='' AND customer_name='Deleted reader'
    AND public_token<>'hidden-value' AND total=5")->fetchColumn()===1, 'order redaction');
privacy_check($db->query('SELECT note FROM order_status_events WHERE id=1')->fetchColumn()===''
    && $db->query('SELECT note FROM order_status_events WHERE id=2')->fetchColumn()==='other-reader'
    && count(reader_history(8))===1, 'note isolation and history cascade');
logout_customer();
echo "Privacy SQLite fixture passed\n";

<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once APP_ROOT . '/Privacy/reader.php';
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');
$user = require_customer();
$id = (int)$user['id'];
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
if ($post) require_post_csrf();
try {
    $admin = (bool)rows(sql('SELECT customer_id FROM dbo.shop_administrators WHERE customer_id=?', [$id]));
    $events = reader_history($id);
    if ($post) {
        $action = $_POST['action'] ?? '';
        if ($action === 'verify') {
            // Keep only the basket's session ID until normal sign-in rotates it.
            $_SESSION = ['privacy_pending'=>['id'=>$id,'time'=>time()]];
            message('Sign in again with the same account. You will return here to confirm your choice.');
            redirect_to('login.php');
        }
        require_privacy_proof($id, time());
        if ($action === 'export') {
            $json = json_encode(privacy_export($id), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            record_reader_event($id, 'export_created');
            header('Content-Type: application/json; charset=UTF-8');
            header('Content-Disposition: attachment; filename="starbound-reader.json"');
            header('X-Content-Type-Options: nosniff');
            echo $json;
            exit;
        }
        if ($action === 'delete' && !$admin) {
            erase_reader($id, (string)($_POST['confirmation'] ?? ''));
            logout_customer();
            message('Your account was deleted. The shop has removed your details from its demo orders.');
            redirect_to('login.php');
        }
        throw new DomainException('This action is unavailable.');
    }
} catch (DomainException $e) {
    message($e->getMessage());
    redirect_to('privacy_center.php');
} catch (Throwable $e) {
    security_event('privacy_operation_failed');
    http_response_code(503);
    page_header('Privacy centre unavailable');
    echo '<p>We could not complete your request. Please try again later or contact the project owner through your course channel.</p>';
    page_footer();
    exit;
}
$verified = privacy_window($_SESSION['privacy_verified'] ?? null, $id, time());

require APP_ROOT . '/Views/Account/privacy_center.php';

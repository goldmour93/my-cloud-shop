<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/privacy.php';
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
page_header('Privacy centre');
?>
<p><a href="account.php">My account</a> · <a href="privacy.php">Privacy and retention policy</a></p>
<section class="panel project-info">
  <h2>Your reader data</h2>
  <p><?= h($user['name']) ?> · <?= h($user['email']) ?></p>
  <p>Authenticator <?= $user['mfa_enabled'] ? 'enabled' : 'disabled' ?> · Google <?= $user['google_subject'] === null ? 'not linked' : 'linked' ?></p>
  <p>Your JSON file includes your profile, current basket, wishlist, orders, tracking, simulated payments and recent security activity. Keep it private. It excludes passwords, sign-in secrets and access tokens.</p>
  <?php if (!$verified): ?>
    <p>Sign in again to download your data<?= $admin ? '' : ' or delete your account' ?>. This signs you out of this session first. You will have five minutes to confirm after signing back in.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <button name="action" value="verify">Sign in again to continue</button>
    </form>
  <?php else: ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <button name="action" value="export">Download my data (JSON)</button>
    </form>
  <?php endif; ?>
</section>
<section class="panel project-info">
  <h2>Recent security activity</h2>
  <p>Up to 20 recent events, in UTC. If you spot an unfamiliar change, contact the project owner through your course channel.</p>
  <?php if (!$events): ?><p>No events recorded yet.</p><?php else: ?>
    <div class="table-wrap"><table>
      <thead><tr><th scope="col">Event</th><th scope="col">Time (UTC)</th></tr></thead>
      <tbody><?php foreach ($events as $row): ?>
        <tr><td><?= h(READER_EVENTS[$row['event_name']] ?? 'Account activity') ?></td>
        <td><?= h(str_replace('T',' ', $row['time_utc'])) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</section>
<section class="panel project-info">
  <h2>Delete my account</h2>
  <?php if ($admin): ?>
    <p>Administrators cannot delete their own account here. Ask the project owner to arrange an administrator handover first.</p>
  <?php else: ?>
    <p>This permanently removes your reader profile, wishlist, current basket, simulated payment attempts and reader activity. We clear your identity, delivery details and tracking notes from demo orders. Order items, totals and status history remain. This does not delete your Google account.</p>
    <?php if ($verified): ?>
      <details><summary>Review permanent deletion</summary>
        <form method="post" class="form-width">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <label for="confirmation">You cannot undo this. Type DELETE to confirm.</label>
          <input id="confirmation" name="confirmation" autocomplete="off" required pattern="DELETE">
          <button class="danger" name="action" value="delete">Permanently delete my account</button>
        </form>
      </details>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php page_footer(); ?>

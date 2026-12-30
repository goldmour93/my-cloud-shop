<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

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

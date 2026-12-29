<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/administrator.php';
$id = require_admin();
$codes = [];
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_post_csrf();
    $started = false;
    try {
        $user = require_customer();
        $seed = totp_decrypt($user['mfa_secret']);
        $counter = $seed ? totp_matching_counter($seed, (string)($_POST['code'] ?? '')) : null;
        if ($counter === null) throw new DomainException('Enter a fresh Starbound Books code.');
        if (!sqlsrv_begin_transaction(db())) throw new RuntimeException();
        $started = true;
        $changed = sql('UPDATE dbo.customer_accounts SET mfa_last_counter=?
            WHERE id=? AND mfa_enabled=1 AND mfa_secret=?
              AND (mfa_last_counter IS NULL OR mfa_last_counter < ?)',
            [$counter,$id,$user['mfa_secret'],$counter]);
        if (sqlsrv_rows_affected($changed) !== 1) throw new DomainException('Wait for a fresh authenticator code.');
        sql('DELETE FROM dbo.admin_recovery WHERE customer_id=?', [$id]);
        $codes = fresh_recovery_codes();
        foreach ($codes as $code) {
            sql('INSERT INTO dbo.admin_recovery(customer_id,code_digest) VALUES(?,?)', [$id, hash('sha256',$code)]);
        }
        audit_admin($id, 'recovery_codes_rotated');
        if (!sqlsrv_commit(db())) throw new RuntimeException();
    } catch (Throwable $e) {
        if ($started) sqlsrv_rollback(db());
        security_event('recovery_rotation_rejected');
        logout_customer();
        message('Could not issue recovery codes. Sign back in and use a fresh code.');
        redirect_to('login.php');
    }
}
page_header('Administrator recovery codes');
?>
<section class="panel form-width">
<?php if ($codes): ?>
  <h2>Save these codes now</h2>
  <p>Store them privately offline. Each works once after your normal password or Google sign-in. Previous codes have expired. Leaving this page hides this list.</p>
  <ul><?php foreach ($codes as $value): ?><li><code><?= h($value) ?></code></li><?php endforeach; ?></ul>
<?php else: ?>
  <p>Replace all previous recovery codes. Wait until your authenticator displays a new code after sign-in.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label for="code">Fresh Starbound Books authenticator code</label>
    <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required>
    <button type="submit">Generate eight new recovery codes</button>
  </form>
<?php endif; ?>
<p><a href="admin.php">Back to inventory</a></p>
</section>
<?php page_footer(); ?>

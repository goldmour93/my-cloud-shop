<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('Verify authenticator');
?>
<section class="panel form-width">
    <?php if ($replace): ?>
    <h2>Replace an administrator authenticator</h2>
    <p>Add a new time-based Starbound Books entry using this private setup key. Keep the key and recovery codes out of screenshots.</p>
    <code class="setup-uri"><?= h($_SESSION['replacement_seed']['seed']) ?></code>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="recover" value="1">
      <label for="recovery">Unused administrator recovery code</label>
      <input type="password" id="recovery" name="recovery" autocomplete="off" maxlength="32" required>
      <label for="code">Six-digit code from the new entry</label>
      <input name="code" id="code" inputmode="numeric" pattern="[0-9]{6}" required>
      <button type="submit">Replace authenticator and sign out</button>
    </form>
    <p><a href="mfa_verify.php">Keep my current authenticator</a></p>
    <?php else: ?>
    <p>Use only the six-digit code for Starbound Books in your authenticator app. Never enter a code for another service.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <label for="code">Six-digit verification code</label>
      <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
      <button type="submit">Verify and sign in</button>
    </form>
    <p><a href="mfa_verify.php?replace=1">Administrator lost a device? Use a recovery code</a></p>
    <?php endif; ?>
    <p><a href="login.php">Return to sign in</a></p>
</section>
<?php page_footer(); ?>

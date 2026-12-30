<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('My reader account');
?>
<section class="panel form-width">
    <h2>Welcome, <?= h($user['name']) ?></h2>
    <p>Signed in as <?= h($user['email']) ?></p>
    <p class="row"><a class="btn" href="wishlist.php">My wishlist</a>
        <a class="btn secondary" href="orders.php">My orders</a>
        <a class="btn secondary" href="privacy_center.php">Privacy centre</a></p>
    <form action="logout.php" method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <button class="secondary" type="submit">Sign out</button>
    </form>
</section>
<section class="panel form-width">
    <h2>Authenticator multi-factor authentication</h2>
    <?php if ($isAdmin && (bool)$user['mfa_enabled']): ?>
        <p>Administrator · MFA is required. <a href="admin.php">Open inventory</a> · <a href="admin_recovery.php">Recovery codes</a></p>
    <?php elseif ((bool) $user['mfa_enabled']): ?>
        <p class="available">MFA is enabled. Future sign-ins require a six-digit authenticator code.</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="disable_mfa">
          <?php if ($user['password_hash'] !== null): ?>
            <label for="password">Current account password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password">
          <?php endif; ?>
          <label for="disable_code">Current six-digit authenticator code</label>
          <input id="disable_code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
          <button type="submit" class="secondary">Disable MFA</button>
        </form>
    <?php elseif (totp_encryption_key() === null): ?>
        <p class="error">Authenticator enrolment needs the MFA_ENCRYPTION_KEY setting in your PHP Azure App Service.</p>
    <?php elseif ($setup === ''): ?>
        <p>Protect your reader account with Google Authenticator, Microsoft Authenticator or another TOTP app.
           No SMS or external QR service is needed.</p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="start_mfa">
          <button type="submit">Set up authenticator</button>
        </form>
    <?php else: ?>
        <p>In your authenticator app, choose <strong>Add account → Enter setup key</strong>, then enter:</p>
        <p>Account: <strong><?= h($user['email']) ?></strong></p>
        <label for="setup_secret">Secret key (keep private; shown only during setup)</label>
        <input id="setup_secret" readonly value="<?= h($setup) ?>">
        <details><summary>Authenticator URI for manual import</summary>
            <p class="muted setup-uri"><?= h($uri) ?></p>
        </details>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="action" value="enable_mfa">
          <label for="confirm_code">Enter the current six-digit code to confirm</label>
          <input id="confirm_code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
          <button type="submit">Confirm and enable MFA</button>
        </form>
    <?php endif; ?>
</section>
<section class="panel form-width">
  <h2>Google sign-in (OAuth / OpenID Connect)</h2>
  <?php if ($user['google_subject'] !== null): ?>
    <p class="available">Your Google account is linked.</p>
  <?php elseif (getenv('GOOGLE_OAUTH_CLIENT_ID') && getenv('GOOGLE_OAUTH_CLIENT_SECRET') && getenv('GOOGLE_OAUTH_REDIRECT_URI')): ?>
    <p>Connect your existing reader account to Google. You must remain signed in while linking.</p>
    <p><a class="btn secondary" href="oauth_google.php?link=1">Link Google account</a></p>
  <?php else: ?>
    <p class="muted">Google sign-in is optional and becomes available after its Azure application settings are configured.</p>
  <?php endif; ?>
</section>
<?php page_footer(); ?>

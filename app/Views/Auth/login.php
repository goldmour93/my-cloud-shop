<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

page_header('Reader sign in');
?>
<section class="panel form-width">
    <p>Use your Starbound Books test account. Never enter a Google, university or other account password here.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <label for="email">Email address</label>
      <input id="email" name="email" type="email" autocomplete="username" maxlength="254" required>
      <label for="password">Starbound Books test password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
      <button type="submit">Sign in</button>
    </form>
    <?php if (getenv('GOOGLE_OAUTH_CLIENT_ID') && getenv('GOOGLE_OAUTH_CLIENT_SECRET') && getenv('GOOGLE_OAUTH_REDIRECT_URI')): ?>
      <p>Optional Google sign-in opens Google and shares account details with this demo. <a href="privacy.php">What is shared?</a></p>
      <p><a class="btn secondary" href="oauth_google.php">Continue with Google</a></p>
    <?php else: ?>
      <p class="muted">Google sign-in can be enabled by the administrator using Google OAuth settings in Azure.</p>
    <?php endif; ?>
    <?php if (isset($_SESSION['privacy_pending'])): ?>
      <form action="logout.php" method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <button type="submit" class="secondary">Cancel privacy request and sign out</button>
      </form>
    <?php endif; ?>
    <p>New reader? <a href="register.php">Create an account</a>.</p>
</section>
<?php page_footer(); ?>

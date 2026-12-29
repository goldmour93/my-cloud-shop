<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
if (customer() !== null) redirect_to('account.php');
page_header('Create your reader account');
?>
<div class="panel form-width">
    <p>Use a fictional name, an address such as reader42@example.com and a new password used only for this demo. We store a password hash. See the <a href="privacy.php">privacy notice</a> before registering.</p>
    <form method="post" action="process_register.php">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <label for="name">Display name</label>
        <input id="name" type="text" name="name" maxlength="120" autocomplete="off" required>
        <label for="email">Email address</label>
        <input id="email" type="email" name="email" maxlength="254" autocomplete="off" required>
        <label for="password">Password (12–128 characters)</label>
        <input id="password" type="password" name="password" minlength="12" maxlength="128" autocomplete="new-password" required>
        <label for="password_confirm">Confirm password</label>
        <input id="password_confirm" type="password" name="password_confirm" minlength="12" maxlength="128" autocomplete="new-password" required>
        <button type="submit">Create reader account</button>
    </form>
    <p>Already registered? <a href="login.php">Sign in</a>.</p>
</div>
<?php page_footer(); ?>

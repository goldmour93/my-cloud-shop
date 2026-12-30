<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
$user = require_customer();
try {
    $isAdmin = (bool)rows(sql('SELECT customer_id FROM dbo.shop_administrators WHERE customer_id=?', [(int)$user['id']]));
} catch (Throwable $e) {
    unavailable($e);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_post_csrf();
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'start_mfa') {
            if ((bool) $user['mfa_enabled'] || totp_encryption_key() === null) {
                throw new DomainException('Authenticator setup is unavailable.');
            }
            if (time() - (int) ($_SESSION['customer_authenticated_at'] ?? 0) > 900) {
                throw new DomainException('Sign out and sign back in before configuring MFA.');
            }
            $_SESSION['mfa_setup_secret'] = totp_base32_encode(random_bytes(20));
            $_SESSION['mfa_setup_at'] = time();
            message('Copy the secret into your authenticator app, then confirm a current code.');
        } elseif ($action === 'enable_mfa') {
            $secret = (string) ($_SESSION['mfa_setup_secret'] ?? '');
            if ($secret === '' || time() - (int) ($_SESSION['mfa_setup_at'] ?? 0) > 600
                || (bool) $user['mfa_enabled']) {
                throw new DomainException('Authenticator setup expired. Start again.');
            }
            $counter = totp_matching_counter($secret, (string) ($_POST['code'] ?? ''));
            if ($counter === null) {
                throw new DomainException('Invalid authenticator code. Try the current six-digit code.');
            }
            sql('UPDATE dbo.customer_accounts SET mfa_secret = ?, mfa_enabled = 1, mfa_last_counter = ?
                 WHERE id = ? AND mfa_enabled = 0',
                [totp_encrypt($secret), $counter, (int) $user['id']]);
            unset($_SESSION['mfa_setup_secret'], $_SESSION['mfa_setup_at']);
            security_event('mfa_enabled');
            record_reader_event((int)$user['id'], 'mfa_enabled');
            message('Authenticator MFA enabled. Future sign-ins will require a code.');
        } elseif ($action === 'disable_mfa') {
            if ($isAdmin) throw new DomainException('Administrators must keep MFA enabled.');
            if (!(bool) $user['mfa_enabled']) {
                throw new DomainException('MFA is not enabled.');
            }
            if ($user['password_hash'] !== null
                && !password_verify((string) ($_POST['password'] ?? ''), (string) $user['password_hash'])) {
                throw new DomainException('Current password is incorrect.');
            }
            $secret = totp_decrypt($user['mfa_secret']);
            $counter = $secret ? totp_matching_counter($secret, (string) ($_POST['code'] ?? '')) : null;
            if ($counter === null || ($user['mfa_last_counter'] !== null && $counter <= (int) $user['mfa_last_counter'])) {
                throw new DomainException('The authenticator code is invalid or already used.');
            }
            $disabled = sql('UPDATE dbo.customer_accounts SET mfa_enabled = 0, mfa_secret = NULL, mfa_last_counter = NULL
                 WHERE id = ? AND mfa_enabled = 1
                 AND NOT EXISTS (SELECT 1 FROM dbo.shop_administrators WHERE customer_id=customer_accounts.id)
                 AND (mfa_last_counter IS NULL OR mfa_last_counter < ?)',
                [(int) $user['id'], $counter]);
            if (sqlsrv_rows_affected($disabled) !== 1) throw new DomainException('MFA was not disabled.');
            security_event('mfa_disabled');
            record_reader_event((int)$user['id'], 'mfa_disabled');
            message('Authenticator MFA disabled. You can set it up again later.');
        } else {
            throw new DomainException('Invalid account action.');
        }
    } catch (DomainException $e) {
        message($e->getMessage());
    } catch (Throwable $e) {
        error_log('Account settings error: ' . $e->getMessage());
        message('Could not update your account. Confirm Azure SQL and MFA settings.');
    }
    redirect_to('account.php');
}
$setup = (string) ($_SESSION['mfa_setup_secret'] ?? '');
if ($setup !== '' && time() - (int) ($_SESSION['mfa_setup_at'] ?? 0) > 600) {
    unset($_SESSION['mfa_setup_secret'], $_SESSION['mfa_setup_at']);
    $setup = '';
}
$uri = $setup !== '' ? 'otpauth://totp/' . rawurlencode('Starbound Books:' . $user['email'])
    . '?secret=' . rawurlencode($setup) . '&issuer=' . rawurlencode('Starbound Books')
    . '&algorithm=SHA1&digits=6&period=30' : '';

require APP_ROOT . '/Views/Account/account.php';

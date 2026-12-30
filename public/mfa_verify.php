<?php
declare(strict_types=1);
require_once __DIR__ . '/_bootstrap.php';
require_once APP_ROOT . '/Auth/administrator.php';
$id = (int) ($_SESSION['pending_customer_id'] ?? 0);
$since = (int) ($_SESSION['pending_customer_at'] ?? 0);
if ($id < 1 || $since < 1 || time() - $since > 300) {
    unset($_SESSION['pending_customer_id'], $_SESSION['pending_customer_at']);
    message('Authenticator verification expired. Sign in again.');
    redirect_to('login.php');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    require_post_csrf();
    $_SESSION['mfa_failures'] = (int) ($_SESSION['mfa_failures'] ?? 0) + 1;
    if ((int) $_SESSION['mfa_failures'] > 5) {
        unset($_SESSION['pending_customer_id'], $_SESSION['pending_customer_at']);
        security_event('mfa_throttled');
        message('Too many authenticator attempts. Sign in again.');
        redirect_to('login.php');
    }
    try {
        if (isset($_POST['recover'])) {
            $replacement = $_SESSION['replacement_seed'] ?? [];
            $recovery = strtolower(trim((string)($_POST['recovery'] ?? '')));
            $newSeed = ($replacement['id'] ?? 0) === $id && ($replacement['since'] ?? 0) === $since
                ? $replacement['seed'] : '';
            $step = $newSeed !== '' ? totp_matching_counter($newSeed, (string)($_POST['code'] ?? '')) : null;
            if ($step === null || !preg_match('/^[a-f0-9]{32}$/D', $recovery)) {
                throw new DomainException();
            }
            $encrypted = totp_encrypt($newSeed);
            if (!sqlsrv_begin_transaction(db())) throw new RuntimeException();
            try {
                $deleted = sql('DELETE FROM dbo.admin_recovery WHERE customer_id=? AND code_digest=?',
                    [$id, hash('sha256',$recovery)]);
                if (sqlsrv_rows_affected($deleted) !== 1) throw new DomainException();
                $updated = sql('UPDATE dbo.customer_accounts SET mfa_secret=?, mfa_last_counter=?
                    WHERE id=? AND mfa_enabled=1 AND (locked_until IS NULL OR locked_until<=SYSUTCDATETIME())',
                    [$encrypted,$step,$id]);
                if (sqlsrv_rows_affected($updated) !== 1) throw new DomainException();
                audit_admin($id, 'authenticator_replaced');
                if (!sqlsrv_commit(db())) throw new RuntimeException();
            } catch (Throwable $failure) {
                sqlsrv_rollback(db());
                throw $failure;
            }
            logout_customer();
            message('Authenticator replaced. Sign in again using a fresh code from your new device.');
            redirect_to('login.php');
        }
        $rows = rows(sql('SELECT mfa_secret, mfa_enabled, mfa_last_counter
                          FROM dbo.customer_accounts WHERE id = ?', [$id]));
        $account = $rows[0] ?? null;
        $secret = $account && (bool) $account['mfa_enabled'] ? totp_decrypt($account['mfa_secret']) : null;
        $counter = $secret ? totp_matching_counter($secret, (string) ($_POST['code'] ?? '')) : null;
        if ($counter !== null) {
            // A code cannot be reused (including within its valid 30-second window).
            $stmt = sql('UPDATE dbo.customer_accounts SET mfa_last_counter = ?
                          WHERE id = ? AND mfa_enabled=1 AND mfa_secret=?
                             AND (mfa_last_counter IS NULL OR mfa_last_counter < ?)',
                         [$counter, $id, $account['mfa_secret'], $counter]);
            $affected = sqlsrv_rows_affected($stmt);
            sqlsrv_free_stmt($stmt);
            if ($affected === 1) {
                complete_customer_login($id);
                begin_admin_session($id, $account['mfa_secret']);
                redirect_to(reader_destination());
            }
        }
        security_event('mfa_rejected');
        message('The code was invalid, expired or already used. Please try the current code.');
    } catch (DomainException $e) {
        security_event('admin_recovery_rejected');
        message('Recovery failed. Check both codes and try again.');
        redirect_to('mfa_verify.php?replace=1');
    } catch (Throwable $e) {
        security_event('mfa_service_error');
        message('Authenticator verification is temporarily unavailable.');
    }
    redirect_to('mfa_verify.php');
}
$replace = isset($_GET['replace']);
if ($replace) {
    $setup = $_SESSION['replacement_seed'] ?? [];
    if (($setup['id'] ?? 0) !== $id || ($setup['since'] ?? 0) !== $since) {
        $_SESSION['replacement_seed'] = ['id'=>$id, 'since'=>$since, 'seed'=>totp_base32_encode(random_bytes(20))];
    }
}

require APP_ROOT . '/Views/Auth/mfa_verify.php';

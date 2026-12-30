<?php
declare(strict_types=1);

if (!defined('APP_ROOT')) {
    http_response_code(404);
    exit;
}

function totp_base32_encode(string $bytes): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    for ($i = 0; $i < strlen($bytes); $i++) {
        $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    }
    return $out;
}

function totp_base32_decode(string $value): ?string
{
    $value = strtoupper(preg_replace('/\s+/', '', $value) ?? '');
    if ($value === '' || !preg_match('/^[A-Z2-7]+$/D', $value)) {
        return null;
    }
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($value) as $char) {
        $bits .= str_pad(decbin(strpos($alphabet, $char)), 5, '0', STR_PAD_LEFT);
    }
    $result = '';
    foreach (str_split($bits, 8) as $chunk) {
        if (strlen($chunk) === 8) {
            $result .= chr(bindec($chunk));
        }
    }
    return $result;
}

function totp_code(string $secret, int $counter): string
{
    $binary = totp_base32_decode($secret);
    if ($binary === null || strlen($binary) < 10 || $counter < 0) {
        throw new InvalidArgumentException('Invalid authenticator secret or counter.');
    }
    $time = pack('N2', intdiv($counter, 4294967296), $counter % 4294967296);
    $hmac = hash_hmac('sha1', $time, $binary, true);
    $offset = ord($hmac[19]) & 15;
    $number = ((ord($hmac[$offset]) & 127) << 24)
        | (ord($hmac[$offset + 1]) << 16)
        | (ord($hmac[$offset + 2]) << 8)
        | ord($hmac[$offset + 3]);
    return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
}

function totp_matching_counter(string $secret, string $code, ?int $now = null): ?int
{
    $code = trim($code);
    if (!preg_match('/^[0-9]{6}$/D', $code)) {
        return null;
    }
    $current = intdiv($now ?? time(), 30);
    for ($offset = -1; $offset <= 1; $offset++) {
        $candidate = $current + $offset;
        if ($candidate >= 0 && hash_equals(totp_code($secret, $candidate), $code)) {
            return $candidate;
        }
    }
    return null;
}

/* AES-256-GCM keeps authenticator seed encrypted in the Azure SQL table.
 * Configure MFA_ENCRYPTION_KEY in Azure as base64 of 32 random bytes.
 */
function totp_encryption_key(): ?string
{
    $key = base64_decode((string) getenv('MFA_ENCRYPTION_KEY'), true);
    return is_string($key) && strlen($key) === 32 ? $key : null;
}

function totp_encrypt(string $secret): string
{
    $key = totp_encryption_key();
    if ($key === null) {
        throw new RuntimeException('Authenticator encryption key is not configured.');
    }
    $nonce = random_bytes(12);
    $tag = '';
    $encrypted = openssl_encrypt($secret, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);
    if (!is_string($encrypted)) {
        throw new RuntimeException('Could not encrypt authenticator secret.');
    }
    return base64_encode($nonce . $tag . $encrypted);
}

function totp_decrypt(mixed $encrypted): ?string
{
    $key = totp_encryption_key();
    $blob = is_string($encrypted) ? base64_decode($encrypted, true) : false;
    if ($key === null || !is_string($blob) || strlen($blob) < 29) {
        return null;
    }
    $secret = openssl_decrypt(substr($blob, 28), 'aes-256-gcm', $key,
        OPENSSL_RAW_DATA, substr($blob, 0, 12), substr($blob, 12, 16));
    return is_string($secret) ? $secret : null;
}

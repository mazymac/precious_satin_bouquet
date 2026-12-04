<?php
/*
 * totp.php - two-step verification helpers (authenticator app codes, RFC 6238).
 * Needs no email, no Composer and no internet connection.
 * Put this file in the project root (same folder as config.php).
 */

const TWOFA_PENDING_SECONDS = 300;   // time allowed to finish the code step
const TWOFA_MAX_ATTEMPTS    = 5;     // wrong codes allowed per login
const TOTP_ALPHABET         = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function totp_generate_secret(): string {
    $bits = '';
    foreach (str_split(random_bytes(20)) as $ch) {
        $bits .= str_pad(decbin(ord($ch)), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 5) as $chunk) {
        $out .= substr(TOTP_ALPHABET, bindec($chunk), 1);
    }
    return $out;
}

function totp_base32_decode(string $b32): string {
    $b32 = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32));
    if ($b32 === '') return '';
    $bits = '';
    foreach (str_split($b32) as $ch) {
        $pos = strpos(TOTP_ALPHABET, $ch);
        if ($pos === false) continue;
        $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) $out .= chr(bindec($byte));
    }
    return $out;
}

function totp_code_at(string $secret, int $step): string {
    $key = totp_base32_decode($secret);
    if ($key === '') return '------';
    $hash   = hash_hmac('sha1', pack('N2', 0, $step), $key, true);
    $offset = ord($hash[19]) & 0x0F;
    $value  = ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            |  ord($hash[$offset + 3]);
    return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
}

/* Returns the matched time step (int) or false. A step can only be used once. */
function totp_verify(string $secret, string $code, int $lastStep = 0): int|false {
    $code = preg_replace('/\s+/', '', $code);
    if (!preg_match('/^\d{6}$/', $code)) return false;
    $now = intdiv(time(), 30);
    for ($i = -1; $i <= 1; $i++) {          // allow 30s clock drift either way
        $step = $now + $i;
        if ($step > $lastStep && hash_equals(totp_code_at($secret, $step), $code)) {
            return $step;
        }
    }
    return false;
}

function totp_uri(string $secret, string $account, string $issuer): string {
    return 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($account)
         . '?secret=' . $secret
         . '&issuer=' . rawurlencode($issuer)
         . '&algorithm=SHA1&digits=6&period=30';
}

function totp_pretty(string $secret): string {
    return trim(chunk_split($secret, 4, ' '));
}

/* ---- "password was right, code still needed" state ---- */

function twofa_start(string $type, int $id): void {
    $_SESSION['pending_2fa'] = ['type' => $type, 'id' => $id, 'time' => time(), 'attempts' => 0];
}

function twofa_pending(string $type): ?array {
    $p = $_SESSION['pending_2fa'] ?? null;
    if (!is_array($p) || ($p['type'] ?? '') !== $type) return null;
    if (time() - (int)($p['time'] ?? 0) > TWOFA_PENDING_SECONDS) {
        unset($_SESSION['pending_2fa']);
        return null;
    }
    return $p;
}

/* Counts a wrong code. Returns true when the login attempt is now locked out. */
function twofa_fail(): bool {
    $_SESSION['pending_2fa']['attempts'] = (int)($_SESSION['pending_2fa']['attempts'] ?? 0) + 1;
    if ($_SESSION['pending_2fa']['attempts'] >= TWOFA_MAX_ATTEMPTS) {
        unset($_SESSION['pending_2fa']);
        return true;
    }
    return false;
}

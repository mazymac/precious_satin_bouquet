<?php

function google_password_reset_settings(string $accountType): ?array {
    if (!in_array($accountType, ['customer', 'admin'], true)) {
        return null;
    }

    $redirectKey = $accountType === 'admin'
        ? 'PS_GOOGLE_ADMIN_REDIRECT_URI'
        : 'PS_GOOGLE_CUSTOMER_REDIRECT_URI';
    $redirectUri = trim((string)(getenv($redirectKey) ?: ''));
    $parts = parse_url($redirectUri);
    if (!is_array($parts)) {
        return null;
    }

    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)($parts['host'] ?? ''));
    $localHttpAllowed = $scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    if (
        ($scheme !== 'https' && !$localHttpAllowed)
        || $host === ''
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['fragment'])
        || isset($parts['query'])
    ) {
        return null;
    }

    $clientId = trim((string)(getenv('PS_GOOGLE_CLIENT_ID') ?: ''));
    $clientSecret = trim((string)(getenv('PS_GOOGLE_CLIENT_SECRET') ?: ''));
    if ($clientId === '' || $clientSecret === '') {
        return null;
    }

    return [
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'redirect_uri' => $redirectUri,
    ];
}

function google_password_reset_start(string $accountType): never {
    $settings = google_password_reset_settings($accountType);
    if (!$settings) {
        flash('error', 'Google recovery is not configured yet. The owner must finish Google OAuth setup first.');
        redirect('forgot_password.php');
    }

    $state = bin2hex(random_bytes(32));
    $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    $_SESSION['google_password_reset_oauth'] = [
        'account_type' => $accountType,
        'state' => $state,
        'verifier' => $verifier,
        'started_at' => time(),
    ];

    $query = http_build_query([
        'client_id' => $settings['client_id'],
        'redirect_uri' => $settings['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'openid email',
        'state' => $state,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ], '', '&', PHP_QUERY_RFC3986);
    redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
}

function google_password_reset_http(
    string $url,
    ?array $postFields = null,
    string $accessToken = ''
): ?array {
    if (!function_exists('curl_init')) {
        error_log('Google password reset requires the PHP cURL extension.');
        return null;
    }

    $curl = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($accessToken !== '') {
        $headers[] = 'Authorization: Bearer ' . $accessToken;
    }
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
    ]);
    if ($postFields !== null) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($postFields));
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
    }

    $body = curl_exec($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($body === false) {
        error_log('Google password reset HTTP request failed: ' . curl_error($curl));
        curl_close($curl);
        return null;
    }
    curl_close($curl);

    if ($status !== 200) {
        error_log('Google password reset endpoint returned HTTP ' . $status . '.');
        return null;
    }

    $data = json_decode($body, true);
    return is_array($data) ? $data : null;
}

function google_password_reset_identity(string $accountType): array {
    $settings = google_password_reset_settings($accountType);
    $pending = $_SESSION['google_password_reset_oauth'] ?? null;
    $state = isset($_GET['state']) && is_string($_GET['state']) ? $_GET['state'] : '';
    $startedAt = is_array($pending) ? (int)($pending['started_at'] ?? 0) : 0;
    $age = time() - $startedAt;
    if (
        !$settings
        || !is_array($pending)
        || ($pending['account_type'] ?? '') !== $accountType
        || empty($pending['state'])
        || !hash_equals((string)$pending['state'], $state)
        || $startedAt <= 0
        || $age < 0
        || $age > 600
    ) {
        unset($_SESSION['google_password_reset_oauth']);
        return ['error' => 'Google verification expired or could not be validated. Please try again.'];
    }
    unset($_SESSION['google_password_reset_oauth']);

    $providerError = isset($_GET['error']) && is_string($_GET['error']) ? $_GET['error'] : '';
    $code = isset($_GET['code']) && is_string($_GET['code']) ? $_GET['code'] : '';
    if ($providerError !== '' || $code === '') {
        return ['error' => 'Google verification was not completed. Please try again.'];
    }

    $token = google_password_reset_http('https://oauth2.googleapis.com/token', [
        'code' => $code,
        'client_id' => $settings['client_id'],
        'client_secret' => $settings['client_secret'],
        'redirect_uri' => $settings['redirect_uri'],
        'grant_type' => 'authorization_code',
        'code_verifier' => (string)$pending['verifier'],
    ]);
    $accessToken = is_array($token) && isset($token['access_token']) && is_string($token['access_token'])
        ? $token['access_token']
        : '';
    if ($accessToken === '') {
        return ['error' => 'Google could not verify this sign-in. Please try again.'];
    }

    $identity = google_password_reset_http(
        'https://openidconnect.googleapis.com/v1/userinfo',
        null,
        $accessToken
    );
    if (
        !is_array($identity)
        || ($identity['email_verified'] ?? null) !== true
        || empty($identity['sub'])
        || !is_string($identity['sub'])
        || !isset($identity['email'])
        || !is_string($identity['email'])
        || !filter_var($identity['email'], FILTER_VALIDATE_EMAIL)
    ) {
        return ['error' => 'Google did not confirm a verified email address. Please try again.'];
    }

    return ['email' => strtolower(trim($identity['email']))];
}

<?php

function google_oauth_settings(): ?array
{
    global $config;

    $file = $config['google_credentials_file'] ?? '';
    $redirect = $config['google_redirect_uri'] ?? '';
    if (!function_exists('curl_init') || !$redirect) {
        return null;
    }

    $uri = parse_url($redirect);
    $scheme = $uri['scheme'] ?? '';
    $host = $uri['host'] ?? '';
    if (!$host || (isset($uri['user']) || isset($uri['pass'])) || isset($uri['fragment']) || isset($uri['query'])
        || ($scheme !== 'https' && !($scheme === 'http' && in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)))) {
        return null;
    }

    $web = ['client_id' => $config['google_client_id'] ?? '', 'client_secret' => $config['google_client_secret'] ?? ''];
    if ($web['client_id'] === '' && $web['client_secret'] === '' && $file && is_readable($file)) {
        $json = file_get_contents($file);
        $web = $json === false ? null : (json_decode($json, true)['web'] ?? null);
    }
    if (!is_string($web['client_id'] ?? null) || $web['client_id'] === ''
        || !is_string($web['client_secret'] ?? null) || $web['client_secret'] === '') {
        return null;
    }

    return ['client_id' => $web['client_id'], 'client_secret' => $web['client_secret'], 'redirect_uri' => $redirect];
}

function google_oauth_web_origin_matches(string $redirect): bool
{
    $https = $_SERVER['HTTPS'] ?? '';
    $scheme = ($https !== '' && strtolower($https) !== 'off')
        || (getenv('VERCEL') === '1' && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    $defaultPort = $scheme === 'https' ? 443 : 80;
    $request = parse_url($scheme . '://' . ($_SERVER['HTTP_HOST'] ?? ''));
    $callback = parse_url($redirect);

    // The browser must return to the same origin to recover the OAuth session.
    return isset($request['host'], $callback['host'])
        && !isset($request['user']) && !isset($request['pass'])
        && !isset($request['path']) && !isset($request['query']) && !isset($request['fragment'])
        && ($callback['scheme'] ?? '') === $scheme
        && strcasecmp($request['host'], $callback['host']) === 0
        && ($request['port'] ?? $defaultPort) === ($callback['port'] ?? $defaultPort);
}

function google_oauth_base64url(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function google_oauth_begin(array $settings, string $destination, ?array $account): never
{
    $flow = [
        'state' => bin2hex(random_bytes(32)),
        'nonce' => bin2hex(random_bytes(32)),
        'verifier' => bin2hex(random_bytes(32)),
        'expires' => time() + 600,
        'destination' => $destination,
        'account_id' => $account ? (int) $account['id'] : null,
        'password_fingerprint' => $account ? hash('sha256', $account['password_hash']) : null,
    ];
    $_SESSION['google_oauth_flow'] = $flow;

    $params = [
        'client_id' => $settings['client_id'],
        'redirect_uri' => $settings['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $flow['state'],
        'nonce' => $flow['nonce'],
        'code_challenge' => google_oauth_base64url(hash('sha256', $flow['verifier'], true)),
        'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
        'hl' => 'es',
    ];
    if ($account) {
        $params['login_hint'] = $account['correo'];
    }

    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986), true, 303);
    exit;
}

function google_oauth_identity(array $settings, array $flow, string $code): array
{
    $curl = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($settings + [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $flow['verifier'],
        ], '', '&', PHP_QUERY_RFC3986),
        CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if ($status !== 200 || !is_string($body)) {
        throw new RuntimeException('Google no pudo completar el acceso. Inténtalo de nuevo.');
    }

    $token = json_decode($body, true)['id_token'] ?? '';
    if (!is_string($token) || !preg_match('/^[A-Za-z0-9_-]+\.([A-Za-z0-9_-]+)\.[A-Za-z0-9_-]+$/D', $token, $parts)) {
        throw new RuntimeException('No pudimos confirmar tu identidad con Google.');
    }

    // El token proviene directamente del servidor de Google mediante TLS verificado.
    $payload = base64_decode(strtr($parts[1], '-_', '+/'), true);
    $claims = $payload === false ? null : json_decode($payload, true);
    $subject = $claims['sub'] ?? null;
    $email = $claims['email'] ?? null;
    if (!in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
        || ($claims['aud'] ?? null) !== $settings['client_id']
        || ($claims['azp'] ?? $settings['client_id']) !== $settings['client_id']
        || !is_int($claims['exp'] ?? null) || $claims['exp'] <= time()
        || !is_string($claims['nonce'] ?? null) || !hash_equals($flow['nonce'], $claims['nonce'])
        || !is_string($subject) || !preg_match('/^[\x21-\x7e]{1,255}$/D', $subject)
        || !is_string($email) || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !in_array($claims['email_verified'] ?? null, [true, 'true'], true)) {
        throw new RuntimeException('No pudimos confirmar tu identidad o tu correo con Google.');
    }

    $name = is_string($claims['name'] ?? null) ? trim($claims['name']) : '';
    preg_match('/^.{0,120}/us', $name, $matches);

    return ['subject' => $subject, 'email' => $email, 'name' => ($matches[0] ?? '') ?: strstr($email, '@', true)];
}

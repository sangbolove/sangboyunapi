<?php

declare(strict_types=1);

/**
 * @return array<string, mixed>
 */
function appConfig(): array
{
    static $config;

    if ($config === null) {
        $config = require __DIR__ . '/../config.php';
    }

    return $config;
}

/**
 * @return array<string, mixed>
 */
function authConfig(): array
{
    $config = appConfig();

    return $config['auth'] ?? [];
}

/**
 * @return array<string, mixed>
 */
function rememberMeConfig(): array
{
    $config = appConfig();

    return $config['remember_me'] ?? [];
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function regenerateCsrfToken(): string
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return (string) $_SESSION['csrf_token'];
}

function validateCsrfToken(?string $token): bool
{
    $stored = $_SESSION['csrf_token'] ?? '';

    return is_string($token) && $stored !== '' && hash_equals($stored, $token);
}

function verifyCaptchaCode(?string $input): bool
{
    $expected = $_SESSION['captcha_code'] ?? null;
    unset($_SESSION['captcha_code']);

    if ($expected === null || !is_string($input) || $input === '') {
        return false;
    }

    return hash_equals(strtolower($expected), strtolower($input));
}

function userExists(string $username): bool
{
    $users = authConfig()['users'] ?? [];

    return isset($users[$username]);
}

function verifyCredentials(string $username, string $password): bool
{
    $auth = authConfig();
    $users = $auth['users'] ?? [];

    if (!isset($users[$username]) || !is_array($users[$username])) {
        return false;
    }

    $hash = $users[$username]['password_hash'] ?? null;
    if (!is_string($hash) || $hash === '') {
        return false;
    }

    $algo = $auth['password_algo'] ?? 'sha256';
    if (!in_array($algo, hash_algos(), true)) {
        return false;
    }

    $calculated = hash($algo, $password);

    return hash_equals($hash, $calculated);
}

function loginUser(string $username): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['authenticated'] = true;
    $_SESSION['username'] = $username;
}

function isAuthenticated(): bool
{
    return !empty($_SESSION['authenticated']);
}

function currentUser(): ?string
{
    return $_SESSION['username'] ?? null;
}

function rememberMeCookieName(): string
{
    $config = rememberMeConfig();

    return $config['cookie_name'] ?? 'remember_me_token';
}

function rememberMeSecret(): string
{
    $config = rememberMeConfig();

    return $config['secret_key'] ?? '';
}

function rememberMeLifetime(): int
{
    $config = rememberMeConfig();

    return (int) ($config['expires'] ?? 2592000);
}

function sendCookie(string $name, string $value, array $options): void
{
    $defaults = [
        'expires' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];

    $options = array_merge($defaults, $options);

    if (PHP_VERSION_ID >= 70300) {
        setcookie($name, $value, $options);

        return;
    }

    setcookie(
        $name,
        $value,
        (int) $options['expires'],
        (string) $options['path'],
        (string) $options['domain'],
        (bool) $options['secure'],
        (bool) $options['httponly']
    );
}

function persistRememberMeToken(string $username): void
{
    $secret = rememberMeSecret();

    if ($secret === '') {
        return;
    }

    $expires = time() + rememberMeLifetime();
    $payload = $username . '|' . $expires;
    $signature = hash_hmac('sha256', $payload, $secret);
    $token = base64_encode($payload . '|' . $signature);

    sendCookie(rememberMeCookieName(), $token, [
        'expires' => $expires,
    ]);
}

function clearRememberMeCookie(): void
{
    sendCookie(rememberMeCookieName(), '', [
        'expires' => time() - 3600,
    ]);
}

function attemptRememberMeLogin(): bool
{
    if (isAuthenticated()) {
        return true;
    }

    $cookieName = rememberMeCookieName();
    $cookieValue = $_COOKIE[$cookieName] ?? null;

    if (!is_string($cookieValue) || $cookieValue === '') {
        return false;
    }

    $decoded = base64_decode($cookieValue, true);
    if ($decoded === false) {
        clearRememberMeCookie();

        return false;
    }

    $parts = explode('|', $decoded);
    if (count($parts) !== 3) {
        clearRememberMeCookie();

        return false;
    }

    [$username, $expires, $signature] = $parts;
    $username = trim($username);
    $expires = trim($expires);
    $signature = trim($signature);

    if ($username === '' || $signature === '' || !ctype_digit($expires)) {
        clearRememberMeCookie();

        return false;
    }

    $expiresAt = (int) $expires;
    if ($expiresAt < time()) {
        clearRememberMeCookie();

        return false;
    }

    $secret = rememberMeSecret();
    if ($secret === '') {
        clearRememberMeCookie();

        return false;
    }

    $expectedSignature = hash_hmac('sha256', $username . '|' . $expiresAt, $secret);

    if (!hash_equals($expectedSignature, $signature)) {
        clearRememberMeCookie();

        return false;
    }

    if (!userExists($username)) {
        clearRememberMeCookie();

        return false;
    }

    loginUser($username);
    persistRememberMeToken($username);

    return true;
}

function logoutUser(): void
{
    clearRememberMeCookie();

    $_SESSION = [];

    if (session_id() !== '') {
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }

        session_destroy();
    }
}

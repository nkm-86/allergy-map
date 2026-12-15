<?php
require_once dirname(__DIR__) . '/config/database.php';

const AUTH_COOKIE = 'allergy_map_auth';
const AUTH_IDLE_SECONDS = 3600;
const AUTH_MAX_SECONDS = 86400;

function authNoStore(): void
{
    header('Cache-Control: private, no-store');
}

function authUsesHttps(): bool
{
    return !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off';
}

function authRequireTransport(): void
{
    if (getenv('APP_ENV') === 'production' && !authUsesHttps()) {
        authStop(403, 'HTTPSでアクセスしてください。');
    }
}

function authStop(int $status, string $message): void
{
    authNoStore();
    http_response_code($status);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

function authSessionDirectory(): string
{
    $path = getenv('AUTH_SESSION_DIR');
    if ($path === false || $path === '') {
        if (getenv('APP_ENV') === 'production') throw new RuntimeException('AUTH_SESSION_DIR is required');
        $path = sys_get_temp_dir() . '/allergy-map-auth-' . substr(hash('sha256', __DIR__), 0, 16);
        if (!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path)) {
            throw new RuntimeException('Auth session directory unavailable');
        }
    }
    $resolved = realpath($path);
    if ($resolved === false || !is_dir($resolved) || !is_writable($resolved)) {
        throw new RuntimeException('Auth session directory unavailable');
    }
    assertPrivateDatabasePath($resolved);
    return $resolved;
}

function startAuthSession(): void
{
    authRequireTransport();
    authNoStore();
    if (session_status() === PHP_SESSION_ACTIVE) {
        if (session_name() !== AUTH_COOKIE) throw new LogicException('Another session is open');
        return;
    }
    // A closed visit session leaves its ID in PHP's request state.
    // Select the authentication cookie explicitly when replacing that ID.
    if (session_id() !== '') {
        $cookie = $_COOKIE[AUTH_COOKIE] ?? '';
        session_id(is_string($cookie) && preg_match('/\A[a-zA-Z0-9,-]{22,256}\z/', $cookie) ? $cookie : '');
    }
    session_name(AUTH_COOKIE);
    if (!session_start([
        'save_handler' => 'files',
        'save_path' => authSessionDirectory(),
        'gc_maxlifetime' => AUTH_MAX_SECONDS,
        'use_strict_mode' => 1,
        'use_cookies' => 1,
        'use_only_cookies' => 1,
        'use_trans_sid' => 0,
        'cookie_lifetime' => 0,
        'cookie_path' => '/',
        'cookie_domain' => '',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => authUsesHttps(),
        'cache_limiter' => '',
    ])) {
        throw new RuntimeException('Auth session unavailable');
    }
}

function generateCsrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function verifyCsrfToken(mixed $token): bool
{
    return is_string($token) && strlen($token) === 64
        && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function logoutUser(): void
{
    $_SESSION = [];
    if (!session_regenerate_id(true)) throw new RuntimeException('Auth session rotation failed');
}

function establishAuthSession(array $user, int $now): void
{
    logoutUser();
    $_SESSION['auth'] = [
        'id' => (int) $user['id'],
        'logged_in_at' => $now,
        'last_access_at' => $now,
        'version' => (int) $user['session_version'],
    ];
}

<?php
require_once __DIR__ . '/security/session.php';

function allowsHeroOpening(bool $isUnfilteredHome = false): bool
{
    if (PHP_SAPI === 'cli') {
        return false;
    }

    authRequireTransport();
    $idleSeconds = 30 * 60;
    session_name('allergy_map_visit');
    ini_set('session.gc_maxlifetime', (string) max($idleSeconds, (int) ini_get('session.gc_maxlifetime')));
    if (!session_start([
        'use_strict_mode' => 1,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ])) {
        return false;
    }

    $now = time();
    $lastAccess = $_SESSION['last_access'] ?? 0;
    if ($now - $lastAccess >= $idleSeconds) {
        unset($_SESSION['opening_shown']);
    }

    $showOpening = $isUnfilteredHome && empty($_SESSION['opening_shown']);
    $_SESSION['last_access'] = $now;
    if ($showOpening) {
        $_SESSION['opening_shown'] = true;
    }
    session_write_close();

    return $showOpening;
}

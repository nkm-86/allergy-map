<?php
require_once dirname(__DIR__) . '/services/AuthService.php';

authRequireTransport();
if (PHP_SAPI !== 'cli' && isset($_COOKIE[AUTH_COOKIE])) {
    try {
        startAuthSession();
        $authUser = isset($_SESSION['auth']) ? currentUser($pdo ?? connectDatabase()) : null;
        $authLogoutToken = $authUser ? generateCsrfToken() : null;
    } catch (Throwable) {
        error_log('Allergy Map: could not read authentication state.');
    } finally {
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    }
}

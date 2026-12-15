<?php
require dirname(__DIR__, 2) . '/app/security/auth-request.php';

authRequest(static function (): void {
    authCheckMethod(['POST']);
    authCheckFormBody();
    startAuthSession();
    if (!verifyCsrfToken($_POST['csrf'] ?? null)) {
        authStop(403, 'フォームの有効期限が切れました。前の画面を開き直してください。');
    }
    $_SESSION = [];
    if (!session_destroy()) throw new RuntimeException('Logout failed');
    setcookie(AUTH_COOKIE, '', [
        'expires' => 1, 'path' => '/', 'secure' => authUsesHttps(),
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    authRedirect('../index.php');
});

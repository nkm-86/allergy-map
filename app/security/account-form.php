<?php
require_once __DIR__ . '/auth-request.php';

function showAccountForm(bool $registration): void
{
    authRequest(static function () use ($registration): void {
        $method = authCheckMethod(['GET', 'POST']);
        if ($method === 'POST') authCheckFormBody();

        startAuthSession();
        if ($method === 'POST' && !verifyCsrfToken($_POST['csrf'] ?? null)) {
            authStop(403, 'フォームの有効期限が切れました。前の画面を開き直してください。');
        }
        $pdo = connectDatabase();
        if (isLoggedIn($pdo)) authRedirect('mypage.php');
        authPasswordAlgorithm();
        $errors = [];
        $message = '';
        $notice = $_SESSION['registered'] ?? false;
        if ($method === 'GET') unset($_SESSION['registered']);
        if ($method === 'POST') {
            $loginId = normalizeLoginId($_POST['login_id'] ?? null);
            $rules = authAttemptRules($registration, $loginId);
            $now = time();
            $slots = reserveAuthAttempts($pdo, $rules, $now);
            if ($slots === null) {
                http_response_code(429);
                $message = '試行回数の上限に達しました。時間をおいて再度お試しください。';
            } elseif ($registration) {
                $errors = registerUser($pdo, $_POST);
                if (!$errors) {
                    $_SESSION['registered'] = true;
                    authRedirect('login.php');
                }
                http_response_code(422);
            } else {
                $user = authenticateUser($pdo, $loginId, $_POST['password'] ?? null);
                if ($user !== null) {
                    refundAuthLoginId($pdo, $rules['login_id'][0], $slots['login_id']);
                    establishAuthSession($user, time());
                    authRedirect('mypage.php');
                }
                http_response_code(422);
                $message = 'ユーザーIDまたはパスワードが正しくありません。';
            }
        }
        $csrf = generateCsrfToken();
        session_write_close();
        $sitePage = $registration ? 'register' : 'login';
        $title = $registration ? 'アカウント登録' : 'ログイン';
        require dirname(__DIR__) . '/components/account-page.php';
    });
}

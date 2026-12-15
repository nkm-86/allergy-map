<?php
require_once dirname(__DIR__) . '/services/AuthService.php';

ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');

function authRequest(callable $handler): void
{
    try {
        authRequireTransport();
        authNoStore();
        $handler();
    } catch (Throwable) {
        error_log('Allergy Map: authentication request failed.');
        authStop(503, '現在アカウント機能をご利用いただけません。時間をおいて再度お試しください。');
    }
}

function authCheckMethod(array $allowed): string
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        authStop(405, 'このリクエスト方法は使用できません。');
    }
    return $method;
}

function authCheckFormBody(int $maximumBytes = 8192): void
{
    $length = $_SERVER['CONTENT_LENGTH'] ?? '';
    if (!ctype_digit((string) $length) || (int) $length > $maximumBytes) {
        authStop(413, '送信内容が大きすぎます。');
    }
    $type = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
    if ($type !== 'application/x-www-form-urlencoded') {
        authStop(415, 'この送信形式は使用できません。');
    }
}

function authRedirect(string $path): void
{
    header('Location: ' . $path, true, 303);
    exit;
}

function authEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

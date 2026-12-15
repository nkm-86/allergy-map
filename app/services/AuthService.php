<?php
require_once dirname(__DIR__) . '/security/session.php';
require_once dirname(__DIR__) . '/security/rate-limit.php';

const AUTH_DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$azdFTW5RSVZ4LjBTRmlEMg$vXWT5dZ6xB2nE4TsVLAn5BCDjzNoB5xPdP0DmMWuhLo';

function authPasswordAlgorithm(): string
{
    if (!in_array('argon2id', password_algos(), true)) {
        throw new RuntimeException('Argon2id support is required');
    }
    return PASSWORD_ARGON2ID;
}

function normalizeLoginId(mixed $value): ?string
{
    return is_string($value) && preg_match('/\A[A-Za-z0-9_]{4,24}\z/', $value) === 1
        ? strtolower($value) : null;
}

function validAuthText(mixed $value, int $minimum, int $maximum): bool
{
    if (!is_string($value) || strlen($value) > 4 * $maximum
        || preg_match('//u', $value) !== 1) return false;
    $length = preg_match_all('/./us', $value);
    return $length >= $minimum && $length <= $maximum;
}

function registrationErrors(#[SensitiveParameter] array $input): array
{
    $errors = [];
    if (normalizeLoginId($input['login_id'] ?? null) === null) {
        $errors['login_id'] = '半角英数字とアンダースコアで4〜24文字入力してください。';
    }
    $nickname = $input['nickname'] ?? null;
    if (!validAuthText($nickname, 1, 30) || preg_match('/[\p{Cc}\p{Cf}]/u', $nickname)
        || preg_match('/\A\s*\z/u', $nickname)) {
        $errors['nickname'] = 'ニックネームを1〜30文字で入力してください。';
    }
    $password = $input['password'] ?? null;
    if (!validAuthText($password, 15, 128)) {
        $errors['password'] = 'パスワードを15〜128文字で入力してください。';
    }
    if (!is_string($input['password_confirm'] ?? null) || $password !== $input['password_confirm']) {
        $errors['password_confirm'] = 'パスワードと同じ内容を入力してください。';
    }
    return $errors;
}

function registerUser(PDO $pdo, #[SensitiveParameter] array $input): array
{
    $errors = registrationErrors($input);
    if ($errors) return $errors;
    $loginId = normalizeLoginId($input['login_id']);
    $duplicate = ['login_id' => 'このユーザーIDはすでに使われています。'];
    $lookup = $pdo->prepare('SELECT 1 FROM users WHERE login_id = ?');
    $lookup->execute([$loginId]);
    $exists = $lookup->fetchColumn() !== false;
    $lookup->closeCursor();
    if ($exists) return $duplicate;

    $hash = password_hash($input['password'], authPasswordAlgorithm());
    $insert = $pdo->prepare("INSERT INTO users (login_id, nickname, password_hash, role, status)
        VALUES (?, ?, ?, 'user', 'active') ON CONFLICT (login_id) DO NOTHING");
    $insert->execute([$loginId, $input['nickname'], $hash]);
    return $insert->rowCount() === 1 ? [] : $duplicate;
}

function authenticateUser(PDO $pdo, ?string $loginId, #[SensitiveParameter] mixed $password): ?array
{
    $algorithm = authPasswordAlgorithm();
    $user = false;
    if ($loginId !== null) {
        $query = $pdo->prepare('SELECT id, password_hash, status, session_version FROM users WHERE login_id = ?');
        $query->execute([$loginId]);
        $user = $query->fetch();
        $query->closeCursor();
    }
    $plausible = validAuthText($password, 15, 128);
    $hash = $user['password_hash'] ?? AUTH_DUMMY_HASH;
    // Also reject overlong bcrypt inputs if an older account is ever imported.
    $usable = $plausible && (password_get_info($hash)['algoName'] !== 'bcrypt'
        || (strlen($password) <= 72 && !str_contains($password, "\0")));
    $matches = password_verify($usable ? $password : '', $usable ? $hash : AUTH_DUMMY_HASH);
    if (!$usable || !$matches || !$user || $user['status'] !== 'active') return null;

    if (password_needs_rehash($hash, $algorithm)) {
        $update = $pdo->prepare('UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND password_hash = ? AND session_version = ?');
        $update->execute([password_hash($password, $algorithm), $user['id'], $hash, $user['session_version']]);
        if ($update->rowCount() !== 1) return null;
    }
    unset($user['password_hash']);
    return $user;
}

function currentUser(PDO $pdo, ?int $now = null): ?array
{
    $auth = $_SESSION['auth'] ?? null;
    if ($auth === null) return null;
    $now ??= time();
    if ($now - $auth['last_access_at'] < AUTH_IDLE_SECONDS && $now - $auth['logged_in_at'] < AUTH_MAX_SECONDS) {
        $query = $pdo->prepare('SELECT id, nickname, role, auto_apply_allergens FROM users
            WHERE id = ? AND status = ? AND session_version = ?');
        $query->execute([$auth['id'], 'active', $auth['version']]);
        $user = $query->fetch();
        if ($user) {
            $_SESSION['auth']['last_access_at'] = $now;
            return $user;
        }
    }
    logoutUser();
    return null;
}

function isLoggedIn(PDO $pdo): bool
{
    return currentUser($pdo) !== null;
}

function requireLogin(PDO $pdo): array
{
    startAuthSession();
    $user = currentUser($pdo);
    if ($user === null) {
        header('Location: login.php', true, 303);
        exit;
    }
    return $user;
}

function requireAdmin(PDO $pdo): array
{
    $user = requireLogin($pdo);
    if ($user['role'] !== 'admin') authStop(403, 'このページを表示する権限がありません。');
    return $user;
}

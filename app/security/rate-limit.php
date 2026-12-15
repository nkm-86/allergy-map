<?php
function authLimitSetting(string $name, int $default): int
{
    $value = filter_var(getenv($name), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 86400]]);
    return $value === false ? $default : $value;
}

function authAttemptSubject(string $kind, string $value): string
{
    $secret = getenv('AUTH_RATE_SECRET') ?: '';
    if (getenv('APP_ENV') === 'production' && strlen($secret) < 32) {
        throw new RuntimeException('AUTH_RATE_SECRET is required');
    }
    return $secret === '' ? $value : hash_hmac('sha256', $kind . ':' . $value, $secret);
}

function authAttemptRules(bool $registration, ?string $loginId = null): array
{
    $remote = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP);
    $ip = $remote === false ? 'unknown' : inet_ntop(inet_pton($remote));
    if ($registration) {
        return ['register_ip' => [authAttemptSubject('register_ip', $ip),
            authLimitSetting('AUTH_REGISTER_IP_LIMIT', 5), authLimitSetting('AUTH_REGISTER_WINDOW', 3600)]];
    }
    $window = authLimitSetting('AUTH_LOGIN_WINDOW', 900);
    $rules = ['login_ip' => [authAttemptSubject('login_ip', $ip), authLimitSetting('AUTH_LOGIN_IP_LIMIT', 30), $window]];
    if ($loginId !== null) {
        $rules['login_id'] = [authAttemptSubject('login_id', $loginId), authLimitSetting('AUTH_LOGIN_ID_LIMIT', 5), $window];
    }
    return $rules;
}

/** Reserve attempts before hashing. Return the window starts, or null if blocked. */
function reserveAuthAttempts(PDO $pdo, array $rules, int $now): ?array
{
    $pdo->beginTransaction();
    try {
        // Write first so concurrent requests cannot read the same available slot.
        $pdo->prepare('DELETE FROM auth_attempts WHERE expires_at <= ?')->execute([$now]);
        $lookup = $pdo->prepare('SELECT attempts, started_at FROM auth_attempts WHERE kind = ? AND subject = ?');
        $windows = [];
        foreach ($rules as $kind => [$subject, $limit, $window]) {
            $lookup->execute([$kind, $subject]);
            $row = $lookup->fetch();
            $lookup->closeCursor();
            if ($row && (int) $row['attempts'] >= $limit) {
                $pdo->commit();
                return null;
            }
            $windows[$kind] = $row ? (int) $row['started_at'] : $now;
        }
        $reserve = $pdo->prepare('INSERT INTO auth_attempts (kind, subject, attempts, started_at, expires_at)
            VALUES (?, ?, 1, ?, ?) ON CONFLICT (kind, subject) DO UPDATE SET attempts = attempts + 1');
        foreach ($rules as $kind => [$subject, $limit, $window]) {
            $reserve->execute([$kind, $subject, $now, $now + $window]);
        }
        $pdo->commit();
        return $windows;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function refundAuthLoginId(PDO $pdo, string $subject, int $windowStart): void
{
    $pdo->prepare("UPDATE auth_attempts SET attempts = attempts - 1
        WHERE kind = 'login_id' AND subject = ? AND started_at = ? AND attempts > 0")
        ->execute([$subject, $windowStart]);
}

<?php
function databasePath(): string {
    return getenv('DB_SQLITE_PATH') ?: dirname(__DIR__, 2) . '/sql/allergy_map.sqlite';
}

function assertPrivateDatabasePath(string $path): void {
    $public = realpath(dirname(__DIR__, 2) . '/public');
    if ($public === false) return;
    if (PHP_OS_FAMILY === 'Windows') {
        $public = strtolower($public);
        $path = strtolower($path);
    }
    if ($path === $public || str_starts_with($path, $public . DIRECTORY_SEPARATOR)) {
        throw new RuntimeException('DBとバックアップは公開ディレクトリの外に配置してください。');
    }
}

function privateDatabasePath(string $path): string {
    $parent = realpath(dirname($path));
    if ($parent === false) throw new RuntimeException('DBの親ディレクトリがありません。');
    $candidate = rtrim($parent, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($path);
    $resolved = realpath($path) ?: $candidate;
    assertPrivateDatabasePath($candidate);
    assertPrivateDatabasePath($resolved);
    return $resolved;
}

function openSqliteDatabase(string $path, bool $readOnly = false): PDO {
    $path = privateDatabasePath($path);
    if (!is_file($path)) throw new RuntimeException('DBがありません。既存のSQLiteを配置するか、初期構築コマンドを実行してください。');
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::SQLITE_ATTR_OPEN_FLAGS => $readOnly ? PDO::SQLITE_OPEN_READONLY : PDO::SQLITE_OPEN_READWRITE,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    return $pdo;
}

function connectDatabase(): PDO {
    return openSqliteDatabase(databasePath());
}

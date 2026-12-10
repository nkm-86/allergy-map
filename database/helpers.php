<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/app/config/database.php';

function verifyDatabase(PDO $pdo): void {
    if ($pdo->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN) !== ['ok']) {
        throw new RuntimeException('SQLiteの整合性チェックに失敗しました。');
    }
    if ($pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
        throw new RuntimeException('SQLiteの外部キー違反が見つかりました。');
    }
    if (!$pdo->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='restaurants'")->fetchColumn()) {
        throw new RuntimeException('Allergy Mapの店舗テーブルが見つかりません。');
    }
}

/** Reserve a new destination without overwriting an existing file or symlink. */
function reserveDatabaseFile(string $path): string {
    if (file_exists($path) || is_link($path)) throw new RuntimeException('出力先は既に存在します。');
    $path = privateDatabasePath($path);
    $file = @fopen($path, 'xb');
    if ($file === false) throw new RuntimeException('SQLiteファイルを新規作成できません。');
    fclose($file);
    if (PHP_OS_FAMILY !== 'Windows') chmod($path, 0600);
    return $path;
}

function snapshotDatabase(PDO $pdo, string $destination): string {
    $destination = reserveDatabaseFile($destination);
    try {
        $pdo->exec('VACUUM INTO ' . $pdo->quote($destination));
        verifyDatabase(openSqliteDatabase($destination, true));
        return $destination;
    } catch (Throwable $error) {
        unlink($destination);
        throw $error;
    }
}

function createDatabaseBackup(PDO $pdo, string $prefix): string {
    $directory = getenv('DB_BACKUP_DIR') ?: dirname(__DIR__) . '/storage/backups';
    if (!is_dir($directory)) {
        // Validate the nearest existing parent before creating any directories.
        $parent = $directory;
        while (!is_dir($parent) && dirname($parent) !== $parent) $parent = dirname($parent);
        assertPrivateDatabasePath(privateDatabasePath($parent));
        if (!mkdir($directory, 0700, true) && !is_dir($directory)) throw new RuntimeException('バックアップディレクトリを作成できません。');
    }
    $name = $prefix . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.sqlite';
    return snapshotDatabase($pdo, $directory . DIRECTORY_SEPARATOR . $name);
}

function getTableColumns(PDO $pdo, string $table): array {
    return $pdo->query('SELECT name FROM pragma_table_info(' . $pdo->quote($table) . ')')->fetchAll(PDO::FETCH_COLUMN);
}

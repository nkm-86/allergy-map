<?php
/**
 * マイグレーション・シード共通のCLI用ヘルパー
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function isSqliteDriver(PDO $pdo): bool {
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
}

function createDatabaseBackup(PDO $pdo, string $prefix, ?array $mysqlTables = null): string {
    $sqlite = isSqliteDriver($pdo);
    $directory = getenv('DB_BACKUP_DIR') ?: dirname(__DIR__) . '/storage/backups';
    if (!is_dir($directory)) {
        mkdir($directory, 0700, true);
    }
    $backup = $directory . '/' . $prefix . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if ($sqlite) {
        $pdo->exec('VACUUM INTO ' . $pdo->quote($backup . '.sqlite'));
    } else {
        $tables = $mysqlTables ?? $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $data = [];
        foreach ($tables as $table) {
            $quoted = '`' . str_replace('`', '``', $table) . '`';
            $data[$table] = [
                'schema' => $pdo->query('SHOW CREATE TABLE ' . $quoted)->fetch(PDO::FETCH_NUM)[1],
                'rows'   => $pdo->query('SELECT * FROM ' . $quoted)->fetchAll(),
            ];
        }
        if (file_put_contents($backup . '.json', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) === false) {
            throw new RuntimeException('Backup failed');
        }
    }
    return $backup;
}

function getTableColumns(PDO $pdo, string $table): array {
    if (isSqliteDriver($pdo)) {
        return array_column($pdo->query("PRAGMA table_info($table)")->fetchAll(), 'name');
    }
    return array_column($pdo->query("SHOW COLUMNS FROM $table")->fetchAll(), 'Field');
}

function getTableIndexes(PDO $pdo, string $table): array {
    if (isSqliteDriver($pdo)) {
        return array_column($pdo->query("PRAGMA index_list($table)")->fetchAll(), 'name');
    }
    return array_column($pdo->query("SHOW INDEX FROM $table")->fetchAll(), 'Key_name');
}

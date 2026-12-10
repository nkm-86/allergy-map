<?php
require_once __DIR__ . '/helpers.php';

try {
    $args = array_slice($argv, 1);
    if ($args === ['create']) {
        $backup = createDatabaseBackup(openSqliteDatabase(databasePath(), true), 'allergy-map');
        echo "Backup created and verified: $backup\n";
    } elseif (count($args) === 2 && $args[0] === 'verify') {
        verifyDatabase(openSqliteDatabase($args[1], true));
        echo "SQLite backup verified.\n";
    } elseif (count($args) === 3 && $args[0] === 'restore') {
        $source = openSqliteDatabase($args[1], true);
        verifyDatabase($source);
        $restored = snapshotDatabase($source, $args[2]);
        echo "Restored and verified: $restored\n";
    } else {
        throw new InvalidArgumentException('Usage: php database/backup.php create | verify <file> | restore <backup> <new-file>');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

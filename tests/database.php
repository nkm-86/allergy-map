<?php
require_once dirname(__DIR__) . '/database/helpers.php';

function checkDb(bool $condition, string $label): void {
    if (!$condition) throw new RuntimeException($label);
    echo "PASS $label\n";
}

function runDatabaseCommand(string $script, array $args = [], bool $expectSuccess = true): string {
    $process = proc_open([PHP_BINARY, $script, ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__));
    if (!is_resource($process)) throw new RuntimeException('Could not start PHP.');
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    foreach ($pipes as $pipe) fclose($pipe);
    $exitCode = proc_close($process);
    if (($exitCode === 0) !== $expectSuccess) throw new RuntimeException("$script: $stdout $stderr");
    return trim($stdout);
}

$directory = sys_get_temp_dir() . '/allergy-map-db-' . bin2hex(random_bytes(8));
mkdir($directory, 0700);
$path = $directory . '/test.sqlite';
$restore = $directory . '/restored.sqlite';
$bad = $directory . '/bad.sqlite';
$originalDb = getenv('DB_SQLITE_PATH');
$originalBackups = getenv('DB_BACKUP_DIR');
putenv("DB_SQLITE_PATH=$path");
putenv("DB_BACKUP_DIR=$directory/backups");
try {
    try {
        connectDatabase();
        throw new LogicException('Missing DB unexpectedly opened.');
    } catch (RuntimeException $error) {
        checkDb(!file_exists($path), 'connection never creates a missing DB');
    }
    try {
        privateDatabasePath(dirname(__DIR__) . '/public/unsafe.sqlite');
        throw new LogicException('Public path unexpectedly accepted.');
    } catch (RuntimeException $error) {
        checkDb(true, 'public DB path rejected');
    }

    runDatabaseCommand('database/init.php', ['--demo']);
    $pdo = connectDatabase();
    checkDb((int)$pdo->query('PRAGMA foreign_keys')->fetchColumn() === 1
        && (int)$pdo->query('PRAGMA busy_timeout')->fetchColumn() === 5000, 'SQLite connection pragmas');
    checkDb(array_map('intval', $pdo->query('SELECT id FROM restaurants ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)) === range(1, 10), 'demo IDs preserved');
    checkDb((int)$pdo->query('SELECT COUNT(*) FROM allergy_sources')->fetchColumn() === 0, 'demo does not mark official information reviewed');
    runDatabaseCommand('database/init.php', ['--demo'], false);
    checkDb((int)$pdo->query('SELECT COUNT(*) FROM restaurants')->fetchColumn() === 10, 'initialization refuses an existing database');

    // Exercise the upgrade path from the pre-001 fixture and reapply it to reviewed rows.
    $fixture = $directory . '/legacy.sqlite';
    putenv("DB_SQLITE_PATH=$fixture");
    runDatabaseCommand('tests/create-fixture.php');
    $legacy = connectDatabase();
    $sourceRows = $legacy->query("SELECT * FROM allergy_sources WHERE verification_status='verified' ORDER BY id")->fetchAll();
    $restaurantRows = $legacy->query('SELECT * FROM restaurants ORDER BY id')->fetchAll();
    foreach (['001_official_sources', '002_source_updated_at', '003_free_menu_status'] as $migration) {
        runDatabaseCommand("database/migrations/$migration.php");
    }
    checkDb(count($sourceRows) === 3 && $sourceRows === $legacy->query("SELECT * FROM allergy_sources WHERE verification_status='verified' ORDER BY id")->fetchAll()
        && $restaurantRows === $legacy->query('SELECT * FROM restaurants ORDER BY id')->fetchAll(), 'migration rerun preserves store and official review data');
    verifyDatabase($legacy);
    $legacy = null;

    putenv("DB_SQLITE_PATH=$path");
    runDatabaseCommand('database/seeds/official_sources.php');
    $beforeBackup = $pdo->query('SELECT * FROM allergy_sources ORDER BY id')->fetchAll();
    checkDb($pdo->query('PRAGMA journal_mode=WAL')->fetchColumn() === 'wal', 'WAL test database enabled');
    $pdo->exec('PRAGMA wal_autocheckpoint=0');
    $pdo->exec("UPDATE restaurants SET city='committed' WHERE id=1");
    $pdo->beginTransaction();
    $pdo->exec("UPDATE restaurants SET city='uncommitted' WHERE id=1");
    $output = runDatabaseCommand('database/backup.php', ['create']);
    $backup = substr($output, strlen('Backup created and verified: '));
    runDatabaseCommand('database/backup.php', ['verify', $backup]);
    runDatabaseCommand('database/backup.php', ['restore', $backup, $restore]);
    $restored = openSqliteDatabase($restore, true);
    checkDb($restored->query('SELECT city FROM restaurants WHERE id=1')->fetchColumn() === 'committed', 'live WAL backup restores the committed snapshot');
    checkDb(count($beforeBackup) === 3 && $beforeBackup === $restored->query('SELECT * FROM allergy_sources ORDER BY id')->fetchAll(), 'restore preserves official sources, IDs and timestamps');
    $pdo->rollBack();
    runDatabaseCommand('database/backup.php', ['restore', $backup, $path], false);
    checkDb($pdo->query('SELECT city FROM restaurants WHERE id=1')->fetchColumn() === 'committed', 'restore refuses to overwrite the original');
    file_put_contents($bad, 'not a database');
    runDatabaseCommand('database/backup.php', ['verify', $bad], false);
    checkDb(true, 'invalid backup rejected');
} finally {
    unset($pdo, $legacy, $restored);
    putenv($originalDb === false ? 'DB_SQLITE_PATH' : "DB_SQLITE_PATH=$originalDb");
    putenv($originalBackups === false ? 'DB_BACKUP_DIR' : "DB_BACKUP_DIR=$originalBackups");
    foreach (glob($directory . '/backups/*') ?: [] as $file) unlink($file);
    if (is_dir($directory . '/backups')) rmdir($directory . '/backups');
    foreach (glob($directory . '/*') ?: [] as $file) unlink($file);
    rmdir($directory);
}

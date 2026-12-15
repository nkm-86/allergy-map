<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/helpers.php';

$pdo = connectDatabase();
$backup = createDatabaseBackup($pdo, 'before-004');
$pdo->beginTransaction();
try {
    $pdo->exec(file_get_contents(dirname(__DIR__) . '/auth-schema.sql'));
    verifyDatabase($pdo);
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
echo "Migration 004 completed. Backup: $backup\n";

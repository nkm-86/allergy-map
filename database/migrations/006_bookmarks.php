<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/helpers.php';

$pdo = connectDatabase();
if (!$pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'restaurant_visits'")->fetchColumn()) {
    throw new RuntimeException('先にマイグレーション 005 を実行してください。');
}
$backup = createDatabaseBackup($pdo, 'before-006');
$pdo->beginTransaction();
try {
    $pdo->exec(file_get_contents(dirname(__DIR__) . '/bookmarks-schema.sql'));
    verifyDatabase($pdo);
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
echo "Migration 006 completed. Backup: $backup\n";

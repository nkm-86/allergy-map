<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/app/config/database.php';
require_once dirname(__DIR__) . '/helpers.php';
$pdo = connectDatabase();
$backup = createDatabaseBackup($pdo, 'sources');
$pdo->beginTransaction();
try {
    if (!in_array('updated_at', getTableColumns($pdo, 'allergy_sources'), true)) {
        $pdo->exec('ALTER TABLE allergy_sources ADD COLUMN updated_at DATETIME NULL');
        $pdo->exec('UPDATE allergy_sources SET updated_at=created_at WHERE updated_at IS NULL');
    }
    $pdo->exec('CREATE TRIGGER IF NOT EXISTS source_updated_insert AFTER INSERT ON allergy_sources WHEN NEW.updated_at IS NULL BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END');
    $pdo->exec('CREATE TRIGGER IF NOT EXISTS source_updated_change AFTER UPDATE ON allergy_sources WHEN NEW.updated_at IS OLD.updated_at BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END');
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}
echo "Source timestamps migrated. Backup: $backup\n";

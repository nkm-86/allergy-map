<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/app/config/database.php';
require_once dirname(__DIR__) . '/helpers.php';
$pdo = connectDatabase();
$sqlite = isSqliteDriver($pdo);
$backup = createDatabaseBackup($pdo, 'sources', ['restaurants', 'allergy_sources']);
$cols = getTableColumns($pdo, 'allergy_sources');
if (!in_array('updated_at',$cols,true)) {
    $pdo->exec('ALTER TABLE allergy_sources ADD COLUMN updated_at DATETIME'.($sqlite?' NULL':' NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
    $pdo->exec('UPDATE allergy_sources SET updated_at=created_at WHERE updated_at IS NULL');
}
if ($sqlite) {
    $pdo->exec('CREATE TRIGGER IF NOT EXISTS source_updated_insert AFTER INSERT ON allergy_sources WHEN NEW.updated_at IS NULL BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END');
    $pdo->exec('CREATE TRIGGER IF NOT EXISTS source_updated_change AFTER UPDATE ON allergy_sources WHEN NEW.updated_at IS OLD.updated_at BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END');
}
echo "Source timestamps migrated. Backup: $backup\n";

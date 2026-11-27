<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/app/config/database.php';
$pdo=connectDatabase();
$sqlite=$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite';
$dir=dirname(__DIR__,2).'/storage/backups';
if (!is_dir($dir)) mkdir($dir,0700,true);
$backup=$dir.'/sources-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(3));
if ($sqlite) $pdo->exec('VACUUM INTO '.$pdo->quote($backup.'.sqlite'));
else {
    $data=[];
    foreach (['restaurants','allergy_sources'] as $table) $data[$table]=['schema'=>$pdo->query("SHOW CREATE TABLE $table")->fetch(PDO::FETCH_NUM)[1],'rows'=>$pdo->query("SELECT * FROM $table")->fetchAll()];
    if (file_put_contents($backup.'.json',json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))===false) throw new RuntimeException('Backup failed');
}
$cols=$sqlite?array_column($pdo->query('PRAGMA table_info(allergy_sources)')->fetchAll(),'name'):array_column($pdo->query('SHOW COLUMNS FROM allergy_sources')->fetchAll(),'Field');
if (!in_array('updated_at',$cols,true)) {
    $pdo->exec('ALTER TABLE allergy_sources ADD COLUMN updated_at DATETIME'.($sqlite?' NULL':' NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
    $pdo->exec('UPDATE allergy_sources SET updated_at=created_at WHERE updated_at IS NULL');
}
if ($sqlite) {
    $pdo->exec('CREATE TRIGGER IF NOT EXISTS source_updated_insert AFTER INSERT ON allergy_sources WHEN NEW.updated_at IS NULL BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END');
    $pdo->exec('CREATE TRIGGER IF NOT EXISTS source_updated_change AFTER UPDATE ON allergy_sources WHEN NEW.updated_at IS OLD.updated_at BEGIN UPDATE allergy_sources SET updated_at=CURRENT_TIMESTAMP WHERE id=NEW.id; END');
}
echo "Source timestamps migrated. Backup: $backup\n";

<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__,2).'/app/config/database.php';
require_once dirname(__DIR__).'/helpers.php';
$pdo=connectDatabase();
$data=json_decode(file_get_contents(__DIR__.'/restaurant_locations.json'),true,512,JSON_THROW_ON_ERROR);
foreach ($data['locations'] as $location) {
    $q=$pdo->prepare('SELECT * FROM restaurants WHERE id=?'); $q->execute([$location['id']]); $row=$q->fetch();
    $q->closeCursor();
    if (!$row || $row['name']!==$location['name'] || $row['address']!==$location['address']) throw new RuntimeException('Store identity/address differs: '.$location['id']);
    if (!is_numeric($location['latitude']) || !is_numeric($location['longitude']) || abs($location['latitude'])>90 || abs($location['longitude'])>180) throw new RuntimeException('Invalid coordinates');
    if (($row['latitude']===null) !== ($row['longitude']===null)) throw new RuntimeException('Partial coordinate; manual review needed: '.$row['id']);
}
$backup=createDatabaseBackup($pdo, 'before-locations');
$pdo->beginTransaction();
try {
    $count=0;
    $update=$pdo->prepare('UPDATE restaurants SET latitude=?,longitude=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND latitude IS NULL AND longitude IS NULL');
    foreach ($data['locations'] as $location) {
        $update->execute([$location['latitude'],$location['longitude'],$location['id']]);
        $count+=$update->rowCount();
    }
    $pdo->commit();
} catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
echo "Registered $count locations; existing coordinates preserved. Backup: $backup\n";

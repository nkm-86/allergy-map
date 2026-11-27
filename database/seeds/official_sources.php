<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__,2).'/app/config/database.php';
require_once dirname(__DIR__,2).'/app/services/RestaurantSearchService.php';
$pdo=connectDatabase();
// These exact sources were explicitly confirmed by the user. No allergen coverage is inferred.
$sources=[
 ['スシロー 梅田茶屋町店','https://www.akindo-sushiro.co.jp/menu/allergy.html','web','スシロー 公式アレルギー情報'],
 ['びっくりドンキー 梅田東店','https://www.bikkuri-donkey.com/control-panel/uploads/2026/10/osaka-2.pdf','pdf','びっくりドンキー 大阪アレルギー情報'],
 ['吉野家 新梅田食堂街店','https://www.yoshinoya.com/pdf/allergy/','pdf','吉野家 メニュー別アレルギー情報'],
];
$pdo->beginTransaction();
try {
 foreach ($sources as [$name,$url,$type,$title]) {
    if (!validSourceUrl($url)) throw new RuntimeException('Invalid source URL');
    $q=$pdo->prepare('SELECT id FROM restaurants WHERE name=?'); $q->execute([$name]); $ids=$q->fetchAll(PDO::FETCH_COLUMN);
    if (count($ids)!==1) throw new RuntimeException('Target restaurant missing or ambiguous: '.$name);
    $q=$pdo->prepare('SELECT id FROM allergy_sources WHERE restaurant_id=? AND source_url=?'); $q->execute([$ids[0],$url]);
    $existing=$q->fetchColumn();
    if (!$existing) {
        $pdo->prepare("INSERT INTO allergy_sources(restaurant_id,source_url,source_type,title,verification_status,checked_at,updated_at) VALUES(?,?,?,?,'verified',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)")->execute([$ids[0],$url,$type,$title]);
    } else {
        // Do not overwrite later invalidation or advance the check date on a rerun.
        $pdo->prepare("UPDATE allergy_sources SET verification_status='verified',checked_at=CURRENT_TIMESTAMP,updated_at=CURRENT_TIMESTAMP,source_type=?,title=? WHERE id=? AND verification_status='pending' AND checked_at IS NULL")->execute([$type,$title,$existing]);
    }
 }
 $pdo->commit();
} catch (Throwable $e) { $pdo->rollBack(); throw $e; }
echo "Three user-confirmed sources seeded. Existing reviews preserved.\n";

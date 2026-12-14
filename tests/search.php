<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/app/config/database.php';
require_once dirname(__DIR__) . '/app/services/RestaurantSearchService.php';
// Fixed in-memory fixtures: never open or modify the development database.
$pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$pdo->exec('CREATE TABLE restaurants(id INTEGER PRIMARY KEY,name TEXT,address TEXT,genre_code TEXT,prefecture_code TEXT)');
$pdo->exec('CREATE TABLE allergy_sources(id INTEGER PRIMARY KEY,restaurant_id INTEGER,source_url TEXT,verification_status TEXT,checked_at TEXT)');
$pdo->exec('CREATE TABLE allergens(code TEXT PRIMARY KEY,name_ja TEXT,sort_order INTEGER)');
$pdo->exec("INSERT INTO allergens VALUES('egg','卵',0),('milk','乳',1),('wheat','小麦',2)");
$pdo->exec('CREATE TABLE source_allergens(source_id INTEGER,allergen_code TEXT,coverage_status TEXT,free_menu_status TEXT DEFAULT \'not_confirmed\',checked_at TEXT)');
$pdo->exec("INSERT INTO restaurants VALUES(1,'A','大阪府大阪市','cafe','27'),(2,'B','東京都','japanese','13')");
$today = gmdate('Y-m-d');
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); echo "PASS $message\n"; }
check(count(searchRestaurants($pdo,['prefecture'=>'27']))===1,'prefecture filter');
check(count(searchRestaurants($pdo,['genre'=>'cafe']))===1,'genre filter');
check(count(searchRestaurants($pdo,['keyword'=>'cafe']))===0,'keyword does not search genre');
$pdo->exec("INSERT INTO allergy_sources VALUES(1,1,'https://example.com/a','pending','$today')");
$pdo->exec("INSERT INTO source_allergens(source_id,allergen_code,coverage_status,checked_at) VALUES(1,'egg','published','$today')");
check(!searchRestaurants($pdo,['allergies'=>['egg']]),'pending source excluded even with published coverage');
$pdo->exec("UPDATE allergy_sources SET verification_status='verified'");
check(count(searchRestaurants($pdo,['allergies'=>['egg']]))===1,'verified and published included');
check(count(searchRestaurants($pdo,['official'=>'1']))===1,'official source filter');
$pdo->exec("UPDATE allergy_sources SET verification_status='invalid'");
check(!searchRestaurants($pdo,['official'=>'1']),'invalid-only restaurant excluded');
$pdo->exec("UPDATE allergy_sources SET verification_status='pending'");
check(!searchRestaurants($pdo,['official'=>'1']),'pending-only restaurant excluded');
$pdo->exec("UPDATE allergy_sources SET verification_status='verified'");
$pdo->exec("INSERT INTO allergy_sources VALUES(2,1,'https://example.com/b','verified','$today')");
$pdo->exec("INSERT INTO source_allergens(source_id,allergen_code,coverage_status,checked_at) VALUES(2,'egg','published','$today'),(2,'milk','not_applicable','$today')");
check(count(searchRestaurants($pdo,['allergies'=>['egg']]))===1,'multiple sources never duplicate restaurants');
check(!searchRestaurants($pdo,['allergies'=>['egg','milk']]),'all selected allergens required; not_applicable excluded');
$pdo->exec("UPDATE source_allergens SET coverage_status='not_confirmed'");
check(!searchRestaurants($pdo,['allergies'=>['egg']]),'not_confirmed excluded');
$pdo->exec("UPDATE source_allergens SET coverage_status='published',checked_at=NULL");
check(!searchRestaurants($pdo,['allergies'=>['egg']]),'missing check date excluded');
check(!searchRestaurants($pdo,['keyword'=>"' OR 1=1 --"]),'keyword parameterized');
check(!searchRestaurants($pdo,['keyword'=>[], 'allergies'=>[[]]]),'malformed parameters rejected');
check(!searchRestaurants($pdo,['allergies'=>['egg','sesame']]),'unknown allergen never silently dropped');
check(!searchValidationErrors($pdo, ['allergies'=>['cashew']])
    && countRestaurants($pdo, ['allergies'=>['cashew']])===0, 'known required item without published data returns zero matches');
check(!searchRestaurants($pdo,['allergies'=>'egg']),'scalar allergen condition rejected');
check(!searchRestaurants($pdo,['allergies'=>array_fill(0,33,'egg')]),'too many allergen conditions rejected');
$pdo->exec("UPDATE source_allergens SET coverage_status='published',free_menu_status='available',checked_at='$today' WHERE source_id=1 AND allergen_code='egg'");
$pdo->exec("UPDATE source_allergens SET coverage_status='published',free_menu_status='not_confirmed',checked_at='$today' WHERE source_id=2 AND allergen_code='milk'");
check(!searchRestaurants($pdo,['free_allergies'=>['egg']]),'free menu search disabled');
check(!searchRestaurants($pdo,['free_allergies'=>['egg','milk']]),'combined free menu search disabled');
check(!searchRestaurants($pdo,['free_allergies'=>['milk']]),'free_menu_status not_confirmed excluded');
check(freeMenuCodes($pdo,1)===['egg'],'freeMenuCodes returns available codes');
check(allergenDisplayTags($pdo,1)===['卵不使用メニューあり','乳の情報あり'],'allergenDisplayTags generates Japanese labels from codes');

$pdo->exec("UPDATE allergy_sources SET checked_at=NULL");
check(!searchRestaurants($pdo,['official'=>'1']),'verified without date excluded');
check(officialTags($pdo,1)===['公式情報の再確認が必要'],'missing date label');
$pdo->exec("UPDATE allergy_sources SET checked_at='2000-01-01'");
check(!searchRestaurants($pdo,['allergies'=>['egg']]),'stale source excluded');
check(!publishedCodes($pdo,1) && !freeMenuCodes($pdo,1) && !allergenDisplayTags($pdo,1),'stale source tags excluded');
$pdo->exec("UPDATE allergy_sources SET checked_at='2999-01-01'");
check(!searchRestaurants($pdo,['official'=>'1']),'future date excluded');
$pdo->exec("UPDATE allergy_sources SET checked_at='2026-02-30'");
check(!searchRestaurants($pdo,['official'=>'1']),'invalid calendar date excluded');
check(officialTagsByRestaurantIds($pdo,[1,2])[1]===['公式情報の再確認が必要'],'batch status consistent');
check(resolveRestaurantImage('img/../sql/allergy_map.sqlite', dirname(__DIR__) . '/public')===null,'outside image path rejected');
check(resolveRestaurantImage('img/icons/map.svg', dirname(__DIR__) . '/public')==='img/icons/map.svg','public image resolves');
check(!searchRestaurants($pdo, ['keyword'=>'%_']), 'wildcards are literal keywords');
foreach (['official'=>'unexpected', 'genre'=>'missing', 'prefecture'=>'99'] as $key => $value) {
    check(!searchRestaurants($pdo, [$key=>$value]), "invalid $key cannot broaden search");
}
$updateReview = $pdo->prepare('UPDATE allergy_sources SET checked_at=?');
$cutoff = sourceReviewNow() - SOURCE_REVIEW_DAYS * 86400;
foreach ([[$cutoff, true], [$cutoff - 1, false], [sourceReviewNow(), true], [sourceReviewNow() + 1, false]] as [$date, $verified]) {
    $updateReview->execute([gmdate('Y-m-d H:i:s', $date)]);
    check((countRestaurants($pdo, ['official'=>'1']) === 1) === $verified
        && (officialTags($pdo, 1) === ['公式情報確認済み']) === $verified, "UTC cutoff agreement at offset " . ($date - $cutoff));
}

check(countRestaurants($pdo, ['genre'=>'cafe'])===1, 'total count uses the same filter');
check(countRestaurants($pdo, ['free_allergies'=>['egg']])===0, 'invalid filter returns zero count');
for ($id=3; $id<=123; $id++) {
    $pdo->prepare('INSERT INTO restaurants VALUES(?,?,?,?,?)')->execute([$id, 'Test '.$id, '大阪府', 'cafe', '27']);
}
check(countRestaurants($pdo, [])===123, 'total includes records after 100');
check(count(searchRestaurants($pdo, [], 20, 100))===20, 'page beyond first 100 records');
check(searchRestaurants($pdo, [], 20, 100)[0]['id']==101, 'stable page offset');
check(array_column(searchRestaurants($pdo, ['keyword'=>'Test'], 2, 0, 'name'), 'id')===[10, 100], 'name sort applies before pagination');
check(requestedSearchPage(['page'=>'2'])===2 && requestedSearchPage(['page'=>['2']])===null, 'page validation');
check(str_contains(searchPageUrl(['allergies'=>['egg']],2),'allergies%5B0%5D=egg&page=2'), 'page keeps allergen filter');
check(str_contains(searchPageUrl(['sort'=>'name'], 2), 'sort=name&page=2'), 'page keeps name sort');
check(parseReviewDate("2026-01-01\0")===null, 'malformed date cannot raise ValueError');

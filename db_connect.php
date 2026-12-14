<?php
/**
 * DB接続および画面共通のマスタ定義を読み込むエントリーポイント
 * 各画面（index.php / map.php / detail.php）の先頭から require_once される
 */
require_once __DIR__ . "/app/config/database.php";
require_once __DIR__ . "/app/services/RestaurantSearchService.php";

// SQLite接続と検索用マスタを準備する。
try {
    $pdo = connectDatabase();
    // DBで登録済みの品目だけを共通マスタの名称・順序で表示する。
    $ALLERGY_OPTIONS = registeredAllergenOptions($pdo);
    $SEARCH_ALLERGY_OPTIONS = searchableAllergenOptions($ALLERGY_OPTIONS);
} catch (Throwable $e) {
    error_log('Database initialization error: ' . $e->getMessage());
    if (PHP_SAPI === 'cli') {
        throw $e;
    }
    http_response_code(500);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="ja"><head><meta charset="UTF-8"><title>エラー | Allergy Map</title></head><body><h1>現在サービスをご利用いただけません</h1><p>時間をおいて再度お試しください。</p></body></html>';
    exit;
}

$GENRE_OPTIONS = restaurantGenres();
$PREFECTURES = restaurantPrefectures();

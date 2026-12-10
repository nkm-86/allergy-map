<?php
/**
 * DB接続および画面共通のマスタ定義を読み込むエントリーポイント
 * 各画面（index.php / map.php / detail.php）の先頭から require_once される
 */
require_once __DIR__ . "/app/config/database.php";
require_once __DIR__ . "/app/services/RestaurantSearchService.php";

// DB接続（環境変数 DB_DRIVER=sqlite または mysql に従う）
try {
    $pdo = connectDatabase();
    // アレルゲン品目マスタをDBから取得（code => name_ja、例: 'egg' => '卵'）
    // 絞り込みフォームやタグ表示の変換元として共通利用する
    $ALLERGY_OPTIONS = $pdo->query('SELECT code,name_ja FROM allergens ORDER BY sort_order')->fetchAll(PDO::FETCH_KEY_PAIR);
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

// 検索フォーム用のジャンル選択肢（genre_code => 表示名）
$GENRE_OPTIONS = [
    'japanese' => '和食',
    'western'  => '洋食',
    'chinese'  => '中華',
    'cafe'     => 'カフェ',
    'fastfood' => 'ファストフード',
];

// 都道府県マスタ（JISコード '01'〜'47' => 都道府県名）
$PREFECTURES = array_combine(array_map(fn($n)=>str_pad((string)$n,2,'0',STR_PAD_LEFT),range(1,47)), explode(',', '北海道,青森県,岩手県,宮城県,秋田県,山形県,福島県,茨城県,栃木県,群馬県,埼玉県,千葉県,東京都,神奈川県,新潟県,富山県,石川県,福井県,山梨県,長野県,岐阜県,静岡県,愛知県,三重県,滋賀県,京都府,大阪府,兵庫県,奈良県,和歌山県,鳥取県,島根県,岡山県,広島県,山口県,徳島県,香川県,愛媛県,高知県,福岡県,佐賀県,長崎県,熊本県,大分県,宮崎県,鹿児島県,沖縄県'));

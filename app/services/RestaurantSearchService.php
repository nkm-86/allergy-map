<?php
require_once __DIR__ . '/AllergenService.php';
require_once __DIR__ . '/RestaurantService.php';
require_once __DIR__ . '/../config/search-options.php';

/**
 * 飲食店検索・アレルギー表示タグ生成の共通サービス
 *
 * 【DBテーブルの役割】
 * - restaurants      : 店舗の基本情報（店名・住所・ジャンル・座標など）
 * - allergy_sources  : 店舗ごとの公式アレルギー情報源（URL・確認状態 verified/pending/invalid）
 * - allergens        : アレルゲン品目マスタ（code: egg/milk等, name_ja: 卵/乳等）
 * - source_allergens : 情報源ごとの品目別ステータス
 *     - coverage_status  : 公式資料への記載状況（published=掲載あり / not_confirmed=未確認 / not_applicable=対象外）
 *     - free_menu_status : 不使用メニューの有無（available=不使用あり / none=なし / not_confirmed=未確認）
 */

/** GETパラメータ等から文字列を安全に取得して前後空白を除去する */
function requestText(array $input, string $key): string {
    return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
}

/** 配列パラメータから空文字を除いた一意な文字列リストを上限付きで取得する */
function sanitizeCodeList($value, ?array $allowedCodes = null, int $maxItems = 32): array {
    if (!is_array($value)) {
        return [];
    }
    $clean = [];
    foreach ($value as $item) {
        if (!is_string($item)) {
            continue;
        }
        $trimmed = trim($item);
        if ($trimmed === '') {
            continue;
        }
        if ($allowedCodes !== null && !in_array($trimmed, $allowedCodes, true)) {
            continue;
        }
        if (!in_array($trimmed, $clean, true)) {
            $clean[] = $trimmed;
            if (count($clean) >= $maxItems) {
                break;
            }
        }
    }
    return $clean;
}

/** 検索条件の誤った緩和を防ぐ。一覧・地図・サービスで共有する。 */
function searchValidationErrors(PDO $pdo, array $input): array {
    $errors = [];
    foreach (['keyword', 'genre', 'prefecture', 'official'] as $key) {
        if (array_key_exists($key, $input) && (!is_string($input[$key]) || strlen($input[$key]) > 512)) {
            $errors[] = '検索条件の形式または文字数が正しくありません。';
            break;
        }
    }
    foreach (['genre' => restaurantGenres(), 'prefecture' => restaurantPrefectures()] as $key => $options) {
        $value = requestText($input, $key);
        if ($value !== '' && !array_key_exists($value, $options)) {
            $errors[] = '未対応のジャンルまたは都道府県が指定されています。';
        }
    }
    if (isset($input['official']) && is_string($input['official'])
        && !in_array(trim($input['official']), ['', '0', '1'], true)) {
        $errors[] = '公式情報の検索条件が正しくありません。';
    }
    if (array_key_exists('free_allergies', $input)) {
        $errors[] = '不使用メニュー検索は現在停止しています。同じ料理で複数品目が不使用かは判定できません。';
    }
    if (array_key_exists('allergies', $input)) {
        $items = $input['allergies'];
        if (!is_array($items) || $items !== array_values($items) || count($items) > 32) {
            $errors[] = 'アレルゲン検索条件の形式または件数が正しくありません。';
        } else {
            $allowed = allowedAllergenCodes($pdo);
            foreach ($items as $code) {
                if (!is_string($code) || !in_array($code, $allowed, true)) {
                    $errors[] = '未対応または不正なアレルゲンが指定されています。条件を確認してください。';
                    break;
                }
            }
        }
    }
    return $errors;
}

/**
 * 店舗一覧・地図ページ共通の検索処理
 */
function buildRestaurantSearchQuery(PDO $pdo, array $input): array {
    $sql = ' FROM restaurants r WHERE 1=1';
    $params = [];

    $keyword = requestText($input, 'keyword');
    if ($keyword !== '') {
        $sql .= " AND (r.name LIKE ? ESCAPE '!' OR r.address LIKE ? ESCAPE '!')";
        $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $params[] = $pattern;
        $params[] = $pattern;
    }

    foreach (['genre' => 'genre_code', 'prefecture' => 'prefecture_code'] as $key => $column) {
        if (($value = requestText($input, $key)) !== '') {
            $sql .= " AND r.$column=?";
            $params[] = $value;
        }
    }

    // 公式情報源が1件以上「確認済み(verified)」の店舗に絞り込む
    if (requestText($input, 'official') === '1') {
        $sql .= " AND EXISTS (SELECT 1 FROM allergy_sources s WHERE s.restaurant_id=r.id AND " . verifiedSourceCondition($pdo) . ")";
    }

    // 指定した全品目について公式資料の記載を探す。不使用検索ではない。
    foreach (array_unique($input['allergies'] ?? []) as $code) {
        $sql .= " AND EXISTS (SELECT 1 FROM allergy_sources s JOIN source_allergens sa ON sa.source_id=s.id WHERE s.restaurant_id=r.id AND " . verifiedSourceCondition($pdo) . " AND sa.allergen_code=? AND sa.coverage_status='published' AND " . currentReviewCondition($pdo, 'sa.checked_at') . ")";
        $params[] = $code;
    }

    return [$sql, $params];
}

function countRestaurants(PDO $pdo, array $input): int {
    if (searchValidationErrors($pdo, $input)) return 0;
    [$where, $params] = buildRestaurantSearchQuery($pdo, $input);
    $stmt = $pdo->prepare('SELECT COUNT(*)' . $where);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function searchRestaurants(PDO $pdo, array $input, ?int $limit = null, int $offset = 0, string $sort = 'registration'): array {
    if (searchValidationErrors($pdo, $input)) return [];
    [$where, $params] = buildRestaurantSearchQuery($pdo, $input);
    $sql = 'SELECT r.*' . $where . ' ORDER BY ' . ($sort === 'name' ? 'r.name, r.id' : 'r.id');
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . max(0, (int)$offset);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** 検索条件を画面間で引き継ぐためのクエリ文字列を生成する */
function buildFilterQueryString(array $input): string {
    $params = [];
    foreach (['keyword', 'genre', 'prefecture', 'official'] as $key) {
        $val = requestText($input, $key);
        if ($val !== '') {
            $params[$key] = $val;
        }
    }
    $allergens = sanitizeCodeList($input['allergies'] ?? []);
    if ($allergens) {
        $params['allergies'] = $allergens;
    }
    return $params ? '?' . http_build_query($params) : '';
}

/** ページ番号は正整数のみ。巨大な値の整数オーバーフローを防ぐ。 */
function requestedSearchPage(array $input): ?int {
    if (!array_key_exists('page', $input)) return 1;
    $value = $input['page'];
    if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,8}$/D', $value)) return null;
    return (int)$value;
}

function searchPageUrl(array $input, int $page): string {
    $query = buildFilterQueryString($input);
    $sort = requestText($input, 'sort') === 'name' ? 'sort=name&' : '';
    return 'index.php' . ($query ? $query . '&' : '?') . $sort . 'page=' . $page . '#search';
}

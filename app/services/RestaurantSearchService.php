<?php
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

/** 許可されたアレルゲンコード一覧をDBから取得する */
function allowedAllergenCodes(PDO $pdo): array {
    return $pdo->query('SELECT code FROM allergens')->fetchAll(PDO::FETCH_COLUMN);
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

/** 暫定的な再確認期限（日）。安全性の保証期間ではない。 */
const SOURCE_REVIEW_DAYS = 365;

/** 確認日時の厳密なUTC解析。旧データの日付のみの形式も許容する。 */
function parseReviewDate(?string $value): ?int {
    if ($value === null || !preg_match('/^\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?$/D', $value)) return null;
    if (strlen($value) === 10) $value .= ' 00:00:00';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
    return $date !== false && $date->format('Y-m-d H:i:s') === $value ? $date->getTimestamp() : null;
}

/** 確認済みとして扱う日時の条件。列名は内部の固定値のみを渡す。 */
function currentReviewCondition(PDO $pdo, string $column): string {
    $now = time();
    $from = $pdo->quote(gmdate('Y-m-d H:i:s', $now - SOURCE_REVIEW_DAYS * 86400));
    $to = $pdo->quote(gmdate('Y-m-d H:i:s', $now));
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $normalized = "CASE WHEN length($column)=10 THEN $column || ' 00:00:00' ELSE $column END";
        return "(datetime($column, '+0 seconds') = ($normalized) AND datetime($column, '+0 seconds') BETWEEN $from AND $to)";
    }
    return "($column BETWEEN $from AND $to AND DAYOFMONTH($column) BETWEEN 1 AND DAYOFMONTH(LAST_DAY($column)))";
}

function verifiedSourceCondition(PDO $pdo): string {
    return "s.verification_status='verified' AND " . currentReviewCondition($pdo, 's.checked_at');
}

/**
 * 店舗一覧・地図ページ共通の検索処理
 */
function buildRestaurantSearchQuery(PDO $pdo, array $input): array {
    $sql = ' FROM restaurants r WHERE 1=1';
    $params = [];

    $keyword = requestText($input, 'keyword');
    if ($keyword !== '') {
        $sql .= ' AND (r.name LIKE ? OR r.address LIKE ?)';
        $params[] = "%$keyword%";
        $params[] = "%$keyword%";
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

function searchRestaurants(PDO $pdo, array $input, ?int $limit = null, int $offset = 0): array {
    if (searchValidationErrors($pdo, $input)) return [];
    [$where, $params] = buildRestaurantSearchQuery($pdo, $input);
    $sql = 'SELECT r.*' . $where . ' ORDER BY r.id';
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . max(0, (int)$offset);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** 公式情報源に「掲載あり(published)」と確認済みの品目コード一覧を返す */
function publishedCodes(PDO $pdo, int $id): array {
    $q = $pdo->prepare("SELECT DISTINCT sa.allergen_code FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id WHERE s.restaurant_id=? AND " . verifiedSourceCondition($pdo) . " AND sa.coverage_status='published' AND " . currentReviewCondition($pdo, 'sa.checked_at') . "");
    $q->execute([$id]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
}

/** http / https の安全なURLかどうかを検証する */
function validSourceUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
}

/** 確認日時が一定日数（デフォルト365日）を超過しているか判定する */
function isSourceStale(?string $checkedAt, int $maxDays = SOURCE_REVIEW_DAYS): bool {
    $ts = parseReviewDate($checkedAt);
    return $ts === null || $ts > time() || time() - $ts > $maxDays * 86400;
}

function effectiveSourceState(array $source): string {
    $state = $source['verification_status'] ?? 'pending';
    if ($state !== 'verified') return $state;
    return isSourceStale($source['checked_at'] ?? null) ? 'stale' : 'verified';
}

/** 店舗の確認状態配列から表示用ラベルを決定する */
function resolveOfficialTagFromStates(array $states): array {
    if (in_array('verified', $states, true)) {
        return ['公式情報確認済み'];
    }
    if (in_array('stale', $states, true)) {
        return ['公式情報の再確認が必要'];
    }
    if (in_array('pending', $states, true)) {
        return ['公式情報確認待ち'];
    }
    return [$states ? '公式情報に問題あり' : '公式情報未登録'];
}

/** 店舗の公式情報源の確認状態を日本語ラベルに変換して返す */
function officialTags(PDO $pdo, int $id): array {
    $q = $pdo->prepare('SELECT verification_status, checked_at FROM allergy_sources WHERE restaurant_id=?');
    $q->execute([$id]);
    return resolveOfficialTagFromStates(array_map('effectiveSourceState', $q->fetchAll(PDO::FETCH_ASSOC)));
}

/** 複数店舗の公式情報確認状態を一括取得する（N+1防止） */
function officialTagsByRestaurantIds(PDO $pdo, array $ids): array {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT restaurant_id, verification_status, checked_at FROM allergy_sources WHERE restaurant_id IN ($placeholders)");
    $q->execute($ids);
    $grouped = [];
    foreach ($ids as $id) {
        $grouped[$id] = [];
    }
    foreach ($q->fetchAll() as $row) {
        $grouped[(int)$row['restaurant_id']][] = effectiveSourceState($row);
    }
    $result = [];
    foreach ($grouped as $id => $states) {
        $result[$id] = resolveOfficialTagFromStates($states);
    }
    return $result;
}

/** 店舗ごとの品目別掲載状況（allergen_code => coverage_status）を返す（詳細画面のアイコン表示用） */
function allergenCoverage(PDO $pdo, int $id): array {
    $q = $pdo->prepare("SELECT sa.allergen_code,sa.coverage_status FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id WHERE s.restaurant_id=? AND " . verifiedSourceCondition($pdo) . " AND " . currentReviewCondition($pdo, 'sa.checked_at') . "");
    $q->execute([$id]);
    $states = [];
    foreach ($q->fetchAll() as $row) {
        $code = $row['allergen_code'];
        $status = $row['coverage_status'];
        if ($status === 'published' || (!isset($states[$code]) && $status === 'not_applicable')) {
            $states[$code] = $status;
        }
    }
    return $states;
}

/** 不使用メニューあり（coverage_status='published' かつ free_menu_status='available'）と確認済みの品目コード一覧をマスタ順で返す */
function freeMenuCodes(PDO $pdo, int $id): array {
    $q = $pdo->prepare("SELECT DISTINCT sa.allergen_code, a.sort_order FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id JOIN allergens a ON a.code=sa.allergen_code WHERE s.restaurant_id=? AND " . verifiedSourceCondition($pdo) . " AND sa.coverage_status='published' AND sa.free_menu_status='available' AND " . currentReviewCondition($pdo, 'sa.checked_at') . " ORDER BY a.sort_order");
    $q->execute([$id]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
}

/** 行データから品目別表示タグを構築する共通ロジック */
function buildAllergenDisplayTags(array $rows): array {
    $byCode = [];
    foreach ($rows as $row) {
        $code = $row['code'];
        if ($row['coverage_status'] === 'published' && $row['free_menu_status'] === 'available') {
            $byCode[$code] = $row['name_ja'] . '不使用メニューあり';
        } elseif (!isset($byCode[$code]) && $row['coverage_status'] === 'published') {
            $byCode[$code] = $row['name_ja'] . 'の情報あり';
        }
    }
    return array_values($byCode);
}

/**
 * DBの品目コード（egg, milk 等）とステータスから画面表示用タグを自動生成する
 */
function allergenDisplayTags(PDO $pdo, int $id): array {
    $q = $pdo->prepare("SELECT a.code, a.name_ja, sa.free_menu_status, sa.coverage_status FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id JOIN allergens a ON a.code=sa.allergen_code WHERE s.restaurant_id=? AND " . verifiedSourceCondition($pdo) . " AND " . currentReviewCondition($pdo, 'sa.checked_at') . " ORDER BY a.sort_order");
    $q->execute([$id]);
    return buildAllergenDisplayTags($q->fetchAll());
}

/** 複数店舗のアレルゲン表示タグを一括取得する（N+1防止） */
function allergenDisplayTagsByRestaurantIds(PDO $pdo, array $ids): array {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT s.restaurant_id, a.code, a.name_ja, sa.free_menu_status, sa.coverage_status FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id JOIN allergens a ON a.code=sa.allergen_code WHERE s.restaurant_id IN ($placeholders) AND " . verifiedSourceCondition($pdo) . " AND " . currentReviewCondition($pdo, 'sa.checked_at') . " ORDER BY a.sort_order");
    $q->execute($ids);
    $grouped = [];
    foreach ($ids as $id) {
        $grouped[$id] = [];
    }
    foreach ($q->fetchAll() as $row) {
        $grouped[(int)$row['restaurant_id']][] = $row;
    }
    $result = [];
    foreach ($grouped as $id => $rows) {
        $result[$id] = buildAllergenDisplayTags($rows);
    }
    return $result;
}

/** 店舗画像パスを正規化し、実在するファイルのみ返す */
function resolveRestaurantImage(?string $imagePath, string $baseDir): ?string {
    $normalized = str_replace('\\', '/', trim((string)($imagePath ?? '')));
    if (!str_starts_with($normalized, 'img/') || preg_match('/[\x00-\x1F?#%]/', $normalized) || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $normalized)
        || !preg_match('~\.(?:png|jpe?g|webp|gif|svg|avif)$~i', $normalized)) {
        return null;
    }
    $root = realpath($baseDir . '/img');
    $file = realpath($baseDir . '/' . $normalized);
    if ($root === false || $file === false || !is_file($file)
        || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) return null;
    return $normalized;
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
    foreach (['allergies'] as $key) {
        $list = sanitizeCodeList($input[$key] ?? []);
        if ($list) {
            $params[$key] = $list;
        }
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
    return 'index.php' . ($query ? $query . '&' : '?') . 'page=' . $page . '#search';
}

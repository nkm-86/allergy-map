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
function sanitizeCodeList($value, ?array $allowedCodes = null, int $maxItems = 20): array {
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

/**
 * 店舗一覧・地図ページ共通の検索処理
 */
function searchRestaurants(PDO $pdo, array $input, ?int $limit = null, int $offset = 0): array {
    $sql = 'SELECT r.* FROM restaurants r WHERE 1=1';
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
        $sql .= " AND EXISTS (SELECT 1 FROM allergy_sources s WHERE s.restaurant_id=r.id AND s.verification_status='verified')";
    }

    $validCodes = null;
    $hasAllergies = isset($input['allergies']) && is_array($input['allergies']) && $input['allergies'] !== [];
    $hasFreeAllergies = isset($input['free_allergies']) && is_array($input['free_allergies']) && $input['free_allergies'] !== [];
    if ($hasAllergies || $hasFreeAllergies) {
        $validCodes = allowedAllergenCodes($pdo);
    }

    // 品目別の公式記載あり（published）で絞り込む（確認日時 checked_at が入っているデータのみ有効）
    foreach (sanitizeCodeList($input['allergies'] ?? [], $validCodes) as $code) {
        $sql .= " AND EXISTS (SELECT 1 FROM allergy_sources s JOIN source_allergens sa ON sa.source_id=s.id WHERE s.restaurant_id=r.id AND s.verification_status='verified' AND s.checked_at IS NOT NULL AND sa.allergen_code=? AND sa.coverage_status='published' AND sa.checked_at IS NOT NULL)";
        $params[] = $code;
    }

    // 品目別の不使用メニューあり（coverage_status='published' かつ free_menu_status='available'）で絞り込む
    foreach (sanitizeCodeList($input['free_allergies'] ?? [], $validCodes) as $code) {
        $sql .= " AND EXISTS (SELECT 1 FROM allergy_sources s JOIN source_allergens sa ON sa.source_id=s.id WHERE s.restaurant_id=r.id AND s.verification_status='verified' AND s.checked_at IS NOT NULL AND sa.allergen_code=? AND sa.coverage_status='published' AND sa.free_menu_status='available' AND sa.checked_at IS NOT NULL)";
        $params[] = $code;
    }

    $sql .= ' ORDER BY r.id';
    if ($limit !== null && $limit > 0) {
        $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . max(0, (int)$offset);
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** 公式情報源に「掲載あり(published)」と確認済みの品目コード一覧を返す */
function publishedCodes(PDO $pdo, int $id): array {
    $q = $pdo->prepare("SELECT DISTINCT sa.allergen_code FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id WHERE s.restaurant_id=? AND s.verification_status='verified' AND s.checked_at IS NOT NULL AND sa.coverage_status='published' AND sa.checked_at IS NOT NULL");
    $q->execute([$id]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
}

/** http / https の安全なURLかどうかを検証する */
function validSourceUrl(string $url): bool {
    return filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
}

/** 確認日時が一定日数（デフォルト365日）を超過しているか判定する */
function isSourceStale(?string $checkedAt, int $maxDays = 365): bool {
    if ($checkedAt === null || trim($checkedAt) === '') {
        return false;
    }
    $ts = strtotime($checkedAt);
    if ($ts === false) {
        return false;
    }
    return (time() - $ts) > ($maxDays * 86400);
}

/** 店舗の確認状態配列から表示用ラベルを決定する */
function resolveOfficialTagFromStates(array $states): array {
    if (in_array('verified', $states, true)) {
        return ['公式情報確認済み'];
    }
    if (in_array('pending', $states, true)) {
        return ['公式情報確認待ち'];
    }
    return [$states ? '公式情報に問題あり' : '公式情報未登録'];
}

/** 店舗の公式情報源の確認状態を日本語ラベルに変換して返す */
function officialTags(PDO $pdo, int $id): array {
    $q = $pdo->prepare('SELECT verification_status FROM allergy_sources WHERE restaurant_id=?');
    $q->execute([$id]);
    return resolveOfficialTagFromStates($q->fetchAll(PDO::FETCH_COLUMN));
}

/** 複数店舗の公式情報確認状態を一括取得する（N+1防止） */
function officialTagsByRestaurantIds(PDO $pdo, array $ids): array {
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT restaurant_id, verification_status FROM allergy_sources WHERE restaurant_id IN ($placeholders)");
    $q->execute($ids);
    $grouped = [];
    foreach ($ids as $id) {
        $grouped[$id] = [];
    }
    foreach ($q->fetchAll() as $row) {
        $grouped[(int)$row['restaurant_id']][] = $row['verification_status'];
    }
    $result = [];
    foreach ($grouped as $id => $states) {
        $result[$id] = resolveOfficialTagFromStates($states);
    }
    return $result;
}

/** 店舗ごとの品目別掲載状況（allergen_code => coverage_status）を返す（詳細画面のアイコン表示用） */
function allergenCoverage(PDO $pdo, int $id): array {
    $q = $pdo->prepare("SELECT sa.allergen_code,sa.coverage_status FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id WHERE s.restaurant_id=? AND s.verification_status='verified' AND s.checked_at IS NOT NULL AND sa.checked_at IS NOT NULL");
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
    $q = $pdo->prepare("SELECT DISTINCT sa.allergen_code FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id JOIN allergens a ON a.code=sa.allergen_code WHERE s.restaurant_id=? AND s.verification_status='verified' AND s.checked_at IS NOT NULL AND sa.coverage_status='published' AND sa.free_menu_status='available' AND sa.checked_at IS NOT NULL ORDER BY a.sort_order");
    $q->execute([$id]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
}

/** 行データから品目別表示タグを構築する共通ロジック */
function buildAllergenDisplayTags(array $rows): array {
    $byCode = [];
    foreach ($rows as $row) {
        $code = $row['code'];
        if ($row['coverage_status'] === 'published' && $row['free_menu_status'] === 'available') {
            $byCode[$code] = $row['name_ja'] . '不使用あり';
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
    $q = $pdo->prepare("SELECT a.code, a.name_ja, sa.free_menu_status, sa.coverage_status FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id JOIN allergens a ON a.code=sa.allergen_code WHERE s.restaurant_id=? AND s.verification_status='verified' AND s.checked_at IS NOT NULL AND sa.checked_at IS NOT NULL ORDER BY a.sort_order");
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
    $q = $pdo->prepare("SELECT s.restaurant_id, a.code, a.name_ja, sa.free_menu_status, sa.coverage_status FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id JOIN allergens a ON a.code=sa.allergen_code WHERE s.restaurant_id IN ($placeholders) AND s.verification_status='verified' AND s.checked_at IS NOT NULL AND sa.checked_at IS NOT NULL ORDER BY a.sort_order");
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
    if ($normalized === '' || !is_file($baseDir . '/' . $normalized)) {
        return null;
    }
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
    foreach (['allergies', 'free_allergies'] as $key) {
        $list = sanitizeCodeList($input[$key] ?? []);
        if ($list) {
            $params[$key] = $list;
        }
    }
    return $params ? '?' . http_build_query($params) : '';
}

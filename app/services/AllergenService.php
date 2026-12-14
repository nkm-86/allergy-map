<?php
require_once __DIR__ . '/OfficialSourceService.php';
require_once __DIR__ . '/../allergen-master.php';

/** 特定原材料と、店舗データに登録済みのその他の品目を検索できる。 */
function allowedAllergenCodes(PDO $pdo): array {
    return array_keys(searchableAllergenOptions(registeredAllergenOptions($pdo)));
}

function searchableAllergenOptions(array $registered): array {
    global $allergenGroups;
    return array_column($allergenGroups['required'], 'name', 'code') + $registered;
}

function registeredAllergenOptions(PDO $pdo): array {
    global $allergenMaster;
    $registered = array_fill_keys($pdo->query('SELECT code FROM allergens')->fetchAll(PDO::FETCH_COLUMN), true);
    return array_map(static fn(array $item): string => $item['name'], array_intersect_key($allergenMaster, $registered));
}

/** 公式情報源に「掲載あり(published)」と確認済みの品目コード一覧を返す */
function publishedCodes(PDO $pdo, int $id): array {
    $q = $pdo->prepare("SELECT DISTINCT sa.allergen_code FROM allergy_sources s JOIN source_allergens sa ON s.id=sa.source_id WHERE s.restaurant_id=? AND " . verifiedSourceCondition($pdo) . " AND sa.coverage_status='published' AND " . currentReviewCondition($pdo, 'sa.checked_at') . "");
    $q->execute([$id]);
    return $q->fetchAll(PDO::FETCH_COLUMN);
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
    global $allergenMaster;
    $byCode = [];
    foreach ($rows as $row) {
        $code = $row['code'];
        if (!isset($allergenMaster[$code])) continue;
        $name = $allergenMaster[$code]['name'];
        if ($row['coverage_status'] === 'published' && $row['free_menu_status'] === 'available') {
            $byCode[$code] = $name . '不使用メニューあり';
        } elseif (!isset($byCode[$code]) && $row['coverage_status'] === 'published') {
            $byCode[$code] = $name . 'の情報あり';
        }
    }
    return array_values(array_replace(array_intersect_key($allergenMaster, $byCode), $byCode));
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

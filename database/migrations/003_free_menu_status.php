<?php
/**
 * マイグレーション 003: source_allergens に free_menu_status カラムを追加
 *
 * 【目的】
 * 「公式資料に掲載がある(published)」と「不使用メニューがある(available)」を安全に区別し、
 * 品目コード（egg, milk 等）から「卵不使用あり」などの表示・絞り込みを自動生成できるようにする。
 *
 * 【free_menu_status の値】
 * - available     : 不使用メニューあり（確認済み）→ 画面で「〇〇不使用あり」と表示・絞り込み対象
 * - none          : 不使用メニューなし（確認済み）
 * - not_confirmed : 未確認（初期値）→ 誤認防止のため「不使用あり」としては扱わない
 *
 * 【実行方法】CLI専用: php database/migrations/003_free_menu_status.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__, 2) . '/app/config/database.php';
require_once dirname(__DIR__) . '/helpers.php';

$pdo = connectDatabase();
$backup = createDatabaseBackup($pdo, 'before-003');
$columns = getTableColumns($pdo, 'source_allergens');

$added = false;
if (!in_array('free_menu_status', $columns, true)) {
    $pdo->exec("ALTER TABLE source_allergens ADD COLUMN free_menu_status VARCHAR(20) NOT NULL DEFAULT 'not_confirmed' CHECK (free_menu_status IN ('available','none','not_confirmed'))");
    $added = true;
}

$indexes = getTableIndexes($pdo, 'source_allergens');

if (!in_array('idx_allergen_free_menu', $indexes, true)) {
    $pdo->exec('CREATE INDEX idx_allergen_free_menu ON source_allergens(allergen_code, free_menu_status)');
}

echo ($added ? 'Migration 003 completed: added free_menu_status.' : 'Migration 003 skipped: free_menu_status already exists.') . " Backup: $backup\n";

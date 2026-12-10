<?php
/**
 * マイグレーション 003: source_allergens に free_menu_status カラムを追加
 *
 * 【目的】
 * 「公式資料に掲載がある(published)」と「不使用メニューがある(available)」を安全に区別し、
 * 品目コード（egg, milk 等）に対応する確認済みの状態を保持する。
 *
 * 【free_menu_status の値】
 * - available     : 不使用メニューあり（確認済み）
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
$pdo->beginTransaction();
try {
    $added = !in_array('free_menu_status', getTableColumns($pdo, 'source_allergens'), true);
    if ($added) {
        $pdo->exec("ALTER TABLE source_allergens ADD COLUMN free_menu_status VARCHAR(20) NOT NULL DEFAULT 'not_confirmed' CHECK (free_menu_status IN ('available','none','not_confirmed'))");
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_allergen_free_menu ON source_allergens(allergen_code, free_menu_status)');
    $pdo->commit();
} catch (Throwable $error) {
    $pdo->rollBack();
    throw $error;
}

echo ($added ? 'Migration 003 completed: added free_menu_status.' : 'Migration 003 skipped: free_menu_status already exists.') . " Backup: $backup\n";

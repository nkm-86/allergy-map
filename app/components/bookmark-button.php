<?php
require_once __DIR__ . '/../services/BookmarkService.php';

function bookmarkButtons(PDO $pdo, ?array $owner, ?string $token, array $ids): Closure
{
    $savedIds = $owner ? array_flip(getBookmarkedRestaurantIds($pdo, (int)$owner['id'], $ids)) : [];
    return static function (array $restaurant, bool $full = false) use ($savedIds, $token): void {
        $id = (int)$restaurant['id'];
        $saved = isset($savedIds[$id]);
        $name = htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8');
        $label = $saved ? '保存済み' : '店舗を保存';
        ?>
        <form class="bookmark<?= $full ? ' bookmark-full' : '' ?>" method="<?= $token ? 'post' : 'get' ?>"
              action="<?= $token ? 'actions/bookmark.php' : 'login.php' ?>" data-store="<?= $id ?>">
            <?php if ($token): ?>
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($token, ENT_QUOTES) ?>">
                <input type="hidden" name="restaurant_id" value="<?= $id ?>">
                <input type="hidden" name="action" value="<?= $saved ? 'remove' : 'add' ?>">
            <?php endif; ?>
            <button type="submit" aria-label="<?= $name ?>を保存<?= $token ? '' : '（ログインが必要です）' ?>"
                    aria-pressed="<?= $saved ? 'true' : 'false' ?>" title="<?= $saved ? '保存を解除' : $label ?>">
                <svg width="22" height="22" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M5 21V5Q5 3 7 3H17Q19 3 19 5V21L12 16Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                </svg>
                <?php if ($full): ?><span><?= $label ?></span><?php endif; ?>
            </button>
        </form>
        <?php
    };
}

<?php
require dirname(__DIR__) . '/app/security/auth-request.php';
require dirname(__DIR__) . '/app/components/bookmark-button.php';

authRequest(static function (): void {
    authCheckMethod(['GET']);
    $pdo = connectDatabase();
    $authUser = requireLogin($pdo);
    $authLogoutToken = generateCsrfToken();
    session_write_close();
    $user = (int)$authUser['id'];
    $keyword = $_GET['keyword'] ?? '';
    if (!is_string($keyword) || strlen($keyword) > 800) authStop(400, '店舗名を確認してください。');
    $keyword = trim($keyword);
    $savedCount = countBookmarks($pdo, $user, $keyword);
    $pages = max(1, (int)ceil($savedCount / 20));
    $page = min($pages, max(1, filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT)));
    $savedStores = getBookmarks($pdo, $user, $keyword, 20, ($page - 1) * 20);
    $bookmark = bookmarkButtons($pdo, $authUser, $authLogoutToken, array_column($savedStores, 'id'));
    $sitePage = 'bookmarks';
    $title = '保存した店舗';
    require dirname(__DIR__) . '/app/components/visit-page-header.php';
    ?>
    <section class="visit-page saved-page">
        <a href="mypage.php">マイページへ戻る</a>
        <h1><?= $title ?></h1>
        <form class="visit-search" method="get">
            <label for="store-filter">店舗名で絞り込む</label>
            <div class="visit-search-row">
                <input type="search" id="store-filter" name="keyword" value="<?= authEscape($keyword) ?>">
                <button class="visit-button">検索</button>
            </div>
        </form>
        <div data-saved-list>
            <p><?= $savedCount ?>件</p>
            <?php require dirname(__DIR__) . '/app/components/bookmark-gallery.php'; ?>
            <?php if ($pages > 1): ?>
                <nav class="visit-actions" aria-label="保存店舗のページ">
                    <?php foreach ([$page-1 => '前へ', $page+1 => '次へ'] as $n => $label): ?>
                        <?php if ($n >= 1 && $n <= $pages): ?>
                            <a class="visit-button" href="?keyword=<?= rawurlencode($keyword) ?>&amp;page=<?= $n ?>"><?= $label ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?= $page ?> / <?= $pages ?>
                </nav>
            <?php endif; ?>
        </div>
    </section>
    <?php require dirname(__DIR__) . '/app/components/visit-page-footer.php';
});

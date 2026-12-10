<?php
require_once dirname(__DIR__) . '/app/visit-session.php';
require dirname(__DIR__) . '/app/allergen-master.php';
$showHeroOpening = allowsHeroOpening($_GET === []);
require_once dirname(__DIR__) . '/db_connect.php';
require_once dirname(__DIR__) . '/app/icons.php';

$keyword = requestText($_GET,'keyword');
$selected_genre = requestText($_GET,'genre');
$selected_prefecture = requestText($_GET,'prefecture');
$searchErrors = searchValidationErrors($pdo, $_GET);
$pageSize = 20;
$page = requestedSearchPage($_GET);
if ($page === null) $searchErrors[] = 'ページ番号が正しくありません。';
$totalRestaurants = $searchErrors ? 0 : countRestaurants($pdo, $_GET);
$pageCount = max(1, (int)ceil($totalRestaurants / $pageSize));
$page = min($page ?? 1, $pageCount);
$restaurants = $searchErrors ? [] : searchRestaurants($pdo, $_GET, $pageSize, ($page - 1) * $pageSize);
$restaurantIds = array_map(fn($r) => (int)$r['id'], $restaurants);
$officialTagsMap = officialTagsByRestaurantIds($pdo, $restaurantIds);
$allergenTagsMap = allergenDisplayTagsByRestaurantIds($pdo, $restaurantIds);
$mapQueryString = $searchErrors ? '' : buildFilterQueryString($_GET);
$hasActiveFilter = $keyword !== '' || $selected_genre !== '' || $selected_prefecture !== '' || requestText($_GET, 'official') === '1' || !empty($_GET['free_allergies']) || !empty($_GET['allergies']);
$headingLabel = $hasActiveFilter ? '検索結果' : '店舗一覧（大阪・梅田周辺）';
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title>Allergy Map</title>

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/hero.css">
    <link rel="stylesheet" href="css/components/conveyor-hero.css">
    <script src="js/hero.js" defer></script>
    <script type="module" src="img/hero/conveyor-2.5d/player.mjs"></script>
    <script src="js/allergy-example.js" defer></script>
    <link rel="stylesheet" href="css/components/allergy-example.css">
    <?php require dirname(__DIR__) . '/app/partials/site-head.php'; ?>
    <link rel="stylesheet" href="css/components/restaurant-search.css">
</head>

<body>

    <?php $sitePage = 'home'; require dirname(__DIR__) . '/app/partials/header.php'; ?>


    <main id="main-content" class="patterned-main">
        <?php require dirname(__DIR__) . '/app/partials/content-pattern.php'; ?>

        <?php require dirname(__DIR__) . '/app/components/hero.php'; ?>
        <?php require dirname(__DIR__) . '/app/components/allergy-example.php'; ?>
        <section class="notice-section">
            <h2>ご利用上の注意</h2>
            <p>掲載されているアレルギー情報は、すべてのアレルギー反応を防ぐことを保証するものではありません。</p>
            <p>調理器具や設備の共用などにより、アレルゲンが混入する可能性があります。</p>
            <p>ご利用前に必ず店舗へ直接ご確認ください。</p>
        </section>

        <!-- =========================
             店舗一覧
        ========================== -->
        <section class="restaurant-section" id="notice">

            <?php require dirname(__DIR__) . '/app/components/restaurant-search.php'; ?>

            <div class="restaurant-list">

                <?php if (empty($restaurants)): ?>
                    <p>条件に一致する店舗が見つかりませんでした。</p>
                <?php else: ?>
                    <?php foreach ($restaurants as $restaurant): ?>
                        <?php
                        $rid = (int)$restaurant['id'];
                        $tags = $officialTagsMap[$rid] ?? ['公式情報未登録'];
                        $status = $tags[0];
                        $statusClass = $status === '公式情報確認済み' ? 'is-verified' : 'is-unconfirmed';
                        $area = trim((string)($restaurant['city'] ?? ''));
                        if ($area === '') $area = $PREFECTURES[$restaurant['prefecture_code'] ?? ''] ?? 'エリア未登録';
                        $imagePath = resolveRestaurantImage($restaurant['image_path'] ?? '', __DIR__);
                        $hasImage = $imagePath !== null;
                        $allergenTags = $allergenTagsMap[$rid] ?? [];
                        ?>
                        <article class="restaurant-card">
                            <a class="restaurant-card-link" href="detail.php?id=<?= (int)$restaurant['id'] ?>" aria-labelledby="restaurant-name-<?= (int)$restaurant['id'] ?>">
                            <div class="restaurant-image" aria-hidden="true">
                                <span class="restaurant-image-placeholder"><?= appIcon('file-text') ?><span>画像なし</span></span>
                                <?php if ($hasImage): ?>
                                <img
                                    src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>"
                                    alt=""
                                    loading="lazy"
                                    decoding="async"
                                    width="400" height="300"
                                >
                                <?php endif; ?>
                            </div>
                            <div class="restaurant-info">
                                <h3 id="restaurant-name-<?= (int)$restaurant['id'] ?>"><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="restaurant-genre"><?= htmlspecialchars($restaurant['genre'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="restaurant-area"><?= appIcon('map-pin') ?> <?= htmlspecialchars($area, ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="restaurant-status <?= $statusClass ?>"><?= appIcon('file-text') ?><span><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span></p>
                                <?php if ($allergenTags): ?>
                                    <p class="restaurant-allergen-tags"><?= htmlspecialchars(implode(' / ', $allergenTags), ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>

            <?php if (!$searchErrors && $pageCount > 1): ?>
                <nav class="section-heading" aria-label="検索結果のページ送り">
                    <?php if ($page > 1): ?><a href="<?= htmlspecialchars(searchPageUrl($_GET, $page - 1), ENT_QUOTES, 'UTF-8') ?>">前へ</a><?php endif; ?>
                    <span><?= $page ?> / <?= $pageCount ?> ページ</span>
                    <?php if ($page < $pageCount): ?><a href="<?= htmlspecialchars(searchPageUrl($_GET, $page + 1), ENT_QUOTES, 'UTF-8') ?>">次へ</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>

    </main>


    <?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>


    <!-- JavaScript -->
    <script src="js/restaurant-cards.js"></script>

</body>
</html>

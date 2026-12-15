<?php
require_once dirname(__DIR__) . '/app/visit-session.php';
allowsHeroOpening();
require_once dirname(__DIR__) . '/db_connect.php';
require dirname(__DIR__) . '/app/security/public-auth.php';
require_once dirname(__DIR__) . '/app/icons.php';

$keyword = requestText($_GET,'keyword');
$selected_genre = requestText($_GET,'genre');
$selected_prefecture = requestText($_GET,'prefecture');
$searchErrors = searchValidationErrors($pdo, $_GET);
$totalRestaurants = $searchErrors ? 0 : countRestaurants($pdo, $_GET);
$mapLimit = 100;
$restaurants = $searchErrors ? [] : searchRestaurants($pdo, $_GET, $mapLimit, 0);
$restaurantIds = array_map(fn($r) => (int)$r['id'], $restaurants);
$officialTagsMap = officialTagsByRestaurantIds($pdo, $restaurantIds);
require_once dirname(__DIR__) . '/app/components/bookmark-button.php';
$bookmark = bookmarkButtons($pdo, $authUser ?? null, $authLogoutToken ?? null, $restaurantIds);
$locatedCount = count(array_filter($restaurants, fn($r) => trim((string)($r['latitude'] ?? '')) !== '' && trim((string)($r['longitude'] ?? '')) !== ''));
$filterResetUrl = 'map.php';
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title>マップから探す | Allergy Map</title>

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
    <link rel="stylesheet" href="css/map.css">
    <?php require dirname(__DIR__) . '/app/partials/site-head.php'; ?>
</head>

<body class="map-page">

    <?php $sitePage = 'map'; require dirname(__DIR__) . '/app/partials/header.php'; ?>


    <main id="main-content" class="patterned-main">
        <?php require dirname(__DIR__) . '/app/partials/content-pattern.php'; ?>

        <div class="map-workspace">
            <div class="map-area">
                <div id="restaurant-map" role="region" aria-label="店舗の位置を表示する地図">
                    <p class="map-fallback">地図の表示にはJavaScriptが必要です。店舗情報は一覧からご覧いただけます。</p>
                </div>
                <p class="map-message" id="map-message" role="status" hidden></p>
            </div>

            <section class="map-search-section map-panel" aria-labelledby="map-title">
                <h1 id="map-title">マップから探す</h1>
                <form action="map.php" method="get" role="search">
                    <div class="map-search-box keyword-search">
                        <input type="search" name="keyword" value="<?= htmlspecialchars($keyword, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                            placeholder="店舗名・住所から探す" aria-label="店舗名・住所">
                        <button type="submit"<?= $searchErrors ? ' disabled' : '' ?>>検索</button>
                    </div>
                    <details class="map-filters"<?= $searchErrors ? ' open' : '' ?>>
                        <summary>絞り込み</summary>
                        <div class="map-filter-body">
                            <?php require dirname(__DIR__) . '/app/search-filters.php'; ?>
                            <button type="submit" class="map-action"<?= $searchErrors ? ' disabled' : '' ?>>条件を適用</button>
                        </div>
                    </details>
                </form>
                <?php
                $activeConditions = array_filter([
                    $keyword,
                    $PREFECTURES[$selected_prefecture] ?? '',
                    $GENRE_OPTIONS[$selected_genre] ?? '',
                    requestText($_GET, 'official') === '1' ? '公式情報確認済み' : '',
                ], static fn(string $value): bool => $value !== '');
                if (!$searchErrors) {
                    $hasInheritedAllergens = false;
                    foreach (sanitizeCodeList($_GET['allergies'] ?? []) as $code) {
                        $item = $allergenMaster[$code];
                        if ($item['category'] === 'required') $activeConditions[] = $item['name'];
                        else $hasInheritedAllergens = true;
                    }
                    if ($hasInheritedAllergens) $activeConditions[] = '引き継いだ原材料条件あり';
                }
                ?>
                <?php if (!$searchErrors && $activeConditions): ?>
                    <ul class="map-active-filters" aria-label="適用中の条件">
                        <?php foreach ($activeConditions as $condition): ?>
                            <li><?= htmlspecialchars($condition, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <aside class="map-restaurant-list map-panel" aria-labelledby="map-results-title" data-sheet="normal">
                <div class="map-sheet-heading">
                    <span class="map-sheet-grip" aria-hidden="true"></span>
                    <div>
                        <h2 id="map-results-title">店舗一覧 <span><?= $totalRestaurants ?>件</span></h2>
                        <?php if ($locatedCount < count($restaurants)): ?>
                            <p class="map-position-count">地図に表示できる店舗 <?= $locatedCount ?>件</p>
                        <?php endif; ?>
                    </div>
                    <div class="map-sheet-actions" hidden>
                        <button type="button" class="map-action" id="map-sheet-less" aria-controls="map-list-body">縮小</button>
                        <button type="button" class="map-action" id="map-sheet-more" aria-controls="map-list-body" aria-expanded="true">展開</button>
                    </div>
                </div>
                <div class="map-list-body" id="map-list-body" tabindex="0" aria-label="店舗一覧のスクロール領域">
                    <?php if ($totalRestaurants > $mapLimit): ?>
                        <p class="map-list-message">地図は先頭<?= $mapLimit ?>件を表示しています。<a href="index.php<?= htmlspecialchars(buildFilterQueryString($_GET), ENT_QUOTES, 'UTF-8') ?>#search">全件を一覧で確認</a></p>
                    <?php endif; ?>
                    <?php if (!$restaurants): ?><p class="map-list-message">条件に一致する店舗がありません。検索条件を変更してください。</p><?php endif; ?>
                    <div class="map-card-grid">
                    <?php foreach ($restaurants as $index => $restaurant): ?>
                        <?php
                        $rid = (int)$restaurant['id'];
                        $status = $officialTagsMap[$rid][0] ?? '公式情報未登録';
                        $imagePath = resolveRestaurantImage($restaurant['image_path'] ?? '', __DIR__);
                        ?>
                        <article class="map-restaurant-card" data-latitude="<?= htmlspecialchars((string)$restaurant['latitude'], ENT_QUOTES, 'UTF-8') ?>" data-longitude="<?= htmlspecialchars((string)$restaurant['longitude'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="map-restaurant-image">
                                <?php $bookmark($restaurant); ?>
                                <span class="card-number"><?= $index + 1 ?></span>
                                <span class="restaurant-image-placeholder"><?= appIcon('file-text') ?><span>画像なし</span></span>
                                <?php if ($imagePath !== null): ?><img src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>" alt="" loading="lazy" decoding="async" width="400" height="300"><?php endif; ?>
                            </div>
                            <div class="map-restaurant-info">
                                <h3><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                                <p class="card-genre"><?= htmlspecialchars($restaurant['genre'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="card-address"><?= htmlspecialchars($restaurant['address'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="map-card-status"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></p>
                                <div class="card-actions">
                                    <button type="button" class="show-on-map map-action" hidden>地図で見る</button>
                                    <a href="detail.php?id=<?= $rid ?>">店舗詳細 <?= appIcon('arrow-right') ?></a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    </div>
                </div>
            </aside>

            <section class="map-selected map-panel" id="map-selected" aria-label="選択中の店舗" hidden>
                <button type="button" class="map-action map-close-selected" aria-label="選択中の店舗情報を閉じる">閉じる</button>
                <div class="map-selected-content" aria-live="polite"></div>
            </section>

            <div class="map-controls" role="group" aria-label="地図操作" hidden>
                <button type="button" class="map-action" id="map-zoom-in" aria-label="拡大">＋</button>
                <button type="button" class="map-action" id="map-zoom-out" aria-label="縮小">−</button>
                <button type="button" class="map-action" id="map-locate"><?= appIcon('locate') ?> 現在地</button>
                <button type="button" class="map-action" id="show-all">全店舗を表示</button>
            </div>
        </div>

        <section class="notice-section">
            <h2>ご利用上の注意</h2>

            <p>ピンは店舗または施設の代表位置です。館内フロアや入口は店舗住所をご確認ください。</p>

            <p>
                掲載されているアレルギー情報は、
                すべてのアレルギー反応を防ぐことを保証するものではありません。
            </p>

            <p>
                調理器具や設備の共用などにより、
                アレルゲンが混入する可能性があります。
            </p>

            <p>
                ご利用前に必ず店舗へ直接ご確認ください。
            </p>

        </section>

    </main>


    <?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
    <script src="js/restaurant-cards.js"></script>
    <script src="js/map.js"></script>
</body>
</html>

<?php
require_once dirname(__DIR__) . '/app/visit-session.php';
allowsHeroOpening();
require_once dirname(__DIR__) . '/db_connect.php';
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
$allergenTagsMap = allergenDisplayTagsByRestaurantIds($pdo, $restaurantIds);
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

        <!-- =========================
             ページタイトル
        ========================== -->
        <section class="map-hero">
            <h1>あなたに合うお店を、地図から。</h1>
            <p>エリアとアレルギー情報を見比べながら、次の食事の行き先を。</p>
        </section>


        <!-- =========================
             検索・絞り込み
        ========================== -->
        <section class="map-search-section">

            <form action="map.php" method="GET">

                <div class="map-search-box keyword-search">
                    <input
                        type="text"
                        name="keyword"
                        value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="店舗名・エリアから探す"
                        aria-label="店舗名・エリアから探す"
                    >

                    <button type="submit"<?= $searchErrors ? ' disabled' : '' ?>>検索</button>
                </div>



            <?php require dirname(__DIR__) . '/app/search-filters.php'; ?>
            </form>

        </section>


        <!-- =========================
             マップ・店舗一覧
        ========================== -->
        <section class="map-content">

            <!-- 地図 -->
            <div class="map-area">

                <div class="map-panel-heading"><div><span class="map-live-dot"></span> 検索結果のエリア</div><button type="button" id="show-all">すべて表示 <?= appIcon('external-link') ?></button></div>
                <p class="map-summary" id="map-summary" role="status"><?= count($restaurants) ?>件中<?= $locatedCount ?>件を地図に表示</p>
                <div class="map-viewport">
                <div id="restaurant-map" role="region" aria-label="店舗の位置を表示する地図"><p class="map-fallback">地図を読み込み中です。店舗情報は一覧からご覧いただけます。</p></div>
                <p class="map-empty-overlay" id="map-empty-overlay" hidden></p>
                </div>
                <p class="map-legend"><span class="map-legend-number">1</span> 一覧と同じ番号が店舗の位置です。複数店舗のピンは件数から選べます。</p>
                <p class="map-location-note">ピンは公開地図の店舗位置・施設代表位置です。館内フロアや入口は店舗住所をご確認ください。座標未登録の店舗も一覧に表示します。</p>
                <div class="map-selected" id="map-selected" aria-live="polite">店舗の「地図で見る」か、地図の番号を選んでください。</div>
            </div>



            <!-- 店舗一覧 -->
            <aside class="map-restaurant-list" aria-label="検索結果の店舗一覧">

                <h3>周辺のお店</h3>

                <p class="result-count">
                    <?= $totalRestaurants ?>件の店舗が見つかりました
                </p>

                <?php if ($totalRestaurants > $mapLimit): ?>
                    <p role="status">地図は先頭<?= $mapLimit ?>件を表示しています。<a href="index.php<?= htmlspecialchars(buildFilterQueryString($_GET), ENT_QUOTES, 'UTF-8') ?>#search">全件を一覧で確認</a></p>
                <?php endif; ?>
                <div class="map-card-grid">
                <?php foreach ($restaurants as $index => $restaurant): ?>
                    <?php
                    $rid = (int)$restaurant['id'];
                    $tags = $officialTagsMap[$rid] ?? ['公式情報未登録'];
                    $allergenTags = $allergenTagsMap[$rid] ?? [];
                    $imagePath = resolveRestaurantImage($restaurant['image_path'] ?? '', __DIR__);
                    ?>
                    <article class="map-restaurant-card" data-latitude="<?= htmlspecialchars((string)$restaurant['latitude'], ENT_QUOTES, 'UTF-8') ?>" data-longitude="<?= htmlspecialchars((string)$restaurant['longitude'], ENT_QUOTES, 'UTF-8') ?>" data-name="<?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?>" data-address="<?= htmlspecialchars($restaurant['address'], ENT_QUOTES, 'UTF-8') ?>">

                        <div class="map-restaurant-image"><span class="card-number"><?= $index + 1 ?></span>
                            <span class="restaurant-image-placeholder"><?= appIcon('file-text') ?><span>画像なし</span></span>
                            <?php if ($imagePath !== null): ?>
                            <img
                                src="<?= htmlspecialchars($imagePath, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?>"
                                loading="lazy"
                                decoding="async"
                                width="400" height="300"
                            >
                            <?php endif; ?>
                        </div>

                        <div class="map-restaurant-info">

                            <h4><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></h4>

                            <p class="card-genre"><?= htmlspecialchars($restaurant['genre'], ENT_QUOTES, 'UTF-8') ?></p><p class="card-address"><?= htmlspecialchars($restaurant['address'], ENT_QUOTES, 'UTF-8') ?></p>

                            <div class="map-allergy-info">
                                <?php foreach (array_merge($tags, $allergenTags) as $tag): ?>
                                    <span><?= htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endforeach; ?>
                            </div>

                            <div class="card-actions"><button type="button" class="show-on-map"><?= appIcon('map-pin') ?> 地図で見る</button><a href="detail.php?id=<?= (int)$restaurant['id'] ?>">店舗詳細 <?= appIcon('external-link') ?></a></div>

                        </div>

                    </article>
                <?php endforeach; ?>
                </div>
                <?php if (!$restaurants): ?><p class="map-empty">条件に合うお店が見つかりませんでした。条件を変えて検索してください。</p><?php endif; ?>
            </aside>

        </section>

        <!-- =========================
             注意事項
        ========================== -->
        <section class="notice-section">

            <h2>ご利用上の注意</h2>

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

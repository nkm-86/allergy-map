<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/app/icons.php';

$keyword = requestText($_GET,'keyword');
$selected_allergies = isset($_GET['allergies']) && is_array($_GET['allergies']) ? array_values(array_filter($_GET['allergies'],'is_string')) : [];
$selected_genre = requestText($_GET,'genre');
$selected_prefecture = requestText($_GET,'prefecture');
$restaurants = searchRestaurants($pdo, $_GET);
// トップの紹介は検索結果から独立させ、DBの掲載店舗を表示します。
$featuredRestaurants = searchRestaurants($pdo, []);
$publishedCount = (int)$pdo->query('SELECT COUNT(*) FROM restaurants')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Allergy Map</title>

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/index.css">
</head>

<body>

    <!-- =========================
         ヘッダー
    ========================== -->
    <header class="header">
        <div class="header-inner">

            <h1 class="logo">
                <a href="index.php">Allergy Map</a>
            </h1>

            <nav class="navigation">
                <a href="index.php">HOME</a>
                <a href="index.php#search">検索</a>
                <a href="index.php#notice">店舗一覧</a>
                <a href="map.php">マップ</a>
            </nav>

        </div>
    </header>


    <main>

        <!-- =========================
             サイト紹介
        ========================== -->
        <section class="hero">
            <h2>自分に合ったお店を見つけよう。</h2>
            <p>アレルギー情報を確認して、安心してお店を選ぶための飲食店検索サイトです。</p>
        </section>
        <section class="notice-section">
            <h2>ご利用上の注意</h2>
            <p>掲載されているアレルギー情報は、すべてのアレルギー反応を防ぐことを保証するものではありません。</p>
            <p>調理器具や設備の共用などにより、アレルゲンが混入する可能性があります。</p>
            <p>ご利用前に必ず店舗へ直接ご確認ください。</p>
        </section>

        <section class="search-section" id="search">

            <div class="search-heading">
                <h2>お店を探す</h2>
                <p>アレルギー情報をもとに、安心してお店を選ぶことができます。</p>
                <a href="map.php" class="map-search-link">
                    <?= appIcon('map-pin') ?> マップで探す
                </a>
            </div>

            <form action="index.php#notice" method="GET">

                <!-- 店舗名・地域検索 -->
                <div class="search-box">

                    <input
                        type="text"
                        name="keyword"
                        value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="店名・住所で検索"
                        aria-label="店名や地域で検索"
                    >

                    <button type="submit"><?= appIcon('search') ?> 検索</button>

                </div>


                <!-- アレルギー検索 -->



                <!-- ジャンル検索 -->


            <?php require __DIR__ . '/app/search-filters.php'; ?>
            </form>

        </section>


        <!-- =========================
             店舗一覧
        ========================== -->
        <section class="restaurant-section" id="notice">

            <div class="section-heading">

                <h2>店舗一覧（梅田周辺：<?= count($restaurants) ?>件）</h2>

                <a href="map.php">マップで見る <?= appIcon('arrow-right') ?></a>

            </div>


            <div class="restaurant-list">

                <?php if (empty($restaurants)): ?>
                    <p>条件に一致する店舗が見つかりませんでした。</p>
                <?php else: ?>
                    <?php foreach ($restaurants as $restaurant): ?>
                        <?php
                        $tags = officialTags($pdo, (int)$restaurant['id']);
                        $status = $tags[0];
                        $statusClass = $status === '公式情報確認済み' ? 'is-verified' : 'is-unconfirmed';
                        $area = trim((string)($restaurant['city'] ?? ''));
                        if ($area === '') $area = $PREFECTURES[$restaurant['prefecture_code'] ?? ''] ?? 'エリア未登録';
                        $imagePath = str_replace('\\', '/', trim((string)($restaurant['image_path'] ?? '')));
                        $hasImage = $imagePath !== '' && is_file(__DIR__ . '/' . $imagePath);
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
                            </div>
                            </a>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>

            </div>

        </section>

    </main>


    <!-- =========================
         フッター
    ========================== -->
    <footer class="footer">

        <p>&copy; 2026 Allergy Map. All Rights Reserved.</p>

    </footer>


    <!-- JavaScript -->
    <script src="js/common.js"></script>
    <script src="js/restaurant-cards.js"></script>

</body>
</html>

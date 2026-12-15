<?php
// This entry point is for the local PHP development server.
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/allergen-master.php';
require dirname(__DIR__) . '/app/security/public-auth.php';
$isConveyorPreview = true;
$sitePage = 'home';
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>搬送演出の技術検証 | Allergy Map</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/hero.css">
    <?php require dirname(__DIR__) . '/app/partials/site-head.php'; ?>
    <link rel="stylesheet" href="css/components/conveyor-hero.css">
    <link rel="stylesheet" href="img/hero/conveyor-2.5d/preview.css">
    <script type="module" src="img/hero/conveyor-2.5d/preview.mjs"></script>
</head>
<body class="conveyor-preview">
<?php require dirname(__DIR__) . '/app/partials/header.php'; ?>
<main id="main-content" class="patterned-main">
    <?php require dirname(__DIR__) . '/app/partials/content-pattern.php'; ?>
    <section class="hero conveyor-hero-layout" aria-labelledby="preview-title">
        <div class="conveyor-hero-content">
            <p class="preview-label">開発プレビュー</p>
            <h1 id="preview-title">食べる楽しみを、<br>情報で支える。</h1>
            <p class="hero-description">飲食店が公開するアレルギー情報をまとめて検索。自分に合ったお店選びをサポートします。</p>
            <form action="index.php#search" method="get" role="search" aria-label="店舗のキーワード検索">
                <div class="hero-search keyword-search">
                    <input name="keyword" placeholder="店舗名・エリアから探す" aria-label="店舗名・エリアから探す">
                    <button type="submit">検索</button>
                </div>
                <a class="hero-map" href="map.php"><?= appIcon('map-pin') ?> マップで探す <?= appIcon('arrow-right') ?></a>
            </form>
            <nav class="preview-links" aria-label="プレビュー操作">
                <a href="#gallery">素材ギャラリー</a>
            </nav>
        </div>
        <?php require dirname(__DIR__) . '/app/components/conveyor-hero.php'; ?>
    </section>

    <section id="gallery" class="conveyor-gallery" hidden>
        <h2>素材ギャラリー</h2>
        <h3>設備と合成</h3><div id="preview-equipment" class="conveyor-grid"></div>
        <h3>原材料と既存2Dアイコン</h3><div id="preview-ingredients" class="conveyor-grid"></div>
        <h3>パレットと2D原材料アイコン</h3><div id="preview-loaded" class="conveyor-grid"></div>
        <h3>パレットの方向</h3><div id="preview-turns" class="conveyor-grid"></div>
    </section>
</main>
<?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
</body>
</html>

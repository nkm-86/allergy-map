<?php
// This entry point is for the local PHP development server.
if (PHP_SAPI !== 'cli-server' || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404);
    exit;
}

require __DIR__ . '/app/allergen-master.php';
$items = array_map(static fn(array $item): array => [
    'code' => $item['code'],
    'name' => $item['name'],
    'icon' => $item['icon'],
    'foods' => $item['foods'],
    'category' => $allergenCategories[$item['category']]['name'],
], $allergenGroups['required']);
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
    <?php require __DIR__ . '/app/partials/site-head.php'; ?>
    <link rel="stylesheet" href="img/hero/conveyor-2.5d/preview.css">
    <script type="module" src="img/hero/conveyor-2.5d/preview.mjs"></script>
</head>
<body class="conveyor-preview">
<?php require __DIR__ . '/app/partials/header.php'; ?>
<main id="main-content">
    <section class="hero preview-layout" aria-labelledby="preview-title">
        <div class="preview-content">
            <p class="preview-label">開発プレビュー</p>
            <h1 id="preview-title">食べる楽しみを、<br>情報で支える。</h1>
            <p class="hero-description">飲食店が公開するアレルギー情報をまとめて検索。自分に合ったお店選びをサポートします。</p>
            <form action="index.php#search" method="get" role="search" aria-label="店舗のキーワード検索">
                <div class="hero-search">
                    <input name="keyword" placeholder="店名・住所で検索" aria-label="店名・住所で検索">
                    <button type="submit"><?= appIcon('search') ?> 検索</button>
                </div>
                <a class="hero-map" href="map.php"><?= appIcon('map-pin') ?> マップで探す <?= appIcon('arrow-right') ?></a>
            </form>
            <nav class="preview-links" aria-label="プレビュー操作">
                <a href="#gallery">素材ギャラリー</a>
            </nav>
        </div>
        <div class="preview-right">
            <div class="preview-reading">
                <p id="reading-status" class="reading-state" role="status">読み取り待機中</p>
                <div id="reading-detail" hidden>
                    <div class="reading-title"><img alt="" width="32" height="32"><h2></h2></div>
                    <p class="reading-kind"></p>
                    <p class="reading-foods"></p>
                </div>
                <p class="preview-explanation">登録済みのアレルゲン情報を紹介する演出です。実際の食品の検査や、安全性の判定は行いません。</p>
                <div id="preview-controls" class="preview-controls-row" hidden>
                    <button id="conveyor-play" type="button">再生</button>
                    <label>再生速度 <select id="conveyor-speed"><option value=".5">0.5倍</option><option value="1" selected>1倍</option><option value="2">2倍</option><option value="4">4倍</option></select></label>
                </div>
            </div>
            <div id="conveyor-scene">
                <svg viewBox="0 0 760 350" aria-label="U字型コンベアの静止図" role="img">
                    <path d="M760 124H194a67 48 0 1 0 0 96h566" fill="none" stroke="#ddd" stroke-width="46"/>
                    <path d="M395 144v-81h91v81M395 63l19-15h92l-20 15m0 81 20-16V48" fill="none" stroke="#111" stroke-width="2"/>
                    <path d="M275 193h67v17h-67zM543 114h52v17h-52z" fill="#f8f8f8" stroke="#111"/>
                </svg>
            </div>
            <noscript>静止図を表示しています。登録済みの表示制度は<a href="index.php#allergy-information">アレルギー表示の情報</a>で確認できます。</noscript>
        </div>
    </section>

    <section id="gallery" class="conveyor-gallery" hidden>
        <h2>素材ギャラリー</h2>
        <h3>設備と合成</h3><div id="preview-equipment" class="conveyor-grid"></div>
        <h3>原材料と既存2Dアイコン</h3><div id="preview-ingredients" class="conveyor-grid"></div>
        <h3>パレットと原材料</h3><div id="preview-loaded" class="conveyor-grid"></div>
        <h3>パレットの方向</h3><div id="preview-turns" class="conveyor-grid"></div>
    </section>
</main>
<?php require __DIR__ . '/app/partials/footer.php'; ?>
<script id="conveyor-data" type="application/json"><?= json_encode($items, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) ?></script>
</body>
</html>

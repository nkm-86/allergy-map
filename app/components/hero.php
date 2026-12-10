<dialog class="hero-opening"<?= $showHeroOpening ? ' data-play' : '' ?> aria-label="Allergy Map">
    <div class="hero-opening-brand" aria-hidden="true">Allergy Map</div>
    <button type="button" class="hero-opening-skip" autofocus>スキップ</button>
</dialog>

<section class="hero" aria-labelledby="hero-title">
    <div class="hero-layout">
        <div class="hero-content">
            <h1 id="hero-title">食べる楽しみを、<br>情報で支える。</h1>
            <p class="hero-description">飲食店が公開するアレルギー情報をまとめて検索。自分に合ったお店選びをサポートします。</p>
            <form action="index.php#search" method="get" role="search" aria-label="店舗のキーワード検索">
                <div class="hero-search">
                    <input type="text" name="keyword"
                        value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="店名・住所で検索" aria-label="店名・住所で検索">
                    <button type="submit"><?= appIcon('search') ?> 検索</button>
                </div>
                <?php if (!$searchErrors): ?><a class="hero-map" href="map.php<?= htmlspecialchars($mapQueryString, ENT_QUOTES, 'UTF-8') ?>">
                    <?= appIcon('map-pin') ?> マップで探す <?= appIcon('arrow-right') ?>
                </a><?php endif; ?>
            </form>
        </div>

        <?php require __DIR__ . '/allergen-orbit.php'; ?>
    </div>
</section>
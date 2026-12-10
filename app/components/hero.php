<dialog class="hero-opening"<?= $showHeroOpening ? ' data-play' : '' ?> aria-label="Allergy Map">
    <div class="hero-opening-brand" aria-hidden="true">Allergy Map</div>
    <button type="button" class="hero-opening-skip" autofocus>スキップ</button>
</dialog>

<section class="hero hero--patterned" aria-labelledby="hero-title">
    <div class="conveyor-hero-layout">
        <div class="conveyor-hero-content">
            <h1 id="hero-title">食べる楽しみを、<br>情報で支える。</h1>
            <p class="hero-description">飲食店が公開するアレルギー情報をまとめて検索。自分に合ったお店選びをサポートします。</p>
            <form action="index.php#search" method="get" role="search" aria-label="店舗のキーワード検索">
                <div class="hero-search keyword-search">
                    <input type="text" name="keyword"
                        value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="店舗名・エリアから探す" aria-label="店舗名・エリアから探す">
                    <button type="submit"<?= $searchErrors ? ' disabled' : '' ?>>検索</button>
                </div>
                <?php if (!$searchErrors): ?>
                    <?php foreach (['genre', 'prefecture', 'official'] as $filter): ?>
                        <?php if (($value = requestText($_GET, $filter)) !== ''): ?>
                            <input type="hidden" name="<?= $filter ?>" value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php foreach (sanitizeCodeList($_GET['allergies'] ?? []) as $code): ?>
                        <input type="hidden" name="allergies[]" value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endforeach; ?>
                <a class="hero-map" href="map.php<?= htmlspecialchars($mapQueryString, ENT_QUOTES, 'UTF-8') ?>">
                    <?= appIcon('map-pin') ?> マップで探す <?= appIcon('arrow-right') ?>
                </a>
                <?php else: ?>
                    <a class="hero-map" href="#search">検索条件を確認する</a>
                <?php endif; ?>
            </form>
        </div>

        <?php require __DIR__ . '/conveyor-hero.php'; ?>
    </div>
</section>

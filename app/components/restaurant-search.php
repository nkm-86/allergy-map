<section id="search" class="restaurant-search" aria-labelledby="restaurant-search-title">
    <h2 id="restaurant-search-title">店舗を検索</h2>

    <?php if ($searchErrors): ?>
        <div class="notice-section" role="alert">
            <h3>検索条件をご確認ください</h3>
            <?php foreach ($searchErrors as $error): ?><p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
            <p>検索を再開するには条件をリセットしてください。</p>
        </div>
    <?php endif; ?>

    <form action="index.php#search" method="get" role="search" aria-label="詳細店舗検索">
        <div class="restaurant-search-fields">
            <div class="restaurant-search-keyword">
                <label for="restaurant-keyword">店名・住所</label>
                <div class="keyword-search">
                    <input id="restaurant-keyword" type="search" name="keyword" placeholder="店舗名・エリアから探す"
                        value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit"<?= $searchErrors ? ' disabled' : '' ?>>検索</button>
                </div>
            </div>
            <label>
                <span>エリア</span>
                <select name="prefecture">
                    <option value="">すべて</option>
                    <?php foreach ($PREFECTURES as $code => $label): ?>
                        <option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>"<?= $selected_prefecture === (string)$code ? ' selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                <span>ジャンル</span>
                <select name="genre">
                    <option value="">すべて</option>
                    <?php foreach ($GENRE_OPTIONS as $code => $label): ?>
                        <option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>"<?= $selected_genre === (string)$code ? ' selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <?php $activeAllergens = $searchErrors ? [] : sanitizeCodeList($_GET['allergies'] ?? []); ?>
        <?php foreach ($activeAllergens as $code): ?>
            <input type="hidden" name="allergies[]" value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
        <?php if ($activeAllergens): ?>
            <p class="restaurant-search-note">引き継いだアレルゲンの絞り込みを適用中です。解除するには「条件をリセット」を選んでください。</p>
        <?php endif; ?>

        <div class="restaurant-search-actions">
            <label class="restaurant-search-official">
                <input type="checkbox" name="official" value="1"<?= requestText($_GET, 'official') === '1' ? ' checked' : '' ?>>
                <span>公式情報確認済みの店舗のみ表示</span>
            </label>
            <a href="index.php#search">条件をリセット</a>
        </div>
    </form>

    <div class="section-heading">
        <h2><?= htmlspecialchars($headingLabel, ENT_QUOTES, 'UTF-8') ?>（<?= $totalRestaurants ?>件）</h2>
        <?php if (!$searchErrors): ?><a href="map.php<?= htmlspecialchars($mapQueryString, ENT_QUOTES, 'UTF-8') ?>">マップで見る <?= appIcon('arrow-right') ?></a><?php endif; ?>
    </div>
</section>

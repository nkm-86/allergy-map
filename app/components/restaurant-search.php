<section id="search" class="restaurant-search" aria-labelledby="restaurant-search-title">
    <h2 id="restaurant-search-title">店舗を検索</h2>
    <?php if ($searchErrors): ?>
    <div class="notice-section" role="alert">
        <h3>検索条件をご確認ください</h3>
        <?php foreach ($searchErrors as $error): ?><p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>

    <form action="index.php#search" method="get" role="search" aria-label="詳細店舗検索">
        <div class="restaurant-search-fields">
            <label>
                <span>店名・住所</span>
                <input type="search" name="keyword" placeholder="店名・住所で検索"
                    value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>">
            </label>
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

        <?php
        $hasAllergenFilters = false;
        foreach ($searchErrors ? [] : ['allergies'] as $key):
            foreach (sanitizeCodeList($_GET[$key] ?? []) as $code):
                $hasAllergenFilters = true;
                ?>
                <input type="hidden" name="<?= $key ?>[]" value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
                <?php
            endforeach;
        endforeach;
        ?>
        <?php if ($hasAllergenFilters): ?>
            <p class="restaurant-search-note">引き継いだアレルゲンの絞り込みを適用中です。解除するには「条件をリセット」を選んでください。</p>
        <?php endif; ?>

        <div class="restaurant-search-actions">
            <label class="restaurant-search-official">
                <input type="checkbox" name="official" value="1"<?= requestText($_GET, 'official') === '1' ? ' checked' : '' ?>>
                <span>公式情報確認済みの店舗のみ表示</span>
            </label>
            <div class="restaurant-search-buttons">
                <button type="submit"><?= appIcon('search') ?> 検索</button>
                <a href="index.php#search">条件をリセット</a>
            </div>
        </div>
    </form>

    <div class="section-heading">
        <h2><?= htmlspecialchars($headingLabel, ENT_QUOTES, 'UTF-8') ?>（<?= count($restaurants) ?>件）</h2>
        <?php if (!$searchErrors): ?><a href="map.php<?= htmlspecialchars($mapQueryString, ENT_QUOTES, 'UTF-8') ?>">マップで見る <?= appIcon('arrow-right') ?></a><?php endif; ?>
    </div>
</section>
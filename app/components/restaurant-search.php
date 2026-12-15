<?php
$escapeSearch = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$requiredSearchItems = array_column($allergenGroups['required'], null, 'code');
$inheritedAllergens = array_diff($selectedAllergens, array_keys($requiredSearchItems));
$searchAllergenCard = static function (array $item) use ($ALLERGY_OPTIONS, $selectedAllergens, $escapeSearch): void {
    $code = $item['code'];
    ?>
    <label class="search-allergen-card">
        <input type="checkbox" name="allergies[]" value="<?= $escapeSearch($code) ?>"
            <?= in_array($code, $selectedAllergens, true) ? 'checked' : '' ?>>
        <span class="search-allergen-content">
            <img src="<?= $escapeSearch($item['icon']) ?>" width="32" height="32" alt="">
            <span><?= $escapeSearch($item['name']) ?></span>
            <?php if (!isset($ALLERGY_OPTIONS[$code])): ?><small>掲載データなし</small><?php endif; ?>
            <span class="search-allergen-check" aria-hidden="true">✓</span>
        </span>
    </label>
    <?php
};
$searchAllergenFields = static function () use ($requiredSearchItems, $searchAllergenCard, $inheritedAllergens, $escapeSearch): void {
    ?>
    <fieldset class="search-allergen-fields">
        <legend>確認したい原材料</legend>
        <p>選んだ品目すべてについて、公式資料に掲載が確認できる店舗を表示します。原材料の不使用や食事の安全を保証するものではありません。</p>
        <div class="search-allergen-grid">
            <?php foreach (['egg', 'milk', 'wheat', 'shrimp', 'crab', 'buckwheat', 'peanut', 'walnut', 'cashew'] as $code): ?>
                <?php $searchAllergenCard($requiredSearchItems[$code]); ?>
            <?php endforeach; ?>
        </div>
        <?php foreach ($inheritedAllergens as $code): ?>
            <input type="hidden" name="allergies[]" value="<?= $escapeSearch($code) ?>">
        <?php endforeach; ?>
    </fieldset>
    <?php
};
?>
<section class="restaurant-search<?= $isSearchResults ? ' is-results-filter' : '' ?>" aria-labelledby="restaurant-search-title">
    <?php if ($isSearchResults): ?>
        <h2 id="restaurant-search-title">絞り込み条件</h2>
    <?php else: ?>
        <h2 id="restaurant-search-title">自分に合ったお店を探す。</h2>
    <?php endif; ?>

    <?php if ($searchErrors): ?>
        <div class="search-error" role="alert">
            <h3>検索条件をご確認ください</h3>
            <?php foreach ($searchErrors as $error): ?><p><?= $escapeSearch($error) ?></p><?php endforeach; ?>
            <a href="index.php?keyword=#search">条件をリセット</a>
        </div>
    <?php endif; ?>

    <form action="index.php#search" method="get" role="search" aria-label="詳細店舗検索">
        <?php if (!$isSearchResults) $searchAllergenFields(); ?>
        <label for="restaurant-keyword" class="search-keyword-label">店名・住所</label>
        <div class="keyword-search">
            <input id="restaurant-keyword" type="search" name="keyword" placeholder="店舗名・エリアから探す"
                value="<?= $escapeSearch($keyword) ?>">
            <?php if ($isSearchResults): ?><button type="submit" class="search-mobile-submit"<?= $searchErrors ? ' disabled' : '' ?>>検索</button><?php endif; ?>
        </div>
        <?php if ($sort === 'name'): ?><input type="hidden" name="sort" value="name"><?php endif; ?>
        <?php if ($isSearchResults): ?>
            <div class="search-filter-disclosure">
                <?php if (!$searchErrors): ?><a class="search-map-link" href="map.php<?= $escapeSearch($mapQueryString) ?>"><?= appIcon('map') ?> マップ表示</a><?php endif; ?>
                <details class="search-filter-details" open>
                    <summary>絞り込み</summary>
        <?php endif; ?>

        <div class="restaurant-search-fields">
            <?php foreach (['prefecture' => ['エリア', $PREFECTURES, $selected_prefecture], 'genre' => ['ジャンル', $GENRE_OPTIONS, $selected_genre]] as $key => [$field, $options, $selected]): ?>
                <label>
                    <span><?= $field ?></span>
                    <select name="<?= $key ?>">
                        <option value="">すべて</option>
                        <?php foreach ($options as $code => $label): ?>
                            <option value="<?= $escapeSearch((string)$code) ?>"<?= $selected === (string)$code ? ' selected' : '' ?>><?= $escapeSearch($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if ($isSearchResults) $searchAllergenFields(); ?>
        <div class="restaurant-search-actions">
            <label class="restaurant-search-official">
                <input type="checkbox" name="official" value="1"<?= requestText($_GET, 'official') === '1' ? ' checked' : '' ?>>
                <span>公式アレルギー情報確認済みの店舗のみ</span>
            </label>
            <button class="search-submit" type="submit"<?= $searchErrors ? ' disabled' : '' ?>><?= $isSearchResults ? '絞り込む' : '店舗を検索' ?></button>
            <?php if ($isSearchResults): ?><a href="index.php?keyword=#search">条件をリセット</a><?php endif; ?>
        </div>
        <?php if ($isSearchResults): ?>
                </details>
            </div>
        <?php endif; ?>
    </form>
</section>

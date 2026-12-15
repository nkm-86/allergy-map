<?php
$filterValues = [];
$filterLabels = [];
foreach ([
    'keyword' => $keyword,
    'prefecture' => $PREFECTURES[$selected_prefecture] ?? '',
    'genre' => $GENRE_OPTIONS[$selected_genre] ?? '',
    'official' => requestText($_GET, 'official') === '1' ? '公式情報確認済み' : '',
] as $key => $label) {
    if ($label === '') continue;
    $filterValues[$key] = requestText($_GET, $key);
    $filterLabels[$key] = $label;
}
$filterValues['allergies'] = $selectedAllergens;
?>
<div class="restaurant-results-toolbar">
    <?php if ($isSearchResults): ?>
        <h1 id="restaurant-results-title">検索結果 <span><?= $totalRestaurants ?>件</span></h1>
    <?php else: ?>
        <h2 id="restaurant-results-title">店舗一覧 <span><?= $totalRestaurants ?>件</span></h2>
    <?php endif; ?>
    <?php if (!$searchErrors): ?>
        <div class="restaurant-results-tools">
            <?php if ($isSearchResults): ?>
                <form action="index.php#search" method="get" class="search-sort">
                    <?php foreach ($filterValues as $key => $value): ?>
                        <?php foreach ((array)$value as $entry): ?>
                            <input type="hidden" name="<?= $escapeSearch($key) ?><?= is_array($value) ? '[]' : '' ?>" value="<?= $escapeSearch($entry) ?>">
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                    <label>並び替え
                        <select name="sort">
                            <option value="registration">登録順</option>
                            <option value="name"<?= $sort === 'name' ? ' selected' : '' ?>>店舗名順</option>
                        </select>
                    </label>
                    <button type="submit">適用</button>
                </form>
            <?php endif; ?>
            <a class="search-map-link" href="map.php<?= $escapeSearch($mapQueryString) ?>"><?= appIcon('map') ?> マップ表示</a>
        </div>
    <?php endif; ?>
</div>
<?php if ($isSearchResults && !$searchErrors && ($filterLabels || $selectedAllergens)): ?>
    <?php
    $removeFilterUrl = static function (string $key, ?string $allergen = null) use ($filterValues, $sort): string {
        $remaining = $filterValues;
        if ($allergen === null) {
            unset($remaining[$key]);
        } else {
            $remaining['allergies'] = array_values(array_diff($remaining['allergies'], [$allergen]));
        }
        $remaining['keyword'] ??= '';
        if ($sort === 'name') $remaining['sort'] = $sort;
        return 'index.php?' . http_build_query($remaining) . '#search';
    };
    ?>
    <ul class="search-filter-chips" aria-label="現在の検索条件">
        <?php foreach ($filterLabels as $key => $label): ?>
            <li><a href="<?= $escapeSearch($removeFilterUrl($key)) ?>" aria-label="<?= $escapeSearch($label) ?>の条件を解除"><?= $escapeSearch($label) ?> <span aria-hidden="true">×</span></a></li>
        <?php endforeach; ?>
        <?php foreach (array_diff($selectedAllergens, $inheritedAllergens) as $code): ?>
            <?php $label = $SEARCH_ALLERGY_OPTIONS[$code]; ?>
            <li><a href="<?= $escapeSearch($removeFilterUrl('allergies', $code)) ?>" aria-label="<?= $escapeSearch($label) ?>の条件を解除"><?= $escapeSearch($label) ?> <span aria-hidden="true">×</span></a></li>
        <?php endforeach; ?>
        <?php if ($inheritedAllergens): ?>
            <?php
            $visibleConditions = $filterValues;
            $visibleConditions['keyword'] ??= '';
            $visibleConditions['allergies'] = array_values(array_diff($selectedAllergens, $inheritedAllergens));
            if ($sort === 'name') $visibleConditions['sort'] = $sort;
            ?>
            <li><a href="index.php?<?= $escapeSearch(http_build_query($visibleConditions)) ?>#search" aria-label="引き継いだ原材料条件を解除">引き継いだ原材料条件 <span aria-hidden="true">×</span></a></li>
        <?php endif; ?>
    </ul>
<?php endif; ?>

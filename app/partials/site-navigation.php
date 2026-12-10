<?php
require_once __DIR__ . '/../icons.php';

function siteBrand(): void
{
    ?>
    <a class="site-brand" href="index.php">
        <span class="site-brand-icon"><?= appIcon('map-pin') ?></span>
        <span>Allergy Map</span>
    </a>
    <?php
}

function siteNavigationLinks(string $page, string $placement): void
{
    $items = [
        'home' => ['index.php', 'home', 'ホーム'],
        'search' => ['index.php#search', 'search', $placement === 'bottom' ? '検索' : '店舗検索'],
        'map' => ['map.php', 'map', 'マップ'],
    ];

    foreach ($items as $key => [$href, $icon, $label]):
        ?>
        <a href="<?= $href ?>" data-site-nav="<?= $key ?>"<?= $page === $key ? ' aria-current="page"' : '' ?>>
            <?php if ($placement !== 'footer'): ?>
                <span class="site-nav-icon"><?= appIcon($icon) ?></span>
            <?php endif; ?>
            <span><?= $label ?></span>
            <?php if ($placement === 'drawer'): ?>
                <?= appIcon('arrow-right') ?>
            <?php endif; ?>
        </a>
        <?php
    endforeach;
}
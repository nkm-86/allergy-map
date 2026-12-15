<?php
require_once __DIR__ . '/../icons.php';

function siteChromePattern(): void
{
    ?>
    <svg class="site-chrome-pattern" width="100%" height="100%" aria-hidden="true" focusable="false">
        <rect width="100%" height="100%" fill="url(#allergen-pattern-chrome)"/>
    </svg>
    <?php
}

function siteBrand(): void
{
    ?>
    <a class="site-brand" href="index.php">
        <span class="site-brand-icon"><?= appIcon('map-pin') ?></span>
        <span>Allergy Map</span>
    </a>
    <?php
}

function siteAccountLinks(string $page, ?string $logoutToken): void
{
    $items = $logoutToken === null
        ? ['login' => 'ログイン', 'register' => '新規登録']
        : ['mypage' => 'マイページ'];
    ?>
    <div class="site-account-nav">
        <?php foreach ($items as $key => $label): ?>
            <a href="<?= $key ?>.php"<?= $page === $key ? ' aria-current="page"' : '' ?>><?= $label ?></a>
        <?php endforeach; ?>
        <?php if ($logoutToken !== null): ?>
            <form method="post" action="actions/logout.php">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($logoutToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit">ログアウト</button>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

function siteNavigationLinks(string $page, string $placement): void
{
    $items = [
        'home' => ['index.php', 'home', 'ホーム'],
        'search' => ['index.php#search', 'search', $placement === 'bottom' ? '検索' : '店舗検索'],
        'map' => ['map.php', 'map', 'マップ'],
    ];
    if ($placement === 'drawer' || $placement === 'footer') {
        $items['allergy-information'] = ['allergy-information.php', 'file-text', 'アレルギー表示について'];
    }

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

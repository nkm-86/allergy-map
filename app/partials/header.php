<?php require_once __DIR__ . '/site-navigation.php'; ?>
<a class="skip-link" href="#main-content">メインコンテンツへ移動</a>
<header class="site-header" data-site-page="<?= $sitePage ?>">
    <?php siteChromePattern(); ?>
    <div class="site-header-inner">
        <?php siteBrand(); ?>
        <div class="site-header-actions">
            <nav class="site-desktop-nav" aria-label="メインナビゲーション">
                <?php siteNavigationLinks($sitePage, 'desktop'); ?>
                <?php siteAccountLinks($sitePage, $authLogoutToken ?? null); ?>
            </nav>
            <button type="button" class="site-menu-button" aria-label="メニューを開く"
                aria-controls="site-menu" aria-haspopup="dialog" aria-expanded="false" hidden>
                <span class="site-menu-icon" aria-hidden="true"></span>
            </button>
        </div>
    </div>
</header>

<nav class="site-bottom-nav" aria-label="モバイルナビゲーション">
    <?php siteChromePattern(); ?>
    <?php siteNavigationLinks($sitePage, 'bottom'); ?>
</nav>

<dialog id="site-menu" class="site-drawer" aria-labelledby="site-menu-title">
    <div class="site-drawer-panel">
        <?php siteChromePattern(); ?>
        <div class="site-drawer-heading">
            <h2 id="site-menu-title">Allergy Map</h2>
            <button type="button" class="site-menu-button" aria-label="メニューを閉じる" autofocus>
                <span class="site-close-icon" aria-hidden="true"></span>
            </button>
        </div>
        <nav class="site-drawer-nav" aria-label="メニュー">
            <?php siteNavigationLinks($sitePage, 'drawer'); ?>
            <?php siteAccountLinks($sitePage, $authLogoutToken ?? null); ?>
        </nav>
    </div>
</dialog>

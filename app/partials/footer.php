<?php require_once __DIR__ . '/site-navigation.php'; ?>
<footer class="site-footer">
    <?php siteChromePattern(); ?>
    <div class="site-footer-inner">
        <div class="site-footer-content">
            <div>
                <?php siteBrand(); ?>
                <p class="site-footer-copy">食べる楽しみを、情報で支える。</p>
            </div>
            <nav class="site-footer-nav" aria-label="フッターナビゲーション">
                <?php siteNavigationLinks($sitePage, 'footer'); ?>
            </nav>
        </div>
        <p class="site-footer-copyright">&copy; 2026 Allergy Map. All Rights Reserved.</p>
    </div>
</footer>

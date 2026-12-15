<?php if (!$savedStores): ?>
    <?php if ($keyword === ''): ?>
        <p>まだ保存した店舗がありません</p>
        <a href="index.php#search">店舗を探す</a>
    <?php else: ?>
        <p>店舗名に一致する保存店舗がありません。</p>
        <a href="bookmarks.php">絞り込みを解除</a>
    <?php endif; ?>
<?php else: ?>
    <div class="saved-grid">
        <?php foreach ($savedStores as $store): ?>
            <article>
                <a href="detail.php?id=<?= (int)$store['id'] ?>">
                    <?php $picture = resolveRestaurantImage($store['image_path'], dirname(__DIR__, 2) . '/public'); ?>
                    <?php if ($picture): ?><img src="<?= authEscape($picture) ?>" alt="" loading="lazy"><?php endif; ?>
                    <strong><?= authEscape($store['name']) ?></strong>
                    <span><?= authEscape($store['genre']) ?></span>
                    <span><?= authEscape($store['address']) ?></span>
                </a>
                <?php $bookmark($store); ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

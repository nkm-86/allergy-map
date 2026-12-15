<?php
function renderVisitCard(array $visit, bool $withPhoto = false, bool $showRestaurant = true): void
{
    $restaurantId = (int) $visit['restaurant_id'];
    $id = (int) $visit['id'];
    $image = $withPhoto ? resolveRestaurantImage($visit['image_path'], dirname(__DIR__, 2) . '/public') : null;
    ?>
    <article class="visit-card<?= $withPhoto ? ' visit-card--photo' : '' ?>">
        <?php if ($withPhoto): ?>
            <div class="visit-photo">
                <?php if ($image !== null): ?>
                    <img src="<?= authEscape($image) ?>" alt="" width="240" height="180" loading="lazy">
                <?php else: ?>
                    <span>画像なし</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="visit-card-content">
            <time datetime="<?= authEscape($visit['visited_on']) ?>"><?= authEscape($visit['visited_on']) ?></time>
            <?php if ($showRestaurant): ?>
                <h3><a href="detail.php?id=<?= $restaurantId ?>"><?= authEscape($visit['restaurant_name']) ?></a></h3>
            <?php endif; ?>
            <?php if ($visit['meal_name'] !== ''): ?>
                <p class="visit-meal"><?= authEscape($visit['meal_name']) ?></p>
            <?php endif; ?>
            <?php if ($visit['memo'] !== ''): ?>
                <p class="visit-memo"><?= authEscape($visit['memo']) ?></p>
            <?php endif; ?>
            <div class="visit-actions">
                <a class="visit-button" href="visit.php?id=<?= $id ?>">編集</a>
                <a class="visit-button" href="visit.php?id=<?= $id ?>&amp;delete=1">削除</a>
            </div>
        </div>
    </article>
    <?php
}

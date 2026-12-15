<?php
require __DIR__ . '/visit-card.php';
require __DIR__ . '/visit-page-header.php';
?>
        <section class="visit-page visit-history">
            <a href="mypage.php">マイページへ</a>
            <h1>訪問履歴</h1>
            <?php if ($restaurant): ?>
                <p><?= authEscape($restaurant['name']) ?>の訪問記録 <a href="visits.php">すべての店舗を表示</a></p>
            <?php endif; ?>
            <form class="visit-search" action="visits.php" method="get">
                <?php if ($restaurantId !== null): ?><input type="hidden" name="restaurant" value="<?= $restaurantId ?>"><?php endif; ?>
                <label for="visit-keyword">店舗名で絞り込む</label>
                <div class="visit-search-row">
                    <input id="visit-keyword" name="q" type="search" value="<?= authEscape($keyword) ?>" maxlength="400">
                    <button type="submit" class="visit-button visit-button--primary">検索</button>
                </div>
            </form>
            <?php if (!$visits): ?>
                <p><?= $keyword !== '' ? '条件に一致する訪問記録はありません。' : '訪問記録はまだありません。' ?></p>
            <?php else: ?>
                <p><?= $count ?>件</p>
                <?php
                $byMonth = [];
                foreach ($visits as $visit) $byMonth[substr($visit['visited_on'], 0, 7)][] = $visit;
                foreach ($byMonth as $month => $monthlyVisits):
                    [$year, $monthNumber] = explode('-', $month);
                ?>
                    <section class="visit-month" aria-labelledby="visits-<?= $month ?>">
                        <h2 id="visits-<?= $month ?>"><?= (int) $year ?>年<?= (int) $monthNumber ?>月</h2>
                        <ol class="visit-timeline">
                            <?php foreach ($monthlyVisits as $visit): ?>
                                <li><?php renderVisitCard($visit, true); ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if ($pageCount > 1): ?>
                <nav class="visit-actions" aria-label="訪問履歴のページ">
                    <?php if ($page > 1): ?><a class="visit-button" href="<?= authEscape($pageUrl($page - 1)) ?>">前へ</a><?php endif; ?>
                    <span><?= $page ?> / <?= $pageCount ?>ページ</span>
                    <?php if ($page < $pageCount): ?><a class="visit-button" href="<?= authEscape($pageUrl($page + 1)) ?>">次へ</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
<?php require __DIR__ . '/visit-page-footer.php'; ?>

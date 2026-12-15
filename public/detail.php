<?php
require_once dirname(__DIR__) . '/app/visit-session.php';
allowsHeroOpening();
require_once dirname(__DIR__) . '/db_connect.php';
require dirname(__DIR__) . '/app/security/public-auth.php';
require_once dirname(__DIR__) . '/app/icons.php';

// URLパラメータから店舗IDを取得（未指定・不正値の場合は 0 として未検出表示）
$id = (isset($_GET['id']) && (is_int($_GET['id']) || (is_string($_GET['id']) && ctype_digit($_GET['id'])))) ? (int)$_GET['id'] : 0;

$restaurant = findRestaurant($pdo, $id);
require_once dirname(__DIR__) . '/app/components/bookmark-button.php';
$bookmark = bookmarkButtons($pdo, $authUser ?? null, $authLogoutToken ?? null, [$id]);
if (!$restaurant) http_response_code(404);
$related_restaurants = $restaurant ? relatedRestaurants($pdo, $restaurant) : [];
if ($restaurant && isset($authUser)) {
    require_once dirname(__DIR__) . '/app/security/auth-request.php';
    require_once dirname(__DIR__) . '/app/services/VisitService.php';
    require_once dirname(__DIR__) . '/app/components/visit-card.php';
    $visitTotals = visitSummary($pdo, (int) $authUser['id'], $id);
    $recentVisits = listVisits($pdo, (int) $authUser['id'], $id);
}
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">

    <title><?= $restaurant ? htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') . ' | ' : '店舗詳細 | ' ?>Allergy Map</title>

    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/detail.css">
    <link rel="stylesheet" href="css/visits.css">
    <?php if (isset($visitTotals)): ?><script src="js/auth.js" defer></script><?php endif; ?>
    <?php require dirname(__DIR__) . '/app/partials/site-head.php'; ?>
</head>

<body>

    <?php $sitePage = 'detail'; require dirname(__DIR__) . '/app/partials/header.php'; ?>


    <main id="main-content" class="patterned-main">
        <?php require dirname(__DIR__) . '/app/partials/content-pattern.php'; ?>

        <?php if (!$restaurant): ?>
            <!-- 該当店舗が存在しない場合 -->
            <section class="detail-container">
                <div class="detail-not-found">
                    <h1>指定された店舗情報が見つかりませんでした。</h1>
                    <p>URLが正しいかご確認いただくか、店舗一覧からお探しください。</p>
                    <a href="index.php#notice" class="btn-primary"><?= appIcon('arrow-left') ?> 店舗一覧へ戻る</a>
                </div>
            </section>
        <?php else: ?>
            <?php
            $rid = (int)$restaurant['id'];
            $sources_stmt = $pdo->prepare('SELECT * FROM allergy_sources WHERE restaurant_id=? ORDER BY id');
            $sources_stmt->execute([$rid]);
            $sources = $sources_stmt->fetchAll();
            $sourceLinks = verifiedSourceLinks($sources);
            $tags = resolveOfficialTagFromStates(array_map(static function (array $source): string {
                $state = effectiveSourceState($source);
                return $state === 'verified' && !validSourceUrl($source['source_url']) ? 'invalid' : $state;
            }, $sources));
            $supported_codes = publishedCodes($pdo, $rid);
            $coverage = allergenCoverage($pdo, $rid);
                    $requiredAllergenGroups = [
                        'published' => ['label' => '公式資料に記載あり', 'items' => []],
                        'not_confirmed' => ['label' => '未確認', 'items' => []],
                        'not_applicable' => ['label' => '資料の対象外', 'items' => []],
                    ];
                    foreach ($allergenGroups['required'] as $item) {
                        $code = $item['code'];
                        $state = in_array($code, $supported_codes, true)
                            ? 'published'
                            : (($coverage[$code] ?? 'not_confirmed') === 'not_applicable' ? 'not_applicable' : 'not_confirmed');
                        $requiredAllergenGroups[$state]['items'][] = $item;
                    }
            $relatedIds = array_map(fn($r) => (int)$r['id'], $related_restaurants);
            $relatedTagsMap = officialTagsByRestaurantIds($pdo, $relatedIds);
            $lat = trim((string)($restaurant['latitude'] ?? ''));
            $lng = trim((string)($restaurant['longitude'] ?? ''));
            $map_query = ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng))
                ? rawurlencode($lat . ',' . $lng)
                : rawurlencode($restaurant['name'] . ' ' . $restaurant['address']);
            $heroImagePath = resolveRestaurantImage($restaurant['image_path'] ?? '', __DIR__);
            ?>

            <!-- パンくずリスト -->
            <nav class="breadcrumb" aria-label="パンくずリスト">
                <ol>
                    <li><a href="index.php">HOME</a></li>
                    <li><a href="index.php#notice">店舗一覧</a></li>
                    <li aria-current="page"><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></li>
                </ol>
            </nav>

            <div class="detail-container">

                <!-- =========================
                     店舗メイン情報カード
                ========================== -->
                <section class="detail-hero-card">

                    <div class="detail-hero-image">
                        <?php if ($heroImagePath !== null): ?>
                        <img
                            src="<?= htmlspecialchars($heroImagePath, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?>のイメージ画像"
                            decoding="async"
                            width="600" height="450"
                        >
                        <?php else: ?>
                        <span class="restaurant-image-placeholder"><?= appIcon('file-text') ?><span>画像なし</span></span>
                        <?php endif; ?>
                    </div>

                    <div class="detail-hero-content">

                        <div class="detail-badges">
                            <span class="genre-badge">
                                <?= htmlspecialchars($restaurant['genre'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <?php if (isset($GENRE_OPTIONS[$restaurant['genre_code']])): ?>
                                <a href="index.php?genre=<?= urlencode($restaurant['genre_code']) ?>#notice" class="genre-category-link">
                                    #<?= htmlspecialchars($GENRE_OPTIONS[$restaurant['genre_code']], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php endif; ?>
                        </div>

                        <h1 class="detail-title"><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></h1>

                        <p class="detail-address">
                            <?= appIcon('map-pin') ?> <?= htmlspecialchars($restaurant['address'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <div class="detail-tag-section">
                            <p class="detail-tag-heading">公式情報の確認状況</p>
                            <div class="detail-tags">
                                <?php foreach ($tags as $tag): ?>
                                    <span class="tag-pill"><?= htmlspecialchars($tag, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="detail-source-box">
                            <p class="detail-source">公式情報のリンク・確認状態は下記をご覧ください。確認済みでも、全メニューや個別店舗でのアレルゲン不使用を保証するものではありません。</p>

                        </div>

                        <div class="visit-hero-actions">
                            <a class="visit-button visit-button--primary" href="<?= isset($visitTotals) ? 'visit.php?restaurant=' . $id : 'login.php' ?>">訪問を記録する</a>
                            <?php $bookmark($restaurant, true); ?>
                            <?php if (isset($visitTotals)): ?>
                                <p>訪問 <?= (int) $visitTotals['visits'] ?>回<?php if ($visitTotals['latest'] !== null): ?> · 最終訪問 <?= authEscape($visitTotals['latest']) ?><?php endif; ?></p>
                            <?php endif; ?>
                        </div>

                    </div>

                </section>


                <!-- =========================
                     特定原材料9品目の対応状況
                ========================== -->
                <section class="detail-panel">

                    <div class="panel-header">
                        <h3>特定原材料9品目の情報</h3>
                        <p>公式情報で各品目の記載を確認できているかを表示します。不使用・安全性を示すものではありません。</p>
                    </div>

                    <div class="allergy-groups">
                        <?php foreach ($requiredAllergenGroups as $state => $group): ?>
                            <?php if ($group['items']): ?>
                                <section class="allergy-status-group" aria-labelledby="allergy-group-<?= htmlspecialchars($state, ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="allergy-group-heading">
                                        <h4 id="allergy-group-<?= htmlspecialchars($state, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <span><?= count($group['items']) ?> / <?= count($allergenGroups['required']) ?>品目</span>
                                    </div>
                                    <div class="allergy-matrix">
                                        <?php foreach ($group['items'] as $item): ?>
                                            <div class="allergy-item">
                                                <span class="allergy-icon"><img src="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" alt="" width="58" height="58" loading="lazy"></span>
                                                <span class="allergy-name"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </section>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <div class="official-source-links">
                        <?php if (!$sourceLinks): ?>
                            <p>現在、確認済みの公式アレルギー資料はありません。</p>
                        <?php else: ?>
                            <?php foreach ($sourceLinks as $source): ?>
                                <?php $scope = sourceScopeLabel($source); ?>
                                <div class="official-source">
                                    <p class="official-source-title"><?= htmlspecialchars($source['title'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <dl class="official-source-meta">
                                        <div><dt>確認日</dt><dd><?= htmlspecialchars(sourceCheckedDateLabel($source['checked_at']), ENT_QUOTES, 'UTF-8') ?></dd></div>
                                        <?php if ($scope !== null): ?>
                                            <div><dt>適用範囲</dt><dd><?= htmlspecialchars($scope, ENT_QUOTES, 'UTF-8') ?></dd></div>
                                        <?php endif; ?>
                                    </dl>
                                    <a class="official-source-link" href="<?= htmlspecialchars($source['source_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                        <span>公式アレルギー情報を<wbr>確認する</span><?= appIcon('external-link') ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <details class="allergy-secondary-disclosure">
                        <summary>
                            <span>その他<?= count($allergenGroups['recommended']) ?>品目（表示推奨）</span>
                            <span class="allergy-disclosure-action">品目別の確認状況を表示</span>
                        </summary>
                        <div class="allergy-secondary-matrix">
                            <?php foreach ($allergenGroups['recommended'] as $item): ?>
                                <?php
                                $code = $item['code'];
                                $is_supported = in_array($code, $supported_codes, true);
                                ?>
                                <div class="allergy-secondary-item <?= $is_supported ? 'is-supported' : 'is-unconfirmed' ?>">
                                    <span class="allergy-secondary-icon"><?= appIcon($code) ?></span>
                                    <span class="allergy-secondary-name"><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="allergy-secondary-status"><?= $is_supported ? '記載確認済み' : (($coverage[$code] ?? 'not_confirmed') === 'not_applicable' ? '資料の対象外' : '記載未確認') ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>

                    <div class="allergy-note-box">
                        <p>
                            公式資料への記載状況を示しています。不使用・安全性を示すものではありません。未確認の品目は不使用として扱わず、利用前に最新の公式資料や店舗へご確認ください。
                        </p>
                    </div>

                </section>


                <!-- =========================
                     店舗基本情報・アクセスマップ
                ========================== -->
                <section class="detail-panel">

                    <div class="panel-header">
                        <h3>店舗基本情報・アクセス</h3>
                    </div>

                    <div class="info-map-grid">

                        <dl class="detail-info-table">
                            <div>
                                <dt>店舗名</dt>
                                <dd><?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                            <div>
                                <dt>ジャンル</dt>
                                <dd><?= htmlspecialchars($restaurant['genre'], ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                            <div>
                                <dt>住所</dt>
                                <dd>
                                    <?= htmlspecialchars($restaurant['address'], ENT_QUOTES, 'UTF-8') ?>
                                    <div class="external-map-link-wrap">
                                        <a
                                            href="https://www.google.com/maps/search/?api=1&query=<?= $map_query ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="external-map-link"
                                        >Googleマップで開く <?= appIcon('external-link') ?></a>
                                    </div>
                                </dd>
                            </div>
                            <div>
                                <dt>アレルギー表示</dt>
                                <dd><?= htmlspecialchars(implode(' / ', $tags), ENT_QUOTES, 'UTF-8') ?></dd>
                            </div>
                            <div>
                                <dt>情報提供元</dt>
                                <dd>各情報源の確認状態を参照</dd>
                            </div>

                        </dl>

                        <div class="detail-map-frame">
                            <iframe
                                title="<?= htmlspecialchars($restaurant['name'], ENT_QUOTES, 'UTF-8') ?>の地図"
                                src="https://maps.google.com/maps?q=<?= $map_query ?>&t=m&z=16&output=embed&iwloc=near"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                            ></iframe>
                        </div>

                    </div>

                </section>


                <?php if (isset($visitTotals)): ?>
                    <section id="my-visits" class="visit-private-panel" aria-labelledby="my-visits-title">
                        <h2 id="my-visits-title">自分の訪問記録</h2>
                        <?php if (!$recentVisits): ?><p>この店舗の訪問記録はまだありません。</p><?php endif; ?>
                        <?php foreach ($recentVisits as $visit) renderVisitCard($visit, false, false); ?>
                        <a href="visits.php?restaurant=<?= $id ?>">この店舗の訪問履歴を見る</a>
                    </section>
                <?php endif; ?>

                <!-- =========================
                     関連するお店・近くのお店
                ========================== -->
                <?php if (!empty($related_restaurants)): ?>
                    <section class="related-section">

                        <div class="related-header">
                            <h3>他の店舗も見る</h3>
                            <a href="index.php#notice">すべての店舗を見る <?= appIcon('arrow-right') ?></a>
                        </div>

                        <div class="related-list">
                            <?php foreach ($related_restaurants as $rel): ?>
                                <?php
                                $rel_tags = $relatedTagsMap[(int)$rel['id']] ?? ['公式情報未登録'];
                                $relImagePath = resolveRestaurantImage($rel['image_path'] ?? '', __DIR__);
                                ?>
                                <article class="related-card">
                                    <div class="related-image">
                                        <?php if ($relImagePath !== null): ?>
                                        <img
                                            src="<?= htmlspecialchars($relImagePath, ENT_QUOTES, 'UTF-8') ?>"
                                            alt="<?= htmlspecialchars($rel['name'], ENT_QUOTES, 'UTF-8') ?>"
                                            loading="lazy"
                                            decoding="async"
                                            width="400" height="300"
                                        >
                                        <?php else: ?>
                                        <span class="restaurant-image-placeholder"><?= appIcon('file-text') ?><span>画像なし</span></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="related-info">
                                        <p class="related-genre"><?= htmlspecialchars($rel['genre'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <h4><?= htmlspecialchars($rel['name'], ENT_QUOTES, 'UTF-8') ?></h4>
                                        <div class="related-tags">
                                            <?php foreach ($rel_tags as $r_tag): ?>
                                                <span><?= htmlspecialchars($r_tag, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                        <a href="detail.php?id=<?= (int)$rel['id'] ?>" class="related-link">詳細を見る</a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                    </section>
                <?php endif; ?>


                <!-- 戻るボタン -->
                <div class="detail-bottom-nav">
                    <a href="index.php#notice" class="btn-secondary"><?= appIcon('arrow-left') ?> 店舗一覧に戻る</a>
                    <a href="map.php" class="btn-outline"><?= appIcon('map') ?> マップから探す</a>
                </div>

            </div>

        <?php endif; ?>


        <!-- =========================
             注意事項
        ========================== -->
        <section class="notice-section">

            <h2>ご利用上の注意</h2>

            <p>
                掲載されているアレルギー情報は、
                すべてのアレルギー反応を防ぐことを保証するものではありません。
            </p>

            <p>
                調理器具や設備の共用などにより、
                アレルゲンが混入する可能性があります。
            </p>

            <p>
                ご利用前に必ず店舗へ直接ご確認ください。
            </p>

        </section>

    </main>


    <?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>

    <script src="js/restaurant-cards.js"></script>
</body>
</html>

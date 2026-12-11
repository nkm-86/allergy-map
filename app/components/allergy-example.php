<?php
// Positions refer to the illustration and the assumed recipe.
$exampleAnnotations = [
    ['shrimp', 'left', 28, 220, 110, 'L174 112 H90'],
    ['wheat', 'left', 72, 234, 260, 'L176 288 H90'],
    ['milk', 'right', 28, 402, 159, 'L450 112 H510'],
    ['egg', 'right', 72, 350, 253, 'L436 288 H510'],
];
$examplePattern = [
    ['wheat', 6, 15, 64, -24], ['cashew', 27, 8, 52, 19],
    ['crab', 48, 20, 56, -16], ['egg', 72, 9, 62, 21],
    ['shrimp', 94, 24, 76, -22], ['walnut', 8, 60, 66, 18],
    ['milk', 37, 58, 57, -18], ['buckwheat', 56, 87, 72, -16],
    ['peanut', 90, 77, 58, 24], ['shrimp', 20, 90, 73, 20],
];
?>
<section class="allergy-example" aria-labelledby="allergy-example-title">
    <div class="allergy-example-pattern" aria-hidden="true">
        <?php foreach ($examplePattern as [$code, $x, $y, $size, $angle]): ?>
            <span style="--mark: url('<?= $allergenMaster[$code]['icon'] ?>'); --x: <?= $x ?>%; --y: <?= $y ?>%; --size: <?= $size ?>px; --angle: <?= $angle ?>deg"></span>
        <?php endforeach; ?>
    </div>
    <div class="allergy-example-inner">
        <h2 id="allergy-example-title">見た目ではわからないからこそ、<br>食べる前に確かめる。</h2>
        <figure class="allergy-example-figure">
            <div class="allergy-example-plate">
                <img class="allergy-example-photo" src="img/hero/pasta.webp" width="800" height="800" loading="lazy" decoding="async"
                     alt="えびのクリームパスタのイメージ写真">
                <svg viewBox="0 0 600 400" aria-hidden="true" focusable="false">
                    <?php foreach ($exampleAnnotations as $order => [, , , $x, $y, $path]): ?>
                        <g style="--order:<?= $order ?>">
                            <path d="M<?= $x ?> <?= $y ?> <?= $path ?>" pathLength="1"/>
                            <circle cx="<?= $x ?>" cy="<?= $y ?>" r="4"/>
                        </g>
                    <?php endforeach; ?>
                </svg>
                <ul aria-label="想定レシピに含まれるアレルゲン">
                    <?php foreach ($exampleAnnotations as $order => [$code, $side, $row]): ?>
                        <?php $item = $allergenMaster[$code]; ?>
                        <li class="allergy-example-label is-<?= $side ?>" style="--row:<?= $row ?>%; --order:<?= $order ?>">
                            <img src="<?= $item['icon'] ?>" alt="" width="32" height="32">
                            <span><?= $code === 'milk' ? '乳成分' : $item['name'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <figcaption>想定したレシピに基づく原材料の表示例です。写真から原材料やアレルゲンを判定することはできません。同じ料理でも、店舗やレシピによって原材料は異なります。</figcaption>
        </figure>
        <div class="allergy-example-message">
            <p>飲食店の公式アレルギー情報を確認して、もっと食事を楽しもう。</p>
            <a class="hero-primary-action" href="allergy-information.php">アレルギー表示について <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

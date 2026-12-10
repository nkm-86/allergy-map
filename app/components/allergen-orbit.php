<?php
$requiredItems = $allergenGroups['required'];
$orbitStep = 2 * M_PI / count($requiredItems);
$orbitRadius = 37;
?>
<div class="hero-orbit" aria-labelledby="hero-orbit-title">
    <div class="hero-orbit-stage" style="--orbit-radius: <?= $orbitRadius ?>%">
        <div class="hero-orbit-center" id="hero-orbit-title">
            <strong class="hero-orbit-count"><?= sprintf('%02d', count($requiredItems)) ?></strong>
            <div class="hero-orbit-center-copy">
                <span><?= $allergenCategories['required']['name'] ?></span>
                <span class="hero-orbit-category">食品のアレルギー表示</span>
            </div>
        </div>
        <div class="hero-orbit-track">
            <svg class="hero-orbit-connections" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
                <?php foreach ($requiredItems as $index => $item): ?>
                    <?php
                    $start = ($index + .3) * $orbitStep;
                    $end = ($index + .7) * $orbitStep;
                    ?>
                    <path vector-effect="non-scaling-stroke" d="M<?= round(50 + $orbitRadius * sin($start), 4) ?> <?= round(50 - $orbitRadius * cos($start), 4) ?> A<?= $orbitRadius ?> <?= $orbitRadius ?> 0 0 1 <?= round(50 + $orbitRadius * sin($end), 4) ?> <?= round(50 - $orbitRadius * cos($end), 4) ?>"/>
                <?php endforeach; ?>
            </svg>
            <ul>
                <?php foreach ($requiredItems as $index => $item): ?>
                    <?php
                    $angle = $orbitStep * $index;
                    $x = sin($angle);
                    $y = -cos($angle);
                    ?>
                    <li style="--orbit-x: <?= round($x, 6) ?>; --orbit-y: <?= round($y, 6) ?>">
                        <a href="#allergen-<?= $item['code'] ?>" data-orbit-item="<?= $item['code'] ?>"
                            aria-controls="allergen-<?= $item['code'] ?>">
                            <img src="<?= $item['icon'] ?>" width="24" height="24" alt="">
                            <span><?= $item['name'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <button type="button" class="hero-turn-control" hidden>回転を停止</button>
</div>

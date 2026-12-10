<?php
require_once __DIR__ . '/../allergen-master.php';

$largePattern = [
    ['shrimp', 58, 70, 105, -23], ['wheat', 310, 105, 85, 19],
    ['cashew', 565, 46, 96, -32], ['milk', 990, 120, 75, 17],
    ['walnut', 1162, 348, 91, -11], ['egg', 197, 345, 87, 22],
    ['buckwheat', 470, 398, 104, -18], ['crab', 785, 295, 87, 28],
    ['peanut', 70, 635, 94, -25], ['cashew', 369, 690, 81, 16],
    ['egg', 653, 624, 80, -11], ['shrimp', 1013, 694, 103, 23],
];
$smallPattern = [
    ['shrimp', 20, 48, 61, -24], ['wheat', 170, 99, 50, 19],
    ['walnut', 271, 203, 59, -11], ['egg', 92, 268, 54, 21],
    ['buckwheat', 220, 485, 67, -18], ['peanut', 35, 638, 57, 22],
];
$chromePattern = [
    ['wheat', 28, 10, 43, -25], ['shrimp', 114, 28, 52, 17],
    ['cashew', 223, 7, 45, -18], ['crab', 305, 68, 48, 27],
    ['walnut', 47, 125, 51, 12], ['milk', 165, 114, 43, -17],
    ['egg', 271, 143, 40, 15],
];
?>
<svg class="main-allergen-pattern" width="100%" height="100%" aria-hidden="true" focusable="false">
    <defs>
        <filter id="allergen-pattern-ink" x="0" y="0" width="100%" height="100%">
            <feFlood result="pattern-colour" flood-color="var(--site-accent)"/>
            <feComposite in="pattern-colour" in2="SourceAlpha" operator="in"/>
        </filter>
        <?php foreach ([['desktop', 1320, 940, $largePattern], ['mobile', 390, 800, $smallPattern], ['chrome', 390, 200, $chromePattern]] as [$variant, $width, $height, $marks]): ?>
            <pattern id="allergen-pattern-<?= $variant ?>" width="<?= $width ?>" height="<?= $height ?>" patternUnits="userSpaceOnUse">
                <?php foreach ($marks as [$code, $x, $y, $size, $angle]): ?>
                    <image href="<?= htmlspecialchars($allergenMaster[$code]['icon'], ENT_QUOTES, 'UTF-8') ?>"
                        x="<?= $x ?>" y="<?= $y ?>" width="<?= $size ?>" height="<?= $size ?>"
                        transform="rotate(<?= $angle ?> <?= $x + $size / 2 ?> <?= $y + $size / 2 ?>)"
                        filter="url(#allergen-pattern-ink)"/>
                <?php endforeach; ?>
            </pattern>
        <?php endforeach; ?>
    </defs>
    <rect class="allergen-pattern-fill" width="100%" height="100%" fill="url(#allergen-pattern-desktop)"/>
</svg>

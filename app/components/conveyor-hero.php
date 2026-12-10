<?php
$conveyorItems = array_map(static fn(array $item): array => [
    'code' => $item['code'],
    'name' => $item['name'],
    'icon' => $item['icon'],
    'foods' => $item['foods'],
    'category' => $allergenCategories[$item['category']]['name'],
], $allergenGroups['required']);
?>
<div class="conveyor-hero-visual">
    <div class="conveyor-reading">
        <p id="reading-status" class="reading-state" role="status">読み取り待機中</p>
        <div id="reading-detail" hidden>
            <div class="reading-title"><img alt="" width="32" height="32"><h2></h2></div>
            <p class="reading-kind"></p>
            <p class="reading-foods"></p>
            <?php if (empty($isConveyorPreview)): ?>
                <a class="conveyor-reading-link" href="allergy-information.php">この品目の情報を見る <?= appIcon('arrow-right') ?></a>
            <?php endif; ?>
        </div>
        <p class="conveyor-explanation">登録済みのアレルゲン情報を紹介する演出です。実際の食品の検査や、安全性の判定は行いません。</p>
        <div id="conveyor-controls" class="conveyor-controls" hidden>
            <button id="conveyor-play" type="button">再生</button>
            <?php if (!empty($isConveyorPreview)): ?>
                <label>再生速度 <select id="conveyor-speed"><option value=".5">0.5倍</option><option value="1" selected>1倍</option><option value="2">2倍</option><option value="4">4倍</option></select></label>
            <?php endif; ?>
        </div>
    </div>
    <div id="conveyor-scene">
        <svg viewBox="0 0 760 350" aria-label="U字型コンベアの静止図" role="img">
            <path d="M760 124H194a67 48 0 1 0 0 96h566" fill="none" stroke="#ddd" stroke-width="46"/>
            <path d="M395 144v-81h91v81M395 63l19-15h92l-20 15m0 81 20-16V48" fill="none" stroke="#111" stroke-width="2"/>
            <path d="M275 193h67v17h-67zM543 114h52v17h-52z" fill="#f8f8f8" stroke="#111"/>
        </svg>
    </div>
    <script id="conveyor-data" type="application/json"><?= json_encode($conveyorItems, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) ?></script>
</div>

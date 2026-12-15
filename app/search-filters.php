<?php
$selected_allergies = $searchErrors ? [] : sanitizeCodeList($_GET['allergies'] ?? [], null, 32);
$resetUrl = $filterResetUrl ?? 'index.php#notice';
?>
<div class="official-filters">
<?php if ($searchErrors): ?>
    <div class="notice-section" role="alert">
        <h3>検索条件をご確認ください</h3>
        <?php foreach ($searchErrors as $error): ?><p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endforeach; ?>
    </div>
<?php endif; ?>
    <p>公式アレルギー情報の確認状態や、資料への品目別の記載有無を検索できます。不使用メニューや安全性を判定するものではありません。コンタミネーション等の可能性があるため、利用前に必ず公式資料・店舗へご確認ください。</p>
    <label>ジャンル <select name="genre"><option value="">すべて</option><?php foreach ($GENRE_OPTIONS as $code => $label): ?><option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>" <?= $selected_genre === (string)$code ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
    <label>都道府県 <select name="prefecture"><option value="">すべて</option><?php foreach ($PREFECTURES as $code => $label): ?><option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>" <?= $selected_prefecture === (string)$code ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
    <label><input type="checkbox" name="official" value="1" <?= requestText($_GET, 'official') === '1' ? 'checked' : '' ?>> 公式情報確認済みのみ</label>
    <a class="filter-reset-link" href="<?= htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') ?>">条件をリセット</a>
    <fieldset class="map-allergen-filters">
        <legend>公式資料に記載がある品目で絞り込む</legend>
        <?php foreach ($allergenGroups['required'] as $item): ?>
            <?php $code = $item['code']; ?>
            <label>
                <input type="checkbox" name="allergies[]" value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>" <?= in_array((string)$code, $selected_allergies, true) ? 'checked' : '' ?>>
                <img src="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" width="30" height="30" alt="">
                <span><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></span>
            </label>
        <?php endforeach; ?>
        <?php foreach (array_diff($selected_allergies, array_column($allergenGroups['required'], 'code')) as $code): ?>
            <input type="hidden" name="allergies[]" value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>
    </fieldset>
</div>

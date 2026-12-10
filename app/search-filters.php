<?php
$selected_free_allergies = sanitizeCodeList($_GET['free_allergies'] ?? []);
$resetUrl = $filterResetUrl ?? 'index.php#notice';
?>
<div class="official-filters">
    <p>公式アレルギー情報の確認状態や、確認済みの不使用メニュー有無で検索できます。コンタミネーション等の可能性があるため、利用前に必ず公式資料・店舗へご確認ください。</p>
    <label>ジャンル <select name="genre"><option value="">すべて</option><?php foreach ($GENRE_OPTIONS as $code => $label): ?><option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>" <?= $selected_genre === (string)$code ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
    <label>都道府県 <select name="prefecture"><option value="">すべて</option><?php foreach ($PREFECTURES as $code => $label): ?><option value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>" <?= $selected_prefecture === (string)$code ? 'selected' : '' ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></label>
    <label><input type="checkbox" name="official" value="1" <?= requestText($_GET, 'official') === '1' ? 'checked' : '' ?>> 公式情報確認済みのみ</label>
    <a class="filter-reset-link" href="<?= htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8') ?>">条件をリセット</a>
    <fieldset class="free-menu-filters">
        <legend>不使用メニューありで絞り込む</legend>
        <?php foreach ($ALLERGY_OPTIONS as $code => $label): ?>
            <label><input type="checkbox" name="free_allergies[]" value="<?= htmlspecialchars((string)$code, ENT_QUOTES, 'UTF-8') ?>" <?= in_array((string)$code, $selected_free_allergies, true) ? 'checked' : '' ?>> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>不使用あり</label>
        <?php endforeach; ?>
    </fieldset>
</div>

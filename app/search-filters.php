<div class="official-filters">
    <p>公式アレルギー情報へのリンクと確認状態を検索します。確認済みは、アレルゲン不使用や安全性を意味しません。品目別検索は記載内容の確認データを整備するまで停止しています。</p>
    <label>ジャンル <select name="genre"><option value="">すべて</option><?php foreach ($GENRE_OPTIONS as $code=>$label): ?><option value="<?= $code ?>" <?= $selected_genre===$code?'selected':'' ?>><?= htmlspecialchars($label) ?></option><?php endforeach; ?></select></label>
    <label>都道府県 <select name="prefecture"><option value="">すべて</option><?php foreach ($PREFECTURES as $code=>$label): ?><option value="<?= $code ?>" <?= $selected_prefecture===$code?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></label>
    <label><input type="checkbox" name="official" value="1" <?= requestText($_GET,'official')==='1'?'checked':'' ?>> 公式情報確認済みのみ</label>
</div>

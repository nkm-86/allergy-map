<section class="allergy-information" id="allergy-information" aria-labelledby="allergy-information-title">
    <div class="allergy-information-inner">
        <header class="allergy-information-intro">
            <h1 id="allergy-information-title">アレルギー表示について</h1>
        </header>

        <div class="allergy-information-rules">
            <h3>加工食品のアレルギー表示</h3>
            <p>対象は全<?= count($allergenMaster) ?>品目です。容器包装された加工食品では、特定原材料は表示が義務付けられ、特定原材料に準ずるものは表示が推奨されています。飲食店で提供する料理には、この表示義務はありません。外食時は、原材料や調理時の混入について店舗に直接ご確認ください。</p>
            <p class="allergy-conveyor-note">トップページのコンベアは、登録済みのアレルゲン情報を紹介する演出です。実際の食品の検査や、安全性の判定は行いません。</p>
            <dl class="allergy-category-counts">
                <div>
                    <dt>特定原材料（表示義務）</dt>
                    <dd><strong><?= count($allergenGroups['required']) ?></strong> 品目</dd>
                </div>
            </dl>
        </div>

        <div class="allergy-browser">
            <div class="allergy-browser-controls" hidden>
                <div class="allergy-list-heading">
                    <h2>品目一覧</h2>
                    <a href="#allergy-item-details">選択した品目の詳細へ</a>
                </div>
                <div class="allergy-item-buttons" role="group" aria-label="特定原材料9品目">
                    <?php foreach ($allergenGroups['required'] as $item): ?>
                        <button type="button" data-allergy-item="<?= $item['code'] ?>"
                            aria-controls="allergen-<?= $item['code'] ?>">
                            <img src="<?= $item['icon'] ?>" width="36" height="36" alt="">
                            <span><?= $item['name'] ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <details class="allergy-directory" id="allergy-item-details" open>
                <summary>特定原材料9品目の説明と食品例を見る</summary>
                <div class="allergy-item-panels" aria-live="polite">
                    <?php foreach ($allergenGroups['required'] as $item): ?>
                        <article id="allergen-<?= $item['code'] ?>" class="allergy-item-panel">
                            <p class="allergy-item-category"><?= $allergenCategories[$item['category']]['label'] ?></p>
                            <h3><img src="<?= $item['icon'] ?>" width="24" height="24" alt=""> <?= $item['name'] ?></h3>
                            <p><?= $item['description'] ?></p>
                            <dl>
                                <dt>含まれることがある食品の例</dt>
                                <dd><?= $item['foods'] ?></dd>
                                <dt>現区分の適用開始</dt>
                                <dd><time datetime="<?= $item['effective_from'] ?>"><?= allergenDate($item['effective_from']) ?></time></dd>
                                <?php if ($item['transition_until']): ?>
                                    <dt>経過措置終了</dt>
                                    <dd><time datetime="<?= $item['transition_until'] ?>"><?= allergenDate($item['transition_until']) ?></time></dd>
                                <?php endif; ?>
                            </dl>
                            <p class="allergy-source"><a href="<?= $item['source_url'] ?>">消費者庁の資料 <?= appIcon('external-link') ?></a>
                                <span>最終確認 <time datetime="<?= $item['checked_on'] ?>"><?= allergenDate($item['checked_on']) ?></time></span>
                            </p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>

        <div class="allergy-revision">
            <?php $cashew = $allergenMaster['cashew']; ?>
            <h3><?= allergenDate($cashew['effective_from']) ?>の改正</h3>
            <p><?= $cashew['name'] ?>は表示義務の対象になりました。経過措置は<?= allergenDate($cashew['transition_until']) ?>までです。経過措置の対象となる食品では、表示がなくても含まれる場合があります。</p>
            <p class="allergy-source"><a href="<?= $allergenSources['revision'] ?>">改正通知 <?= appIcon('external-link') ?></a>
                <a href="<?= $allergenSources['list'] ?>">消費者庁の品目一覧 <?= appIcon('external-link') ?></a>
                <a href="<?= $allergenSources['history'] ?>">改正の経緯 <?= appIcon('external-link') ?></a>
                <a href="<?= $allergenSources['guide'] ?>">消費者庁のアレルギー表示情報 <?= appIcon('external-link') ?></a>
                <span>制度情報の最終確認 <time datetime="<?= $allergenCheckedOn ?>"><?= allergenDate($allergenCheckedOn) ?></time></span>
            </p>
        </div>
    </div>
</section>

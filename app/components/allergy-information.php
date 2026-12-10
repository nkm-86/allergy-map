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
                <?php foreach ($allergenCategories as $key => $category): ?>
                    <div>
                        <dt><?= $category['name'] ?>（<?= $category['label'] ?>）</dt>
                        <dd><strong><?= count($allergenGroups[$key]) ?></strong> 品目</dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>

        <div class="allergy-browser">
            <div class="allergy-browser-controls" hidden>
                <div class="allergy-category-buttons" role="group" aria-label="表示区分">
                    <?php foreach ($allergenCategories as $key => $category): ?>
                        <button type="button" data-allergy-category="<?= $key ?>"><?= $category['label'] ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="allergy-list-heading">
                    <h2>品目一覧</h2>
                    <a href="#allergy-item-details">選択した品目の詳細へ</a>
                </div>
                <?php foreach ($allergenGroups as $key => $items): ?>
                    <div class="allergy-item-buttons" data-allergy-list="<?= $key ?>"
                        role="group" aria-label="<?= $allergenCategories[$key]['name'] ?>の品目" hidden>
                        <?php foreach ($items as $item): ?>
                            <button type="button" data-allergy-item="<?= $item['code'] ?>"
                                aria-controls="allergen-<?= $item['code'] ?>">
                                <?php if ($key === 'required'): ?><img src="<?= $item['icon'] ?>" width="22" height="22" alt=""><?php endif; ?>
                                <span><?= $item['name'] ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <details class="allergy-directory" id="allergy-item-details" open>
                <summary>全品目の説明と食品例を見る</summary>
                <div class="allergy-item-panels" aria-live="polite">
                    <?php foreach ($allergenMaster as $item): ?>
                        <article id="allergen-<?= $item['code'] ?>" class="allergy-item-panel"
                            data-category="<?= $item['category'] ?>">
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
            <?php $cashew = $allergenMaster['cashew']; $pistachio = $allergenMaster['pistachio']; ?>
            <h3><?= allergenDate($cashew['effective_from']) ?>の改正</h3>
            <p><?= $cashew['name'] ?>は表示義務の対象になり、<?= $pistachio['name'] ?>は表示推奨に追加されました。<?= $cashew['name'] ?>の経過措置は<?= allergenDate($cashew['transition_until']) ?>までです。経過措置の対象となる食品では、表示がなくても含まれる場合があります。</p>
            <p class="allergy-source"><a href="<?= $allergenSources['revision'] ?>">改正通知 <?= appIcon('external-link') ?></a>
                <a href="<?= $allergenSources['list'] ?>">消費者庁の品目一覧 <?= appIcon('external-link') ?></a>
                <a href="<?= $allergenSources['history'] ?>">改正の経緯 <?= appIcon('external-link') ?></a>
                <a href="<?= $allergenSources['guide'] ?>">消費者庁のアレルギー表示情報 <?= appIcon('external-link') ?></a>
                <span>制度情報の最終確認 <time datetime="<?= $allergenCheckedOn ?>"><?= allergenDate($allergenCheckedOn) ?></time></span>
            </p>
        </div>
    </div>
</section>

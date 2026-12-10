<?php
// 制度紹介用。店舗の確認済みアレルゲン情報・DBとは独立して管理する。
$allergenSources = [
    'guide' => 'https://www.caa.go.jp/policies/policy/food_labeling/food_sanitation/allergy/',
    'list' => 'https://www.caa.go.jp/policies/policy/food_labeling/information/pamphlets/assets/food_labeling_cms201_261030_01.pdf#page=6',
    'history' => 'https://www.caa.go.jp/policies/policy/food_labeling/meeting_materials/assets/food_labeling_cms201_251219_04.pdf#page=5',
    'revision' => 'https://www.caa.go.jp/policies/policy/food_labeling/food_sanitation/allergy/assets/food_labeling_cms204_260401_03.pdf',
];
$allergenCheckedOn = '2026-12-10';
$allergenCategories = [
    'required' => ['name' => '特定原材料', 'label' => '表示義務'],
    'recommended' => ['name' => '特定原材料に準ずるもの', 'label' => '表示推奨'],
];

// 開始日は現在の区分への適用時期。日まで確認できない改正は年月を記録。
$allergenRows = [
    ['shrimp', 'えび', 'required', 'img/allergens/shrimp.svg', 'えびの身や、えびを使っただし・粉末などに由来します。', 'えびせんべい、えびだし、魚介入り餃子', '2008-06', null],
    ['crab', 'かに', 'required', 'img/allergens/crab.svg', 'かにの身のほか、だしやエキスとしても使われます。', 'かにクリームコロッケ、かに缶、かにエキス入りスープ', '2008-06', null],
    ['walnut', 'くるみ', 'required', 'img/allergens/walnut.svg', '木の実の一種で、生地に混ぜたり、刻んで調味料に加えたりします。', 'くるみパン、ブラウニー、くるみだれ', '2023-03-09', '2025-03-31'],
    ['wheat', '小麦', 'required', 'img/allergens/wheat.svg', '小麦粉や小麦たんぱくとして、主食・衣・調味料などに使われます。', 'パン、うどん、しょうゆ', '2001-04-01', '2002-03-31'],
    ['buckwheat', 'そば', 'required', 'img/allergens/soba.svg', 'そばの実やそば粉は、麺のほか焼き菓子にも使われることがあります。', 'そば麺、そば粉のガレット、そばぼうろ', '2001-04-01', '2002-03-31'],
    ['egg', '卵', 'required', 'img/allergens/egg.svg', '卵は生地のつなぎや、乳化させる原材料としても使われます。', 'マヨネーズ、カスタード、スポンジケーキ', '2001-04-01', '2002-03-31'],
    ['milk', '乳', 'required', 'img/allergens/milk.svg', '牛乳や乳製品に由来し、原材料表示では「乳成分」と書かれることがあります。', 'ヨーグルト、チーズ、クリームシチュー', '2001-04-01', '2002-03-31'],
    ['peanut', '落花生', 'required', 'img/allergens/peanut.svg', 'ピーナッツのことです。粒のほか、粉やペーストも使われます。', 'ピーナッツバター、豆菓子、ピーナッツだれ', '2001-04-01', '2002-03-31'],
    ['cashew', 'カシューナッツ', 'required', 'img/allergens/cashew.svg', '木の実の一種で、粒やペーストとして使われます。2026年4月に表示推奨から表示義務へ移行しました。', 'ミックスナッツ、ナッツペースト、カシューナッツ入り炒め物', '2026-04-01', '2028-03-31'],
    ['almond', 'アーモンド', 'recommended', 'img/icons/file-text.svg', '粒やスライスのほか、粉末やペーストにも加工されます。', 'マカロン、マジパン、アーモンド飲料', '2019-09-19', null],
    ['abalone', 'あわび', 'recommended', 'img/icons/file-text.svg', '貝の一種で、身のほか煮汁やエキスが使われることがあります。', 'あわびの煮貝、あわび粥、あわび入りスープ', '2001-04-01', null],
    ['squid', 'いか', 'recommended', 'img/icons/file-text.svg', '身のほか、魚介の風味を出す原材料としても使われます。', 'するめ、いかの塩辛、魚介入り天ぷら', '2001-04-01', null],
    ['salmon-roe', 'いくら', 'recommended', 'img/icons/file-text.svg', 'サケなどの卵を加工した食品で、具やトッピングに使われます。', 'いくらのしょうゆ漬け、海鮮丼、いくら入り寿司', '2001-04-01', null],
    ['orange', 'オレンジ', 'recommended', 'img/icons/file-text.svg', '果肉、果汁、果皮が飲料や菓子などに使われます。', 'オレンジジュース、オレンジピール、オレンジマーマレード', '2001-04-01', null],
    ['kiwi', 'キウイフルーツ', 'recommended', 'img/icons/file-text.svg', '果肉はそのまま使うほか、果汁やピューレにも加工されます。', 'フルーツタルト、スムージー、キウイジャム', '2001-04-01', null],
    ['beef', '牛肉', 'recommended', 'img/icons/file-text.svg', '肉のほか、牛肉由来のエキスが調味料などに使われます。', 'ハンバーグ、ビーフコンソメ、牛肉入りカレー', '2001-04-01', null],
    ['sesame', 'ごま', 'recommended', 'img/icons/file-text.svg', '粒やすりごまのほか、油やペーストにも加工されます。', 'ごまドレッシング、練りごま、ごま油', '2013-09-20', null],
    ['salmon', 'さけ', 'recommended', 'img/icons/file-text.svg', '身やほぐし身が、具材や加工品に使われます。', 'スモークサーモン、鮭フレーク、さけ入りおにぎり', '2001-04-01', null],
    ['mackerel', 'さば', 'recommended', 'img/icons/file-text.svg', '身を食べるほか、さば節としてだしに使われることがあります。', 'さば缶、しめさば、さば節入りのだし', '2001-04-01', null],
    ['soy', '大豆', 'recommended', 'img/icons/file-text.svg', '豆のほか、発酵食品や豆乳、大豆たんぱくなどに加工されます。', '豆腐、豆乳、みそ', '2001-04-01', null],
    ['chicken', '鶏肉', 'recommended', 'img/icons/file-text.svg', '肉だけでなく、だしや肉由来のエキスとして使われます。', 'つくね、チキンブイヨン、鶏だしラーメン', '2001-04-01', null],
    ['banana', 'バナナ', 'recommended', 'img/icons/file-text.svg', '果肉のほか、乾燥品やピューレとしても使われます。', 'バナナチップス、バナナケーキ、ミックススムージー', '2004-12', null],
    ['pistachio', 'ピスタチオ', 'recommended', 'img/icons/file-text.svg', '木の実の一種で、ペーストや粉末としても使われます。2026年4月に表示推奨へ追加されました。', 'ピスタチオアイス、ナッツ入りチョコレート、ピスタチオクリーム', '2026-04-01', null],
    ['pork', '豚肉', 'recommended', 'img/icons/file-text.svg', '肉のほか、骨から取っただしやエキスが使われることもあります。', 'ハム、チャーシュー、とんこつスープ', '2001-04-01', null],
    ['macadamia', 'マカダミアナッツ', 'recommended', 'img/icons/file-text.svg', '木の実の一種で、刻んで菓子や生地に加えることがあります。', 'ナッツ入りチョコレート、マカダミアクッキー、ミックスナッツ', '2024-03-28', null],
    ['peach', 'もも', 'recommended', 'img/icons/file-text.svg', '果肉や果汁のほか、シロップ漬けにも加工されます。', '桃の缶詰、ピーチネクター、ももゼリー', '2001-04-01', null],
    ['yam', 'やまいも', 'recommended', 'img/icons/file-text.svg', '長いもなどのやまいも類は、すりおろして生地に使われることがあります。', 'とろろ、やまいも入りお好み焼き、山芋入りかまぼこ', '2001-04-01', null],
    ['apple', 'りんご', 'recommended', 'img/icons/file-text.svg', '果汁、すりおろし、ピューレなどの形でも使われます。', 'りんごジュース、アップルパイ、りんご入りカレールー', '2001-04-01', null],
    ['gelatin', 'ゼラチン', 'recommended', 'img/icons/file-text.svg', '動物の皮や骨などのコラーゲンを原料とし、食品を固めるためなどに使われます。', 'グミ、ゼラチンを使ったゼリー、ムース', '2001-04-01', null],
];

$allergenMaster = [];
$allergenGroups = array_fill_keys(array_keys($allergenCategories), []);
// The original store-coverage icons carry the detail page's status colors.
$legacyCoverageCodes = ['egg', 'milk', 'wheat', 'peanut', 'shrimp', 'crab', 'buckwheat', 'walnut'];
foreach ($allergenRows as $order => [$code, $name, $category, $icon, $description, $foods, $since, $until]) {
    $item = [
        'code' => $code,
        'name' => $name,
        'category' => $category,
        'icon' => $icon,
        'coverage_icon' => in_array($code, $legacyCoverageCodes, true) ? "img/icons/$code.svg" : $icon,
        'sort_order' => $order,
        'description' => $description,
        'foods' => $foods,
        'effective_from' => $since,
        'transition_until' => $until,
        'source_url' => $since === '2026-04-01' ? $allergenSources['revision'] : $allergenSources['guide'],
        'checked_on' => $allergenCheckedOn,
    ];
    $allergenMaster[$code] = $item;
    $allergenGroups[$category][] = $item;
}

function allergenDate(string $date): string
{
    $parts = explode('-', $date);
    $label = $parts[0] . '年' . (int)$parts[1] . '月';
    return isset($parts[2]) ? $label . (int)$parts[2] . '日' : $label;
}

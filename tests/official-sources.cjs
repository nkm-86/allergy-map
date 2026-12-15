const { withFixture } = require('./fixture.cjs');
withFixture(php => {
function query(sql){return JSON.parse(php(['-r',`require 'app/config/database.php'; echo json_encode(connectDatabase()->query(${JSON.stringify(sql)})->fetchAll());`]));}
function check(ok,label){if(!ok)throw Error(label);console.log('PASS '+label);}

 const before=query('SELECT * FROM restaurants ORDER BY id');
 const sources=query('SELECT * FROM allergy_sources ORDER BY id');
 for(let i=0;i<2;i++){php(['database/migrations/002_source_updated_at.php']);php(['database/seeds/official_sources.php']);}
 check(JSON.stringify(before)===JSON.stringify(query('SELECT * FROM restaurants ORDER BY id')) && before.length===10,'all 10 restaurant rows unchanged');
 check(JSON.stringify(sources)===JSON.stringify(query('SELECT * FROM allergy_sources ORDER BY id')),'rerunning migration and seed preserves sources and timestamps');
 check(query("SELECT * FROM allergy_sources WHERE verification_status='verified'").length===3,'three verified chain sources');
 check(query('SELECT restaurant_id,source_url,COUNT(*) n FROM allergy_sources GROUP BY restaurant_id,source_url HAVING COUNT(*)>1').length===0,'no duplicate URLs per restaurant');
 const scenarios=[['official',"['official'=>'1']",3],['keyword',"['keyword'=>'梅田茶屋町']",1],['genre',"['genre'=>'cafe']",3],['empty',"['keyword'=>'zzzznonexistent']",0]];
 for(const [label,input,count] of scenarios){
   const ids=[];
   for(const file of ['index.php','map.php']){
      const html=php(['-r',`$_GET=${input};include 'public/${file}';`]);
      const matches=[...html.matchAll(/href="detail.php\?id=(\d+)"/g)].map(m=>m[1]);
      check(matches.length===count,file+' '+label+' result count'); ids.push(matches.join(','));
   }
   check(ids[0]===ids[1],label+' listing/map results agree');
 }
 for(let id=1;id<=10;id++){
   const html=php(['-r',`$_GET=['id'=>${id}];include 'public/detail.php';`]);
   check(html.includes('official-source-links') && html.includes('detail-hero-card'),'detail '+id+' rendered');
   if(id<=3)check(html.includes('公式情報確認済み')&&html.includes('確認日')&&html.replace('<wbr>', '').includes('公式アレルギー情報を確認する')&&html.includes('noopener noreferrer')&&(html.match(/class="official-source-meta"/g)||[]).length===1&&!html.includes('既存データから移行（内容未確認）'),'chain detail shows one verified source with concise link');
 }
 check(php(['-r',"$_GET=['id'=>99999];include 'public/detail.php';"]).includes('detail-not-found'),'missing restaurant message');
 check(php(['-r',"require 'app/services/RestaurantSearchService.php';echo validSourceUrl('javascript:alert(1)')?'bad':'ok';"])==='ok','unsafe URL rejected');
 const monochrome=php(['-r',"$_GET=['id'=>1];include 'public/detail.php';"]);
 check((monochrome.match(/class="allergy-item"/g)||[]).length===9&&monochrome.includes('id="allergy-group-not_confirmed"'),'verified source alone leaves all 9 required allergen items unconfirmed');
 php(['-r',"require 'app/config/database.php';$pdo=connectDatabase();$source=$pdo->query(\"SELECT id FROM allergy_sources WHERE restaurant_id=1 AND verification_status='verified'\")->fetchColumn();$pdo->prepare(\"INSERT INTO source_allergens(source_id,allergen_code,coverage_status,checked_at) VALUES(?,'egg','published',CURRENT_TIMESTAMP)\")->execute([$source]);"]);
 const coloured=php(['-r',"$_GET=['id'=>1];include 'public/detail.php';"]);
 check(coloured.includes('id="allergy-group-published"')&&coloured.includes('id="allergy-group-not_confirmed"')&&(coloured.match(/class="allergy-item"/g)||[]).length===9,'publishing egg marks only egg as supported among the nine required items');
 check(coloured.includes('src="img/allergens/egg.svg"') && coloured.includes('ui-icon icon-map'),'local allergen SVG and map icon present');
 const renderDetail = id => php(['-r',`$_GET=['id'=>${id}];include 'public/detail.php';`]);
 check(renderDetail(4).includes('確認済みの公式アレルギー資料はありません'), 'unverified sources have no official link');
 php(['-r',`require 'app/config/database.php';
     $pdo = connectDatabase();
     $insert = $pdo->prepare("INSERT INTO allergy_sources
         (restaurant_id, source_url, source_type, title, verification_status, checked_at)
         VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP)");
     $insert->execute([1, 'https://example.com/allergy.pdf?a=1&b=2', 'pdf', '<資料PDF>', 'verified']);
     $insert->execute([1, 'https://example.com/unreviewed', 'web', '未確認資料', 'pending']);
     $insert->execute([4, 'javascript:alert(1)', 'web', '無効URL', 'verified']);
     $insert->execute([4, 'https://example.com/invalid', 'web', '無効資料', 'invalid']);
     $pdo->exec("DELETE FROM allergy_sources WHERE restaurant_id=5");
 `]);
 const multiple = renderDetail(1);
 check((multiple.match(/class="official-source-link"/g) || []).length === 2
     && multiple.includes('href="https://example.com/allergy.pdf?a=1&amp;b=2"')
     && multiple.includes('href="https://www.akindo-sushiro.co.jp/menu/allergy.html"')
     && multiple.includes('&lt;資料PDF&gt;') && !multiple.includes('example.com/unreviewed')
     && multiple.indexOf('class="allergy-groups"') < multiple.indexOf('class="official-source-links"')
     && multiple.indexOf('class="official-source-links"') < multiple.indexOf('class="allergy-note-box"'),
     'verified PDF and web links are escaped and rendered in the allergen section');
 for (const id of [4, 5]) {
     const html = renderDetail(id);
     check(html.includes('確認済みの公式アレルギー資料はありません') && !html.includes('class="official-source-link"'),
         'no link for invalid or absent sources: ' + id);
 }
 console.log('Integration checks passed (isolated SQLite fixture).');
});

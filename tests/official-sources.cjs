const {spawnSync}=require('child_process');
const fs=require('fs');
const path=require('path');
const temp=path.resolve('storage/test-sources-'+process.pid+'.sqlite');
fs.copyFileSync(process.env.DB_SQLITE_PATH || 'sql/allergy_map.sqlite',temp);
const env={...process.env,DB_DRIVER:'sqlite',DB_SQLITE_PATH:temp};
function php(args){const r=spawnSync('php',args,{env,encoding:'utf8'});if(r.status||r.stderr)throw Error(r.stderr||r.stdout);return r.stdout;}
function query(sql){return JSON.parse(php(['-r',`require 'app/config/database.php'; echo json_encode(connectDatabase()->query(${JSON.stringify(sql)})->fetchAll());`]));}
function check(ok,label){if(!ok)throw Error(label);console.log('PASS '+label);}
try{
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
      const html=php(['-r',`$_GET=${input};include '${file}';`]);
      const matches=[...html.matchAll(/href="detail.php\?id=(\d+)"/g)].map(m=>m[1]);
      check(matches.length===count,file+' '+label+' result count'); ids.push(matches.join(','));
   }
   check(ids[0]===ids[1],label+' listing/map results agree');
 }
 for(let id=1;id<=10;id++){
   const html=php(['-r',`$_GET=['id'=>${id}];include 'detail.php';`]);
   check(html.includes('公式アレルギー情報') && html.includes('detail-hero-card'),'detail '+id+' rendered');
   if(id<=3)check(html.includes('公式情報を確認済み')&&html.includes('情報形式：')&&html.includes('noopener noreferrer'),'chain detail link/status/format');
 }
 check(php(['-r',"$_GET=['id'=>99999];include 'detail.php';"]).includes('detail-not-found'),'missing restaurant message');
 check(php(['-r',"require 'app/services/RestaurantSearchService.php';echo validSourceUrl('javascript:alert(1)')?'bad':'ok';"])==='ok','unsafe URL rejected');
 const monochrome=php(['-r',"$_GET=['id'=>1];include 'detail.php';"]);
 check((monochrome.match(/class="allergy-item is-unconfirmed"/g)||[]).length===8,'verified source alone leaves 8 allergen icons monochrome');
 php(['-r',"require 'app/config/database.php';$pdo=connectDatabase();$source=$pdo->query(\"SELECT id FROM allergy_sources WHERE restaurant_id=1 AND verification_status='verified'\")->fetchColumn();$pdo->prepare(\"INSERT INTO source_allergens(source_id,allergen_code,coverage_status,checked_at) VALUES(?,'egg','published',CURRENT_TIMESTAMP)\")->execute([$source]);"]);
 const coloured=php(['-r',"$_GET=['id'=>1];include 'detail.php';"]);
 check((coloured.match(/class="allergy-item is-supported"/g)||[]).length===1 && (coloured.match(/class="allergy-item is-unconfirmed"/g)||[]).length===7,'published egg switches only its icon to the coloured state');
 check(coloured.includes('ui-icon icon-egg') && coloured.includes('ui-icon icon-map'),'local Iconify classes present');
 console.log('Integration checks passed (isolated SQLite copy).');
}finally{fs.unlinkSync(temp);}

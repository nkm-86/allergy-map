const {spawnSync}=require('child_process');
const fs=require('fs');const path=require('path');
const fixture=path.resolve('storage/test-locations-'+process.pid+'.sqlite');
fs.copyFileSync(process.env.DB_SQLITE_PATH||'sql/allergy_map.sqlite',fixture);
const env={...process.env,DB_DRIVER:'sqlite',DB_SQLITE_PATH:fixture};
function php(code){const r=spawnSync('php',['-r',code],{env,encoding:'utf8'});if(r.status||r.stderr)throw Error(r.stderr||r.stdout);return r.stdout;}
function rows(){return JSON.parse(php("require 'app/config/database.php';echo json_encode(connectDatabase()->query('SELECT * FROM restaurants ORDER BY id')->fetchAll());"));}
try{
 const before=rows();
 if(before.length!==10||before.some(r=>r.latitude===null||r.longitude===null||r.latitude<34.69||r.latitude>34.72||r.longitude<135.49||r.longitude>135.51))throw Error('Missing or out-of-area location');
 const sources=JSON.parse(fs.readFileSync('database/seeds/restaurant_locations.json','utf8')).locations;
 for(const record of before){const source=sources.find(s=>s.id===record.id);if(!source||source.name!==record.name||Number(record.latitude)!==source.latitude||Number(record.longitude)!==source.longitude)throw Error('Location/source mismatch');}
 // A later manual correction must survive reseeding.
 php("require 'app/config/database.php';connectDatabase()->exec('UPDATE restaurants SET latitude=34.7059 WHERE id=1');");
 const corrected=rows();
 php("include 'database/seeds/restaurant_locations.php';");
 if(JSON.stringify(corrected)!==JSON.stringify(rows()))throw Error('Reseed overwrote restaurant data');
 const html=php("include 'map.php';");
 const points=[...html.matchAll(/data-latitude="([^"]+)" data-longitude="([^"]+)"/g)];
 if(points.length!==10||points.some(p=>!p[1]||!p[2]))throw Error('Map did not receive all positions');
 console.log('PASS: 10 sourced coordinates, reasonable area, reseed preserves manual corrections and all attributes, 10 positions in map HTML.');
}finally{fs.unlinkSync(fixture);}

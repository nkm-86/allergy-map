const assert = require('node:assert/strict');
const { spawn, execFileSync } = require('node:child_process');
const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const { once } = require('node:events');

async function testBookmarks() {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'allergy-bookmarks-test-'));
    const env = {
        ...process.env, APP_ENV: 'development',
        DB_SQLITE_PATH: path.join(dir, 'visits.sqlite'), DB_BACKUP_DIR: dir, AUTH_SESSION_DIR: path.join(dir, 'sessions'),
    };
    fs.mkdirSync(env.AUTH_SESSION_DIR);
    const php = (...args) => execFileSync('php', args, { env, encoding: 'utf8' });
    const db = (code) => php('-r', "require 'app/config/database.php';$pdo=connectDatabase();" + code + ";");
    let server;
    try {
        php('database/init.php', '--demo');
        const original = db("echo json_encode($pdo->query('SELECT * FROM restaurants')->fetchAll());");
        php('database/migrations/006_bookmarks.php');
        php('database/migrations/006_bookmarks.php');
        assert.equal(db("echo json_encode($pdo->query('SELECT * FROM restaurants')->fetchAll());"), original);
        db(`require 'app/services/AuthService.php';
            foreach (['owner_one','owner_two'] as $login) {
                if (registerUser($pdo, ['login_id'=>$login,'nickname'=>$login,
                    'password'=>'Test password visits 123','password_confirm'=>'Test password visits 123'])) exit(1);
            }
            $pdo->exec("UPDATE users SET role='admin' WHERE id=2");`);

        const listener = net.createServer().listen(0, '127.0.0.1');
        await once(listener, 'listening');
        const origin = 'http://127.0.0.1:' + listener.address().port + '/';
        listener.close();
        await once(listener, 'close');
        server = spawn('php', ['-S', origin.slice(7, -1), '-t', 'public'], { env });
        await once(server.stderr, 'data');

        function browser() {
            const cookies = new Map();
            return async (page, data) => {
                const response = await fetch(origin + page, {
                    method: data ? 'POST' : 'GET', body: data ? new URLSearchParams(data) : undefined,
                    headers: { Cookie: [...cookies].map(entry => entry.join('=')).join('; ') },
                    redirect: 'manual', signal: AbortSignal.timeout(10000),
                });
                for (const cookie of response.headers.getSetCookie()) {
                    const [name, value] = cookie.split(';')[0].split('=');
                    cookies.set(name, value);
                }
                return { status: response.status, location: response.headers.get('location'),
                    cache: response.headers.get('cache-control'), body: await response.text() };
            };
        }
        const field = (page, name) => page.body.match(new RegExp('name="' + name + '" value="([^"]+)"'))[1];
        const csrf = (page) => field(page, 'csrf');
        const anon = browser();
        const a = browser();
        const b = browser();
        async function signIn(client, id) {
            const login = await client('login.php');
            assert.equal((await client('login.php', {
                login_id: id, password: 'Test password visits 123', csrf: csrf(login),
            })).location, 'mypage.php');
        }
        const api = 'actions/bookmark.php';
        assert.equal((await anon('bookmarks.php')).location,'login.php');
        assert.equal((await anon(api)).status,405);
        assert.equal((await anon(api,{action:'add'})).status,401);
        await signIn(a,'owner_one');
        await signIn(b,'owner_two');
        const empty = await a('bookmarks.php');
        assert.match(empty.body,/まだ保存した店舗がありません/);
        const post = (fields={}) => a(api,{csrf:csrf(empty),restaurant_id:1,action:'add',...fields});
        for (const path of ['index.php','index.php?keyword=','detail.php?id=1','map.php','bookmarks.php','mypage.php']) {
            const page = await a(path);
            assert.equal(page.status,200,path);
            assert.match(page.cache,/private.*no-store/);
        }
        for (const [input,status] of [[{csrf:'bad'},403],[{user_id:2},400],[{restaurant_id:99999},404],
            [{restaurant_id:'1 OR 1=1'},400],[{action:'toggle'},400]]) assert.equal((await post(input)).status,status);
        for (let i=0;i<2;i++) assert.equal((await post()).status,303);
        const count = () => Number(db("echo $pdo->query('SELECT COUNT(*) FROM restaurant_bookmarks')->fetchColumn();"));
        assert.equal(count(),1);
        const other = await b('bookmarks.php?user_id=1');
        assert.match(other.body,/まだ保存した店舗がありません/);
        await b(api,{csrf:csrf(other),restaurant_id:1,action:'remove'});
        assert.equal(count(),1);
        assert.match((await a('mypage.php')).body,/保存した店舗数 1店舗/);
        db(`$pdo->exec("INSERT INTO restaurant_visits(user_id,restaurant_id,visited_on) VALUES(1,1,'2026-01-01')");`);
        for(let i=0;i<2;i++) assert.equal((await post({action:'remove'})).status,303);
        assert.equal(count(),0);
        db(`if(!$pdo->query("SELECT count(*) FROM restaurant_visits")->fetchColumn()) exit(1);
            for($i=1;$i<=21;$i++){
                $pdo->exec("INSERT INTO restaurants(name,genre_code,genre,address,image_path,allergy_tags,information_status) VALUES('Store$i','','','','','','')");
                $pdo->exec("INSERT INTO restaurant_bookmarks VALUES(1,last_insert_rowid(),'2026-01-01 00:00:00')");
            }
            $pdo->exec("UPDATE restaurant_bookmarks SET created_at='2026-01-02' WHERE restaurant_id=(SELECT MIN(restaurant_id) FROM restaurant_bookmarks)");`);
        const first = (await a('bookmarks.php')).body;
        assert.equal(first.match(/data-store=/g).length,20);
        assert.match(first,/Store1<[^]*Store21</);
        assert.match((await a('bookmarks.php?page=2')).body,/Store2</);
        assert.match((await a('bookmarks.php?keyword=Store21')).body,/1件/);
        assert.match((await a('bookmarks.php?keyword=%25')).body,/0件/);
        db("$pdo->exec('UPDATE users SET session_version=session_version+1 WHERE id=1')");
        assert.equal((await post()).status,401);
        db("$pdo->exec('DELETE FROM restaurants WHERE id=(SELECT MAX(restaurant_id) FROM restaurant_bookmarks)')");
        assert.equal(count(),20);
        db("$pdo->exec('DELETE FROM users WHERE id=1')");
        assert.equal(count(),0);
        console.log('PASS bookmarks: auth, ownership, CSRF, idempotence, visits, ordering, filtering, pagination, cascade');
    } finally {
        if (server && server.exitCode === null && server.signalCode === null) {
            server.kill();
            await once(server, 'exit');
        }
        fs.rmSync(dir, { recursive: true, force: true });
    }
}

testBookmarks().catch(error => { console.error(error.stack); process.exitCode = 1; });

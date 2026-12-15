const assert = require('node:assert/strict');
const { spawn, execFileSync } = require('node:child_process');
const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const { once } = require('node:events');

async function testVisits() {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'allergy-visits-test-'));
    const env = {
        ...process.env, APP_ENV: 'development',
        DB_SQLITE_PATH: path.join(dir, 'visits.sqlite'), DB_BACKUP_DIR: dir, AUTH_SESSION_DIR: path.join(dir, 'sessions'),
    };
    fs.mkdirSync(env.AUTH_SESSION_DIR);
    const php = (...args) => execFileSync('php', args, { env, encoding: 'utf8' });
    const db = (code) => php('-r', "require 'app/config/database.php';$pdo=connectDatabase();" + code);
    let server;
    try {
        php('database/init.php', '--demo');
        const original = db("echo json_encode($pdo->query('SELECT * FROM restaurants')->fetchAll());");
        php('database/migrations/005_visits.php');
        php('database/migrations/005_visits.php');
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
        for (const endpoint of ['visits.php', 'visit.php?restaurant=1', 'visit.php?id=1', 'visit.php?id=1&delete=1']) {
            assert.equal((await anon(endpoint)).location, 'login.php');
            if (endpoint.startsWith('visit.php')) assert.equal((await anon(endpoint, { csrf: 'bad' })).location, 'login.php');
        }
        const publicDetail = await anon('detail.php?id=1');
        assert.match(publicDetail.body, /href="login.php">訪問を記録する/);
        assert.doesNotMatch(publicDetail.body, /id="my-visits"/);
        await signIn(a, 'owner_one');
        await signIn(b, 'owner_two');
        assert.match((await a('visits.php')).body, /訪問記録はまだありません/);
        assert.equal((await a('visit.php?restaurant=9999')).status, 404);
        const endpoint = 'visit.php?restaurant=1';
        const form = await a(endpoint);
        const data = {
            csrf: csrf(form), submission: field(form, 'submission'), visited_on: '2024-02-29',
            meal_name: '<script>uniqueMeal</script>', memo: 'PrivateMemo\r\n' + 'あ'.repeat(1988),
            user_id: '2', restaurant_id: '2',
        };
        assert.match(form.cache, /no-store/);
        const today = php('-r', "require 'app/services/VisitService.php';echo visitToday();");
        assert.match(form.body, new RegExp('value="' + today + '"'));
        assert.equal((await a(endpoint, { ...data, csrf: 'bad' })).status, 403);
        for (const changes of [
            { visited_on: '2999-01-01' }, { visited_on: '2025-02-29' },
            { meal_name: 'あ'.repeat(201) }, { memo: 'あ'.repeat(2001) },
            { 'memo[]': 'bad' },
        ]) assert.equal((await a(endpoint, { ...data, ...changes })).status, 422);
        assert.equal((await a(endpoint, data)).location, 'detail.php?id=1#my-visits');
        assert.equal((await a(endpoint, data)).status, 409);
        for (const store of [1, 1, 2]) {
            const url = 'visit.php?restaurant=' + store;
            const newForm = await a(url);
            assert.equal((await a(url, {
                csrf: csrf(newForm), submission: field(newForm, 'submission'), visited_on: '2024-02-29',
                meal_name: '', memo: '',
            })).status, 303);
        }
        assert.equal(db("echo $pdo->query('SELECT COUNT(*) FROM restaurant_visits WHERE user_id=1 AND restaurant_id=1')->fetchColumn();"), '3');
        assert.match((await a('mypage.php')).body, /訪問済み店舗数<\/dt><dd>2店舗.*合計訪問回数<\/dt><dd>4回/s);
        const ownerDetail = await a('detail.php?id=1');
        assert.match(ownerDetail.cache, /no-store/);
        assert.match(ownerDetail.body, /訪問 3回.*最終訪問 2024-02-29/);
        assert.match(ownerDetail.body, /&lt;script&gt;uniqueMeal&lt;\/script&gt;/);
        assert.doesNotMatch(ownerDetail.body, /<script>uniqueMeal<\/script>/);
        assert.match(ownerDetail.body, /PrivateMemo\nあ/);
        assert.doesNotMatch((await b('detail.php?id=1')).body, /PrivateMemo/);
        const bHistory = await b('visits.php');
        assert.doesNotMatch(bHistory.body, /PrivateMemo/);
        for (const url of ['visit.php?id=1', 'visit.php?id=1&delete=1']) {
            const missingId = url.replace('id=1', 'id=87655');
            assert.deepEqual(await b(url), await b(missingId));
            assert.equal((await b(url, { csrf: csrf(bHistory), user_id: '1' })).status, 404);
        }
        assert.equal((await a('visit.php?id=1%20OR%201=1')).status, 404);
        assert.doesNotMatch((await a('visits.php?q=' + encodeURIComponent("' OR 1=1 --"))).body, /PrivateMemo/);
        assert.doesNotMatch((await a('index.php?keyword=PrivateMemo')).body, /uniqueMeal/);
        assert.doesNotMatch((await a('map.php')).body, /PrivateMemo/);

        const edit = await a('visit.php?id=1');
        assert.equal((await a('visit.php?id=1', { csrf: 'bad' })).status, 403);
        assert.equal((await a('visit.php?id=1', {
            csrf: csrf(edit), visited_on: '2023-01-01', meal_name: '更新した料理', memo: '',
            user_id: '2', restaurant_id: '2',
        })).status, 303);
        assert.equal(db("echo $pdo->query(\"SELECT user_id || ':' || restaurant_id FROM restaurant_visits WHERE id=1\")->fetchColumn();"), '1:1');
        const confirm = await a('visit.php?id=1&delete=1');
        assert.match(confirm.body, /削除しますか/);
        assert.equal((await a('visit.php?id=1')).status, 200);
        assert.equal((await a('visit.php?id=1&delete=1', { csrf: 'bad' })).status, 403);
        assert.equal((await a('visit.php?id=1&delete=1', { csrf: csrf(confirm) })).location, 'visits.php');
        assert.equal((await a('visit.php?id=1')).status, 404);
        assert.match((await a('mypage.php')).body, /合計訪問回数<\/dt><dd>3回/);

        db(`for($i=0;$i<19;$i++) $pdo->exec("INSERT INTO restaurant_visits(user_id,restaurant_id,visited_on,meal_name) VALUES(1,1,'2024-02-29','page ' || $i)");`);
        const first = await a('visits.php');
        const second = await a('visits.php?page=2');
        assert.equal((first.body.match(/class="visit-card visit-card--photo"/g) || []).length, 20);
        assert.equal((second.body.match(/class="visit-card visit-card--photo"/g) || []).length, 2);
        assert.match(first.body, /2024年2月/);
        assert.ok(first.body.indexOf('page 18') < first.body.indexOf('page 17'));
        const restaurant = db("echo $pdo->query('SELECT name FROM restaurants WHERE id=1')->fetchColumn();");
        assert.equal(((await a('visits.php?q=' + encodeURIComponent(restaurant) + '&page=2')).body.match(/class="visit-card visit-card--photo"/g) || []).length, 1);
        db("$pdo->exec('UPDATE users SET session_version=2 WHERE id=1');");
        assert.equal((await a('visit.php?id=2&delete=1', { csrf: csrf(confirm) })).location, 'login.php');
        db(`try { $pdo->exec('DELETE FROM restaurants WHERE id=1'); exit(1); } catch (PDOException) {}
            $pdo->exec('DELETE FROM users WHERE id=1');
            if ($pdo->query('SELECT COUNT(*) FROM restaurant_visits')->fetchColumn() != 0) exit(1);`);
        console.log('PASS visit CRUD, duplicate submissions, history pagination, counts, owner isolation, CSRF and foreign keys');
    } finally {
        if (server && server.exitCode === null && server.signalCode === null) {
            server.kill();
            await once(server, 'exit');
        }
        fs.rmSync(dir, { recursive: true, force: true });
    }
}

testVisits().catch(error => { console.error(error.stack); process.exitCode = 1; });

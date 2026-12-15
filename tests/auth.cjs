const assert = require('node:assert/strict');
const { spawn, execFileSync } = require('node:child_process');
const fs = require('node:fs');
const net = require('node:net');
const os = require('node:os');
const path = require('node:path');
const { once } = require('node:events');

async function test() {
    const directory = fs.mkdtempSync(path.join(os.tmpdir(), 'allergy-auth-test-'));
    const env = {
        ...process.env,
        APP_ENV: 'development',
        DB_SQLITE_PATH: path.join(directory, 'test.sqlite'),
        DB_BACKUP_DIR: path.join(directory, 'backups'),
        AUTH_SESSION_DIR: path.join(directory, 'sessions'),
        AUTH_RATE_SECRET: 'test-only-key-for-isolated-auth-fixtures',
        AUTH_LOGIN_ID_LIMIT: '5',
        AUTH_LOGIN_IP_LIMIT: '30',
        AUTH_LOGIN_WINDOW: '900',
        AUTH_REGISTER_IP_LIMIT: '5',
        AUTH_REGISTER_WINDOW: '3600',
    };
    fs.mkdirSync(env.AUTH_SESSION_DIR);
    const php = (...args) => execFileSync('php', args, { env, encoding: 'utf8' });
    const database = (code) => php('-r', "require 'app/services/AuthService.php'; $pdo = connectDatabase(); " + code);
    let server;
    try {
        php('tests/create-fixture.php');
        const stores = database("echo json_encode($pdo->query('SELECT * FROM restaurants')->fetchAll());");
        php('database/migrations/004_auth.php');
        php('database/migrations/004_auth.php');
        php('database/migrations/005_visits.php');
        php('database/migrations/006_bookmarks.php');
        assert.equal(database("echo json_encode($pdo->query('SELECT * FROM restaurants')->fetchAll());"), stores);

        const listener = net.createServer().listen(0, '127.0.0.1');
        await once(listener, 'listening');
        const address = '127.0.0.1:' + listener.address().port;
        listener.close();
        await once(listener, 'close');
        const router = path.join(directory, 'router.php');
        fs.writeFileSync(router, `<?php
            if (!str_starts_with($_SERVER['REQUEST_URI'], '/__test/')) return false;
            require getcwd() . '/app/security/auth-request.php';
            if ($_SERVER['REQUEST_URI'] === '/__test/admin') {
                authRequest(static function (): void { requireAdmin(connectDatabase()); });
                return true;
            }
            if (in_array($_SERVER['REQUEST_URI'], ['/__test/http', '/__test/https'], true)) {
                putenv('APP_ENV=production');
                if ($_SERVER['REQUEST_URI'] === '/__test/https') $_SERVER['HTTPS'] = 'on';
                authRequest(static function (): void { startAuthSession(); });
                return true;
            }
            return false;`);
        server = spawn('php', ['-S', address, '-t', 'public', router], { env });
        await once(server.stderr, 'data');

        let authCookie = '';
        let visitCookie = '';
        async function request(page, fields, extra = {}) {
            const options = {
                method: fields ? 'POST' : 'GET',
                body: fields ? new URLSearchParams(fields) : undefined,
                redirect: 'manual',
                signal: AbortSignal.timeout(10000),
                headers: { Cookie: [authCookie, visitCookie].filter(Boolean).join('; '), ...extra },
            };
            const response = await fetch('http://' + address + '/' + page, options);
            const cookies = response.headers.getSetCookie();
            for (const cookie of cookies) {
                if (cookie.startsWith('allergy_map_auth=')) authCookie = cookie.split(';')[0];
                if (cookie.startsWith('allergy_map_visit=')) visitCookie = cookie.split(';')[0];
            }
            return {
                status: response.status,
                location: response.headers.get('location'),
                headers: response.headers,
                body: await response.text(),
                cookies,
            };
        }
        const csrf = (page) => page.body.match(/name="csrf" value="([a-f0-9]{64})"/)[1];
        const password = ' ' + '日本語の長いパスフレーズ😊'.repeat(7) + ' ';
        const registration = { login_id: 'Sample_User', nickname: '利用者<&>', password, password_confirm: password, role: 'admin', status: 'suspended', user_id: '555' };
        const loginFailure = 'ユーザーIDまたはパスワードが正しくありません。';

        assert.equal((await request('mypage.php')).location, 'login.php');
        const home = await request('index.php');
        assert.match(home.body, /class="hero-opening" data-play/);
        const originalVisit = visitCookie;
        assert.ok(originalVisit);

        const registrationPage = await request('register.php');
        const registrationToken = csrf(registrationPage);
        const register = (fields) => request('register.php', { ...registration, csrf: registrationToken, ...fields });
        assert.equal((await register({ csrf: 'bad' })).status, 403);
        assert.equal((await register({ nickname: 'x'.repeat(9000) })).status, 413);
        assert.equal((await register()).status, 303);
        assert.equal(database(`echo $pdo->query("SELECT login_id || ':' || role || ':' || status || ':' || id FROM users")->fetchColumn();`),
            'sample_user:user:active:1');
        assert.equal(database(`echo password_get_info($pdo->query('SELECT password_hash FROM users')->fetchColumn())['algoName'];`), 'argon2id');
        assert.match((await register({ login_id: 'SAMPLE_USER' })).body, /すでに使われています/);
        assert.match((await register({ login_id: 'x!' })).body, /4〜24文字/);
        assert.match((await register({ login_id: 'other_user', nickname: '\u0001' })).body, /ニックネームを1〜30文字/);
        assert.match((await register({ login_id: 'other_user', password_confirm: 'mismatch' })).body, /同じ内容/);
        assert.equal((await register({ login_id: 'other_user' })).status, 429);
        assert.equal((await request('register.php', { ...registration, csrf: registrationToken }, { 'X-Forwarded-For': '192.0.2.1' })).status, 429);
        console.log('PASS registration, validation, Argon2id, CSRF and IP limit');

        const loginPage = await request('login.php');
        assert.match(loginPage.body, /アカウントを作成しました/);
        const login = (id, pass, token = csrf(loginPage)) => request('login.php?next=//example.com', {
            login_id: id, password: pass, csrf: token,
        });
        assert.equal((await login('sample_user', password, 'bad')).status, 403);
        for (let attempt = 0; attempt < 5; attempt++) {
            const failure = await login('missing_user', password);
            assert.equal(failure.status, 422);
            assert.ok(failure.body.includes(loginFailure));
        }
        assert.equal((await login('missing_user', password)).status, 429);
        database("$pdo->exec('UPDATE auth_attempts SET started_at = 0, expires_at = 1');");
        assert.equal((await login('missing_user', password)).status, 422);
        assert.ok((await login('sample_user', password.trim())).body.includes(loginFailure));
        database("$pdo->exec(\"UPDATE users SET status='suspended'\");");
        assert.ok((await login('sample_user', password)).body.includes(loginFailure));
        database("$pdo->exec(\"UPDATE users SET status='active'\");");
        const beforeLogin = authCookie;
        const success = await login('SaMpLe_UsEr', password);
        assert.equal(success.location, 'mypage.php');
        assert.notEqual(authCookie, beforeLogin);
        assert.ok(success.cookies.some(cookie => /HttpOnly/i.test(cookie) && /SameSite=Lax/i.test(cookie)));
        const mypage = await request('mypage.php');
        assert.match(mypage.body, /利用者&lt;&amp;&gt;/);
        assert.doesNotMatch(mypage.body, /sample_user/);
        assert.equal(mypage.headers.get('cache-control'), 'private, no-store');
        const signedInHome = await request('index.php');
        assert.doesNotMatch(signedInHome.body, /class="hero-opening" data-play/);
        assert.match(signedInHome.body, /href="mypage.php"/);
        assert.equal(signedInHome.headers.get('cache-control'), 'private, no-store');
        assert.equal((await request('__test/admin')).status, 403);
        assert.equal(visitCookie, originalVisit);
        console.log('PASS login, generic failure, rate window, session rotation, and Hero independence');

        database(`startAuthSession();
            $_SESSION['auth'] = ['id'=>1,'version'=>1,'logged_in_at'=>100,'last_access_at'=>100];
            if (currentUser($pdo, 3700) !== null) exit(1);
            $_SESSION['auth'] = ['id'=>1,'version'=>1,'logged_in_at'=>100,'last_access_at'=>86499];
            if (currentUser($pdo, 86500) !== null) exit(1);`);
        assert.equal((await request('actions/logout.php')).status, 405);
        assert.equal((await request('actions/logout.php', { csrf: 'bad' })).status, 403);
        assert.equal((await request('mypage.php')).status, 200);
        const authenticatedCookie = authCookie;
        const logout = await request('actions/logout.php', { csrf: csrf(mypage) });
        assert.equal(logout.location, '../index.php');
        assert.ok(logout.cookies.some(value => /^allergy_map_auth=.*Max-Age=0/i.test(value)));
        assert.equal((await request('mypage.php')).location, 'login.php');
        const loggedOutCookie = authCookie;
        assert.equal((await request('mypage.php', null, { Cookie: authenticatedCookie })).location, 'login.php');
        authCookie = loggedOutCookie;
        const newLogin = await request('login.php');
        assert.equal((await login('sample_user', password, csrf(newLogin))).status, 303);
        database("$pdo->exec('UPDATE users SET session_version = session_version + 1');");
        assert.equal((await request('mypage.php')).location, 'login.php');
        assert.equal(visitCookie, originalVisit);
        console.log('PASS expiry boundaries, session version, POST-only logout, and private page enforcement');
        assert.equal((await request('__test/http')).status, 403);
        const secure = await request('__test/https', null, { Cookie: '' });
        assert.equal(secure.status, 200);
        assert.ok(secure.cookies.some(cookie => /; secure(?:;|$)/i.test(cookie)));
        console.log('PASS production HTTPS enforcement and Secure cookie setting');
    } finally {
        if (server && server.exitCode === null && server.signalCode === null) {
            server.kill();
            await once(server, 'exit');
        }
        fs.rmSync(directory, { recursive: true, force: true });
    }
}

test().catch((error) => {
    console.error(error.stack);
    process.exitCode = 1;
});

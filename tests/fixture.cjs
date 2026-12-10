const { spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');

function withFixture(run) {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'allergy-map-'));
    const env = {
        ...process.env,
        DB_DRIVER: 'sqlite',
        DB_SQLITE_PATH: path.join(dir, 'test.sqlite'),
        DB_BACKUP_DIR: path.join(dir, 'backups'),
    };
    function php(args) {
        const result = spawnSync('php', args, { env, encoding: 'utf8' });
        if (result.error || result.status !== 0 || result.stderr) {
            throw result.error || new Error(result.stderr || result.stdout);
        }
        return result.stdout;
    }
    try {
        php(['tests/create-fixture.php']);
        run(php);
    } finally {
        fs.rmSync(dir, { recursive: true, force: true });
    }
}

module.exports = { withFixture };

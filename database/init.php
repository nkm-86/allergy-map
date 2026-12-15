<?php
require_once __DIR__ . '/helpers.php';
require_once dirname(__DIR__) . '/app/allergen-master.php';

if ($argc > 2 || ($argc === 2 && $argv[1] !== '--demo')) {
    fwrite(STDERR, "Usage: php database/init.php [--demo]\n");
    exit(1);
}

try {
    $path = reserveDatabaseFile(databasePath());
    try {
        $pdo = openSqliteDatabase($path);
        $pdo->beginTransaction();
        $pdo->exec(file_get_contents(dirname(__DIR__) . '/sql/allergy_map.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/auth-schema.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/visits-schema.sql'));
        $pdo->exec(file_get_contents(__DIR__ . '/bookmarks-schema.sql'));
        $insert = $pdo->prepare('INSERT INTO allergens(code, name_ja, sort_order) VALUES (?, ?, ?)');
        foreach ($legacyCoverageCodes as $code) {
            $item = $allergenMaster[$code];
            $insert->execute([$code, $item['name'], $item['sort_order']]);
        }
        if ($argc === 2) $pdo->exec(file_get_contents(dirname(__DIR__) . '/sql/demo-restaurants.sql'));
        verifyDatabase($pdo);
        $pdo->commit();
    } catch (Throwable $error) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        unset($insert, $pdo);
        unlink($path);
        throw $error;
    }
    echo "SQLite initialized: $path\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}

<?php
if (PHP_SAPI !== 'cli') exit(1);

$path = getenv('DB_SQLITE_PATH');
if (!$path || file_exists($path)) throw new RuntimeException('Fixture requires a new SQLite file.');
$pdo = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('CREATE TABLE restaurants (
    id INTEGER PRIMARY KEY, name TEXT NOT NULL, genre_code TEXT NOT NULL, genre TEXT NOT NULL,
    address TEXT NOT NULL, image_path TEXT NOT NULL, source_url TEXT NOT NULL DEFAULT ""
)');
$locations = json_decode(file_get_contents(__DIR__ . '/../database/seeds/restaurant_locations.json'), true, 512, JSON_THROW_ON_ERROR)['locations'];
$insert = $pdo->prepare('INSERT INTO restaurants(id,name,genre_code,genre,address,image_path) VALUES(?,?,?,?,?,?)');
foreach ($locations as $row) {
    $genre = in_array($row['id'], [4, 5, 6], true) ? 'cafe' : 'japanese';
    $insert->execute([$row['id'], $row['name'], $genre, $genre === 'cafe' ? 'カフェ' : '和食', $row['address'], '']);
}
require __DIR__ . '/../database/migrations/001_official_sources.php';
require __DIR__ . '/../database/migrations/002_source_updated_at.php';
require __DIR__ . '/../database/migrations/003_free_menu_status.php';
require __DIR__ . '/../database/seeds/restaurant_locations.php';
require __DIR__ . '/../database/seeds/official_sources.php';

<?php
function findRestaurant(PDO $pdo, int $id): array|false {
    if ($id <= 0) return false;
    $query = $pdo->prepare('SELECT * FROM restaurants WHERE id = ?');
    $query->execute([$id]);
    return $query->fetch();
}

function relatedRestaurants(PDO $pdo, array $restaurant): array {
    $query = $pdo->prepare(
        'SELECT * FROM restaurants WHERE id != ? ORDER BY (genre_code = ?) DESC, id ASC LIMIT 3'
    );
    $query->execute([$restaurant['id'], $restaurant['genre_code']]);
    return $query->fetchAll();
}

/** 店舗画像パスを正規化し、実在するファイルのみ返す */
function resolveRestaurantImage(?string $imagePath, string $baseDir): ?string {
    $normalized = str_replace('\\', '/', trim((string)($imagePath ?? '')));
    if (!str_starts_with($normalized, 'img/') || preg_match('/[\x00-\x1F?#%]/', $normalized) || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $normalized)
        || !preg_match('~\.(?:png|jpe?g|webp|gif|svg|avif)$~i', $normalized)) {
        return null;
    }
    $root = realpath($baseDir . '/img');
    $file = realpath($baseDir . '/' . $normalized);
    if ($root === false || $file === false || !is_file($file)
        || !str_starts_with($file, $root . DIRECTORY_SEPARATOR)) return null;
    return $normalized;
}

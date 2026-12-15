<?php
require_once __DIR__ . '/RestaurantService.php';

function addBookmark(PDO $pdo, int $user, int $restaurant): void
{
    $pdo->prepare('INSERT INTO restaurant_bookmarks(user_id,restaurant_id) VALUES (?,?)
        ON CONFLICT(user_id,restaurant_id) DO NOTHING')->execute([$user, $restaurant]);
}

function removeBookmark(PDO $pdo, int $user, int $restaurant): void
{
    $pdo->prepare('DELETE FROM restaurant_bookmarks WHERE user_id=? AND restaurant_id=?')
        ->execute([$user, $restaurant]);
}

function getBookmarkedRestaurantIds(PDO $pdo, int $user, array $ids): array
{
    if (!$ids) return [];
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $query = $pdo->prepare("SELECT restaurant_id FROM restaurant_bookmarks WHERE user_id=? AND restaurant_id IN ($marks)");
    $query->execute([$user, ...$ids]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

function isBookmarked(PDO $pdo, int $user, int $restaurant): bool
{
    return (bool) getBookmarkedRestaurantIds($pdo, $user, [$restaurant]);
}

const BOOKMARK_SCOPE = ' FROM restaurant_bookmarks b JOIN restaurants r ON r.id=b.restaurant_id
    WHERE b.user_id=? AND instr(lower(r.name),lower(?))>0';

function countBookmarks(PDO $pdo, int $user, string $keyword = ''): int
{
    $query = $pdo->prepare('SELECT COUNT(*)' . BOOKMARK_SCOPE);
    $query->execute([$user, $keyword]);
    return (int) $query->fetchColumn();
}

function getBookmarks(PDO $pdo, int $user, string $keyword = '', int $limit = 20, int $offset = 0): array
{
    $query = $pdo->prepare('SELECT r.id,r.name,r.image_path,r.genre,r.address' . BOOKMARK_SCOPE .
        ' ORDER BY b.created_at DESC,b.restaurant_id DESC LIMIT ? OFFSET ?');
    $query->execute([$user, $keyword, $limit, $offset]);
    return $query->fetchAll();
}

<?php
require_once __DIR__ . '/RestaurantService.php';

const VISITS_PER_PAGE = 20;

function visitPositiveId(mixed $raw): ?int
{
    if (!is_string($raw) || !ctype_digit($raw)) return null;
    $id = filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

function visitToday(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format('Y-m-d');
}

function visitTextFits(string $text, int $maximum): bool
{
    if (strlen($text) > 4 * $maximum || str_contains($text, "\0")) return false;
    $length = preg_match_all('/./us', $text);
    return $length !== false && $length <= $maximum;
}

function validateVisitFields(array $fields, string $today): array
{
    $errors = [];
    $date = $fields['visited_on'];
    if (!preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $date, $parts)
        || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
        $errors['visited_on'] = '実在する訪問日を入力してください。';
    } elseif ($date > $today) {
        $errors['visited_on'] = '訪問日は今日以前の日付を指定してください。';
    }
    if (!visitTextFits($fields['meal_name'], 200)) $errors['meal_name'] = '料理名は200文字以内で入力してください。';
    if (!visitTextFits($fields['memo'], 2000)) $errors['memo'] = 'メモは2,000文字以内で入力してください。';
    return $errors;
}

function createVisit(PDO $pdo, int $userId, int $restaurantId, array $fields): bool
{
    $insert = $pdo->prepare('INSERT INTO restaurant_visits (user_id, restaurant_id, visited_on, meal_name, memo)
        SELECT ?, id, ?, ?, ? FROM restaurants WHERE id = ?');
    $insert->execute([$userId, $fields['visited_on'], $fields['meal_name'], $fields['memo'], $restaurantId]);
    return $insert->rowCount() === 1;
}

function findOwnedVisit(PDO $pdo, int $userId, int $id): array|false
{
    $query = $pdo->prepare('SELECT v.*, r.name AS restaurant_name FROM restaurant_visits v
        JOIN restaurants r ON r.id = v.restaurant_id WHERE v.user_id = ? AND v.id = ?');
    $query->execute([$userId, $id]);
    return $query->fetch();
}

function updateVisit(PDO $pdo, int $userId, int $id, array $fields): bool
{
    $query = $pdo->prepare('UPDATE restaurant_visits SET visited_on = ?, meal_name = ?, memo = ?,
        updated_at = CURRENT_TIMESTAMP WHERE user_id = ? AND id = ?');
    $query->execute([$fields['visited_on'], $fields['meal_name'], $fields['memo'], $userId, $id]);
    return $query->rowCount() === 1;
}

function deleteVisit(PDO $pdo, int $userId, int $id): bool
{
    $query = $pdo->prepare('DELETE FROM restaurant_visits WHERE user_id = ? AND id = ?');
    $query->execute([$userId, $id]);
    return $query->rowCount() === 1;
}

function visitSummary(PDO $pdo, int $userId, ?int $restaurantId = null): array
{
    if ($restaurantId === null) {
        $query = $pdo->prepare('SELECT COUNT(*) AS visits, COUNT(DISTINCT restaurant_id) AS restaurants
            FROM restaurant_visits WHERE user_id = ?');
        $query->execute([$userId]);
    } else {
        $query = $pdo->prepare('SELECT COUNT(*) AS visits, MAX(visited_on) AS latest
            FROM restaurant_visits WHERE user_id = ? AND restaurant_id = ?');
        $query->execute([$userId, $restaurantId]);
    }
    return $query->fetch();
}

function visitHistoryScope(int $userId, ?int $restaurantId, string $keyword): array
{
    $where = ['v.user_id = :user'];
    $params = [':user' => $userId];
    if ($restaurantId !== null) {
        $where[] = 'v.restaurant_id = :restaurant';
        $params[':restaurant'] = $restaurantId;
    }
    if ($keyword !== '') {
        $where[] = 'instr(r.name, :keyword) > 0';
        $params[':keyword'] = $keyword;
    }
    return [' FROM restaurant_visits v JOIN restaurants r ON r.id = v.restaurant_id WHERE '
        . implode(' AND ', $where), $params];
}

function countVisitHistory(PDO $pdo, int $userId, ?int $restaurantId, string $keyword): int
{
    [$scope, $params] = visitHistoryScope($userId, $restaurantId, $keyword);
    $query = $pdo->prepare('SELECT COUNT(*)' . $scope);
    $query->execute($params);
    return (int) $query->fetchColumn();
}

function listVisits(PDO $pdo, int $userId, ?int $restaurantId = null, string $keyword = '', int $limit = 3, int $offset = 0): array
{
    [$scope, $params] = visitHistoryScope($userId, $restaurantId, $keyword);
    $query = $pdo->prepare('SELECT v.id, v.restaurant_id, v.visited_on, v.meal_name, v.memo,
        r.name AS restaurant_name, r.image_path' . $scope
        . ' ORDER BY v.visited_on DESC, v.created_at DESC, v.id DESC LIMIT :limit OFFSET :offset');
    foreach ($params as $name => $value) $query->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
    $query->bindValue(':limit', $limit, PDO::PARAM_INT);
    $query->bindValue(':offset', $offset, PDO::PARAM_INT);
    $query->execute();
    return $query->fetchAll();
}

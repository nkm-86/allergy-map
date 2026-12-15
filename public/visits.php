<?php
require dirname(__DIR__) . '/app/security/auth-request.php';
require dirname(__DIR__) . '/app/services/VisitService.php';

authRequest(static function (): void {
    authCheckMethod(['GET']);
    $pdo = connectDatabase();
    $authUser = requireLogin($pdo);
    $authLogoutToken = generateCsrfToken();
    session_write_close();

    $keyword = $_GET['q'] ?? '';
    if (!is_string($keyword) || !visitTextFits($keyword, 200)) authStop(400, '店舗名の検索条件を確認してください。');
    $keyword = trim($keyword);
    $restaurantId = isset($_GET['restaurant']) ? visitPositiveId($_GET['restaurant']) : null;
    $restaurant = $restaurantId === null ? false : findRestaurant($pdo, $restaurantId);
    if (isset($_GET['restaurant']) && !$restaurant) authStop(404, '指定された店舗が見つかりません。');

    $userId = (int) $authUser['id'];
    $count = countVisitHistory($pdo, $userId, $restaurantId, $keyword);
    $pageCount = max(1, (int) ceil($count / VISITS_PER_PAGE));
    $page = min($pageCount, visitPositiveId($_GET['page'] ?? '') ?? 1);
    $visits = listVisits($pdo, $userId, $restaurantId, $keyword, VISITS_PER_PAGE, ($page - 1) * VISITS_PER_PAGE);
    $pageUrl = static fn(int $number): string => 'visits.php?' . http_build_query([
        'q' => $keyword, 'restaurant' => $restaurantId, 'page' => $number,
    ]);
    $title = '訪問履歴';
    $sitePage = 'visits';
    require dirname(__DIR__) . '/app/components/visit-history.php';
});

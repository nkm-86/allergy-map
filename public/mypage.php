<?php
require dirname(__DIR__) . '/app/security/auth-request.php';
require dirname(__DIR__) . '/app/services/VisitService.php';
require dirname(__DIR__) . '/app/components/visit-card.php';

authRequest(static function (): void {
    authCheckMethod(['GET']);
    $pdo = connectDatabase();
    $authUser = requireLogin($pdo);
    $authLogoutToken = generateCsrfToken();
    session_write_close();
    require_once dirname(__DIR__) . '/app/components/bookmark-button.php';
    $keyword = '';
    $savedCount = countBookmarks($pdo, (int)$authUser['id']);
    $savedStores = getBookmarks($pdo, (int)$authUser['id'], '', 4);
    $bookmark = bookmarkButtons($pdo, $authUser, $authLogoutToken, array_column($savedStores, 'id'));
    $visitTotals = visitSummary($pdo, (int) $authUser['id']);
    $recentVisits = listVisits($pdo, (int) $authUser['id']);
    $sitePage = 'mypage';
    $title = 'マイページ';
    require dirname(__DIR__) . '/app/components/account-page.php';
});

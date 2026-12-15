<?php
require dirname(__DIR__, 2) . '/app/security/auth-request.php';
require dirname(__DIR__, 2) . '/app/services/BookmarkService.php';

authRequest(static function (): void {
    authCheckMethod(['POST']);
    authCheckFormBody();
    startAuthSession();
    $pdo = connectDatabase();
    $owner = currentUser($pdo);
    if (!$owner) authStop(401, 'ログインしてください。');
    if (!verifyCsrfToken($_POST['csrf'] ?? null)) authStop(403, 'ページを開き直してください。');
    $action = $_POST['action'] ?? '';
    $raw = $_POST['restaurant_id'] ?? null;
    if (isset($_POST['user_id']) || !in_array($action, ['add','remove'], true)
        || !is_string($raw) || !ctype_digit($raw) || !($id = filter_var($raw, FILTER_VALIDATE_INT))) {
        authStop(400, '店舗または操作を確認してください。');
    }
    $user = (int) $owner['id'];
    $pdo->beginTransaction();
    if (!findRestaurant($pdo, $id)) {
        $pdo->rollBack();
        authStop(404, '店舗が見つかりません。');
    }
    if ($action === 'add') addBookmark($pdo, $user, $id);
    else removeBookmark($pdo, $user, $id);
    $saved = isBookmarked($pdo, $user, $id);
    $pdo->commit();
    if (($_SERVER['HTTP_ACCEPT'] ?? '') !== 'application/json') {
        authRedirect('../detail.php?id=' . $id);
    }
    header('Content-Type: application/json');
    echo json_encode(['saved' => $saved]);
});

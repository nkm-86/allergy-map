<?php
require dirname(__DIR__) . '/app/security/auth-request.php';
require dirname(__DIR__) . '/app/services/VisitService.php';

authRequest(static function (): void {
    $method = authCheckMethod(['GET', 'POST']);
    $pdo = connectDatabase();
    $authUser = requireLogin($pdo);
    if ($method === 'POST') {
        authCheckFormBody(32768);
        if (!verifyCsrfToken($_POST['csrf'] ?? null)) authStop(403, 'フォームを開き直してから送信してください。');
    }

    $userId = (int) $authUser['id'];
    $creating = !array_key_exists('id', $_GET);
    $deleting = !$creating && ($_GET['delete'] ?? '') === '1';
    $today = visitToday();
    $unavailable = '指定された店舗または訪問記録が見つかりません。';
    if ($creating) {
        $restaurantId = visitPositiveId($_GET['restaurant'] ?? null);
        if ($restaurantId === null || !($restaurant = findRestaurant($pdo, $restaurantId))) authStop(404, $unavailable);
        $restaurantName = $restaurant['name'];
        $fields = ['visited_on' => $today, 'meal_name' => '', 'memo' => ''];
    } else {
        $id = visitPositiveId($_GET['id']);
        if ($id === null || !($visit = findOwnedVisit($pdo, $userId, $id))) authStop(404, $unavailable);
        $restaurantName = $visit['restaurant_name'];
        $fields = array_intersect_key($visit, array_flip(['visited_on', 'meal_name', 'memo']));
    }

    $errors = [];
    $nonce = '';
    if ($method === 'POST') {
        if ($deleting) {
            if (!deleteVisit($pdo, $userId, $id)) authStop(404, $unavailable);
            authRedirect('visits.php');
        }
        if ($creating) {
            $nonce = $_POST['submission'] ?? '';
            if (!is_string($nonce) || strlen($nonce) !== 32 || ($_SESSION['visit_forms'][$nonce] ?? null) !== $restaurantId) {
                authStop(409, 'この登録フォームは使用済みか無効です。店舗詳細から新しいフォームを開いてください。');
            }
        }
        foreach (array_keys($fields) as $field) {
            $value = $_POST[$field] ?? '';
            $fields[$field] = is_string($value) ? str_replace(["\r\n", "\r"], "\n", $value) : '';
            if (!is_string($value)) $errors[$field] = '入力形式を確認してください。';
        }
        $errors += validateVisitFields($fields, $today);
        if (!$errors) {
            if ($creating) {
                if (!createVisit($pdo, $userId, $restaurantId, $fields)) authStop(404, $unavailable);
                // The session lock serializes duplicate submissions of this particular form.
                unset($_SESSION['visit_forms'][$nonce]);
                authRedirect('detail.php?id=' . $restaurantId . '#my-visits');
            }
            if (!updateVisit($pdo, $userId, $id, $fields)) authStop(404, $unavailable);
            authRedirect('visits.php');
        }
        http_response_code(422);
    } elseif ($creating) {
        $nonce = bin2hex(random_bytes(16));
        $_SESSION['visit_forms'][$nonce] = $restaurantId;
        $_SESSION['visit_forms'] = array_slice($_SESSION['visit_forms'], -20, null, true);
    }

    $authLogoutToken = generateCsrfToken();
    session_write_close();
    $title = $creating ? '訪問を記録する' : ($deleting ? '訪問記録を削除する' : '訪問記録を編集する');
    $sitePage = 'visits';
    require dirname(__DIR__) . '/app/components/visit-form.php';
});

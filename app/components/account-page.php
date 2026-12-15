<?php
function accountFieldError(string $field, array $errors): void
{
    if (isset($errors[$field])) {
        echo '<p id="error-' . $field . '" class="auth-error">' . authEscape($errors[$field]) . '</p>';
    }
}

function accountFieldErrorAttributes(string $field, array $errors): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="error-' . $field . '"' : '';
}
?>
<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= authEscape($title) ?> | Allergy Map</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/auth.css">
    <?php if ($sitePage === 'mypage'): ?><link rel="stylesheet" href="css/visits.css"><?php endif; ?>
    <?php require __DIR__ . '/../partials/site-head.php'; ?>
    <script src="js/auth.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/../partials/header.php'; ?>
    <main id="main-content" class="patterned-main auth-main">
        <?php require __DIR__ . '/../partials/content-pattern.php'; ?>
        <section class="auth-card" aria-labelledby="auth-title">
            <h1 id="auth-title"><?= authEscape($title) ?></h1>
            <?php if ($sitePage === 'mypage'): ?>
                <p>ログイン中のニックネーム <strong><?= authEscape($authUser['nickname']) ?></strong></p>
                <dl class="visit-summary">
                    <div><dt>訪問済み店舗数</dt><dd><?= (int) $visitTotals['restaurants'] ?>店舗</dd></div>
                    <div><dt>合計訪問回数</dt><dd><?= (int) $visitTotals['visits'] ?>回</dd></div>
                </dl>
                <section data-saved-list>
                    <h2>最近保存した店舗</h2>
                    <p>保存した店舗数 <?= $savedCount ?>店舗</p>
                    <?php require __DIR__ . '/bookmark-gallery.php'; ?>
                    <a class="visit-button" href="bookmarks.php">保存した店舗一覧を見る</a>
                </section>
                <section class="visit-recent" aria-labelledby="recent-visits-title">
                    <h2 id="recent-visits-title">最近の訪問記録</h2>
                    <?php if (!$recentVisits): ?><p>訪問記録はまだありません。</p><?php endif; ?>
                    <?php foreach ($recentVisits as $visit) renderVisitCard($visit); ?>
                    <a class="visit-button" href="visits.php">すべての訪問履歴を見る</a>
                </section>
                <a href="index.php#search">店舗を検索する</a>
                <form method="post" action="actions/logout.php">
                    <input type="hidden" name="csrf" value="<?= authEscape($authLogoutToken) ?>">
                    <button type="submit" class="auth-submit">ログアウト</button>
                </form>
            <?php else: ?>
                <?php if ($registration): ?>
                    <p>登録にメールアドレスは使いません。現在、パスワードを忘れた場合はアカウントを復旧できません。</p>
                <?php elseif ($notice): ?>
                    <p role="status">アカウントを作成しました。登録した情報でログインしてください。</p>
                <?php endif; ?>
                <?php if ($message !== ''): ?>
                    <p class="auth-error" role="alert"><?= authEscape($message) ?></p>
                <?php endif; ?>
                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf" value="<?= authEscape($csrf) ?>">
                    <div class="auth-field">
                        <label for="login-id">ユーザーID</label>
                        <?php if ($registration): ?><p id="login-id-help">半角英数字とアンダースコアで4〜24文字</p><?php endif; ?>
                        <input id="login-id" name="login_id" autocomplete="username" autocapitalize="none" spellcheck="false"
                            required maxlength="24"<?= $registration ? ' minlength="4" pattern="[A-Za-z0-9_]{4,24}"' : '' ?>
                            <?= isset($errors['login_id']) ? accountFieldErrorAttributes('login_id', $errors) : ($registration ? 'aria-describedby="login-id-help"' : '') ?>>
                        <?php accountFieldError('login_id', $errors); ?>
                    </div>
                    <?php if ($registration): ?>
                        <div class="auth-field">
                            <label for="nickname">ニックネーム</label>
                            <input id="nickname" name="nickname" autocomplete="nickname" required maxlength="60"<?= accountFieldErrorAttributes('nickname', $errors) ?>>
                            <?php accountFieldError('nickname', $errors); ?>
                        </div>
                    <?php endif; ?>
                    <div class="auth-field">
                        <label for="password">パスワード</label>
                        <?php if ($registration): ?><p id="password-help">15〜128文字。日本語や空白も使えます。</p><?php endif; ?>
                        <div class="auth-password">
                            <input id="password" name="password" type="password" autocomplete="<?= $registration ? 'new-password' : 'current-password' ?>"
                                required maxlength="256"<?= isset($errors['password']) ? accountFieldErrorAttributes('password', $errors) : ($registration ? ' aria-describedby="password-help"' : '') ?>>
                            <button type="button" data-password-toggle aria-controls="password" aria-label="パスワードを表示" hidden>表示</button>
                        </div>
                        <?php accountFieldError('password', $errors); ?>
                    </div>
                    <?php if ($registration): ?>
                        <div class="auth-field">
                            <label for="password-confirm">パスワードの確認</label>
                            <div class="auth-password">
                                <input id="password-confirm" name="password_confirm" type="password" autocomplete="new-password"
                                    required maxlength="256"<?= accountFieldErrorAttributes('password_confirm', $errors) ?>>
                                <button type="button" data-password-toggle aria-controls="password-confirm" aria-label="確認用パスワードを表示" hidden>表示</button>
                            </div>
                            <?php accountFieldError('password_confirm', $errors); ?>
                        </div>
                    <?php endif; ?>
                    <button type="submit" class="auth-submit"><?= $registration ? '登録する' : 'ログイン' ?></button>
                </form>
                <?php if ($registration): ?>
                    <a href="login.php">ログイン画面へ</a>
                <?php else: ?>
                    <a href="register.php">アカウントを作成する</a>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>
    <?php require __DIR__ . '/../partials/footer.php'; ?>
</body>
</html>

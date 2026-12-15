<?php
require_once dirname(__DIR__) . '/app/visit-session.php';
require_once dirname(__DIR__) . '/app/allergen-master.php';
require_once dirname(__DIR__) . '/app/icons.php';
allowsHeroOpening();
require dirname(__DIR__) . '/app/security/public-auth.php';
$sitePage = 'allergy-information';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>アレルギー表示について | Allergy Map</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/components/allergy-information.css">
    <script src="js/allergy-information.js" defer></script>
    <?php require dirname(__DIR__) . '/app/partials/site-head.php'; ?>
</head>
<body>
    <?php require dirname(__DIR__) . '/app/partials/header.php'; ?>
    <main id="main-content" class="patterned-main">
        <?php require dirname(__DIR__) . '/app/partials/content-pattern.php'; ?>
        <?php require dirname(__DIR__) . '/app/components/allergy-information.php'; ?>
    </main>
    <?php require dirname(__DIR__) . '/app/partials/footer.php'; ?>
</body>
</html>

<!doctype html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= authEscape($title) ?> | Allergy Map</title>
    <link rel="stylesheet" href="css/common.css">
    <link rel="stylesheet" href="css/visits.css">
    <?php require __DIR__ . '/../partials/site-head.php'; ?>
    <script src="js/auth.js" defer></script>
</head>
<body>
    <?php require __DIR__ . '/../partials/header.php'; ?>
    <main id="main-content" class="patterned-main">
        <?php require __DIR__ . '/../partials/content-pattern.php'; ?>

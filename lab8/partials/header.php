<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> — Дошка оголошень</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Unbounded:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">

    <script src="script.js" defer></script>
</head>

<body>

    <main class="container">

        <header class="topbar">
            <a class="logo" href="index.php">Дошка оголошень</a>

            <?php if (currentUser() !== null): ?>
                <form class="userbar" method="post" action="logout.php">
                    <span>Ви увійшли як <strong><?= e(currentUser()['username']) ?></strong></span>
                    <?= csrfField() ?>
                    <button type="submit" class="button-secondary">Вийти</button>
                </form>
            <?php else: ?>
                <a class="button button-secondary" href="login.php">Увійти</a>
            <?php endif; ?>
        </header>

        <?php $flash = takeFlash(); ?>
        <?php if ($flash !== null): ?>
            <div class="notice notice-<?= e($flash['type']) ?>" role="status">
                <p><?= e($flash['message']) ?></p>
            </div>
        <?php endif; ?>

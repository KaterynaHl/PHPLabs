<?php $pageTitle = $title; ?>
<?php require __DIR__ . '/header.php'; ?>

        <section class="card">
            <h2><?= (int) $status ?> — <?= e($title) ?></h2>
            <p><?= e($message) ?></p>
            <p class="back-link"><a href="index.php">← Повернутися до списку</a></p>
        </section>

<?php require __DIR__ . '/footer.php'; ?>

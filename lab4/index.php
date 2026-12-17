<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/ListingRepository.php';

$pdo = require __DIR__ . '/db.php';
$repository = new ListingRepository($pdo);

$selectedCategory = $_GET['category'] ?? '';

if (!is_string($selectedCategory)) {
    $selectedCategory = '';
}

$listings = $selectedCategory === ''
    ? $repository->findAll()
    : $repository->findByCategory($selectedCategory);

$cheapest = $repository->cheapest();

$flash = takeFlash();

$errors = $_SESSION['form_errors'] ?? [];
$values = $_SESSION['old_input'] ?? ['title' => '', 'price' => '', 'category' => ''];
unset($_SESSION['form_errors'], $_SESSION['old_input']);

$formAction = 'add.php';
$submitLabel = 'Додати оголошення';

?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Дошка оголошень — база даних</title>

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

        <h1>Дошка оголошень</h1>

        <?php if ($flash !== null): ?>
            <div class="notice notice-<?= e($flash['type']) ?>" role="status">
                <p><?= e($flash['message']) ?></p>
            </div>
        <?php endif; ?>

        <section class="card">

            <div class="list-header">
                <h2>Оголошення</h2>

                <form class="filter" method="get" action="index.php">
                    <label for="filter-category">Категорія:</label>
                    <select id="filter-category" name="category">
                        <option value="">Усі категорії</option>
                        <?php foreach (CATEGORIES as $category): ?>
                            <option
                                value="<?= e($category) ?>"
                                <?= $category === $selectedCategory ? 'selected' : '' ?>
                            ><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Показати</button>
                </form>
            </div>

            <?php if ($listings === []): ?>
                <p class="empty">Оголошень не знайдено.</p>
            <?php else: ?>
                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Назва</th>
                            <th>Категорія</th>
                            <th>Ціна</th>
                            <th>Дії</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($listings as $listing): ?>
                            <tr>
                                <td><?= (int) $listing['id'] ?></td>
                                <td><?= e($listing['title']) ?></td>
                                <td><?= e($listing['category']) ?></td>
                                <td class="nowrap"><?= e(formatPrice((float) $listing['price'])) ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="button button-secondary" href="edit.php?id=<?= (int) $listing['id'] ?>">Редагувати</a>

                                        <form
                                            class="delete-form"
                                            method="post"
                                            action="delete.php"
                                            data-title="<?= e($listing['title']) ?>"
                                        >
                                            <input type="hidden" name="id" value="<?= (int) $listing['id'] ?>">
                                            <button type="submit" class="button-danger">Видалити</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            <?php endif; ?>

            <p class="hint">Знайдено оголошень: <?= count($listings) ?></p>

        </section>

        <section class="card summary">

            <h2>Найдешевше оголошення</h2>

            <?php if ($cheapest !== null): ?>
                <p>
                    <strong><?= e($cheapest['title']) ?></strong>
                    — <?= e($cheapest['category']) ?>,
                    <?= e(formatPrice((float) $cheapest['price'])) ?>
                </p>
            <?php else: ?>
                <p>Оголошень поки немає.</p>
            <?php endif; ?>

        </section>

        <section class="card" id="add-form">

            <h2>Нове оголошення</h2>

            <?php if ($errors !== []): ?>
                <div class="notice notice-error" role="alert">
                    <p><strong>Оголошення не додано.</strong> Виправте помилки у формі.</p>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/partials/listing_form.php'; ?>

        </section>

    </main>

</body>

</html>

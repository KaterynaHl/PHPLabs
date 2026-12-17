<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Europe/Kyiv');

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/Listing.php';
require_once __DIR__ . '/classes/UrgentListing.php';
require_once __DIR__ . '/classes/Classifieds.php';

$board = new Classifieds();

$board->addListing(new UrgentListing(
    'Продам холодильник',
    4000,
    'Побутова техніка',
    'переїзд у інше місто',
    new DateTimeImmutable('-3 hours')
));

$board->addListing(new Listing(
    'Продам збірку віршів Сергія Жадана',
    300,
    'Книги',
    new DateTimeImmutable('-2 days')
));

$board->addListing(new UrgentListing(
    'Куплю письмовий стіл',
    2500,
    'Меблі',
    'потрібен до початку семестру',
    new DateTimeImmutable('-25 minutes')
));

$board->addListing(new Listing(
    'Продам мікрохвильову піч',
    1800,
    'Побутова техніка',
    new DateTimeImmutable('-5 days')
));

$board->addListing(new Listing(
    'Продам настільну лампу',
    650,
    'Для дому',
    new DateTimeImmutable('-1 day')
));

$board->addListing(new Listing(
    'Віддам підручник з вищої математики',
    0,
    'Книги',
    new DateTimeImmutable('-40 seconds')
));

$categories = $board->getCategories();

$selectedCategory = $_GET['category'] ?? '';

if (!is_string($selectedCategory) || !in_array($selectedCategory, $categories, true)) {
    $selectedCategory = '';
}

$listings = $selectedCategory === ''
    ? $board->getAll()
    : $board->findByCategory($selectedCategory);

$cheapest = $board->cheapest();

?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Дошка оголошень — ООП</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Unbounded:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main class="container">

        <h1>Дошка оголошень</h1>

        <section class="card">

            <div class="list-header">
                <h2>Оголошення</h2>

                <form class="filter" method="get" action="index.php">
                    <label for="category">Категорія:</label>
                    <select id="category" name="category">
                        <option value="">Усі категорії</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= htmlspecialchars($category) ?>"
                                <?= $category === $selectedCategory ? 'selected' : '' ?>
                            ><?= htmlspecialchars($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Показати</button>
                </form>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>Оголошення (getInfo)</th>
                        <th>Ціна</th>
                        <th>Розміщено</th>
                        <th>Клас</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($listings as $listing): ?>
                        <tr<?= $listing->isUrgent() ? ' class="row-urgent"' : '' ?>>
                            <td><?= htmlspecialchars($listing->getInfo()) ?></td>
                            <td class="nowrap"><?= htmlspecialchars(formatPrice($listing->getPrice())) ?></td>
                            <td class="nowrap"><?= htmlspecialchars(timeSincePosted($listing->getPostedAt())) ?></td>
                            <td>
                                <span class="badge <?= $listing->isUrgent() ? 'urgent' : 'regular' ?>">
                                    <?= htmlspecialchars(get_class($listing)) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

            <p class="hint">
                Показано <?= count($listings) ?> з <?= $board->count() ?> оголошень.
            </p>

        </section>

        <section class="card summary">

            <h2>Статистика</h2>

            <?php if ($cheapest !== null): ?>
                <p>
                    Найдешевше оголошення (cheapest):
                    <strong><?= htmlspecialchars($cheapest->getInfo()) ?></strong>
                </p>
                <p>
                    Розміщено: <?= htmlspecialchars(timeSincePosted($cheapest->getPostedAt())) ?>
                </p>
            <?php else: ?>
                <p>Оголошень поки немає.</p>
            <?php endif; ?>

        </section>

    </main>

</body>

</html>

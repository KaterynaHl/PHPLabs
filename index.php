<?php

error_reporting(E_ALL);
ini_set('display_errors', '1');

$ads = [
    [
        'title' => 'Продам холодильник',
        'price' => 4000,
        'category' => 'Побутова техніка',
        'isUrgent' => true
    ],
    [
        'title' => 'Продам збірку віршів Сергія Жадана',
        'price' => 300,
        'category' => 'Книги',
        'isUrgent' => false
    ],
    [
        'title' => 'Куплю письмовий стіл',
        'price' => 2500,
        'category' => 'Меблі',
        'isUrgent' => true
    ],
    [
        'title' => 'Продам мікрохвильову піч',
        'price' => 1800,
        'category' => 'Побутова техніка',
        'isUrgent' => false
    ],
    [
        'title' => 'Продам настільну лампу',
        'price' => 650,
        'category' => 'Для дому',
        'isUrgent' => false
    ]
];

function formatAd(array $ad): string
{
    return $ad['title'];
}

$totalPrice = 0;

foreach ($ads as $ad) {
    $totalPrice += $ad['price'];
}

$averagePrice = $totalPrice / count($ads);

?>

<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Дошка оголошень</title>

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

        <table>

            <thead>
                <tr>
                    <th>Оголошення</th>
                    <th>Категорія</th>
                    <th>Ціна</th>
                    <th>Статус</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($ads as $ad): ?>

                    <?php
                    if ($ad['isUrgent']) {
                        $status = 'Терміново';
                    } else {
                        $status = '';
                    }
                    ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars(formatAd($ad)) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($ad['category']) ?>
                        </td>

                        <td>
                            <?= $ad['price'] ?> грн
                        </td>

                        <td>
                            <?php if ($status !== ''): ?>
                                <span class="urgent">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            <?php endif; ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

        <section class="summary">

            <h2>Статистика</h2>

            <p>
                Середня ціна оголошень:
                <strong>
                    <?= number_format($averagePrice, 2, ',', ' ') ?> грн
                </strong>
            </p>

        </section>

    </main>

</body>

</html>

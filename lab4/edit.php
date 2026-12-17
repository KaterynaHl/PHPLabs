<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/ListingRepository.php';

$pdo = require __DIR__ . '/db.php';
$repository = new ListingRepository($pdo);

$id = readId($_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));

if ($id === null) {
    setFlash('error', 'Некоректний ідентифікатор оголошення.');
    redirect('index.php');
}

$listing = $repository->findById($id);

if ($listing === null) {
    setFlash('error', sprintf('Оголошення з ID %d не знайдено.', $id));
    redirect('index.php');
}

$values = [
    'title' => $listing['title'],
    'price' => $listing['price'],
    'category' => $listing['category'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = readListingInput($_POST);
    $errors = validateListing($values);

    if ($errors === []) {
        $repository->updateListing($id, $values['title'], (float) $values['price'], $values['category']);

        setFlash('success', sprintf('Оголошення «%s» оновлено.', $values['title']));
        redirect('index.php');
    }
}

$formAction = 'edit.php';
$formId = $id;
$submitLabel = 'Зберегти зміни';

?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Редагування оголошення — Дошка оголошень</title>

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

            <h2>Редагування оголошення #<?= $id ?></h2>

            <?php if ($errors !== []): ?>
                <div class="notice notice-error" role="alert">
                    <p><strong>Зміни не збережено.</strong> Виправте помилки у формі.</p>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/partials/listing_form.php'; ?>

            <p class="back-link"><a href="index.php">← Повернутися до списку</a></p>

        </section>

    </main>

</body>

</html>

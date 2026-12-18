<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/ListingRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    sendJson(['error' => 'Метод не підтримується. Використовуйте POST.'], 405);
}

$input = readListingInput(readRequestData());
$errors = validateListing($input);

if ($errors !== []) {
    sendJson([
        'error' => 'Оголошення не опубліковано: перевірте дані.',
        'errors' => $errors,
    ], 400);
}

try {
    $pdo = require __DIR__ . '/db.php';
    $repository = new ListingRepository($pdo);

    $id = $repository->addListing($input['title'], (float) $input['price'], $input['category']);
    $listing = $repository->findById($id);
} catch (PDOException $exception) {
    sendJson(['error' => 'Помилка бази даних. Спробуйте пізніше.'], 500);
}

sendJson(normalizeListing($listing), 201);

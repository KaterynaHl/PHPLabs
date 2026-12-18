<?php

declare(strict_types=1);

function listListings(ListingRepository $repository): void
{
    $listings = array_map('normalizeListing', $repository->findAll());

    sendSuccess($listings);
}

function getListing(ListingRepository $repository, mixed $rawId): void
{
    $id = readId($rawId);

    if ($id === null) {
        sendError('Некоректний параметр id: очікується ціле число більше за 0.', 400, [
            'id' => 'Має бути цілим числом більше за 0.',
        ]);
    }

    $listing = $repository->findById($id);

    if ($listing === null) {
        sendError("Оголошення з id {$id} не знайдено.", 404);
    }

    sendSuccess(normalizeListing($listing));
}

function createListing(ListingRepository $repository, ?array $data): void
{
    if ($data === null) {
        sendError('Тіло запиту не є коректним JSON.', 400);
    }

    $errors = validateListing($data);

    if ($errors !== []) {
        sendError('Некоректні дані оголошення.', 400, $errors);
    }

    $id = $repository->addListing(
        readString($data, 'title'),
        (float) str_replace(',', '.', readString($data, 'price')),
        readString($data, 'category')
    );

    header('Location: api.php?resource=listings&id=' . $id);
    sendSuccess(normalizeListing($repository->findById($id)), 201);
}

function listingStats(ListingRepository $repository, ?array $data): void
{
    if ($data === null) {
        sendError('Тіло запиту не є коректним JSON.', 400);
    }

    $category = readString($data, 'category') ?? readString($_GET, 'category');

    if ($category === null || $category === '') {
        sendError('Не вказано категорію.', 400, [
            'category' => 'Поле обовʼязкове.',
        ]);
    }

    if (!in_array($category, CATEGORIES, true)) {
        sendError('Невідома категорія.', 400, [
            'category' => 'Допустимі категорії: ' . implode(', ', CATEGORIES) . '.',
        ]);
    }

    $cheapest = $repository->cheapestInCategory($category);

    if ($cheapest === null) {
        sendError("У категорії «{$category}» немає оголошень.", 404);
    }

    sendSuccess([
        'category' => $category,
        'total' => $repository->countInCategory($category),
        'cheapest' => normalizeListing($cheapest),
    ]);
}

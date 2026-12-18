<?php

declare(strict_types=1);

const CHEAPEST_CACHE_KEY = 'listings_cheapest';
const CHEAPEST_CACHE_TTL = 60;

function listListingsNaive(ListingRepository $repository): void
{
    $listings = [];

    foreach ($repository->findAll() as $row) {
        $cheapestInCategory = $repository->cheapestInCategory($row['category']);

        $listings[] = withCategoryMinimum($row, (float) $cheapestInCategory['price']);
    }

    $cheapest = $repository->cheapest();

    sendSuccess([
        'count' => count($listings),
        'cheapest' => $cheapest === null ? null : normalizeListing($cheapest),
        'listings' => $listings,
    ]);
}

function listListings(ListingRepository $repository, FileCache $cache): void
{
    $minPrices = $repository->minPricesByCategory();

    $listings = [];

    foreach ($repository->findAll() as $row) {
        $listings[] = withCategoryMinimum($row, (float) $minPrices[$row['category']]);
    }

    $cheapest = $cache->remember(CHEAPEST_CACHE_KEY, CHEAPEST_CACHE_TTL, function () use ($repository): ?array {
        $row = $repository->cheapest();

        return $row === null ? null : normalizeListing($row);
    });

    header('X-Cache: ' . ($cache->lastHit() ? 'HIT' : 'MISS'));

    sendSuccess([
        'count' => count($listings),
        'cheapest' => $cheapest,
        'listings' => $listings,
    ]);
}

function withCategoryMinimum(array $row, float $minPrice): array
{
    $listing = normalizeListing($row);

    $listing['cheapest_in_category'] = $minPrice;
    $listing['is_cheapest_in_category'] = $listing['price'] === $minPrice;

    return $listing;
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

function createListing(ListingRepository $repository, FileCache $cache, ?array $data): void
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

    $cache->forget(CHEAPEST_CACHE_KEY);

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

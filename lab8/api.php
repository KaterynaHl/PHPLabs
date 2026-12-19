<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

set_exception_handler(function (Throwable $exception): void {
    logException($exception);

    sendJson(['success' => false, 'error' => 'Помилка сервера. Спробуйте пізніше.'], 500);
});

function sendJson(array $payload, int $status = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function normalizeListing(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'description' => $row['description'],
        'price' => (float) $row['price'],
        'category' => $row['category'],
        'author' => $row['author'],
    ];
}

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;

if ($resource !== 'listings') {
    sendJson(['success' => false, 'error' => 'Невідомий ресурс. Доступний ресурс: listings.'], 404);
}

$repository = new ListingRepository(db());

if ($method === 'GET' && $action === null) {
    if ($id !== null) {
        $listingId = readId($id);

        if ($listingId === null) {
            sendJson(['success' => false, 'error' => 'Некоректний параметр id.', 'fields' => ['id' => 'Має бути цілим числом більше за 0.']], 400);
        }

        $listing = $repository->findById($listingId);

        if ($listing === null) {
            sendJson(['success' => false, 'error' => "Оголошення з id {$listingId} не знайдено."], 404);
        }

        sendJson(['success' => true, 'data' => normalizeListing($listing)]);
    }

    $category = $_GET['category'] ?? '';
    $category = is_string($category) ? trim($category) : '';

    $rows = $category === '' ? $repository->findAll() : $repository->findByCategory($category);

    sendJson(['success' => true, 'data' => array_map('normalizeListing', $rows)]);
}

if ($method === 'POST' && $action === 'stats') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (!str_contains($contentType, 'application/json')) {
        sendJson(['success' => false, 'error' => 'Очікується тіло запиту у форматі JSON (Content-Type: application/json).'], 415);
    }

    $data = json_decode((string) file_get_contents('php://input'), true);
    $category = is_array($data) && is_string($data['category'] ?? null) ? trim($data['category']) : '';

    if (!in_array($category, CATEGORIES, true)) {
        sendJson(['success' => false, 'error' => 'Невідома або не вказана категорія.', 'fields' => ['category' => 'Допустимі категорії: ' . implode(', ', CATEGORIES) . '.']], 400);
    }

    $cheapest = $repository->cheapestInCategory($category);

    if ($cheapest === null) {
        sendJson(['success' => false, 'error' => "У категорії «{$category}» немає оголошень."], 404);
    }

    sendJson(['success' => true, 'data' => [
        'category' => $category,
        'total' => $repository->countInCategory($category),
        'cheapest' => normalizeListing($cheapest),
    ]]);
}

if ($method === 'POST') {
    header('Allow: GET');
    sendJson(['success' => false, 'error' => 'Створення та зміна оголошень доступні лише через форми сайту з CSRF-токеном.'], 405);
}

header('Allow: GET, POST');
sendJson(['success' => false, 'error' => "Метод {$method} не підтримується."], 405);

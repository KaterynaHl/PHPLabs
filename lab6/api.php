<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/handlers.php';
require_once __DIR__ . '/classes/ListingRepository.php';

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;
$id = $_GET['id'] ?? null;
$action = $_GET['action'] ?? null;

if ($resource !== 'listings') {
    sendError('Невідомий ресурс. Доступний ресурс: listings.', 404);
}

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    sendError("Метод {$method} не підтримується для ресурсу listings. Дозволено: GET, POST.", 405);
}

if ($method === 'POST' && $id !== null) {
    header('Allow: GET');
    sendError('POST не підтримується для окремого оголошення. Використовуйте resource=listings без id.', 405);
}

if ($action !== null && $action !== 'stats') {
    sendError('Невідома дія. Доступна дія: stats.', 400, [
        'action' => 'Допустиме значення: stats.',
    ]);
}

if ($action === 'stats' && $method !== 'POST') {
    header('Allow: POST');
    sendError('Дія stats виконується лише методом POST.', 405);
}

try {
    $pdo = require __DIR__ . '/db.php';
    $repository = new ListingRepository($pdo);

    match (true) {
        $method === 'GET' && $id === null => listListings($repository),
        $method === 'GET' => getListing($repository, $id),
        $action === 'stats' => listingStats($repository, readRequestData()),
        default => createListing($repository, readRequestData()),
    };
} catch (PDOException $exception) {
    sendError('Помилка бази даних. Спробуйте пізніше.', 500);
}

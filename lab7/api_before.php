<?php

declare(strict_types=1);

define('REQUEST_START', microtime(true));

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/handlers.php';
require_once __DIR__ . '/classes/ListingRepository.php';

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;

if ($resource !== 'listings') {
    sendError('Невідомий ресурс. Доступний ресурс: listings.', 404);
}

if ($method !== 'GET') {
    header('Allow: GET');
    sendError('Базова версія підтримує лише GET-список. Повне API — у файлі api.php.', 405);
}

try {
    $pdo = require __DIR__ . '/db.php';

    listListingsNaive(new ListingRepository($pdo));
} catch (PDOException $exception) {
    sendError('Помилка бази даних. Спробуйте пізніше.', 500);
}

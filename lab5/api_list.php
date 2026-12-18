<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/ListingRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    sendJson(['error' => 'Метод не підтримується. Використовуйте GET.'], 405);
}

$query = $_GET['q'] ?? '';
$query = is_string($query) ? trim($query) : '';

if (mb_strlen($query) > 50) {
    sendJson(['error' => 'Пошуковий запит задовгий (максимум 50 символів).'], 400);
}

try {
    $pdo = require __DIR__ . '/db.php';
    $repository = new ListingRepository($pdo);

    $rows = $query === ''
        ? $repository->findAll()
        : $repository->searchByCategory($query);
} catch (PDOException $exception) {
    sendJson(['error' => 'Помилка бази даних. Спробуйте пізніше.'], 500);
}

sendJson(array_map('normalizeListing', $rows));

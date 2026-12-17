<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

session_start();

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/classes/ListingRepository.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$id = readId($_POST['id'] ?? null);

if ($id === null) {
    setFlash('error', 'Некоректний ідентифікатор оголошення.');
    redirect('index.php');
}

$pdo = require __DIR__ . '/db.php';
$repository = new ListingRepository($pdo);

$listing = $repository->findById($id);

if ($listing === null) {
    setFlash('error', sprintf('Оголошення з ID %d не знайдено.', $id));
    redirect('index.php');
}

$repository->deleteListing($id);

setFlash('success', sprintf('Оголошення «%s» видалено.', $listing['title']));

redirect('index.php');

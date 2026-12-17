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

$input = readListingInput($_POST);
$errors = validateListing($input);

if ($errors !== []) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old_input'] = $input;

    redirect('index.php#add-form');
}

$pdo = require __DIR__ . '/db.php';
$repository = new ListingRepository($pdo);

$id = $repository->addListing($input['title'], (float) $input['price'], $input['category']);

setFlash('success', sprintf('Оголошення «%s» додано (ID %d).', $input['title'], $id));

redirect('index.php');

<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

requirePost();
verifyCsrf();
$user = requireLogin();

$input = readListingInput($_POST);
$errors = validateListing($input);

if ($errors !== []) {
    $_SESSION['form_errors'] = $errors;
    $_SESSION['old_input'] = $input;

    redirect('index.php#add-form');
}

$repository = new ListingRepository(db());

$id = $repository->addListing(
    $user['id'],
    $input['title'],
    $input['description'],
    (float) $input['price'],
    $input['category']
);

setFlash('success', sprintf('Оголошення «%s» опубліковано (ID %d).', $input['title'], $id));

redirect('index.php');

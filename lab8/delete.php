<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

requirePost();
verifyCsrf();
$user = requireLogin();

$id = readId($_POST['id'] ?? null);

if ($id === null) {
    renderStatusPage(400, 'Некоректний запит', 'Некоректний ідентифікатор оголошення.');
}

$repository = new ListingRepository(db());
$listing = $repository->findById($id);

if ($listing === null) {
    renderStatusPage(404, 'Не знайдено', sprintf('Оголошення з ID %d не знайдено.', $id));
}

requireOwner($listing, $user);

$repository->deleteListing($id, $user['id']);

setFlash('success', sprintf('Оголошення «%s» видалено.', $listing['title']));

redirect('index.php');

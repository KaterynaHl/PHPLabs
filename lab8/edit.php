<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($isPost) {
    verifyCsrf();
}

$user = requireLogin();
$repository = new ListingRepository(db());

$id = readId($isPost ? ($_POST['id'] ?? null) : ($_GET['id'] ?? null));

if ($id === null) {
    renderStatusPage(400, 'Некоректний запит', 'Некоректний ідентифікатор оголошення.');
}

$listing = $repository->findById($id);

if ($listing === null) {
    renderStatusPage(404, 'Не знайдено', sprintf('Оголошення з ID %d не знайдено.', $id));
}

requireOwner($listing, $user);

$values = [
    'title' => $listing['title'],
    'description' => $listing['description'],
    'price' => $listing['price'],
    'category' => $listing['category'],
];
$errors = [];

if ($isPost) {
    $values = readListingInput($_POST);
    $errors = validateListing($values);

    if ($errors === []) {
        $repository->updateListing(
            $id,
            $user['id'],
            $values['title'],
            $values['description'],
            (float) $values['price'],
            $values['category']
        );

        setFlash('success', sprintf('Оголошення «%s» оновлено.', $values['title']));
        redirect('index.php');
    }
}

$formAction = 'edit.php';
$formId = $id;
$submitLabel = 'Зберегти зміни';
$pageTitle = 'Редагування оголошення';

?>
<?php require __DIR__ . '/partials/header.php'; ?>

        <section class="card">

            <h2>Редагування оголошення #<?= $id ?></h2>

            <?php if ($errors !== []): ?>
                <div class="notice notice-error" role="alert">
                    <p><strong>Зміни не збережено.</strong> Виправте помилки у формі.</p>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/partials/listing_form.php'; ?>

            <p class="back-link"><a href="index.php">← Повернутися до списку</a></p>

        </section>

<?php require __DIR__ . '/partials/footer.php'; ?>

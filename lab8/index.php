<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$repository = new ListingRepository(db());

$selectedCategory = $_GET['category'] ?? '';

if (!is_string($selectedCategory)) {
    $selectedCategory = '';
}

$listings = $selectedCategory === ''
    ? $repository->findAll()
    : $repository->findByCategory($selectedCategory);

$cheapest = $repository->cheapest();
$user = currentUser();

$errors = $_SESSION['form_errors'] ?? [];
$values = $_SESSION['old_input'] ?? ['title' => '', 'description' => '', 'price' => '', 'category' => ''];
unset($_SESSION['form_errors'], $_SESSION['old_input']);

$formAction = 'add.php';
$submitLabel = 'Опублікувати';
$pageTitle = 'Оголошення';

?>
<?php require __DIR__ . '/partials/header.php'; ?>

        <section class="card">

            <div class="list-header">
                <h2>Оголошення</h2>

                <form class="filter" method="get" action="index.php">
                    <label for="filter-category">Категорія:</label>
                    <select id="filter-category" name="category">
                        <option value="">Усі категорії</option>
                        <?php foreach (CATEGORIES as $category): ?>
                            <option
                                value="<?= e($category) ?>"
                                <?= $category === $selectedCategory ? 'selected' : '' ?>
                            ><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Показати</button>
                </form>
            </div>

            <?php if ($listings === []): ?>
                <p class="empty">Оголошень не знайдено.</p>
            <?php else: ?>
                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Оголошення</th>
                            <th>Категорія</th>
                            <th>Ціна</th>
                            <th>Автор</th>
                            <th>Дії</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($listings as $listing): ?>
                            <tr>
                                <td><?= (int) $listing['id'] ?></td>
                                <td>
                                    <strong><?= e($listing['title']) ?></strong>
                                    <?php if ($listing['description'] !== ''): ?>
                                        <p class="description"><?= nl2br(e($listing['description'])) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($listing['category']) ?></td>
                                <td class="nowrap"><?= e(formatPrice((float) $listing['price'])) ?></td>
                                <td><?= e($listing['author']) ?></td>
                                <td>
                                    <?php if ($user !== null && (int) $listing['user_id'] === $user['id']): ?>
                                        <div class="actions">
                                            <a class="button button-secondary" href="edit.php?id=<?= (int) $listing['id'] ?>">Редагувати</a>

                                            <form
                                                class="delete-form"
                                                method="post"
                                                action="delete.php"
                                                data-title="<?= e($listing['title']) ?>"
                                            >
                                                <?= csrfField() ?>
                                                <input type="hidden" name="id" value="<?= (int) $listing['id'] ?>">
                                                <button type="submit" class="button-danger">Видалити</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            <?php endif; ?>

            <p class="hint">Знайдено оголошень: <?= count($listings) ?></p>

        </section>

        <section class="card summary">

            <h2>Найдешевше оголошення</h2>

            <?php if ($cheapest !== null): ?>
                <p>
                    <strong><?= e($cheapest['title']) ?></strong>
                    — <?= e($cheapest['category']) ?>,
                    <?= e(formatPrice((float) $cheapest['price'])) ?>
                </p>
            <?php else: ?>
                <p>Оголошень поки немає.</p>
            <?php endif; ?>

        </section>

        <section class="card" id="add-form">

            <h2>Нове оголошення</h2>

            <?php if ($user === null): ?>
                <p>Щоб опублікувати оголошення, <a href="login.php">увійдіть</a>.</p>
            <?php else: ?>
                <?php if ($errors !== []): ?>
                    <div class="notice notice-error" role="alert">
                        <p><strong>Оголошення не опубліковано.</strong> Виправте помилки у формі.</p>
                    </div>
                <?php endif; ?>

                <?php require __DIR__ . '/partials/listing_form.php'; ?>
            <?php endif; ?>

        </section>

<?php require __DIR__ . '/partials/footer.php'; ?>

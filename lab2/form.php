<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

require_once __DIR__ . '/data.php';

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function formatPrice(float $price): string
{
    $decimals = floor($price) === $price ? 0 : 2;

    return number_format($price, $decimals, ',', ' ') . ' грн';
}

function normalizePhone(string $phone): string
{
    return preg_replace('/[\s()\-]/u', '', $phone) ?? '';
}

function normalizePrice(string $price): string
{
    return str_replace(',', '.', $price);
}

function validateAd(array $input, array $categories): array
{
    $errors = [];

    $titleLength = mb_strlen($input['title']);

    if ($input['title'] === '') {
        $errors['title'] = 'Назва оголошення обовʼязкова.';
    } elseif ($titleLength < 3 || $titleLength > 100) {
        $errors['title'] = 'Назва має містити від 3 до 100 символів.';
    }

    $price = normalizePrice($input['price']);

    if ($price === '') {
        $errors['price'] = 'Вкажіть ціну.';
    } elseif (!is_numeric($price) || !is_finite((float) $price)) {
        $errors['price'] = 'Ціна має бути числом.';
    } elseif ((float) $price < 0) {
        $errors['price'] = 'Ціна не може бути меншою за 0.';
    }

    if ($input['category'] === '') {
        $errors['category'] = 'Оберіть категорію.';
    } elseif (!in_array($input['category'], $categories, true)) {
        $errors['category'] = 'Такої категорії немає у списку.';
    }

    if ($input['phone'] === '') {
        $errors['phone'] = 'Вкажіть номер телефону.';
    } elseif (preg_match('/^(\+38)?0\d{9}$/', normalizePhone($input['phone'])) !== 1) {
        $errors['phone'] = 'Телефон має бути у форматі +380XXXXXXXXX або 0XXXXXXXXX.';
    }

    return $errors;
}

$fields = ['title', 'price', 'category', 'phone'];
$values = array_fill_keys($fields, '');
$errors = [];
$acceptedAd = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $raw = $_POST[$field] ?? '';
        $values[$field] = is_string($raw) ? trim($raw) : '';
    }

    $errors = validateAd($values, $categories);

    if ($errors === []) {
        $phone = normalizePhone($values['phone']);

        $acceptedAd = [
            'title' => $values['title'],
            'price' => (float) normalizePrice($values['price']),
            'category' => $values['category'],
            'phone' => str_starts_with($phone, '+38') ? $phone : '+38' . $phone,
            'isUrgent' => false,
            'isNew' => true,
        ];

        $ads[] = $acceptedAd;
        $values = array_fill_keys($fields, '');
    }
}

?>
<!DOCTYPE html>
<html lang="uk">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Нове оголошення — Дошка оголошень</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Unbounded:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">

    <script src="script.js" defer></script>
</head>

<body>

    <main class="container">

        <h1>Дошка оголошень</h1>

        <section class="card">

            <h2>Нове оголошення</h2>

            <?php if ($acceptedAd !== null): ?>
                <div class="notice notice-success" role="status">
                    <p><strong>Оголошення прийнято!</strong></p>
                    <ul>
                        <li>Назва: <?= e($acceptedAd['title']) ?></li>
                        <li>Ціна: <?= e(formatPrice($acceptedAd['price'])) ?></li>
                        <li>Категорія: <?= e($acceptedAd['category']) ?></li>
                        <li>Телефон: <?= e($acceptedAd['phone']) ?></li>
                    </ul>
                </div>
            <?php elseif ($errors !== []): ?>
                <div class="notice notice-error" role="alert">
                    <p><strong>Оголошення не опубліковано.</strong> Виправте помилки у формі.</p>
                </div>
            <?php endif; ?>

            <form id="adForm" method="post" action="form.php">

                <div class="field">
                    <label for="title">Назва оголошення</label>
                    <input
                        type="text"
                        id="title"
                        name="title"
                        value="<?= e($values['title']) ?>"
                        required
                        minlength="3"
                        maxlength="100"
                        placeholder="Наприклад, Продам велосипед"
                        <?= isset($errors['title']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="field-error" id="title-error"><?= e($errors['title'] ?? '') ?></p>
                </div>

                <div class="field">
                    <label for="price">Ціна, грн</label>
                    <input
                        type="number"
                        id="price"
                        name="price"
                        value="<?= e($values['price']) ?>"
                        required
                        min="0"
                        step="0.01"
                        placeholder="0"
                        <?= isset($errors['price']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="field-error" id="price-error"><?= e($errors['price'] ?? '') ?></p>
                </div>

                <div class="field">
                    <label for="category">Категорія</label>
                    <select
                        id="category"
                        name="category"
                        required
                        <?= isset($errors['category']) ? 'aria-invalid="true"' : '' ?>
                    >
                        <option value="" <?= $values['category'] === '' ? 'selected' : '' ?> disabled>Оберіть категорію</option>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= e($category) ?>"
                                <?= $values['category'] === $category ? 'selected' : '' ?>
                            ><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field-error" id="category-error"><?= e($errors['category'] ?? '') ?></p>
                </div>

                <div class="field">
                    <label for="phone">Телефон</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        value="<?= e($values['phone']) ?>"
                        required
                        pattern="\+?[0-9\s\(\)\-]{10,18}"
                        placeholder="+380 67 123 45 67"
                        <?= isset($errors['phone']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <p class="field-error" id="phone-error"><?= e($errors['phone'] ?? '') ?></p>
                </div>

                <button type="submit">Опублікувати</button>

            </form>

        </section>

        <section class="card">

            <div class="list-header">
                <h2>Оголошення</h2>

                <label class="filter">
                    Категорія:
                    <select id="categoryFilter">
                        <option value="">Усі категорії</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category) ?>"><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <table id="adsTable">

                <thead>
                    <tr>
                        <th>Оголошення</th>
                        <th>Категорія</th>
                        <th>Ціна</th>
                        <th>Телефон</th>
                        <th>Статус</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($ads as $ad): ?>
                        <tr data-category="<?= e($ad['category']) ?>">
                            <td><?= e($ad['title']) ?></td>
                            <td><?= e($ad['category']) ?></td>
                            <td><?= e(formatPrice($ad['price'])) ?></td>
                            <td><?= e($ad['phone']) ?></td>
                            <td>
                                <?php if ($ad['isNew']): ?>
                                    <span class="badge badge-new">Нове</span>
                                <?php endif; ?>
                                <?php if ($ad['isUrgent']): ?>
                                    <span class="badge urgent">Терміново</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>

            <p id="emptyMessage" class="empty" hidden>У цій категорії оголошень немає.</p>

        </section>

    </main>

</body>

</html>

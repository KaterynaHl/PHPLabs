<?php

declare(strict_types=1);

const CATEGORIES = [
    'Побутова техніка',
    'Книги',
    'Меблі',
    'Для дому',
    'Електроніка',
];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function formatPrice(float $price): string
{
    $decimals = floor($price) === $price ? 0 : 2;

    return number_format($price, $decimals, ',', ' ') . ' грн';
}

function redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function takeFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

function logException(Throwable $exception): void
{
    error_log(sprintf(
        '%s: %s у %s:%d',
        get_class($exception),
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));
}

function renderStatusPage(int $status, string $title, string $message): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($status);

    require __DIR__ . '/../partials/status.php';
    exit;
}

function readListingInput(array $source): array
{
    $input = [];

    foreach (['title', 'description', 'price', 'category'] as $field) {
        $value = $source[$field] ?? '';
        $input[$field] = is_string($value) ? trim($value) : '';
    }

    $input['price'] = str_replace(',', '.', $input['price']);

    return $input;
}

function validateListing(array $input): array
{
    $errors = [];

    $titleLength = mb_strlen($input['title']);

    if ($input['title'] === '') {
        $errors['title'] = 'Назва оголошення обовʼязкова.';
    } elseif ($titleLength < 3 || $titleLength > 100) {
        $errors['title'] = 'Назва має містити від 3 до 100 символів.';
    }

    if (mb_strlen($input['description']) > 1000) {
        $errors['description'] = 'Опис може містити не більше 1000 символів.';
    }

    if ($input['price'] === '') {
        $errors['price'] = 'Вкажіть ціну.';
    } elseif (!is_numeric($input['price']) || !is_finite((float) $input['price'])) {
        $errors['price'] = 'Ціна має бути числом.';
    } elseif ((float) $input['price'] < 0) {
        $errors['price'] = 'Ціна не може бути меншою за 0.';
    } elseif ((float) $input['price'] > 99999999.99) {
        $errors['price'] = 'Ціна завелика.';
    }

    if ($input['category'] === '') {
        $errors['category'] = 'Оберіть категорію.';
    } elseif (!in_array($input['category'], CATEGORIES, true)) {
        $errors['category'] = 'Такої категорії немає у списку.';
    }

    return $errors;
}

function readId(mixed $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? null : $id;
}

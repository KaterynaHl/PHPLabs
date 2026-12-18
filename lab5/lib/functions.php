<?php

declare(strict_types=1);

const CATEGORIES = [
    'Побутова техніка',
    'Книги',
    'Меблі',
    'Для дому',
    'Електроніка',
];

function sendJson(mixed $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function normalizeListing(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'price' => (float) $row['price'],
        'category' => $row['category'],
    ];
}

function readRequestData(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (str_contains($contentType, 'application/json')) {
        $data = json_decode((string) file_get_contents('php://input'), true);

        return is_array($data) ? $data : [];
    }

    return $_POST;
}

function readListingInput(array $source): array
{
    $input = [];

    foreach (['title', 'price', 'category'] as $field) {
        $value = $source[$field] ?? '';

        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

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

<?php

declare(strict_types=1);

require_once __DIR__ . '/../classes/QueryCounter.php';

const CATEGORIES = [
    'Побутова техніка',
    'Книги',
    'Меблі',
    'Для дому',
    'Електроніка',
];

const REQUIRED_FIELDS = ['title', 'price', 'category'];

function sendJson(array $payload, int $status): void
{
    http_response_code($status);

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

    sendProfileHeaders();

    echo $body;
    exit;
}

function sendProfileHeaders(): void
{
    $elapsedMs = (microtime(true) - REQUEST_START) * 1000;
    $peakMemoryMb = memory_get_peak_usage(true) / 1024 / 1024;
    $queries = QueryCounter::count();

    header(sprintf('X-Execution-Time-Ms: %.2f', $elapsedMs));
    header(sprintf('X-Memory-Peak-MB: %.2f', $peakMemoryMb));
    header('X-Query-Count: ' . $queries);

    error_log(sprintf(
        '%s %s | час: %.2f мс | памʼять: %.2f МБ | SQL-запитів: %d',
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
        $elapsedMs,
        $peakMemoryMb,
        $queries
    ));
}

function sendSuccess(mixed $data, int $status = 200): void
{
    sendJson([
        'success' => true,
        'data' => $data,
    ], $status);
}

function sendError(string $message, int $status, array $fields = []): void
{
    $payload = [
        'success' => false,
        'error' => $message,
    ];

    if ($fields !== []) {
        $payload['fields'] = $fields;
    }

    sendJson($payload, $status);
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

function readRequestData(): ?array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (!str_contains($contentType, 'application/json')) {
        return $_POST;
    }

    $body = (string) file_get_contents('php://input');

    if (trim($body) === '') {
        return [];
    }

    $data = json_decode($body, true);

    return is_array($data) ? $data : null;
}

function readString(array $source, string $field): ?string
{
    if (!array_key_exists($field, $source) || $source[$field] === null) {
        return null;
    }

    $value = $source[$field];

    if (is_int($value) || is_float($value)) {
        return (string) $value;
    }

    return is_string($value) ? trim($value) : '';
}

function validateListing(array $data): array
{
    $errors = [];

    foreach (REQUIRED_FIELDS as $field) {
        $value = readString($data, $field);

        if ($value === null || $value === '') {
            $errors[$field] = 'Поле обовʼязкове.';
        }
    }

    $title = readString($data, 'title');

    if (!isset($errors['title'])) {
        $titleLength = mb_strlen($title);

        if ($titleLength < 3 || $titleLength > 100) {
            $errors['title'] = 'Назва має містити від 3 до 100 символів.';
        }
    }

    $price = str_replace(',', '.', (string) readString($data, 'price'));

    if (!isset($errors['price'])) {
        if (!is_numeric($price) || !is_finite((float) $price)) {
            $errors['price'] = 'Ціна має бути числом.';
        } elseif ((float) $price < 0) {
            $errors['price'] = 'Ціна не може бути меншою за 0.';
        } elseif ((float) $price > 99999999.99) {
            $errors['price'] = 'Ціна завелика.';
        }
    }

    $category = readString($data, 'category');

    if (!isset($errors['category']) && !in_array($category, CATEGORIES, true)) {
        $errors['category'] = 'Допустимі категорії: ' . implode(', ', CATEGORIES) . '.';
    }

    return $errors;
}

function readId(mixed $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? null : $id;
}

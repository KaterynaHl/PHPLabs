<?php

declare(strict_types=1);

$host = 'localhost';
$dbName = 'practicum4';
$user = 'root';
$password = '';

$dsn = "mysql:host={$host};dbname={$dbName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    http_response_code(500);
    exit('Не вдалося підключитися до бази даних: ' . htmlspecialchars($exception->getMessage()));
}

return $pdo;

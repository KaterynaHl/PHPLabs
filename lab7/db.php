<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/CountingPDO.php';

$host = 'localhost';
$dbName = 'practicum7';
$user = 'root';
$password = '';

$dsn = "mysql:host={$host};dbname={$dbName};charset=utf8mb4";

$pdo = new CountingPDO($dsn, $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

return $pdo;

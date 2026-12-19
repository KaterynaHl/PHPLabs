<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

ob_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/classes/ListingRepository.php';
require_once __DIR__ . '/classes/UserRepository.php';

set_exception_handler(function (Throwable $exception): void {
    logException($exception);

    renderStatusPage(500, 'Сталася помилка', 'Не вдалося виконати запит. Спробуйте пізніше.');
});

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = require __DIR__ . '/db.php';
    }

    return $pdo;
}

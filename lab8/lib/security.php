<?php

declare(strict_types=1);

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $expected = $_SESSION['csrf_token'] ?? '';
    $sent = $_POST['csrf_token'] ?? '';

    if (!is_string($sent) || $expected === '' || !hash_equals($expected, $sent)) {
        error_log(sprintf(
            'CSRF: відхилено %s %s з %s',
            $_SERVER['REQUEST_METHOD'],
            $_SERVER['REQUEST_URI'],
            $_SERVER['HTTP_REFERER'] ?? 'невідомого джерела'
        ));

        renderStatusPage(403, 'Доступ заборонено', 'Недійсний CSRF-токен. Оновіть сторінку і спробуйте ще раз.');
    }
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        renderStatusPage(405, 'Метод не підтримується', 'Ця дія виконується лише через форму (POST).');
    }
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): array
{
    $user = currentUser();

    if ($user === null) {
        setFlash('error', 'Щоб змінювати оголошення, увійдіть в обліковий запис.');
        redirect('login.php');
    }

    return $user;
}

function requireOwner(array $listing, array $user): void
{
    if ((int) $listing['user_id'] !== (int) $user['id']) {
        error_log(sprintf(
            'Доступ: користувач %s намагався змінити чуже оголошення #%d',
            $user['username'],
            $listing['id']
        ));

        renderStatusPage(403, 'Доступ заборонено', 'Можна змінювати та видаляти лише власні оголошення.');
    }
}

function signIn(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => $user['username'],
    ];
}

function signOut(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

<?php

declare(strict_types=1);

function formatPrice(float $price): string
{
    $decimals = floor($price) === $price ? 0 : 2;

    return number_format($price, $decimals, ',', ' ') . ' грн';
}

function pluralizeUk(int $number, string $one, string $few, string $many): string
{
    $lastTwoDigits = $number % 100;
    $lastDigit = $number % 10;

    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 14) {
        return $many;
    }

    if ($lastDigit === 1) {
        return $one;
    }

    if ($lastDigit >= 2 && $lastDigit <= 4) {
        return $few;
    }

    return $many;
}

function timeSincePosted(DateTimeInterface $postedAt, ?DateTimeInterface $now = null): string
{
    $now ??= new DateTimeImmutable();
    $seconds = $now->getTimestamp() - $postedAt->getTimestamp();

    if ($seconds < 60) {
        return 'щойно';
    }

    $minutes = intdiv($seconds, 60);

    if ($minutes < 60) {
        return $minutes . ' ' . pluralizeUk($minutes, 'хвилину', 'хвилини', 'хвилин') . ' тому';
    }

    $hours = intdiv($minutes, 60);

    if ($hours < 24) {
        return $hours . ' ' . pluralizeUk($hours, 'годину', 'години', 'годин') . ' тому';
    }

    $days = intdiv($hours, 24);

    if ($days < 30) {
        return $days . ' ' . pluralizeUk($days, 'день', 'дні', 'днів') . ' тому';
    }

    return $postedAt->format('d.m.Y');
}

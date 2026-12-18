<?php

declare(strict_types=1);

class QueryCounter
{
    private static int $count = 0;

    public static function increment(): void
    {
        self::$count++;
    }

    public static function count(): int
    {
        return self::$count;
    }
}

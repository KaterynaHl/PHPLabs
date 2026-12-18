<?php

declare(strict_types=1);

require_once __DIR__ . '/QueryCounter.php';

class CountingStatement extends PDOStatement
{
    protected function __construct()
    {
    }

    public function execute(?array $params = null): bool
    {
        QueryCounter::increment();

        return parent::execute($params);
    }
}

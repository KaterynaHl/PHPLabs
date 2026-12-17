<?php

declare(strict_types=1);

require_once __DIR__ . '/Listing.php';

class UrgentListing extends Listing
{
    private string $urgencyReason;

    public function __construct(
        string $title,
        float $price,
        string $category,
        string $urgencyReason,
        ?DateTimeImmutable $postedAt = null
    ) {
        parent::__construct($title, $price, $category, $postedAt);

        $this->urgencyReason = trim($urgencyReason);
    }

    public function getUrgencyReason(): string
    {
        return $this->urgencyReason;
    }

    public function isUrgent(): bool
    {
        return true;
    }

    public function getInfo(): string
    {
        $info = parent::getInfo() . ' [ТЕРМІНОВО]';

        if ($this->urgencyReason !== '') {
            $info .= ' Причина: ' . $this->urgencyReason;
        }

        return $info;
    }
}

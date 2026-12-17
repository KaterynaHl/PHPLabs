<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/functions.php';

class Listing
{
    protected string $title;
    protected float $price;
    protected string $category;
    protected DateTimeImmutable $postedAt;

    public function __construct(
        string $title,
        float $price,
        string $category,
        ?DateTimeImmutable $postedAt = null
    ) {
        if (trim($title) === '') {
            throw new InvalidArgumentException('Назва оголошення не може бути порожньою.');
        }

        if ($price < 0) {
            throw new InvalidArgumentException('Ціна не може бути відʼємною.');
        }

        $this->title = trim($title);
        $this->price = $price;
        $this->category = $category;
        $this->postedAt = $postedAt ?? new DateTimeImmutable();
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getPrice(): float
    {
        return $this->price;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function getPostedAt(): DateTimeImmutable
    {
        return $this->postedAt;
    }

    public function isUrgent(): bool
    {
        return false;
    }

    public function getInfo(): string
    {
        return sprintf(
            '%s — %s, %s',
            $this->title,
            $this->category,
            formatPrice($this->price)
        );
    }
}

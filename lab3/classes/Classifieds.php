<?php

declare(strict_types=1);

require_once __DIR__ . '/Listing.php';

class Classifieds
{
    private array $listings = [];

    public function addListing(Listing $listing): void
    {
        $this->listings[] = $listing;
    }

    public function getAll(): array
    {
        return $this->listings;
    }

    public function count(): int
    {
        return count($this->listings);
    }

    public function findByCategory(string $category): array
    {
        return array_values(array_filter(
            $this->listings,
            fn (Listing $listing): bool => $listing->getCategory() === $category
        ));
    }

    public function cheapest(): ?Listing
    {
        $cheapest = null;

        foreach ($this->listings as $listing) {
            if ($cheapest === null || $listing->getPrice() < $cheapest->getPrice()) {
                $cheapest = $listing;
            }
        }

        return $cheapest;
    }

    public function getCategories(): array
    {
        $categories = array_unique(array_map(
            fn (Listing $listing): string => $listing->getCategory(),
            $this->listings
        ));

        sort($categories);

        return $categories;
    }
}

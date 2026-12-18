<?php

declare(strict_types=1);

class ListingRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll(): array
    {
        return $this->pdo
            ->query('SELECT id, title, price, category FROM listings ORDER BY id')
            ->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, title, price, category FROM listings WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $listing = $stmt->fetch();

        return $listing === false ? null : $listing;
    }

    public function addListing(string $title, float $price, string $category): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO listings (title, price, category) VALUES (:title, :price, :category)'
        );

        $stmt->execute([
            ':title' => $title,
            ':price' => $price,
            ':category' => $category,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function cheapestInCategory(string $category): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, title, price, category FROM listings
             WHERE category = :category
             ORDER BY price ASC, id ASC
             LIMIT 1'
        );
        $stmt->execute([':category' => $category]);

        $listing = $stmt->fetch();

        return $listing === false ? null : $listing;
    }

    public function countInCategory(string $category): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM listings WHERE category = :category');
        $stmt->execute([':category' => $category]);

        return (int) $stmt->fetchColumn();
    }

    public function minPricesByCategory(): array
    {
        return $this->pdo
            ->query('SELECT category, MIN(price) AS min_price FROM listings GROUP BY category')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function cheapest(): ?array
    {
        $listing = $this->pdo
            ->query('SELECT id, title, price, category FROM listings ORDER BY price ASC, id ASC LIMIT 1')
            ->fetch();

        return $listing === false ? null : $listing;
    }
}

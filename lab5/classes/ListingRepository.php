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

    public function searchByCategory(string $query): array
    {
        $pattern = '%' . addcslashes($query, '\\%_') . '%';

        $stmt = $this->pdo->prepare(
            'SELECT id, title, price, category FROM listings WHERE category LIKE :pattern ORDER BY id'
        );
        $stmt->execute([':pattern' => $pattern]);

        return $stmt->fetchAll();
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
}

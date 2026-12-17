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
            ->query('SELECT * FROM listings ORDER BY id')
            ->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM listings WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $listing = $stmt->fetch();

        return $listing === false ? null : $listing;
    }

    public function findByCategory(string $category): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM listings WHERE category = :category ORDER BY id');
        $stmt->execute([':category' => $category]);

        return $stmt->fetchAll();
    }

    public function cheapest(): ?array
    {
        $listing = $this->pdo
            ->query('SELECT * FROM listings ORDER BY price ASC LIMIT 1')
            ->fetch();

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

    public function updateListing(int $id, string $title, float $price, string $category): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE listings SET title = :title, price = :price, category = :category WHERE id = :id'
        );

        $stmt->execute([
            ':id' => $id,
            ':title' => $title,
            ':price' => $price,
            ':category' => $category,
        ]);

        return $stmt->rowCount();
    }

    public function deleteListing(int $id): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM listings WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount();
    }
}

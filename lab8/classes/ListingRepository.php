<?php

declare(strict_types=1);

class ListingRepository
{
    private const SELECT_LISTING = 'SELECT l.id, l.user_id, l.title, l.description, l.price, l.category, u.username AS author
        FROM listings l
        JOIN users u ON u.id = l.user_id';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll(): array
    {
        return $this->pdo
            ->query(self::SELECT_LISTING . ' ORDER BY l.id')
            ->fetchAll();
    }

    public function findByCategory(string $category): array
    {
        $stmt = $this->pdo->prepare(self::SELECT_LISTING . ' WHERE l.category = :category ORDER BY l.id');
        $stmt->execute([':category' => $category]);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(self::SELECT_LISTING . ' WHERE l.id = :id');
        $stmt->execute([':id' => $id]);

        $listing = $stmt->fetch();

        return $listing === false ? null : $listing;
    }

    public function cheapest(): ?array
    {
        $listing = $this->pdo
            ->query(self::SELECT_LISTING . ' ORDER BY l.price ASC, l.id ASC LIMIT 1')
            ->fetch();

        return $listing === false ? null : $listing;
    }

    public function cheapestInCategory(string $category): ?array
    {
        $stmt = $this->pdo->prepare(
            self::SELECT_LISTING . ' WHERE l.category = :category ORDER BY l.price ASC, l.id ASC LIMIT 1'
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

    public function addListing(int $userId, string $title, string $description, float $price, string $category): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO listings (user_id, title, description, price, category)
             VALUES (:user_id, :title, :description, :price, :category)'
        );

        $stmt->execute([
            ':user_id' => $userId,
            ':title' => $title,
            ':description' => $description,
            ':price' => $price,
            ':category' => $category,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateListing(int $id, int $userId, string $title, string $description, float $price, string $category): int
    {
        $stmt = $this->pdo->prepare(
            'UPDATE listings
             SET title = :title, description = :description, price = :price, category = :category
             WHERE id = :id AND user_id = :user_id'
        );

        $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId,
            ':title' => $title,
            ':description' => $description,
            ':price' => $price,
            ':category' => $category,
        ]);

        return $stmt->rowCount();
    }

    public function deleteListing(int $id, int $userId): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM listings WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            ':id' => $id,
            ':user_id' => $userId,
        ]);

        return $stmt->rowCount();
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * Queries categories and subcategories from the database.
 */
final class TaxonomyModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeCategories(): array
    {
        $stmt = $this->pdo->query(
            "SELECT `id`, `name`, `slug`, `description`
             FROM `categories`
             WHERE `is_active` = 1
             ORDER BY `sort_order` ASC, `name` ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeSubcategories(): array
    {
        $stmt = $this->pdo->query(
            "SELECT `id`, `category_id`, `name`, `slug`
             FROM `subcategories`
             WHERE `is_active` = 1
             ORDER BY `sort_order` ASC, `name` ASC"
        );
        return $stmt->fetchAll();
    }

    public function categoryExists(int $categoryId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `id` FROM `categories` WHERE `id` = :id AND `is_active` = 1 LIMIT 1"
        );
        $stmt->execute([':id' => $categoryId]);
        return (bool) $stmt->fetchColumn();
    }

    public function subcategoryBelongsTo(int $subcategoryId, int $categoryId): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT `id` FROM `subcategories` WHERE `id` = :id AND `category_id` = :cat_id AND `is_active` = 1 LIMIT 1"
        );
        $stmt->execute([
            ':id' => $subcategoryId,
            ':cat_id' => $categoryId,
        ]);
        return (bool) $stmt->fetchColumn();
    }
}

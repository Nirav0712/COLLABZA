<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Manages Categories, Subcategories, and Hierarchical Locations safely (prefers deactivation over destructive deletion).
 */
final class AdminTaxonomyLocationService
{
    private PDO $pdo;
    private AdminLogService $logs;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    /**
     * @return array{categories: array<int, array<string, mixed>>, subcategories: array<int, array<string, mixed>>}
     */
    public function listTaxonomy(): array
    {
        $cats = $this->pdo->query("SELECT * FROM `categories` ORDER BY `sort_order` ASC, `name` ASC")->fetchAll() ?: [];
        $subs = $this->pdo->query(
            "SELECT s.*, c.`name` AS `category_name`
             FROM `subcategories` s
             INNER JOIN `categories` c ON c.`id` = s.`category_id`
             ORDER BY c.`sort_order` ASC, s.`sort_order` ASC, s.`name` ASC"
        )->fetchAll() ?: [];
        return ['categories' => $cats, 'subcategories' => $subs];
    }

    public function createCategory(int $actorId, string $name, string $description, int $sortOrder, ?string $ip = null): int
    {
        $clean = Sanitizer::cleanText($name, 120);
        if ($clean === '') {
            throw new RuntimeException('Category name is required.');
        }
        $slug = Sanitizer::slug($clean);
        $dup = $this->pdo->prepare("SELECT `id` FROM `categories` WHERE `slug` = :slug LIMIT 1");
        $dup->execute([':slug' => $slug]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('Category already exists.');
        }

        $this->pdo->prepare(
            "INSERT INTO `categories` (`name`, `slug`, `description`, `sort_order`, `is_active`) VALUES (:n, :s, :d, :o, 1)"
        )->execute([
            ':n' => $clean,
            ':s' => $slug,
            ':d' => Sanitizer::cleanText($description, 255),
            ':o' => $sortOrder,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $this->logs->record($actorId, 'category.created', 'category', $id, ['name' => $clean], $ip, 'categories', 'Added main category');
        return $id;
    }

    public function toggleCategory(int $actorId, int $categoryId, ?string $ip = null): void
    {
        $stmt = $this->pdo->prepare("SELECT `id`, `name`, `is_active` FROM `categories` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $categoryId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Category not found.');
        }
        $next = (int) $row['is_active'] === 1 ? 0 : 1;
        $this->pdo->prepare("UPDATE `categories` SET `is_active` = :a WHERE `id` = :id")->execute([':a' => $next, ':id' => $categoryId]);
        $this->logs->record($actorId, 'category.toggled', 'category', $categoryId, ['is_active' => $next], $ip, 'categories', $next ? 'Activated category' : 'Deactivated category');
    }

    public function createSubcategory(int $actorId, int $categoryId, string $name, int $sortOrder, ?string $ip = null): int
    {
        $clean = Sanitizer::cleanText($name, 120);
        if ($clean === '' || $categoryId <= 0) {
            throw new RuntimeException('Parent category and subcategory name are required.');
        }
        $pChk = $this->pdo->prepare("SELECT `id` FROM `categories` WHERE `id` = :id LIMIT 1");
        $pChk->execute([':id' => $categoryId]);
        if (!$pChk->fetchColumn()) {
            throw new RuntimeException('Invalid parent category.');
        }
        $slug = Sanitizer::slug($clean);
        $dup = $this->pdo->prepare("SELECT `id` FROM `subcategories` WHERE `category_id` = :cid AND `slug` = :s LIMIT 1");
        $dup->execute([':cid' => $categoryId, ':s' => $slug]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('Subcategory already exists under this category.');
        }

        $this->pdo->prepare(
            "INSERT INTO `subcategories` (`category_id`, `name`, `slug`, `sort_order`, `is_active`) VALUES (:cid, :n, :s, :o, 1)"
        )->execute([':cid' => $categoryId, ':n' => $clean, ':s' => $slug, ':o' => $sortOrder]);
        $id = (int) $this->pdo->lastInsertId();
        $this->logs->record($actorId, 'subcategory.created', 'subcategory', $id, ['category_id' => $categoryId, 'name' => $clean], $ip, 'categories', 'Added subcategory');
        return $id;
    }

    public function toggleSubcategory(int $actorId, int $subId, ?string $ip = null): void
    {
        $stmt = $this->pdo->prepare("SELECT `id`, `is_active` FROM `subcategories` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $subId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Subcategory not found.');
        }
        $next = (int) $row['is_active'] === 1 ? 0 : 1;
        $this->pdo->prepare("UPDATE `subcategories` SET `is_active` = :a WHERE `id` = :id")->execute([':a' => $next, ':id' => $subId]);
        $this->logs->record($actorId, 'subcategory.toggled', 'subcategory', $subId, ['is_active' => $next], $ip, 'categories', $next ? 'Activated subcategory' : 'Deactivated subcategory');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listLocations(string $search = '', string $type = ''): array
    {
        $where = ['1=1'];
        $params = [];
        if ($search !== '') {
            $where[] = 'l.`name` LIKE :q';
            $params[':q'] = '%' . trim($search) . '%';
        }
        if (in_array($type, ['country', 'state', 'city', 'locality'], true)) {
            $where[] = 'l.`type` = :t';
            $params[':t'] = $type;
        }
        $stmt = $this->pdo->prepare(
            "SELECT l.*, p.`name` AS `parent_name`
             FROM `locations` l
             LEFT JOIN `locations` p ON p.`id` = l.`parent_id`
             WHERE " . implode(' AND ', $where) . "
             ORDER BY FIELD(l.`type`, 'country', 'state', 'city', 'locality'), l.`name` ASC
             LIMIT 300"
        );
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    public function createLocation(int $actorId, string $type, ?int $parentId, string $name, string $code = '', ?string $ip = null): int
    {
        $expectedParent = match ($type) {
            'country' => null,
            'state' => 'country',
            'city' => 'state',
            'locality' => 'city',
            default => throw new RuntimeException('Invalid location type.'),
        };

        $cleanName = Sanitizer::cleanText($name, 120);
        if ($cleanName === '') {
            throw new RuntimeException('Location name is required.');
        }

        if ($expectedParent === null) {
            $parentId = null;
            $parentKey = 0;
        } else {
            if (!$parentId || $parentId <= 0) {
                throw new RuntimeException("Parent {$expectedParent} is required for {$type}.");
            }
            $pStmt = $this->pdo->prepare("SELECT `id`, `type` FROM `locations` WHERE `id` = :id LIMIT 1");
            $pStmt->execute([':id' => $parentId]);
            $pRow = $pStmt->fetch();
            if (!$pRow || (string) $pRow['type'] !== $expectedParent) {
                throw new RuntimeException("Invalid parent: expected {$expectedParent}.");
            }
            $parentKey = (int) $parentId;
        }

        $slug = Sanitizer::slug($cleanName);
        $dup = $this->pdo->prepare("SELECT `id` FROM `locations` WHERE `parent_key` = :pk AND `type` = :t AND `slug` = :s LIMIT 1");
        $dup->execute([':pk' => $parentKey, ':t' => $type, ':s' => $slug]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('Duplicate location already exists under this parent.');
        }

        $this->pdo->prepare(
            "INSERT INTO `locations` (`parent_id`, `type`, `name`, `slug`, `code`, `is_active`)
             VALUES (:pid, :t, :n, :s, :c, 1)"
        )->execute([
            ':pid' => $parentId,
            ':t' => $type,
            ':n' => $cleanName,
            ':s' => $slug,
            ':c' => Sanitizer::cleanText($code, 16) ?: null,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $this->logs->record($actorId, 'location.created', 'location', $id, ['type' => $type, 'name' => $cleanName, 'parent_id' => $parentId], $ip, 'locations', 'Added location');
        return $id;
    }

    public function toggleLocation(int $actorId, int $locationId, ?string $ip = null): void
    {
        $stmt = $this->pdo->prepare("SELECT `id`, `is_active` FROM `locations` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $locationId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Location not found.');
        }
        $next = (int) $row['is_active'] === 1 ? 0 : 1;
        $this->pdo->prepare("UPDATE `locations` SET `is_active` = :a WHERE `id` = :id")->execute([':a' => $next, ':id' => $locationId]);
        $this->logs->record($actorId, 'location.toggled', 'location', $locationId, ['is_active' => $next], $ip, 'locations', $next ? 'Activated location' : 'Deactivated location');
    }
}

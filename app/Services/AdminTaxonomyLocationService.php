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
     * @param array<string, mixed> $filters
     * @return array{categories: array<int, array<string, mixed>>, subcategories: array<int, array<string, mixed>>}
     */
    public function listTaxonomy(array $filters = []): array
    {
        $hasProfSubs = $this->tableExists('profile_subcategories');
        $hasReqCats = $this->tableExists('requirement_categories');
        $hasReqSubs = $this->tableExists('requirement_subcategories');
        $hasPiSub = $this->columnExists('portfolio_items', 'subcategory_id');

        $profSubCountExpr = $hasProfSubs
            ? "(SELECT COUNT(*) FROM `profile_subcategories` ps WHERE ps.`category_id` = c.`id`)"
            : "0";
        $reqCatCountExpr = $hasReqCats
            ? "(SELECT COUNT(*) FROM `requirement_categories` rc WHERE rc.`category_id` = c.`id`)"
            : "0";

        $cats = $this->pdo->query(
            "SELECT c.*,
                    (SELECT COUNT(*) FROM `subcategories` s WHERE s.`category_id` = c.`id`) AS `subcategories_count`,
                    (SELECT COUNT(*) FROM `profiles` p WHERE p.`category_id` = c.`id`) AS `profiles_count`,
                    (SELECT COUNT(*) FROM `profile_categories` pc WHERE pc.`category_id` = c.`id`) AS `profile_categories_count`,
                    {$profSubCountExpr} AS `profile_subcategories_count`,
                    (SELECT COUNT(*) FROM `portfolio_items` pi WHERE pi.`category_id` = c.`id`) AS `portfolio_items_count`,
                    (SELECT COUNT(*) FROM `requirements` r WHERE r.`category_id` = c.`id`) AS `requirements_count`,
                    {$reqCatCountExpr} AS `requirement_categories_count`,
                    (SELECT COUNT(*) FROM `ranking_allocations` ra WHERE ra.`category_id` = c.`id`) AS `ranking_allocations_count`,
                    (SELECT COUNT(*) FROM `ranking_history` rh WHERE rh.`category_id` = c.`id`) AS `ranking_history_count`
             FROM `categories` c
             ORDER BY c.`sort_order` ASC, c.`name` ASC"
        )->fetchAll() ?: [];

        $search = mb_strtolower(trim((string) ($filters['q'] ?? '')), 'UTF-8');
        $statusFilter = trim((string) ($filters['status'] ?? ''));
        $catFilter = (int) ($filters['category_id'] ?? 0);

        $filteredCats = [];
        foreach ($cats as &$cat) {
            $usage = (int) $cat['subcategories_count']
                + (int) $cat['profiles_count']
                + (int) $cat['profile_categories_count']
                + (int) $cat['profile_subcategories_count']
                + (int) $cat['portfolio_items_count']
                + (int) $cat['requirements_count']
                + (int) $cat['requirement_categories_count']
                + (int) $cat['ranking_allocations_count']
                + (int) $cat['ranking_history_count'];
            $cat['usage_count'] = $usage;
            $cat['can_delete'] = $usage === 0;

            if ($search !== '') {
                $hay = mb_strtolower((string) $cat['name'] . ' ' . (string) $cat['slug'] . ' ' . (string) ($cat['description'] ?? ''), 'UTF-8');
                if (!str_contains($hay, $search)) {
                    continue;
                }
            }
            if ($statusFilter === 'active' && (int) $cat['is_active'] !== 1) {
                continue;
            }
            if ($statusFilter === 'inactive' && (int) $cat['is_active'] !== 0) {
                continue;
            }
            $filteredCats[] = $cat;
        }
        unset($cat);

        $subProfExpr = $hasProfSubs
            ? "(SELECT COUNT(*) FROM `profile_subcategories` ps WHERE ps.`subcategory_id` = s.`id`)"
            : "0";
        $subReqExpr = $hasReqSubs
            ? "(SELECT COUNT(*) FROM `requirement_subcategories` rs WHERE rs.`subcategory_id` = s.`id`)"
            : "0";
        $subPiExpr = $hasPiSub
            ? "(SELECT COUNT(*) FROM `portfolio_items` pi WHERE pi.`subcategory_id` = s.`id`)"
            : "0";

        $subs = $this->pdo->query(
            "SELECT s.*,
                    c.`name` AS `category_name`,
                    c.`is_active` AS `category_is_active`,
                    (SELECT COUNT(*) FROM `profiles` p WHERE p.`subcategory_id` = s.`id`) AS `profiles_count`,
                    {$subProfExpr} AS `profile_subcategories_count`,
                    (SELECT COUNT(*) FROM `requirements` r WHERE r.`subcategory_id` = s.`id`) AS `requirements_count`,
                    {$subReqExpr} AS `requirement_subcategories_count`,
                    {$subPiExpr} AS `portfolio_items_count`
             FROM `subcategories` s
             INNER JOIN `categories` c ON c.`id` = s.`category_id`
             ORDER BY c.`sort_order` ASC, s.`sort_order` ASC, s.`name` ASC"
        )->fetchAll() ?: [];

        $filteredSubs = [];
        foreach ($subs as &$sub) {
            $usage = (int) $sub['profiles_count']
                + (int) $sub['profile_subcategories_count']
                + (int) $sub['requirements_count']
                + (int) $sub['requirement_subcategories_count']
                + (int) $sub['portfolio_items_count'];
            $sub['usage_count'] = $usage;
            $sub['can_delete'] = $usage === 0;
            $sub['can_move'] = $usage === 0;

            if ($catFilter > 0 && (int) $sub['category_id'] !== $catFilter) {
                continue;
            }
            if ($search !== '') {
                $hay = mb_strtolower((string) $sub['name'] . ' ' . (string) $sub['slug'] . ' ' . (string) $sub['category_name'], 'UTF-8');
                if (!str_contains($hay, $search)) {
                    continue;
                }
            }
            if ($statusFilter === 'active' && (int) $sub['is_active'] !== 1) {
                continue;
            }
            if ($statusFilter === 'inactive' && (int) $sub['is_active'] !== 0) {
                continue;
            }
            $filteredSubs[] = $sub;
        }
        unset($sub);

        return ['categories' => $filteredCats, 'subcategories' => $filteredSubs];
    }

    public function createCategory(
        int $actorId,
        string $name,
        string $description = '',
        int $sortOrder = 0,
        ?string $ip = null,
        ?string $slugInput = null,
        int $isActive = 1
    ): int {
        $clean = Sanitizer::cleanText($name, 120);
        if ($clean === '') {
            throw new RuntimeException('Category name is required.');
        }
        $slug = $this->resolveSlug($slugInput, $clean);
        $this->assertUniqueCategory($clean, $slug, null);

        $activeFlag = $isActive === 0 ? 0 : 1;
        $cleanDesc = Sanitizer::cleanText($description, 255);
        $this->pdo->prepare(
            "INSERT INTO `categories` (`name`, `slug`, `description`, `sort_order`, `is_active`) VALUES (:n, :s, :d, :o, :a)"
        )->execute([
            ':n' => $clean,
            ':s' => $slug,
            ':d' => $cleanDesc,
            ':o' => $sortOrder,
            ':a' => $activeFlag,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $this->logs->record(
            $actorId,
            'category.created',
            'category',
            $id,
            ['name' => $clean, 'slug' => $slug, 'sort_order' => $sortOrder, 'is_active' => $activeFlag],
            $ip,
            'categories',
            'Added main category'
        );
        return $id;
    }

    public function updateCategory(
        int $actorId,
        int $categoryId,
        string $name,
        ?string $slugInput,
        string $description,
        int $sortOrder,
        int $isActive,
        ?string $ip = null
    ): void {
        if ($categoryId <= 0) {
            throw new RuntimeException('Invalid category.');
        }
        $stmt = $this->pdo->prepare("SELECT * FROM `categories` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $categoryId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            throw new RuntimeException('Category not found.');
        }

        $clean = Sanitizer::cleanText($name, 120);
        if ($clean === '') {
            throw new RuntimeException('Category name is required.');
        }
        $slug = $this->resolveSlug($slugInput, $clean);
        $this->assertUniqueCategory($clean, $slug, $categoryId);

        $activeFlag = $isActive === 0 ? 0 : 1;
        $cleanDesc = Sanitizer::cleanText($description, 255);
        $this->pdo->prepare(
            "UPDATE `categories`
             SET `name` = :n, `slug` = :s, `description` = :d, `sort_order` = :o, `is_active` = :a
             WHERE `id` = :id"
        )->execute([
            ':n' => $clean,
            ':s' => $slug,
            ':d' => $cleanDesc,
            ':o' => $sortOrder,
            ':a' => $activeFlag,
            ':id' => $categoryId,
        ]);

        $this->logs->record(
            $actorId,
            'category.updated',
            'category',
            $categoryId,
            [
                'before' => [
                    'name' => $existing['name'],
                    'slug' => $existing['slug'],
                    'sort_order' => (int) $existing['sort_order'],
                    'is_active' => (int) $existing['is_active'],
                ],
                'after' => [
                    'name' => $clean,
                    'slug' => $slug,
                    'sort_order' => $sortOrder,
                    'is_active' => $activeFlag,
                ],
            ],
            $ip,
            'categories',
            'Updated main category'
        );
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

    public function deleteCategory(int $actorId, int $categoryId, ?string $ip = null): void
    {
        if ($categoryId <= 0) {
            throw new RuntimeException('Invalid category.');
        }
        $stmt = $this->pdo->prepare("SELECT `id`, `name`, `slug` FROM `categories` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $categoryId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Category not found.');
        }

        $refs = $this->categoryReferenceCounts($categoryId);
        $totalRefs = array_sum($refs);
        if ($totalRefs > 0) {
            $parts = [];
            foreach ($refs as $label => $cnt) {
                if ($cnt > 0) {
                    $parts[] = $cnt . ' ' . $label;
                }
            }
            throw new RuntimeException(
                'Cannot permanently delete category "' . (string) $row['name'] . '" because it is linked to '
                . implode(', ', $parts) . '. Deactivate it instead to hide it from new listings while preserving historical data.'
            );
        }

        $this->pdo->prepare("DELETE FROM `categories` WHERE `id` = :id")->execute([':id' => $categoryId]);
        $this->logs->record(
            $actorId,
            'category.deleted',
            'category',
            $categoryId,
            ['name' => $row['name'], 'slug' => $row['slug']],
            $ip,
            'categories',
            'Deleted unused main category'
        );
    }

    public function createSubcategory(
        int $actorId,
        int $categoryId,
        string $name,
        int $sortOrder = 0,
        ?string $ip = null,
        ?string $slugInput = null,
        int $isActive = 1
    ): int {
        $clean = Sanitizer::cleanText($name, 120);
        if ($clean === '' || $categoryId <= 0) {
            throw new RuntimeException('Parent category and subcategory name are required.');
        }
        $pChk = $this->pdo->prepare("SELECT `id` FROM `categories` WHERE `id` = :id LIMIT 1");
        $pChk->execute([':id' => $categoryId]);
        if (!$pChk->fetchColumn()) {
            throw new RuntimeException('Invalid parent category.');
        }

        $slug = $this->resolveSlug($slugInput, $clean);
        $this->assertUniqueSubcategory($categoryId, $clean, $slug, null);

        $activeFlag = $isActive === 0 ? 0 : 1;
        $this->pdo->prepare(
            "INSERT INTO `subcategories` (`category_id`, `name`, `slug`, `sort_order`, `is_active`) VALUES (:cid, :n, :s, :o, :a)"
        )->execute([
            ':cid' => $categoryId,
            ':n' => $clean,
            ':s' => $slug,
            ':o' => $sortOrder,
            ':a' => $activeFlag,
        ]);
        $id = (int) $this->pdo->lastInsertId();
        $this->logs->record(
            $actorId,
            'subcategory.created',
            'subcategory',
            $id,
            ['category_id' => $categoryId, 'name' => $clean, 'slug' => $slug, 'is_active' => $activeFlag],
            $ip,
            'categories',
            'Added subcategory'
        );
        return $id;
    }

    public function updateSubcategory(
        int $actorId,
        int $subId,
        int $categoryId,
        string $name,
        ?string $slugInput,
        int $sortOrder,
        int $isActive,
        ?string $ip = null
    ): void {
        if ($subId <= 0) {
            throw new RuntimeException('Invalid subcategory.');
        }
        $stmt = $this->pdo->prepare("SELECT * FROM `subcategories` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $subId]);
        $existing = $stmt->fetch();
        if (!$existing) {
            throw new RuntimeException('Subcategory not found.');
        }

        $clean = Sanitizer::cleanText($name, 120);
        if ($clean === '' || $categoryId <= 0) {
            throw new RuntimeException('Parent category and subcategory name are required.');
        }
        $pChk = $this->pdo->prepare("SELECT `id` FROM `categories` WHERE `id` = :id LIMIT 1");
        $pChk->execute([':id' => $categoryId]);
        if (!$pChk->fetchColumn()) {
            throw new RuntimeException('Invalid parent category.');
        }

        if ((int) $existing['category_id'] !== $categoryId) {
            $moveRefs = $this->subcategoryReferenceCounts($subId);
            if (array_sum($moveRefs) > 0) {
                throw new RuntimeException('Cannot move this subcategory to another parent category while it is linked to existing profiles, requirements, or portfolio items.');
            }
        }

        $slug = $this->resolveSlug($slugInput, $clean);
        $this->assertUniqueSubcategory($categoryId, $clean, $slug, $subId);

        $activeFlag = $isActive === 0 ? 0 : 1;
        $this->pdo->prepare(
            "UPDATE `subcategories`
             SET `category_id` = :cid, `name` = :n, `slug` = :s, `sort_order` = :o, `is_active` = :a
             WHERE `id` = :id"
        )->execute([
            ':cid' => $categoryId,
            ':n' => $clean,
            ':s' => $slug,
            ':o' => $sortOrder,
            ':a' => $activeFlag,
            ':id' => $subId,
        ]);

        $this->logs->record(
            $actorId,
            'subcategory.updated',
            'subcategory',
            $subId,
            [
                'before' => [
                    'category_id' => (int) $existing['category_id'],
                    'name' => $existing['name'],
                    'slug' => $existing['slug'],
                    'sort_order' => (int) $existing['sort_order'],
                    'is_active' => (int) $existing['is_active'],
                ],
                'after' => [
                    'category_id' => $categoryId,
                    'name' => $clean,
                    'slug' => $slug,
                    'sort_order' => $sortOrder,
                    'is_active' => $activeFlag,
                ],
            ],
            $ip,
            'categories',
            'Updated subcategory'
        );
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

    public function deleteSubcategory(int $actorId, int $subId, ?string $ip = null): void
    {
        if ($subId <= 0) {
            throw new RuntimeException('Invalid subcategory.');
        }
        $stmt = $this->pdo->prepare("SELECT `id`, `category_id`, `name`, `slug` FROM `subcategories` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $subId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new RuntimeException('Subcategory not found.');
        }

        $refs = $this->subcategoryReferenceCounts($subId);
        $totalRefs = array_sum($refs);
        if ($totalRefs > 0) {
            $parts = [];
            foreach ($refs as $label => $cnt) {
                if ($cnt > 0) {
                    $parts[] = $cnt . ' ' . $label;
                }
            }
            throw new RuntimeException(
                'Cannot permanently delete subcategory "' . (string) $row['name'] . '" because it is linked to '
                . implode(', ', $parts) . '. Deactivate it instead to preserve historical data.'
            );
        }

        $this->pdo->prepare("DELETE FROM `subcategories` WHERE `id` = :id")->execute([':id' => $subId]);
        $this->logs->record(
            $actorId,
            'subcategory.deleted',
            'subcategory',
            $subId,
            ['category_id' => (int) $row['category_id'], 'name' => $row['name'], 'slug' => $row['slug']],
            $ip,
            'categories',
            'Deleted unused subcategory'
        );
    }

    /**
     * @return array<string, int>
     */
    private function categoryReferenceCounts(int $categoryId): array
    {
        $tables = [
            'subcategories' => 'subcategories',
            'profiles' => 'profiles',
            'profile_categories' => 'profile categories',
            'profile_subcategories' => 'profile subcategories',
            'portfolio_items' => 'portfolio items',
            'requirements' => 'requirements',
            'requirement_categories' => 'requirement categories',
            'ranking_allocations' => 'ranking allocations',
            'ranking_history' => 'ranking history records',
        ];
        $counts = [];
        foreach ($tables as $table => $label) {
            if (!$this->tableExists($table)) {
                $counts[$label] = 0;
                continue;
            }
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `category_id` = :cid");
            $stmt->execute([':cid' => $categoryId]);
            $counts[$label] = (int) $stmt->fetchColumn();
        }
        if ($this->tableExists('custom_service_requests')) {
            $stmtCsr = $this->pdo->prepare("SELECT COUNT(*) FROM `custom_service_requests` WHERE `parent_category_id` = :cid AND `status` = 'pending'");
            $stmtCsr->execute([':cid' => $categoryId]);
            $counts['pending custom requests'] = (int) $stmtCsr->fetchColumn();
        }
        return $counts;
    }

    /**
     * @return array<string, int>
     */
    private function subcategoryReferenceCounts(int $subId): array
    {
        $counts = [];
        $stmtP = $this->pdo->prepare("SELECT COUNT(*) FROM `profiles` WHERE `subcategory_id` = :sid");
        $stmtP->execute([':sid' => $subId]);
        $counts['profiles'] = (int) $stmtP->fetchColumn();

        if ($this->tableExists('profile_subcategories')) {
            $stmtPs = $this->pdo->prepare("SELECT COUNT(*) FROM `profile_subcategories` WHERE `subcategory_id` = :sid");
            $stmtPs->execute([':sid' => $subId]);
            $counts['profile services'] = (int) $stmtPs->fetchColumn();
        }

        $stmtR = $this->pdo->prepare("SELECT COUNT(*) FROM `requirements` WHERE `subcategory_id` = :sid");
        $stmtR->execute([':sid' => $subId]);
        $counts['requirements'] = (int) $stmtR->fetchColumn();

        if ($this->tableExists('requirement_subcategories')) {
            $stmtRs = $this->pdo->prepare("SELECT COUNT(*) FROM `requirement_subcategories` WHERE `subcategory_id` = :sid");
            $stmtRs->execute([':sid' => $subId]);
            $counts['requirement services'] = (int) $stmtRs->fetchColumn();
        }

        if ($this->columnExists('portfolio_items', 'subcategory_id')) {
            $stmtPi = $this->pdo->prepare("SELECT COUNT(*) FROM `portfolio_items` WHERE `subcategory_id` = :sid");
            $stmtPi->execute([':sid' => $subId]);
            $counts['portfolio items'] = (int) $stmtPi->fetchColumn();
        }

        return $counts;
    }

    private function tableExists(string $table): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t"
        );
        $stmt->execute([':t' => $table]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function columnExists(string $table, string $column): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c"
        );
        $stmt->execute([':t' => $table, ':c' => $column]);
        return (int) $stmt->fetchColumn() > 0;
    }

    private function resolveSlug(?string $slugInput, string $fallbackName): string
    {
        $raw = Sanitizer::cleanText((string) ($slugInput ?? ''), 140);
        if ($raw !== '') {
            $slug = Sanitizer::slug($raw);
            if ($slug === '' || ($slug === 'item' && !preg_match('/^item$/i', $raw))) {
                throw new RuntimeException('Slug must contain letters or numbers.');
            }
            return substr($slug, 0, 140);
        }
        $slug = Sanitizer::slug($fallbackName);
        if ($slug === '') {
            throw new RuntimeException('Could not generate a valid slug from the name.');
        }
        return substr($slug, 0, 140);
    }

    private function assertUniqueCategory(string $name, string $slug, ?int $ignoreId): void
    {
        $sql = "SELECT `id`, `name`, `slug` FROM `categories` WHERE (LOWER(`name`) = LOWER(:n) OR `slug` = :s)";
        $params = [':n' => $name, ':s' => $slug];
        if ($ignoreId !== null) {
            $sql .= " AND `id` <> :id";
            $params[':id'] = $ignoreId;
        }
        $sql .= " LIMIT 1";
        $dup = $this->pdo->prepare($sql);
        $dup->execute($params);
        $row = $dup->fetch();
        if ($row) {
            if (mb_strtolower((string) $row['name'], 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                throw new RuntimeException('A category with this name already exists.');
            }
            throw new RuntimeException('A category with this slug already exists.');
        }
    }

    private function assertUniqueSubcategory(int $categoryId, string $name, string $slug, ?int $ignoreId): void
    {
        $sql = "SELECT `id`, `name`, `slug` FROM `subcategories` WHERE `category_id` = :cid AND (LOWER(`name`) = LOWER(:n) OR `slug` = :s)";
        $params = [':cid' => $categoryId, ':n' => $name, ':s' => $slug];
        if ($ignoreId !== null) {
            $sql .= " AND `id` <> :id";
            $params[':id'] = $ignoreId;
        }
        $sql .= " LIMIT 1";
        $dup = $this->pdo->prepare($sql);
        $dup->execute($params);
        $row = $dup->fetch();
        if ($row) {
            if (mb_strtolower((string) $row['name'], 'UTF-8') === mb_strtolower($name, 'UTF-8')) {
                throw new RuntimeException('This subcategory name already exists under the selected parent category.');
            }
            throw new RuntimeException('This subcategory slug already exists under the selected parent category.');
        }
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

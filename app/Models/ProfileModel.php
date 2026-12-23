<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Sanitizer;
use PDO;

/**
 * Profile management, mobile uniqueness checks, owner-scoped updates, public lookups, and completion calculation.
 */
final class ProfileModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function mobileExists(string $normalizedMobile, ?int $excludeUserId = null): bool
    {
        if ($excludeUserId !== null) {
            $stmt = $this->pdo->prepare(
                "SELECT `id` FROM `profiles` WHERE `mobile_number` = :mobile AND `user_id` <> :uid LIMIT 1"
            );
            $stmt->execute([':mobile' => $normalizedMobile, ':uid' => $excludeUserId]);
        } else {
            $stmt = $this->pdo->prepare(
                "SELECT `id` FROM `profiles` WHERE `mobile_number` = :mobile LIMIT 1"
            );
            $stmt->execute([':mobile' => $normalizedMobile]);
        }
        return (bool) $stmt->fetchColumn();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT p.*,
                    u.`email` AS `account_email`, u.`role` AS `user_role`, u.`status` AS `user_status`,
                    c.`name` AS `category_name`, c.`slug` AS `category_slug`,
                    sc.`name` AS `subcategory_name`,
                    co.`name` AS `country_name`,
                    st.`name` AS `state_name`,
                    ci.`name` AS `city_name`,
                    lo.`name` AS `locality_name`
             FROM `profiles` p
             JOIN `users` u ON p.`user_id` = u.`id`
             LEFT JOIN `categories` c ON p.`category_id` = c.`id`
             LEFT JOIN `subcategories` sc ON p.`subcategory_id` = sc.`id`
             LEFT JOIN `locations` co ON p.`country_id` = co.`id`
             LEFT JOIN `locations` st ON p.`state_id` = st.`id`
             LEFT JOIN `locations` ci ON p.`city_id` = ci.`id`
             LEFT JOIN `locations` lo ON p.`locality_id` = lo.`id`
             WHERE p.`user_id` = :uid
             LIMIT 1"
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Lookup an active user's profile by username slug for public profile rendering.
     *
     * @return array<string, mixed>|null
     */
    public function findByUsernameSlug(string $slug): ?array
    {
        $cleanSlug = trim($slug);
        if ($cleanSlug === '') {
            return null;
        }

        $stmt = $this->pdo->prepare(
            "SELECT p.*,
                    u.`email` AS `account_email`, u.`role` AS `user_role`, u.`status` AS `user_status`,
                    c.`name` AS `category_name`, c.`slug` AS `category_slug`,
                    sc.`name` AS `subcategory_name`,
                    co.`name` AS `country_name`,
                    st.`name` AS `state_name`,
                    ci.`name` AS `city_name`,
                    lo.`name` AS `locality_name`
             FROM `profiles` p
             JOIN `users` u ON p.`user_id` = u.`id`
             LEFT JOIN `categories` c ON p.`category_id` = c.`id`
             LEFT JOIN `subcategories` sc ON p.`subcategory_id` = sc.`id`
             LEFT JOIN `locations` co ON p.`country_id` = co.`id`
             LEFT JOIN `locations` st ON p.`state_id` = st.`id`
             LEFT JOIN `locations` ci ON p.`city_id` = ci.`id`
             LEFT JOIN `locations` lo ON p.`locality_id` = lo.`id`
             WHERE p.`username` = :slug
               AND u.`status` = 'active'
               AND p.`moderation_status` <> 'hidden'
             LIMIT 1"
        );
        $stmt->execute([':slug' => $cleanSlug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Safe directory query for public/follower-visible creators (never returns mobile, email, or private profiles).
     *
     * @param array<string, string> $filters
     * @return array<int, array<string, mixed>>
     */
    public function searchPublicCreators(array $filters = [], int $limit = 24): array
    {
        $sql = "SELECT p.`user_id`, p.`display_name`, p.`username`, p.`account_type`, p.`tagline`,
                       p.`avatar_path`, p.`starting_price`, p.`currency`, p.`is_verified`,
                       p.`avg_rating`, p.`total_reviews`, p.`privacy_level`,
                       c.`name` AS `category_name`, c.`slug` AS `category_slug`,
                       sc0.`slug` AS `subcategory_slug`,
                       ci.`name` AS `city_name`, st.`name` AS `state_name`, lo.`name` AS `locality_name`
                FROM `profiles` p
                JOIN `users` u ON p.`user_id` = u.`id`
                LEFT JOIN `categories` c ON p.`category_id` = c.`id`
                LEFT JOIN `subcategories` sc0 ON p.`subcategory_id` = sc0.`id`
                LEFT JOIN `locations` ci ON p.`city_id` = ci.`id`
                LEFT JOIN `locations` st ON p.`state_id` = st.`id`
                LEFT JOIN `locations` lo ON p.`locality_id` = lo.`id`
                WHERE u.`role` = 'creator'
                  AND u.`status` = 'active'
                  AND p.`moderation_status` = 'approved'
                  AND p.`privacy_level` IN ('public', 'followers')";

        $params = [];
        if (!empty($filters['q'])) {
            $sql .= " AND (p.`display_name` LIKE :q1 OR p.`tagline` LIKE :q2 OR p.`skills` LIKE :q3 OR lo.`name` LIKE :q4 OR ci.`name` LIKE :q5)";
            $like = '%' . $filters['q'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }
        if (!empty($filters['category'])) {
            $sql .= " AND ((c.`slug` = :cat1 AND c.`is_active` = 1)
                       OR EXISTS (
                           SELECT 1
                           FROM `profile_categories` pc
                           JOIN `categories` ac ON ac.`id` = pc.`category_id` AND ac.`is_active` = 1
                           WHERE pc.`user_id` = p.`user_id` AND ac.`slug` = :cat2
                       ))";
            $params[':cat1'] = $filters['category'];
            $params[':cat2'] = $filters['category'];
        }
        if (!empty($filters['subcategory'])) {
            $hasPs = $this->hasProfileSubcategoriesTable();
            if ($hasPs) {
                $sql .= " AND (
                           EXISTS (SELECT 1 FROM `subcategories` sc0 JOIN `categories` c0 ON c0.`id` = sc0.`category_id` AND c0.`is_active` = 1 WHERE sc0.`id` = p.`subcategory_id` AND sc0.`is_active` = 1 AND sc0.`slug` = :sub1)
                           OR EXISTS (SELECT 1 FROM `profile_subcategories` ps JOIN `subcategories` sc ON sc.`id` = ps.`subcategory_id` AND sc.`is_active` = 1 JOIN `categories` pc2 ON pc2.`id` = sc.`category_id` AND pc2.`is_active` = 1 WHERE ps.`user_id` = p.`user_id` AND sc.`slug` = :sub2)
                       )";
                $params[':sub1'] = $filters['subcategory'];
                $params[':sub2'] = $filters['subcategory'];
            } else {
                $sql .= " AND EXISTS (SELECT 1 FROM `subcategories` sc0 WHERE sc0.`id` = p.`subcategory_id` AND sc0.`is_active` = 1 AND sc0.`slug` = :sub1)";
                $params[':sub1'] = $filters['subcategory'];
            }
        }
        if (!empty($filters['state_id'])) {
            $sql .= " AND p.`state_id` = :state_id";
            $params[':state_id'] = (int) $filters['state_id'];
        }
        if (!empty($filters['city'])) {
            $sql .= " AND (ci.`name` LIKE :city1 OR lo.`name` LIKE :city2 OR st.`name` LIKE :city3)";
            $cityLike = '%' . $filters['city'] . '%';
            $params[':city1'] = $cityLike;
            $params[':city2'] = $cityLike;
            $params[':city3'] = $cityLike;
        }
        if (!empty($filters['type'])) {
            $typeVal = trim((string) $filters['type']);
            $hasPs = $this->hasProfileSubcategoriesTable();
            if ($typeVal === 'model') {
                $subClause = $hasPs
                    ? " OR EXISTS (SELECT 1 FROM `profile_subcategories` ps JOIN `subcategories` sc ON sc.`id` = ps.`subcategory_id` WHERE ps.`user_id` = p.`user_id` AND sc.`slug` IN ('fashion-models','commercial-models','print-models','ramp-runway-models','fitness-models'))"
                    : "";
                $sql .= " AND (p.`account_type` IN ('model') OR EXISTS (SELECT 1 FROM `subcategories` sc0 WHERE sc0.`id` = p.`subcategory_id` AND sc0.`slug` IN ('fashion-models','commercial-models','print-models','ramp-runway-models','fitness-models')){$subClause})";
            } elseif ($typeVal === 'food_blogger') {
                $subClause = $hasPs
                    ? " OR EXISTS (SELECT 1 FROM `profile_subcategories` ps JOIN `subcategories` sc ON sc.`id` = ps.`subcategory_id` WHERE ps.`user_id` = p.`user_id` AND sc.`slug` = 'food-bloggers')"
                    : "";
                $sql .= " AND (p.`account_type` = 'food_blogger' OR EXISTS (SELECT 1 FROM `subcategories` sc0 WHERE sc0.`id` = p.`subcategory_id` AND sc0.`slug` = 'food-bloggers'){$subClause})";
            } else {
                $sql .= " AND p.`account_type` = :type";
                $params[':type'] = $typeVal;
            }
        }

        $sql .= " ORDER BY p.`is_verified` DESC, p.`is_featured` DESC, p.`created_at` DESC LIMIT " . max(1, min(100, $limit));
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        if ($rows !== []) {
            $userIds = array_map(static fn (array $r): int => (int) $r['user_id'], $rows);
            $extraMap = $this->batchAdditionalCategories($userIds);
            $subCountMap = $this->batchSubcategoryCounts($userIds);
            $subSlugMap = [];
            if ($this->hasProfileSubcategoriesTable()) {
                $placeholders = implode(',', array_fill(0, count($userIds), '?'));
                $sStmt = $this->pdo->prepare(
                    "SELECT ps.`user_id`, sc.`slug`
                     FROM `profile_subcategories` ps
                     JOIN `subcategories` sc ON sc.`id` = ps.`subcategory_id` AND sc.`is_active` = 1
                     WHERE ps.`user_id` IN ({$placeholders})"
                );
                $sStmt->execute($userIds);
                foreach ($sStmt->fetchAll() ?: [] as $sr) {
                    $subSlugMap[(int) $sr['user_id']][] = (string) $sr['slug'];
                }
            }
            foreach ($rows as &$row) {
                $uid = (int) $row['user_id'];
                $row['extra_categories'] = $extraMap[$uid] ?? [];
                $row['selected_subcategories_count'] = $subCountMap[$uid] ?? 0;
                $slugs = $subSlugMap[$uid] ?? [];
                if (!empty($row['subcategory_slug']) && !in_array((string) $row['subcategory_slug'], $slugs, true)) {
                    $slugs[] = (string) $row['subcategory_slug'];
                }
                $row['subcategory_slugs'] = $slugs;
            }
            unset($row);
        }

        return $rows;
    }

    /**
     * @return array<int, int>
     */
    public function getSelectedCategoryIds(int $userId, ?array $profile = null): array
    {
        $prof = $profile ?? $this->findByUserId($userId);
        $ids = [];
        if (!empty($prof['category_id'])) {
            $ids[] = (int) $prof['category_id'];
        }
        foreach ($this->getAdditionalCategoryIds($userId) as $cid) {
            if (!in_array($cid, $ids, true)) {
                $ids[] = $cid;
            }
        }
        return $ids;
    }

    /**
     * @return array<int, int>
     */
    public function getSelectedSubcategoryIds(int $userId, ?array $profile = null): array
    {
        $ids = [];
        if ($this->hasProfileSubcategoriesTable()) {
            $stmt = $this->pdo->prepare(
                "SELECT ps.`subcategory_id`
                 FROM `profile_subcategories` ps
                 INNER JOIN `subcategories` sc ON sc.`id` = ps.`subcategory_id` AND sc.`is_active` = 1
                 INNER JOIN `categories` c ON c.`id` = sc.`category_id` AND c.`is_active` = 1
                 WHERE ps.`user_id` = :uid
                 ORDER BY ps.`is_primary` DESC, c.`sort_order` ASC, sc.`sort_order` ASC"
            );
            $stmt->execute([':uid' => $userId]);
            $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }

        $prof = $profile ?? $this->findByUserId($userId);
        if (!empty($prof['subcategory_id'])) {
            $pSub = (int) $prof['subcategory_id'];
            if (!in_array($pSub, $ids, true)) {
                array_unshift($ids, $pSub);
            }
        }
        return $ids;
    }

    /**
     * Returns grouped active categories and their selected subcategories for display on profiles.
     *
     * @return array<int, array{id: int, name: string, slug: string, is_primary: bool, subcategories: array<int, array<string, mixed>>}>
     */
    public function getMultiServiceTree(int $userId, ?array $profile = null): array
    {
        $prof = $profile ?? $this->findByUserId($userId);
        $catIds = $this->getSelectedCategoryIds($userId, $prof);
        if ($catIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($catIds), '?'));
        $cStmt = $this->pdo->prepare(
            "SELECT `id`, `name`, `slug`, `sort_order`
             FROM `categories`
             WHERE `id` IN ({$placeholders}) AND `is_active` = 1
             ORDER BY `sort_order` ASC, `name` ASC"
        );
        $cStmt->execute($catIds);
        $cats = $cStmt->fetchAll() ?: [];

        $selectedSubs = $this->getSelectedSubcategoryIds($userId, $prof);
        $subsByCat = [];
        if ($selectedSubs !== []) {
            $sPlace = implode(',', array_fill(0, count($selectedSubs), '?'));
            $sStmt = $this->pdo->prepare(
                "SELECT `id`, `category_id`, `name`, `slug`
                 FROM `subcategories`
                 WHERE `id` IN ({$sPlace}) AND `is_active` = 1
                 ORDER BY `sort_order` ASC, `name` ASC"
            );
            $sStmt->execute($selectedSubs);
            foreach ($sStmt->fetchAll() ?: [] as $sRow) {
                $subsByCat[(int) $sRow['category_id']][] = $sRow;
            }
        }

        $primaryId = (int) ($prof['category_id'] ?? 0);
        $tree = [];
        foreach ($cats as $c) {
            $cid = (int) $c['id'];
            $tree[] = [
                'id' => $cid,
                'name' => (string) $c['name'],
                'slug' => (string) $c['slug'],
                'is_primary' => $cid === $primaryId,
                'subcategories' => $subsByCat[$cid] ?? [],
            ];
        }
        return $tree;
    }

    /**
     * @param array<int, int> $subToCatMap Map of subcategory_id => parent_category_id
     */
    public function syncSubcategories(int $userId, ?int $primarySubcategoryId, array $subToCatMap): void
    {
        if (!$this->hasProfileSubcategoriesTable()) {
            return;
        }
        $this->pdo->prepare("DELETE FROM `profile_subcategories` WHERE `user_id` = :uid")->execute([':uid' => $userId]);
        if ($subToCatMap === []) {
            return;
        }
        $ins = $this->pdo->prepare(
            "INSERT IGNORE INTO `profile_subcategories` (`user_id`, `category_id`, `subcategory_id`, `is_primary`)
             VALUES (:uid, :cid, :sid, :prim)"
        );
        foreach ($subToCatMap as $sid => $cid) {
            if ((int) $sid <= 0 || (int) $cid <= 0) {
                continue;
            }
            $ins->execute([
                ':uid' => $userId,
                ':cid' => (int) $cid,
                ':sid' => (int) $sid,
                ':prim' => ((int) $sid === (int) $primarySubcategoryId) ? 1 : 0,
            ]);
        }
    }

    /**
     * @param array<int, int> $userIds
     * @return array<int, array<int, array{name: string, slug: string}>>
     */
    private function batchAdditionalCategories(array $userIds): array
    {
        $cleanIds = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT pc.`user_id`, c.`name`, c.`slug`
             FROM `profile_categories` pc
             JOIN `categories` c ON c.`id` = pc.`category_id` AND c.`is_active` = 1
             WHERE pc.`user_id` IN ({$ph})
             ORDER BY c.`sort_order` ASC, c.`name` ASC"
        );
        $stmt->execute($cleanIds);
        $out = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $out[(int) $row['user_id']][] = ['name' => (string) $row['name'], 'slug' => (string) $row['slug']];
        }
        return $out;
    }

    /**
     * @param array<int, int> $userIds
     * @return array<int, int>
     */
    private function batchSubcategoryCounts(array $userIds): array
    {
        if (!$this->hasProfileSubcategoriesTable()) {
            return [];
        }
        $cleanIds = array_values(array_unique(array_filter($userIds, static fn (int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return [];
        }
        $ph = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT ps.`user_id`, COUNT(*) AS `cnt`
             FROM `profile_subcategories` ps
             JOIN `subcategories` sc ON sc.`id` = ps.`subcategory_id` AND sc.`is_active` = 1
             WHERE ps.`user_id` IN ({$ph})
             GROUP BY ps.`user_id`"
        );
        $stmt->execute($cleanIds);
        $out = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $out[(int) $row['user_id']] = (int) $row['cnt'];
        }
        return $out;
    }

    private function hasProfileSubcategoriesTable(): bool
    {
        $stmt = $this->pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'profile_subcategories'"
        );
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * @return array<int, int>
     */
    public function getAdditionalCategoryIds(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT `category_id` FROM `profile_categories` WHERE `user_id` = :uid ORDER BY `id` ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAdditionalCategories(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.`id`, c.`name`, c.`slug`
             FROM `profile_categories` pc
             JOIN `categories` c ON pc.`category_id` = c.`id`
             WHERE pc.`user_id` = :uid AND c.`is_active` = 1
             ORDER BY c.`sort_order` ASC, c.`name` ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * @param array<int, int> $categoryIds
     */
    public function syncAdditionalCategories(int $userId, int $primaryCategoryId, array $categoryIds): void
    {
        $del = $this->pdo->prepare("DELETE FROM `profile_categories` WHERE `user_id` = :uid");
        $del->execute([':uid' => $userId]);

        $cleanIds = array_values(array_unique(array_filter(
            array_map('intval', $categoryIds),
            static fn (int $cid): bool => $cid > 0 && $cid !== $primaryCategoryId
        )));

        if ($cleanIds === []) {
            return;
        }

        $ins = $this->pdo->prepare(
            "INSERT INTO `profile_categories` (`user_id`, `category_id`) VALUES (:uid, :cid)"
        );
        foreach ($cleanIds as $cid) {
            $ins->execute([':uid' => $userId, ':cid' => $cid]);
        }
    }

    /**
     * Owner-scoped Brand profile update. Preserves optional fields when omitted.
     *
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $input
     */
    public function updateBrandProfile(int $userId, array $existing, array $input): void
    {
        $tagline = array_key_exists('tagline', $input)
            ? (trim((string) $input['tagline']) !== '' ? Sanitizer::cleanString((string) $input['tagline']) : ($existing['tagline'] ?? null))
            : ($existing['tagline'] ?? null);

        $websiteUrl = array_key_exists('website_url', $input)
            ? ($input['website_url'] !== null && $input['website_url'] !== '' ? Sanitizer::safeUrl((string) $input['website_url']) : ($existing['website_url'] ?? null))
            : ($existing['website_url'] ?? null);

        if (isset($input['clear_website']) && $input['clear_website'] === true) {
            $websiteUrl = null;
        }

        $bio = isset($input['bio']) && trim((string) $input['bio']) !== ''
            ? Sanitizer::cleanString((string) $input['bio'])
            : ($existing['bio'] ?? null);

        $avatarPath = !empty($input['avatar_path']) ? (string) $input['avatar_path'] : ($existing['avatar_path'] ?? null);
        $coverPath = !empty($input['cover_path']) ? (string) $input['cover_path'] : ($existing['cover_path'] ?? null);

        $stmt = $this->pdo->prepare(
            "UPDATE `profiles`
             SET `display_name` = :display_name,
                 `tagline` = :tagline,
                 `category_id` = :category_id,
                 `country_id` = :country_id,
                 `state_id` = :state_id,
                 `city_id` = :city_id,
                 `locality_id` = :locality_id,
                 `bio` = :bio,
                 `website_url` = :website_url,
                 `avatar_path` = :avatar_path,
                 `cover_path` = :cover_path,
                 `updated_at` = NOW()
             WHERE `user_id` = :uid"
        );
        $stmt->execute([
            ':display_name' => Sanitizer::cleanString((string) $input['display_name']),
            ':tagline' => $tagline,
            ':category_id' => (int) $input['category_id'],
            ':country_id' => $input['country_id'] ?? null,
            ':state_id' => $input['state_id'] ?? null,
            ':city_id' => (int) $input['city_id'],
            ':locality_id' => $input['locality_id'] ?? null,
            ':bio' => $bio,
            ':website_url' => $websiteUrl,
            ':avatar_path' => $avatarPath,
            ':cover_path' => $coverPath,
            ':uid' => $userId,
        ]);
    }

    /**
     * Owner-scoped Creator profile update. Preserves optional fields when omitted.
     *
     * @param array<string, mixed> $existing
     * @param array<string, mixed> $input
     */
    public function updateCreatorProfile(int $userId, array $existing, array $input): void
    {
        $allowedCreatorTypes = array_keys(TaxonomyModel::creatorTypes());
        $accountType = isset($input['account_type']) && in_array((string) $input['account_type'], $allowedCreatorTypes, true)
            ? (string) $input['account_type']
            : (string) ($existing['account_type'] ?? 'influencer');

        $subcategoryId = array_key_exists('subcategory_id', $input)
            ? ($input['subcategory_id'] !== null && (int) $input['subcategory_id'] > 0 ? (int) $input['subcategory_id'] : null)
            : ($existing['subcategory_id'] ?? null);

        $tagline = array_key_exists('tagline', $input)
            ? (trim((string) $input['tagline']) !== '' ? Sanitizer::cleanString((string) $input['tagline']) : ($existing['tagline'] ?? null))
            : ($existing['tagline'] ?? null);

        $bio = isset($input['bio']) && trim((string) $input['bio']) !== ''
            ? Sanitizer::cleanString((string) $input['bio'])
            : ($existing['bio'] ?? null);

        $languages = array_key_exists('languages', $input)
            ? (trim((string) $input['languages']) !== '' ? Sanitizer::cleanString((string) $input['languages']) : ($existing['languages'] ?? null))
            : ($existing['languages'] ?? null);

        $experience = array_key_exists('experience', $input)
            ? (trim((string) $input['experience']) !== '' ? Sanitizer::cleanString((string) $input['experience']) : ($existing['experience'] ?? null))
            : ($existing['experience'] ?? null);

        $skills = array_key_exists('skills', $input)
            ? (trim((string) $input['skills']) !== '' ? Sanitizer::cleanString((string) $input['skills']) : ($existing['skills'] ?? null))
            : ($existing['skills'] ?? null);

        $servicesOffered = array_key_exists('services_offered', $input)
            ? (trim((string) $input['services_offered']) !== '' ? Sanitizer::cleanString((string) $input['services_offered']) : ($existing['services_offered'] ?? null))
            : ($existing['services_offered'] ?? null);

        $startingPrice = array_key_exists('starting_price', $input)
            ? ($input['starting_price'] !== null && $input['starting_price'] !== '' ? number_format((float) $input['starting_price'], 2, '.', '') : ($existing['starting_price'] ?? null))
            : ($existing['starting_price'] ?? null);

        $websiteUrl = array_key_exists('website_url', $input)
            ? ($input['website_url'] !== null && $input['website_url'] !== '' ? Sanitizer::safeUrl((string) $input['website_url']) : ($existing['website_url'] ?? null))
            : ($existing['website_url'] ?? null);

        $avatarPath = !empty($input['avatar_path']) ? (string) $input['avatar_path'] : ($existing['avatar_path'] ?? null);
        $coverPath = !empty($input['cover_path']) ? (string) $input['cover_path'] : ($existing['cover_path'] ?? null);

        Database::setInstance($this->pdo);
        Database::transaction(function (PDO $db) use (
            $userId,
            $input,
            $accountType,
            $subcategoryId,
            $tagline,
            $bio,
            $languages,
            $experience,
            $skills,
            $servicesOffered,
            $startingPrice,
            $websiteUrl,
            $avatarPath,
            $coverPath
        ): void {
            $stmt = $db->prepare(
                "UPDATE `profiles`
                 SET `display_name` = :display_name,
                     `account_type` = :account_type,
                     `tagline` = :tagline,
                     `category_id` = :category_id,
                     `subcategory_id` = :subcategory_id,
                     `country_id` = :country_id,
                     `state_id` = :state_id,
                     `city_id` = :city_id,
                     `locality_id` = :locality_id,
                     `languages` = :languages,
                     `experience` = :experience,
                     `skills` = :skills,
                     `services_offered` = :services_offered,
                     `starting_price` = :starting_price,
                     `website_url` = :website_url,
                     `bio` = :bio,
                     `avatar_path` = :avatar_path,
                     `cover_path` = :cover_path,
                     `updated_at` = NOW()
                 WHERE `user_id` = :uid"
            );
            $stmt->execute([
                ':display_name' => Sanitizer::cleanString((string) $input['display_name']),
                ':account_type' => $accountType,
                ':tagline' => $tagline,
                ':category_id' => (int) $input['category_id'],
                ':subcategory_id' => $subcategoryId,
                ':country_id' => $input['country_id'] ?? null,
                ':state_id' => $input['state_id'] ?? null,
                ':city_id' => (int) $input['city_id'],
                ':locality_id' => $input['locality_id'] ?? null,
                ':languages' => $languages,
                ':experience' => $experience,
                ':skills' => $skills,
                ':services_offered' => $servicesOffered,
                ':starting_price' => $startingPrice,
                ':website_url' => $websiteUrl,
                ':bio' => $bio,
                ':avatar_path' => $avatarPath,
                ':cover_path' => $coverPath,
                ':uid' => $userId,
            ]);

            if (array_key_exists('additional_categories', $input) && is_array($input['additional_categories'])) {
                $this->syncAdditionalCategories($userId, (int) $input['category_id'], $input['additional_categories']);
            }
            if (array_key_exists('subcategory_map', $input) && is_array($input['subcategory_map'])) {
                $this->syncSubcategories($userId, $subcategoryId, $input['subcategory_map']);
            } elseif ($subcategoryId !== null) {
                $this->syncSubcategories($userId, $subcategoryId, [$subcategoryId => (int) $input['category_id']]);
            }
        });
    }

    /**
     * Calculate genuine profile completion from saved database fields.
     *
     * @param array<string, mixed> $profile
     * @return array{percent: int, completed: array<int, string>, missing: array<int, string>}
     */
    public static function calculateCompletion(array $profile, string $role, int $portfolioCount = 0, int $socialCount = 0): array
    {
        if ($role === 'brand') {
            $checks = [
                'Brand / Business Name' => !empty($profile['display_name']),
                'Headline / Tagline' => !empty($profile['tagline']),
                'Business Category' => !empty($profile['category_id']),
                'City & Locality' => !empty($profile['city_id']),
                'Brand Description' => !empty($profile['bio']),
                'Website URL' => !empty($profile['website_url']),
                'Brand Logo' => !empty($profile['avatar_path']),
                'Cover Image' => !empty($profile['cover_path']),
            ];
        } else {
            $checks = [
                'Display Name' => !empty($profile['display_name']),
                'Professional Headline' => !empty($profile['tagline']),
                'Primary Category' => !empty($profile['category_id']),
                'City & Locality' => !empty($profile['city_id']),
                'Skills & Services' => !empty($profile['skills']) || !empty($profile['services_offered']),
                'Professional Bio' => !empty($profile['bio']),
                'Profile Photo' => !empty($profile['avatar_path']),
                'Cover Image' => !empty($profile['cover_path']),
                'Portfolio Item' => $portfolioCount > 0,
                'Social / External Link' => $socialCount > 0,
            ];
        }

        $completed = [];
        $missing = [];
        foreach ($checks as $label => $done) {
            if ($done) {
                $completed[] = $label;
            } else {
                $missing[] = $label;
            }
        }

        $total = count($checks);
        $percent = $total > 0 ? (int) round((count($completed) / $total) * 100) : 0;

        return [
            'percent' => $percent,
            'completed' => $completed,
            'missing' => $missing,
        ];
    }
}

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
            "SELECT `id`, `name`, `slug`, `icon`, `description`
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
            "SELECT s.`id`, s.`category_id`, s.`name`, s.`slug`
             FROM `subcategories` s
             INNER JOIN `categories` c ON c.`id` = s.`category_id` AND c.`is_active` = 1
             WHERE s.`is_active` = 1
             ORDER BY c.`sort_order` ASC, s.`sort_order` ASC, s.`name` ASC"
        );
        return $stmt->fetchAll();
    }

    /**
     * Returns active categories with nested `subcategories` array for multi-service accordions.
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeTree(): array
    {
        $cats = $this->activeCategories();
        $subs = $this->activeSubcategories();
        $byCat = [];
        foreach ($subs as $s) {
            $byCat[(int) $s['category_id']][] = $s;
        }
        foreach ($cats as &$c) {
            $c['subcategories'] = $byCat[(int) $c['id']] ?? [];
        }
        unset($c);
        return $cats;
    }

    /**
     * Validates an array of category_ids / subcategory_ids against active DB hierarchy.
     * Returns normalized ['category_ids' => int[], 'subcategory_ids' => int[], 'sub_to_cat' => array<int,int>, 'invalid_subcategories' => int[]].
     *
     * @param array<int, mixed> $categoryIds
     * @param array<int, mixed> $subcategoryIds
     * @return array<string, mixed>
     */
    public function validateMultiSelection(array $categoryIds, array $subcategoryIds): array
    {
        $activeCats = [];
        foreach ($this->activeCategories() as $c) {
            $activeCats[(int) $c['id']] = true;
        }

        $cleanCatIds = [];
        foreach ($categoryIds as $rawId) {
            $cid = (int) $rawId;
            if ($cid > 0 && isset($activeCats[$cid]) && !in_array($cid, $cleanCatIds, true)) {
                $cleanCatIds[] = $cid;
            }
        }

        $activeSubs = [];
        foreach ($this->activeSubcategories() as $s) {
            $activeSubs[(int) $s['id']] = (int) $s['category_id'];
        }

        $cleanSubIds = [];
        $subToCat = [];
        $invalidSubs = [];
        foreach ($subcategoryIds as $rawSid) {
            $sid = (int) $rawSid;
            if ($sid <= 0) {
                continue;
            }
            if (!isset($activeSubs[$sid])) {
                $invalidSubs[] = $sid;
                continue;
            }
            $parentCid = $activeSubs[$sid];
            if (!in_array($parentCid, $cleanCatIds, true)) {
                $invalidSubs[] = $sid;
                continue;
            }
            if (!in_array($sid, $cleanSubIds, true)) {
                $cleanSubIds[] = $sid;
                $subToCat[$sid] = $parentCid;
            }
        }

        return [
            'category_ids' => $cleanCatIds,
            'subcategory_ids' => $cleanSubIds,
            'sub_to_cat' => $subToCat,
            'invalid_subcategories' => $invalidSubs,
        ];
    }

    /**
     * Canonical Creator / Professional Types (used across registration, profile, search, and requirements).
     *
     * @return array<string, string>
     */
    public static function creatorTypes(): array
    {
        return [
            'influencer' => 'Influencer / Social Media Creator',
            'content_creator' => 'Content Creator',
            'model' => 'Model (Fashion / Commercial / Print / Runway)',
            'food_blogger' => 'Food Blogger',
            'travel_blogger' => 'Travel Blogger',
            'fashion_blogger' => 'Fashion Blogger',
            'lifestyle_blogger' => 'Lifestyle Blogger',
            'beauty_blogger' => 'Beauty Blogger',
            'tech_blogger' => 'Tech Blogger',
            'fitness_creator' => 'Fitness Creator / Model',
            'ugc_creator' => 'UGC Creator',
            'actor_performer' => 'Actor / Performer',
            'photographer' => 'Photographer',
            'videographer' => 'Videographer / Film Editor',
            'designer' => 'Graphic Designer',
            'ui_ux_designer' => 'UI/UX Designer',
            'animator' => 'Animator / Motion & VFX Designer',
            'production_team' => 'Production Team',
            'agency' => 'Creative Agency',
            'other' => 'Other Creative Professional',
        ];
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

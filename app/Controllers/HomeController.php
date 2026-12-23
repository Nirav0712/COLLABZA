<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\LocationModel;
use App\Models\PackageModel;
use App\Models\ProfileModel;
use App\Models\TaxonomyModel;
use App\Services\CmsService;
use Throwable;

/**
 * Public website controller serving live database-backed directory, requirements, and pricing pages.
 */
final class HomeController
{
    public function index(Request $request): void
    {
        $categories = [];
        $featuredCreators = [];
        $packages = [];
        $stats = [
            'creators' => 0,
            'brands' => 0,
            'verified_creators' => 0,
            'open_requirements' => 0,
        ];

        try {
            $pdo = Bootstrap::db();
            $preview = $request->query('cms_preview') === '1' && Auth::hasPermission('cms.view');
            $cms = (new CmsService($pdo))->pageData('home', $preview);
            $categories = (new TaxonomyModel($pdo))->activeCategories();
            $dbCreators = (new ProfileModel($pdo))->searchPublicCreators([]);
            $featuredCreators = $this->formatCreatorCards(array_slice($dbCreators, 0, 4));
            $packages = $this->formatPackageCards((new PackageModel($pdo))->availableForCreators());

            $stats = [
                'creators' => (int) $pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'creator' AND `status` = 'active'")->fetchColumn(),
                'brands' => (int) $pdo->query("SELECT COUNT(*) FROM `users` WHERE `role` = 'brand' AND `status` = 'active'")->fetchColumn(),
                'verified_creators' => (int) $pdo->query(
                    "SELECT COUNT(*) FROM `profiles` p
                     INNER JOIN `users` u ON u.`id` = p.`user_id`
                     WHERE u.`role` = 'creator' AND u.`status` = 'active' AND p.`is_verified` = 1"
                )->fetchColumn(),
                'open_requirements' => (int) $pdo->query("SELECT COUNT(*) FROM `requirements` WHERE `status` IN ('open', 'in_progress')")->fetchColumn(),
            ];
        } catch (Throwable $e) {
            // Leave counts and listings at 0 / empty when database is unavailable
        }

        $html = View::render('public/home', [
            'pageTitle' => 'COLLABZA — Where Brands Meet Creators.',
            'currentPath' => '/',
            'categories' => $categories,
            'featuredCreators' => $featuredCreators,
            'packages' => $packages,
            'stats' => $stats,
            'cms' => $cms ?? \App\Services\CmsService::defaultCatalog()['home'],
        ]);
        Response::html($html);
    }

    public function creators(Request $request): void
    {
        $query = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $stateId = (int) $request->query('state_id', 0);
        $city = trim((string) $request->query('city', ''));
        $type = trim((string) $request->query('type', ''));

        $pdo = Bootstrap::db();
        $preview = $request->query('cms_preview') === '1' && Auth::hasPermission('cms.view');
        $cms = (new CmsService($pdo))->pageData('creators', $preview);
        $dbCategories = (new TaxonomyModel($pdo))->activeCategories();
        $states = (new LocationModel($pdo))->activeStates();
        $dbCreators = (new ProfileModel($pdo))->searchPublicCreators([
            'q' => $query,
            'category' => $category,
            'state_id' => $stateId > 0 ? $stateId : null,
            'city' => $city,
            'type' => $type,
        ]);

        $creators = $this->formatCreatorCards($dbCreators);

        $html = View::render('public/creators', [
            'pageTitle' => 'Explore Verified Creators — COLLABZA',
            'metaDescription' => 'Discover verified influencers, models, food bloggers, photographers, videographers, designers, and creative agencies across India on COLLABZA.',
            'currentPath' => '/creators',
            'creators' => $creators,
            'categories' => $dbCategories,
            'states' => $states,
            'creatorTypes' => TaxonomyModel::creatorTypes(),
            'initialQuery' => $query,
            'initialCategory' => $category,
            'initialStateId' => $stateId,
            'initialCity' => $city,
            'initialType' => $type,
            'cms' => $cms,
        ]);
        Response::html($html);
    }

    public function requirements(Request $request): void
    {
        $pdo = Bootstrap::db();
        $preview = $request->query('cms_preview') === '1' && Auth::hasPermission('cms.view');
        $cms = (new CmsService($pdo))->pageData('requirements', $preview);
        $categories = (new TaxonomyModel($pdo))->activeCategories();

        $rows = $pdo->query(
            "SELECT r.`id`, r.`title`, r.`slug`, r.`description`, r.`budget_min`, r.`budget_max`, r.`currency`, r.`creators_needed`,
                    r.`deadline`, r.`project_duration`, r.`is_remote`, r.`stage_1_sent_at`, r.`stage_2_sent_at`,
                    r.`stage_3_sent_at`, r.`stage_4_sent_at`,
                    c.`slug` AS `category_slug`, c.`name` AS `category_name`,
                    city.`name` AS `city_name`, st.`name` AS `state_name`, loc.`name` AS `locality_name`,
                    COALESCE(bp.`display_name`, 'Verified Brand') AS `brand_name`
             FROM `requirements` r
             INNER JOIN `users` u ON u.`id` = r.`brand_id` AND u.`status` = 'active'
             LEFT JOIN `profiles` bp ON bp.`user_id` = r.`brand_id`
             LEFT JOIN `categories` c ON c.`id` = r.`category_id`
             LEFT JOIN `locations` city ON city.`id` = r.`city_id`
             LEFT JOIN `locations` st ON st.`id` = r.`state_id`
             LEFT JOIN `locations` loc ON loc.`id` = r.`locality_id`
             WHERE r.`status` IN ('open', 'in_progress')
             ORDER BY r.`published_at` DESC, r.`id` DESC
             LIMIT 24"
        )->fetchAll() ?: [];

        $requirements = [];
        foreach ($rows as $r) {
            $budget = 'Negotiable';
            if ($r['budget_min'] !== null && $r['budget_max'] !== null) {
                $budget = ($r['currency'] ?: 'INR') . ' ' . number_format((float) $r['budget_min']) . ' – ' . number_format((float) $r['budget_max']);
            } elseif ($r['budget_min'] !== null) {
                $budget = ($r['currency'] ?: 'INR') . ' ' . number_format((float) $r['budget_min']) . '+';
            } elseif ($r['budget_max'] !== null) {
                $budget = 'Up to ' . ($r['currency'] ?: 'INR') . ' ' . number_format((float) $r['budget_max']);
            }

            $stageLabel = 'Active Lead';
            if (!empty($r['stage_4_sent_at'])) {
                $stageLabel = 'Stage 4: Open Tier';
            } elseif (!empty($r['stage_3_sent_at'])) {
                $stageLabel = 'Stage 3: Paid Tier';
            } elseif (!empty($r['stage_2_sent_at'])) {
                $stageLabel = 'Stage 2: Top 6–10';
            } elseif (!empty($r['stage_1_sent_at'])) {
                $stageLabel = 'Stage 1: Top 5 Priority';
            }

            $desc = trim((string) ($r['description'] ?? ''));
            $requirements[] = [
                'id' => (int) $r['id'],
                'slug' => (string) ($r['slug'] ?? ''),
                'title' => (string) $r['title'],
                'excerpt' => mb_strlen($desc) > 125 ? mb_substr($desc, 0, 122) . '...' : $desc,
                'brand' => (string) $r['brand_name'],
                'category' => (string) ($r['category_slug'] ?? ''),
                'categoryLabel' => (string) ($r['category_name'] ?? 'Campaign'),
                'city' => !empty($r['city_name']) ? (string) $r['city_name'] : (!empty($r['is_remote']) ? 'Remote' : 'India'),
                'state' => (string) ($r['state_name'] ?? ''),
                'locality' => (string) ($r['locality_name'] ?? ''),
                'budget' => $budget,
                'creatorsNeeded' => (int) ($r['creators_needed'] ?? 1),
                'deadline' => !empty($r['deadline']) ? (string) $r['deadline'] : ((string) ($r['project_duration'] ?? 'Flexible')),
                'stageLabel' => $stageLabel,
            ];
        }

        $html = View::render('public/requirements', [
            'pageTitle' => 'Brand Requirements & Leads — COLLABZA',
            'currentPath' => '/requirements',
            'requirements' => $requirements,
            'categories' => $categories,
            'cms' => $cms,
        ]);
        Response::html($html);
    }

    public function pricing(Request $request): void
    {
        $pdo = Bootstrap::db();
        $preview = $request->query('cms_preview') === '1' && Auth::hasPermission('cms.view');
        $cms = (new CmsService($pdo))->pageData('pricing', $preview);
        $packages = $this->formatPackageCards((new PackageModel($pdo))->availableForCreators());

        $html = View::render('public/pricing', [
            'pageTitle' => 'Annual Creator Memberships & Ranking Slabs — COLLABZA',
            'currentPath' => '/pricing',
            'packages' => $packages,
            'cms' => $cms,
        ]);
        Response::html($html);
    }

    public function howItWorks(Request $request): void
    {
        $preview = $request->query('cms_preview') === '1' && Auth::hasPermission('cms.view');
        $cms = (new CmsService(Bootstrap::db()))->pageData('how_it_works', $preview);
        $html = View::render('public/how_it_works', [
            'pageTitle' => 'How COLLABZA Works — Privacy, KYC & Staged Leads',
            'currentPath' => '/how-it-works',
            'cms' => $cms,
        ]);
        Response::html($html);
    }

    public function authPreview(Request $request): void
    {
        $isRegister = $request->path() === '/register';
        $role = (string) $request->query('role', 'creator');

        $html = View::render('public/auth_notice', [
            'pageTitle' => ($isRegister ? 'Join COLLABZA' : 'Sign In') . ' — COLLABZA',
            'currentPath' => $request->path(),
            'isRegister' => $isRegister,
            'role' => in_array($role, ['brand', 'creator'], true) ? $role : 'creator',
        ]);
        Response::html($html);
    }

    /**
     * @param array<int, array<string, mixed>> $dbCreators
     * @return array<int, array<string, mixed>>
     */
    private function formatCreatorCards(array $dbCreators): array
    {
        $creators = [];
        foreach ($dbCreators as $row) {
            $name = (string) $row['display_name'];
            $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'CZ', 0, 2));
            $extraCats = is_array($row['extra_categories'] ?? null) ? $row['extra_categories'] : [];
            $allSlugs = array_filter(array_merge([(string) ($row['category_slug'] ?? '')], array_column($extraCats, 'slug')));
            $catLabel = (string) ($row['category_name'] ?? 'Creative Professional');
            if ($extraCats !== []) {
                $catLabel .= ' + ' . count($extraCats) . ' more';
            }
            $type = (string) ($row['account_type'] ?? 'influencer');
            $typeTokens = [$type];
            $subSlugs = is_array($row['subcategory_slugs'] ?? null) ? $row['subcategory_slugs'] : [];
            if (array_intersect($subSlugs, ['fashion-models', 'commercial-models', 'print-models', 'ramp-runway-models', 'fitness-models']) !== [] && !in_array('model', $typeTokens, true)) {
                $typeTokens[] = 'model';
            }
            if (in_array('food-bloggers', $subSlugs, true) && !in_array('food_blogger', $typeTokens, true)) {
                $typeTokens[] = 'food_blogger';
            }
            $creators[] = [
                'initials' => $initials,
                'name' => $name,
                'handle' => '@' . (string) $row['username'],
                'username' => (string) $row['username'],
                'avatar_path' => $row['avatar_path'] ?? null,
                'type' => $type,
                'typeTokens' => implode(' ', $typeTokens),
                'typeLabel' => TaxonomyModel::creatorTypes()[$type] ?? ucwords(str_replace('_', ' ', $type)),
                'category' => implode(' ', array_unique($allSlugs)),
                'categoryLabel' => $catLabel,
                'locality' => (string) ($row['locality_name'] ?? ''),
                'city' => (string) ($row['city_name'] ?? ''),
                'state' => (string) ($row['state_name'] ?? ''),
                'localityRank' => !empty($row['locality_name']) ? (string) $row['locality_name'] : 'Active',
                'cityRank' => !empty($row['city_name']) ? (string) $row['city_name'] : 'India',
                'startingPrice' => !empty($row['starting_price']) ? number_format((float) $row['starting_price']) : 'On Request',
                'rating' => number_format((float) ($row['avg_rating'] ?? 0), 1),
                'reviews' => (int) ($row['total_reviews'] ?? 0),
                'verified' => ((int) ($row['is_verified'] ?? 0)) === 1,
                'privacy' => ucfirst((string) ($row['privacy_level'] ?? 'public')),
            ];
        }

        return $creators;
    }

    /**
     * @param array<int, array<string, mixed>> $dbPackages
     * @return array<int, array<string, mixed>>
     */
    private function formatPackageCards(array $dbPackages): array
    {
        $packages = [];
        foreach ($dbPackages as $idx => $pkg) {
            $slabLabel = PackageModel::RANK_SLABS[$pkg['rank_slab']] ?? 'Directory';
            $packages[] = [
                'id' => (int) $pkg['id'],
                'name' => (string) $pkg['name'],
                'slab' => $slabLabel,
                'price' => number_format((float) $pkg['price']),
                'duration_days' => (int) $pkg['duration_days'],
                'featured' => $idx === 0,
                'leadAccess' => (string) ($pkg['description'] ?: ($pkg['duration_days'] . ' days validity')),
                'features' => !empty($pkg['features']) && is_array($pkg['features']) ? $pkg['features'] : ['Verified badge upon KYC approval'],
            ];
        }

        return $packages;
    }
}

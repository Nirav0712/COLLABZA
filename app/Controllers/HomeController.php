<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Bootstrap;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\ProfileModel;
use App\Models\TaxonomyModel;

/**
 * Public website controller serving Phase 02 & Phase 04 directory pages.
 */
final class HomeController
{
    public function index(Request $request): void
    {
        $html = View::render('public/home', [
            'pageTitle' => 'COLLABZA — Where Brands Meet Creators.',
            'currentPath' => '/',
            'categories' => $this->categories(),
            'featuredCreators' => $this->sampleCreators(),
            'packages' => $this->membershipSlabs(),
        ]);
        Response::html($html);
    }

    public function creators(Request $request): void
    {
        $query = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));
        $city = trim((string) $request->query('city', ''));
        $type = trim((string) $request->query('type', ''));

        $pdo = Bootstrap::db();
        $dbCategories = (new TaxonomyModel($pdo))->activeCategories();
        $dbCreators = (new ProfileModel($pdo))->searchPublicCreators([
            'q' => $query,
            'category' => $category,
            'city' => $city,
            'type' => $type,
        ]);

        $creators = [];
        foreach ($dbCreators as $row) {
            $name = (string) $row['display_name'];
            $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'CZ', 0, 2));
            $creators[] = [
                'initials' => $initials,
                'name' => $name,
                'handle' => '@' . (string) $row['username'],
                'username' => (string) $row['username'],
                'avatar_path' => $row['avatar_path'] ?? null,
                'type' => (string) ($row['account_type'] ?? 'influencer'),
                'typeLabel' => ucwords(str_replace('_', ' ', (string) ($row['account_type'] ?? 'Creator'))),
                'category' => (string) ($row['category_slug'] ?? ''),
                'categoryLabel' => (string) ($row['category_name'] ?? 'Creative Professional'),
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
                'isLiveDb' => true,
            ];
        }

        // Preserve Phase 02 sample preview cards only when no public DB creators exist yet
        if ($creators === [] && $query === '' && $category === '' && $city === '' && $type === '') {
            $creators = $this->sampleCreators();
        }

        $html = View::render('public/creators', [
            'pageTitle' => 'Explore Verified Creators — COLLABZA',
            'currentPath' => '/creators',
            'creators' => $creators,
            'categories' => $dbCategories !== [] ? $dbCategories : $this->categories(),
            'initialQuery' => $query,
            'initialCategory' => $category,
            'initialCity' => $city,
        ]);
        Response::html($html);
    }

    public function requirements(Request $request): void
    {
        $html = View::render('public/requirements', [
            'pageTitle' => 'Brand Requirements & Leads — COLLABZA',
            'currentPath' => '/requirements',
            'requirements' => $this->sampleRequirements(),
            'categories' => $this->categories(),
        ]);
        Response::html($html);
    }

    public function pricing(Request $request): void
    {
        $pdo = Bootstrap::db();
        $dbPackages = (new \App\Models\PackageModel($pdo))->availableForCreators();
        $packages = [];
        foreach ($dbPackages as $idx => $pkg) {
            $slabLabel = \App\Models\PackageModel::RANK_SLABS[$pkg['rank_slab']] ?? 'Directory';
            $packages[] = [
                'id' => (int) $pkg['id'],
                'name' => (string) $pkg['name'],
                'slab' => $slabLabel,
                'price' => number_format((float) $pkg['price']),
                'duration_days' => (int) $pkg['duration_days'],
                'featured' => $idx === 0,
                'leadAccess' => (string) ($pkg['description'] ?: ($pkg['duration_days'] . ' days validity')),
                'features' => $pkg['features'] !== [] ? $pkg['features'] : ['Verified badge upon KYC approval'],
            ];
        }

        if ($packages === []) {
            $packages = $this->membershipSlabs();
        }

        $html = View::render('public/pricing', [
            'pageTitle' => 'Annual Creator Memberships & Ranking Slabs — COLLABZA',
            'currentPath' => '/pricing',
            'packages' => $packages,
        ]);
        Response::html($html);
    }

    public function howItWorks(Request $request): void
    {
        $html = View::render('public/how_it_works', [
            'pageTitle' => 'How COLLABZA Works — Privacy, KYC & Staged Leads',
            'currentPath' => '/how-it-works',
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
     * @return array<int, array<string, string>>
     */
    private function categories(): array
    {
        return [
            ['slug' => 'influencers-creators', 'name' => 'Influencers & Creators', 'tag' => 'Reels, YouTube, Lifestyle', 'count' => 'Top Rated'],
            ['slug' => 'graphic-design', 'name' => 'Graphic Design & Branding', 'tag' => 'Logos, Packaging, UI', 'count' => 'Verified'],
            ['slug' => 'photography', 'name' => 'Photography', 'tag' => 'Product, Fashion, Food', 'count' => 'Studio & Outdoor'],
            ['slug' => 'videography-editing', 'name' => 'Videography & Editing', 'tag' => 'Commercials, Shorts', 'count' => '4K Production'],
            ['slug' => 'production-teams', 'name' => 'Production Teams', 'tag' => 'Ad Films, Crews', 'count' => 'Full Service'],
            ['slug' => 'creative-agencies', 'name' => 'Creative Agencies', 'tag' => 'Campaigns, Strategy', 'count' => 'End-to-End'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sampleCreators(): array
    {
        return [
            [
                'initials' => 'AK',
                'name' => 'Aarav Kapoor',
                'handle' => '@aaravvisuals',
                'type' => 'videographer',
                'typeLabel' => 'Videographer',
                'category' => 'videography-editing',
                'categoryLabel' => 'Videography & Editing',
                'locality' => 'Thaltej',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'localityRank' => '#1 in Thaltej',
                'cityRank' => '#8 in Ahmedabad',
                'startingPrice' => '18,000',
                'rating' => '4.9',
                'reviews' => 24,
                'verified' => true,
                'privacy' => 'Public',
            ],
            [
                'initials' => 'MS',
                'name' => 'Meera Shah',
                'handle' => '@meerastylelab',
                'type' => 'influencer',
                'typeLabel' => 'Influencer',
                'category' => 'influencers-creators',
                'categoryLabel' => 'Influencers & Creators',
                'locality' => 'Bandra West',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'localityRank' => '#2 in Bandra West',
                'cityRank' => '#4 in Mumbai',
                'startingPrice' => '25,000',
                'rating' => '5.0',
                'reviews' => 41,
                'verified' => true,
                'privacy' => 'Followers',
            ],
            [
                'initials' => 'VP',
                'name' => 'Vihaan Patel',
                'handle' => '@pixelcraft_in',
                'type' => 'designer',
                'typeLabel' => 'Graphic Designer',
                'category' => 'graphic-design',
                'categoryLabel' => 'Graphic Design & Branding',
                'locality' => 'Satellite',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'localityRank' => '#1 in Satellite',
                'cityRank' => '#3 in Ahmedabad',
                'startingPrice' => '12,000',
                'rating' => '4.8',
                'reviews' => 19,
                'verified' => true,
                'privacy' => 'Public',
            ],
            [
                'initials' => 'NL',
                'name' => 'Northlight Studios',
                'handle' => '@northlight_prod',
                'type' => 'production_team',
                'typeLabel' => 'Production Team',
                'category' => 'production-teams',
                'categoryLabel' => 'Production Teams',
                'locality' => 'Prahlad Nagar',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'localityRank' => '#1 in Prahlad Nagar',
                'cityRank' => '#2 in Ahmedabad',
                'startingPrice' => '75,000',
                'rating' => '4.9',
                'reviews' => 15,
                'verified' => true,
                'privacy' => 'Private',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sampleRequirements(): array
    {
        return [
            [
                'title' => 'D2C Skincare Launch — 6 Product Reels & Stills',
                'brand' => 'Aurelia Botanics',
                'category' => 'videography-editing',
                'categoryLabel' => 'Videography & Editing',
                'city' => 'Ahmedabad',
                'locality' => 'Thaltej',
                'budget' => 'INR 45,000 – 70,000',
                'creatorsNeeded' => 2,
                'deadline' => '14 Days',
                'stageLabel' => 'Stage 1: Top 5 Priority',
            ],
            [
                'title' => 'Festive Packaging & Brand Identity Refresh',
                'brand' => 'Kesar Heritage Foods',
                'category' => 'graphic-design',
                'categoryLabel' => 'Graphic Design & Branding',
                'city' => 'Surat',
                'locality' => 'Vesu',
                'budget' => 'INR 30,000 – 50,000',
                'creatorsNeeded' => 1,
                'deadline' => '21 Days',
                'stageLabel' => 'Stage 2: Top 6–10',
            ],
            [
                'title' => 'Cafe Flagship Launch Influencer Collaboration',
                'brand' => 'Roast & Crumb Co.',
                'category' => 'influencers-creators',
                'categoryLabel' => 'Influencers & Creators',
                'city' => 'Mumbai',
                'locality' => 'Bandra West',
                'budget' => 'INR 60,000 – 1,10,000',
                'creatorsNeeded' => 5,
                'deadline' => '10 Days',
                'stageLabel' => 'Stage 1: Top 5 Priority',
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function membershipSlabs(): array
    {
        return [
            [
                'name' => 'Elite Top 5 Spotlight',
                'slab' => 'Positions 1–5',
                'price' => '24,999',
                'featured' => true,
                'leadAccess' => 'Immediate (Stage 1)',
                'features' => [
                    'Top 1–5 rank allocation by Country, State, City & Area',
                    'Immediate brand requirement lead notifications',
                    'KYC-verified badge after ID review',
                    'Profile analytics & portfolio links',
                ],
            ],
            [
                'name' => 'Prime Top 10 Growth',
                'slab' => 'Positions 6–10',
                'price' => '14,999',
                'featured' => false,
                'leadAccess' => 'Priority (~3.5 hrs)',
                'features' => [
                    'Positions 6–10 location-based ranking',
                    'Stage 2 priority lead distribution',
                    'KYC-verified badge after ID review',
                    'Unlimited quotation submissions',
                ],
            ],
            [
                'name' => 'Pro Top 15 & Top 20',
                'slab' => 'Positions 11–20',
                'price' => '6,999+',
                'featured' => false,
                'leadAccess' => 'Paid Tier (Stage 3)',
                'features' => [
                    'Positions 11–15 or 16–20 visibility slabs',
                    'Early paid-member lead access before free tier',
                    'KYC-verified badge after ID review',
                    'Portfolio & Google Drive showcase',
                ],
            ],
            [
                'name' => 'General Annual Listing',
                'slab' => 'General Directory',
                'price' => '2,999',
                'featured' => false,
                'leadAccess' => 'Standard Paid (Stage 3)',
                'features' => [
                    'Annual verified directory listing',
                    'Paid-tier access ahead of 24h free window',
                    'KYC-verified badge after ID review',
                    'Manual UPI / Bank payment approval',
                ],
            ],
        ];
    }
}

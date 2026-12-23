<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;

/**
 * Idempotent Category Master & Portfolio Config Synchronizer.
 * Maps legacy IDs safely without deleting any existing categories or subcategories.
 */
final class CategoryMasterSyncService
{
    /**
     * Exact 12-Category Master Taxonomy & Complete Subcategories.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function masterCatalog(): array
    {
        return [
            [
                'order' => 1,
                'name' => 'Branding & Graphic Design',
                'slug' => 'branding-graphic-design',
                'icon' => 'palette',
                'description' => 'Logos, brand identity, packaging graphics, social creatives, pitch decks, and UI/UX visuals.',
                'legacy_slugs' => ['graphic-design', 'branding-graphic-design'],
                'subcategories' => [
                    'Logo Design',
                    'Brand Identity Design',
                    'Brand Guidelines',
                    'Business Card Design',
                    'Letterhead & Stationery',
                    'Social Media Post Design',
                    'Instagram Carousel Design',
                    'Facebook Ad Creatives',
                    'YouTube Thumbnail Design',
                    'Banner & Billboard Design',
                    'Brochure & Flyer Design',
                    'Catalogue Design',
                    'Presentation & Pitch Deck',
                    'Infographic Design',
                    'Packaging Graphics',
                    'UI/UX Design',
                    'Website Graphics',
                    'Menu Design',
                    'Invitation Design',
                ],
                'legacy_sub_map' => [
                    'logo-brand-identity' => 'Logo Design',
                    'social-media-creatives' => 'Social Media Post Design',
                    'packaging-design' => 'Packaging Graphics',
                ],
                'portfolio' => [
                    'label' => 'Branding & Design Showcase',
                    'allowed_media_types' => 'image,link',
                    'fields' => [
                        ['key' => 'design_type', 'label' => 'Design Type', 'type' => 'select', 'placeholder' => 'Select design discipline', 'required' => false, 'options' => ['Logo & Mark', 'Full Brand Identity', 'Packaging & Print', 'Social Media Creatives', 'Pitch Deck', 'UI/UX Visuals', 'Other']],
                        ['key' => 'tools', 'label' => 'Design Tools Used', 'type' => 'text', 'placeholder' => 'Figma, Adobe Illustrator, Photoshop, InDesign', 'required' => false],
                        ['key' => 'deliverables', 'label' => 'Key Deliverables', 'type' => 'text', 'placeholder' => 'Brand Guidelines PDF, Vector Kit, Social Templates', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 2,
                'name' => 'Video Production & Filmmaking',
                'slug' => 'video-production-filmmaking',
                'icon' => 'video',
                'description' => 'Ad films, reels, corporate & product videos, cinematography, editing, and color grading.',
                'legacy_slugs' => ['videography-editing', 'video-production-filmmaking'],
                'subcategories' => [
                    'Advertisement Film Production',
                    'Brand Promotional Videos',
                    'Corporate Videos',
                    'Product Videos',
                    'Instagram Reels Production',
                    'YouTube Video Production',
                    'Short Films',
                    'Documentary Films',
                    'Music Videos',
                    'Wedding Films',
                    'Event Videography',
                    'Real Estate Videos',
                    'Fashion Films',
                    'Food & Restaurant Videos',
                    'Explainer Videos',
                    'Interview & Podcast Videos',
                    'Drone Videography',
                    'Video Editing',
                    'Cinematography',
                    'Color Grading',
                ],
                'legacy_sub_map' => [
                    'short-form-reels' => 'Instagram Reels Production',
                    'brand-commercials' => 'Brand Promotional Videos',
                ],
                'portfolio' => [
                    'label' => 'Video & Film Production Showcase',
                    'allowed_media_types' => 'video,image,link',
                    'fields' => [
                        ['key' => 'role', 'label' => 'Your Production Role', 'type' => 'text', 'placeholder' => 'Director, DOP, Editor, Colorist', 'required' => false],
                        ['key' => 'duration', 'label' => 'Video Duration', 'type' => 'text', 'placeholder' => 'e.g. 45 sec / 3 min 20 sec', 'required' => false],
                        ['key' => 'shoot_format', 'label' => 'Format / Resolution', 'type' => 'text', 'placeholder' => '4K Cinema, Vertical 9:16 Reels, Anamorphic', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 3,
                'name' => 'Photography',
                'slug' => 'photography',
                'icon' => 'camera',
                'description' => 'Product, fashion, food, jewellery, e-commerce, architecture, commercial, and event shoots.',
                'legacy_slugs' => ['photography'],
                'subcategories' => [
                    'Product Photography',
                    'Fashion Photography',
                    'Model Photography',
                    'Food Photography',
                    'Commercial Photography',
                    'Corporate Photography',
                    'Jewellery Photography',
                    'E-commerce Photography',
                    'Real Estate Photography',
                    'Architecture Photography',
                    'Event Photography',
                    'Wedding Photography',
                    'Portrait Photography',
                    'Lifestyle Photography',
                    'Advertising Photography',
                    'Industrial Photography',
                ],
                'legacy_sub_map' => [
                    'product-photography' => 'Product Photography',
                    'fashion-lookbook' => 'Fashion Photography',
                    'real-estate-architecture' => 'Real Estate Photography',
                ],
                'portfolio' => [
                    'label' => 'Photography Shoot Showcase',
                    'allowed_media_types' => 'image,link',
                    'fields' => [
                        ['key' => 'shoot_type', 'label' => 'Shoot Type', 'type' => 'select', 'placeholder' => 'Select shoot type', 'required' => false, 'options' => ['Product Studio', 'Fashion / Editorial', 'Food & Beverage', 'Real Estate & Architecture', 'Jewellery Macro', 'Event Coverage', 'Commercial Campaign']],
                        ['key' => 'location', 'label' => 'Shoot Location / Setup', 'type' => 'text', 'placeholder' => 'Studio Tabletop, Outdoor Location, On-site', 'required' => false],
                        ['key' => 'gallery_url', 'label' => 'Full Image Gallery URL', 'type' => 'url', 'placeholder' => 'https://www.behance.net/...', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 4,
                'name' => 'Social Media Management',
                'slug' => 'social-media-management',
                'icon' => 'share-2',
                'description' => 'Account handling, content calendars, community growth, social marketing, and analytics.',
                'legacy_slugs' => ['social-media-management'],
                'subcategories' => [
                    'Instagram Management',
                    'Facebook Management',
                    'LinkedIn Management',
                    'YouTube Channel Management',
                    'Social Media Strategy',
                    'Content Calendar Planning',
                    'Social Media Account Handling',
                    'Community Management',
                    'Social Media Growth',
                    'Social Media Advertising',
                    'Instagram Marketing',
                    'Facebook Marketing',
                    'LinkedIn Marketing',
                    'YouTube Marketing',
                    'Influencer Campaign Management',
                    'Social Media Analytics',
                    'Content Creation',
                    'Social Media Consulting',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Social Media Case Study',
                    'allowed_media_types' => 'image,link,video',
                    'fields' => [
                        ['key' => 'platform_links', 'label' => 'Managed Account / Sample URL', 'type' => 'url', 'placeholder' => 'https://www.instagram.com/...', 'required' => false],
                        ['key' => 'campaign_samples', 'label' => 'Deliverables / Content Scope', 'type' => 'text', 'placeholder' => '20 Reels + 12 Carousels/month', 'required' => false],
                        ['key' => 'results', 'label' => 'Verified Growth Results', 'type' => 'text', 'placeholder' => '+180% organic reach & 3.4x engagement in 90 days', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 5,
                'name' => 'Influencers & Content Creators',
                'slug' => 'influencers-creators',
                'icon' => 'sparkles',
                'description' => 'Instagram, YouTube, UGC, regional, niche lifestyle, tech, finance, beauty, and review creators.',
                'legacy_slugs' => ['influencers-creators'],
                'subcategories' => [
                    'Instagram Influencers',
                    'YouTube Creators',
                    'Facebook Creators',
                    'Travel Influencers',
                    'Fashion Influencers',
                    'Beauty Influencers',
                    'Food Bloggers',
                    'Tech Influencers',
                    'Fitness Influencers',
                    'Lifestyle Influencers',
                    'Gaming Creators',
                    'Finance Creators',
                    'Education Creators',
                    'Regional Language Creators',
                    'UGC Creators',
                    'Micro Influencers',
                    'Celebrity Influencers',
                    'Brand Ambassadors',
                    'Content Presenters',
                    'Product Review Creators',
                    'Social Media Influencers',
                    'Content Creators',
                    'Travel Bloggers',
                    'Fashion Bloggers',
                    'Lifestyle Bloggers',
                    'Beauty Bloggers',
                    'Tech Bloggers',
                    'Fashion Models',
                    'Commercial Models',
                    'Print Models',
                    'Ramp / Runway Models',
                    'Fitness Models',
                    'Actors & Performers',
                ],
                'legacy_sub_map' => [
                    'fashion-lifestyle' => 'Fashion Influencers',
                    'tech-gadgets' => 'Tech Influencers',
                    'food-hospitality' => 'Food Bloggers',
                    'beauty-wellness' => 'Beauty Influencers',
                ],
                'portfolio' => [
                    'label' => 'Creator Collaboration & Content Sample',
                    'allowed_media_types' => 'video,image,link',
                    'fields' => [
                        ['key' => 'platform_links', 'label' => 'Social Profile / Content URL', 'type' => 'url', 'placeholder' => 'https://www.instagram.com/reel/...', 'required' => false],
                        ['key' => 'audience_metrics', 'label' => 'Audience & Reach Metrics', 'type' => 'text', 'placeholder' => '120K followers, 45K avg reel views, 6.2% ER', 'required' => false],
                        ['key' => 'content_samples', 'label' => 'Collaboration Niche / Languages', 'type' => 'text', 'placeholder' => 'UGC Unboxing, Hindi & English', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 6,
                'name' => 'Animation, Motion Graphics & VFX',
                'slug' => 'animation-motion-graphics-vfx',
                'icon' => 'layers',
                'description' => '2D/3D animation, logo motion, CGI commercials, visual effects, compositing, and 3D renders.',
                'legacy_slugs' => ['animation-motion-graphics-vfx'],
                'subcategories' => [
                    '2D Animation',
                    '3D Animation',
                    'Motion Graphics',
                    'Logo Animation',
                    'Explainer Animation',
                    'Whiteboard Animation',
                    'Character Animation',
                    '3D Product Animation',
                    'CGI Advertisement',
                    'Visual Effects (VFX)',
                    'Video Compositing',
                    '3D Modelling',
                    '3D Rendering',
                    'Architectural Visualization',
                    'Animated Social Media Ads',
                    'Intro & Outro Animation',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Animation & VFX Reel',
                    'allowed_media_types' => 'video,image,link',
                    'fields' => [
                        ['key' => 'animation_type', 'label' => 'Animation / VFX Style', 'type' => 'select', 'placeholder' => 'Select style', 'required' => false, 'options' => ['2D Motion Graphics', '3D Product CGI', 'Character Animation', 'Explainer / SaaS', 'Visual Effects (VFX)', 'Architectural 3D']],
                        ['key' => 'software', 'label' => 'Software Pipeline', 'type' => 'text', 'placeholder' => 'After Effects, Blender, Cinema 4D, Houdini, Nuke', 'required' => false],
                        ['key' => 'duration', 'label' => 'Sample Duration', 'type' => 'text', 'placeholder' => '30 sec CGI spot', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 7,
                'name' => 'Digital Advertising & Performance Marketing',
                'slug' => 'digital-advertising-performance-marketing',
                'icon' => 'trending-up',
                'description' => 'Google, Meta, YouTube & LinkedIn paid ads, lead generation, CRO, retargeting, and media buying.',
                'legacy_slugs' => ['digital-advertising-performance-marketing'],
                'subcategories' => [
                    'Google Ads',
                    'Meta Ads',
                    'YouTube Ads',
                    'LinkedIn Ads',
                    'Display Advertising',
                    'Search Engine Marketing',
                    'Lead Generation Campaigns',
                    'Performance Marketing',
                    'Retargeting Campaigns',
                    'Conversion Optimization',
                    'Landing Page Campaigns',
                    'Media Buying',
                    'Campaign Strategy',
                    'Advertising Analytics',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Performance Campaign Case Study',
                    'allowed_media_types' => 'image,link',
                    'fields' => [
                        ['key' => 'channels', 'label' => 'Ad Platforms Used', 'type' => 'text', 'placeholder' => 'Meta Ads, Google Search & Performance Max', 'required' => false],
                        ['key' => 'results', 'label' => 'Verified Campaign Outcomes', 'type' => 'text', 'placeholder' => '4.2x ROAS, 1,850 qualified leads at INR 92 CPL', 'required' => false],
                        ['key' => 'budget_range', 'label' => 'Ad Spend Scale Managed', 'type' => 'text', 'placeholder' => 'INR 2L - 10L / month', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 8,
                'name' => 'Web, App & Technology',
                'slug' => 'web-app-technology',
                'icon' => 'code',
                'description' => 'Websites, Shopify & WordPress stores, web & mobile apps, UI/UX, SEO, CRM, automation, and AI.',
                'legacy_slugs' => ['web-app-technology'],
                'subcategories' => [
                    'Website Design',
                    'Website Development',
                    'E-commerce Website',
                    'Shopify Development',
                    'WordPress Development',
                    'Landing Page Development',
                    'Web Application Development',
                    'Mobile App Development',
                    'UI/UX Design',
                    'Website Maintenance',
                    'SEO',
                    'Local SEO',
                    'Technical SEO',
                    'Website Redesign',
                    'CRM Development',
                    'Software Development',
                    'Automation & Integrations',
                    'AI Solutions',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Web, App & Tech Project',
                    'allowed_media_types' => 'image,link,video',
                    'fields' => [
                        ['key' => 'technology', 'label' => 'Tech Stack / Platform', 'type' => 'text', 'placeholder' => 'Shopify Plus, WordPress, PHP, React, Flutter', 'required' => false],
                        ['key' => 'live_status', 'label' => 'Project Role / Impact', 'type' => 'text', 'placeholder' => 'Full build · 98 Lighthouse score & checkout setup', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 9,
                'name' => 'Audio, Music & Voice Production',
                'slug' => 'audio-music-voice-production',
                'icon' => 'mic',
                'description' => 'Voice overs across languages, ad jingles, sound design, podcast production, dubbing, and mixing.',
                'legacy_slugs' => ['audio-music-voice-production'],
                'subcategories' => [
                    'Voice Over',
                    'Hindi Voice Over',
                    'English Voice Over',
                    'Regional Language Voice Over',
                    'Advertisement Jingles',
                    'Background Music',
                    'Music Production',
                    'Sound Design',
                    'Audio Editing',
                    'Podcast Production',
                    'Dubbing',
                    'Sound Mixing',
                    'Sound Recording',
                    'Audio Branding',
                    'Music Composition',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Audio, Voice & Music Sample',
                    'allowed_media_types' => 'link,video,image',
                    'fields' => [
                        ['key' => 'audio_url', 'label' => 'Audio / Reel Sample URL', 'type' => 'url', 'placeholder' => 'https://soundcloud.com/... or Google Drive audio link', 'required' => false],
                        ['key' => 'language', 'label' => 'Language(s)', 'type' => 'text', 'placeholder' => 'Hindi, English, Gujarati, Marathi', 'required' => false],
                        ['key' => 'voice_type', 'label' => 'Voice / Audio Style', 'type' => 'text', 'placeholder' => 'Warm Commercial Baritone, Energetic Radio Jingle', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 10,
                'name' => 'Print, Packaging & Merchandise',
                'slug' => 'print-packaging-merchandise',
                'icon' => 'package',
                'description' => 'Packaging boxes, labels, commercial printing, flex/standees, corporate gifts, signage, and merch.',
                'legacy_slugs' => ['print-packaging-merchandise'],
                'subcategories' => [
                    'Product Packaging',
                    'Packaging Design',
                    'Product Labels',
                    'Box Design',
                    'Printing Services',
                    'Offset Printing',
                    'Digital Printing',
                    'Flex & Banner Printing',
                    'Standee Printing',
                    'Brochure Printing',
                    'Catalogue Printing',
                    'Corporate Gifts',
                    'Merchandise Design',
                    'T-shirt Printing',
                    'Promotional Products',
                    'Signage & Branding',
                    'Exhibition Graphics',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Print, Packaging & Merch Sample',
                    'allowed_media_types' => 'image,link',
                    'fields' => [
                        ['key' => 'material', 'label' => 'Material / Substrate', 'type' => 'text', 'placeholder' => '350 GSM Rigid Kraft, Matte Laminated Carton, 240 GSM Cotton', 'required' => false],
                        ['key' => 'printing_type', 'label' => 'Print & Finish Method', 'type' => 'text', 'placeholder' => 'Offset 4-Color + Spot UV & Gold Foil', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 11,
                'name' => 'Events, Activations & Experiences',
                'slug' => 'events-activations-experiences',
                'icon' => 'calendar',
                'description' => 'Corporate events, launches, mall/brand activations, stalls, live streaming, and artist management.',
                'legacy_slugs' => ['events-activations-experiences'],
                'subcategories' => [
                    'Corporate Events',
                    'Product Launch Events',
                    'Brand Activation',
                    'Exhibition & Trade Shows',
                    'Event Management',
                    'Stage & Set Design',
                    'Stall Design',
                    'Event Photography',
                    'Event Videography',
                    'Live Streaming',
                    'Celebrity Management',
                    'Artist Management',
                    'Event Promotion',
                    'Experiential Marketing',
                    'Wedding & Social Events',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Event & Activation Showcase',
                    'allowed_media_types' => 'image,video,link',
                    'fields' => [
                        ['key' => 'role', 'label' => 'Execution Role', 'type' => 'text', 'placeholder' => 'End-to-End Event Production, Exhibition Stall Design', 'required' => false],
                        ['key' => 'location', 'label' => 'Venue / City & Scale', 'type' => 'text', 'placeholder' => 'Mumbai Jio World · 1,200+ attendees', 'required' => false],
                    ],
                ],
            ],
            [
                'order' => 12,
                'name' => 'Production Houses, Agencies & Creative Teams',
                'slug' => 'production-houses-agencies-creative-teams',
                'icon' => 'briefcase',
                'description' => 'Full-service agencies, film/photo studios, animation houses, talent & casting teams.',
                'legacy_slugs' => ['production-teams', 'production-houses-agencies-creative-teams'],
                'subcategories' => [
                    'Advertising Agencies',
                    'Digital Marketing Agencies',
                    'Creative Agencies',
                    'Video Production Houses',
                    'Film Production Houses',
                    'Photography Studios',
                    'Branding Agencies',
                    'Social Media Agencies',
                    'Animation Studios',
                    'Event Production Companies',
                    'Influencer Marketing Agencies',
                    'Full-Service Production Teams',
                    'Casting Agencies',
                    'Talent Management Agencies',
                ],
                'legacy_sub_map' => [],
                'portfolio' => [
                    'label' => 'Agency / Production House Case Study',
                    'allowed_media_types' => 'video,image,link',
                    'fields' => [
                        ['key' => 'team_members', 'label' => 'Team Size & Key Crew', 'type' => 'text', 'placeholder' => '12-member in-house unit (Directors, Designers, Media Buyers)', 'required' => false],
                        ['key' => 'service_capabilities', 'label' => 'Service Capabilities', 'type' => 'text', 'placeholder' => 'Script-to-Screen TVC, Multi-city Rollout, Studio Rental', 'required' => false],
                    ],
                ],
            ],
        ];
    }

    /**
     * Audit or execute non-destructive master category synchronization.
     *
     * @return array<string, mixed>
     */
    public static function sync(PDO $pdo, bool $dryRun = false): array
    {
        $catalog = self::masterCatalog();
        $report = [
            'dry_run' => $dryRun,
            'existing_categories_before' => (int) $pdo->query("SELECT COUNT(*) FROM `categories`")->fetchColumn(),
            'existing_subcategories_before' => (int) $pdo->query("SELECT COUNT(*) FROM `subcategories`")->fetchColumn(),
            'mapped_categories' => [],
            'inserted_categories' => [],
            'mapped_subcategories' => [],
            'inserted_subcategories' => [],
            'legacy_deactivated_categories' => [],
            'legacy_deactivated_subcategories' => [],
            'portfolio_configs_synced' => 0,
        ];

        $findCatBySlug = $pdo->prepare("SELECT * FROM `categories` WHERE `slug` = :s LIMIT 1");
        $findCatByName = $pdo->prepare("SELECT * FROM `categories` WHERE LOWER(`name`) = LOWER(:n) LIMIT 1");
        $updateCat = $pdo->prepare(
            "UPDATE `categories` SET `name` = :n, `slug` = :s, `icon` = :i, `description` = :d, `sort_order` = :o, `is_active` = 1 WHERE `id` = :id"
        );
        $insertCat = $pdo->prepare(
            "INSERT INTO `categories` (`name`, `slug`, `icon`, `description`, `sort_order`, `is_active`) VALUES (:n, :s, :i, :d, :o, 1)"
        );

        $findSubBySlug = $pdo->prepare("SELECT * FROM `subcategories` WHERE `category_id` = :cid AND `slug` = :s LIMIT 1");
        $findSubByName = $pdo->prepare("SELECT * FROM `subcategories` WHERE `category_id` = :cid AND LOWER(`name`) = LOWER(:n) LIMIT 1");
        $updateSub = $pdo->prepare(
            "UPDATE `subcategories` SET `name` = :n, `slug` = :s, `sort_order` = :o, `is_active` = 1 WHERE `id` = :id"
        );
        $insertSub = $pdo->prepare(
            "INSERT INTO `subcategories` (`category_id`, `name`, `slug`, `sort_order`, `is_active`) VALUES (:cid, :n, :s, :o, 1)"
        );

        $upsertPortfolioCfg = $pdo->prepare(
            "INSERT INTO `portfolio_category_configs` (`category_id`, `config_label`, `fields_json`, `allowed_media_types`, `is_active`)
             VALUES (:cid, :label, :fields, :media, 1)
             ON DUPLICATE KEY UPDATE `config_label` = VALUES(`config_label`), `fields_json` = VALUES(`fields_json`), `allowed_media_types` = VALUES(`allowed_media_types`)"
        );

        $hasPortfolioTable = (bool) $pdo->query(
            "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'portfolio_category_configs'"
        )->fetchColumn();

        $masterCategoryIds = [];

        $run = function () use (
            $pdo,
            $catalog,
            &$report,
            &$masterCategoryIds,
            $dryRun,
            $findCatBySlug,
            $findCatByName,
            $updateCat,
            $insertCat,
            $findSubBySlug,
            $findSubByName,
            $updateSub,
            $insertSub,
            $upsertPortfolioCfg,
            $hasPortfolioTable
        ): void {
            // Preserve legacy 'creative-agencies' row (#6) cleanly as inactive alias (never delete)
            $findCatBySlug->execute([':s' => 'creative-agencies']);
            $legacyAgencyRow = $findCatBySlug->fetch();
            if ($legacyAgencyRow && (int) $legacyAgencyRow['is_active'] === 1) {
                if (!$dryRun) {
                    $pdo->prepare(
                        "UPDATE `categories` SET `is_active` = 0, `sort_order` = 99, `description` = :d WHERE `id` = :id"
                    )->execute([
                        ':d' => 'Legacy alias preserved; mapped into Production Houses, Agencies & Creative Teams.',
                        ':id' => (int) $legacyAgencyRow['id'],
                    ]);
                    $pdo->prepare(
                        "UPDATE `subcategories` SET `is_active` = 0 WHERE `category_id` = :cid AND `slug` = 'influencer-campaigns'"
                    )->execute([':cid' => (int) $legacyAgencyRow['id']]);
                }
                $report['legacy_deactivated_categories'][] = (int) $legacyAgencyRow['id'] . ' (' . $legacyAgencyRow['name'] . ')';
            }

            foreach ($catalog as $catDef) {
                $matched = null;
                foreach ($catDef['legacy_slugs'] as $candSlug) {
                    $findCatBySlug->execute([':s' => $candSlug]);
                    $found = $findCatBySlug->fetch();
                    if ($found) {
                        $matched = $found;
                        break;
                    }
                }
                if (!$matched) {
                    $findCatByName->execute([':n' => $catDef['name']]);
                    $matched = $findCatByName->fetch() ?: null;
                }

                if ($matched) {
                    $catId = (int) $matched['id'];
                    if (!$dryRun) {
                        $updateCat->execute([
                            ':n' => $catDef['name'],
                            ':s' => $catDef['slug'],
                            ':i' => $catDef['icon'],
                            ':d' => $catDef['description'],
                            ':o' => $catDef['order'],
                            ':id' => $catId,
                        ]);
                    }
                    $report['mapped_categories'][] = "ID {$catId}: {$matched['name']} -> {$catDef['name']}";
                } else {
                    if (!$dryRun) {
                        $insertCat->execute([
                            ':n' => $catDef['name'],
                            ':s' => $catDef['slug'],
                            ':i' => $catDef['icon'],
                            ':d' => $catDef['description'],
                            ':o' => $catDef['order'],
                        ]);
                        $catId = (int) $pdo->lastInsertId();
                    } else {
                        $catId = 0;
                    }
                    $report['inserted_categories'][] = $catDef['name'];
                }

                if ($catId > 0) {
                    $masterCategoryIds[] = $catId;
                }

                // Preserve ad-film-production legacy row on ID 5 (moved to Video Production as canonical active)
                if ($catDef['slug'] === 'production-houses-agencies-creative-teams' && $catId > 0) {
                    $findSubBySlug->execute([':cid' => $catId, ':s' => 'ad-film-production']);
                    $legacyAdFilm = $findSubBySlug->fetch();
                    if ($legacyAdFilm && (int) $legacyAdFilm['is_active'] === 1) {
                        if (!$dryRun) {
                            $pdo->prepare("UPDATE `subcategories` SET `is_active` = 0 WHERE `id` = :id")
                                ->execute([':id' => (int) $legacyAdFilm['id']]);
                        }
                        $report['legacy_deactivated_subcategories'][] = $legacyAdFilm['id'] . ' (ad-film-production)';
                    }
                }

                if ($catId > 0) {
                    // First pass: map explicit legacy slugs -> normalized target names
                    $reverseLegacyMap = [];
                    foreach ($catDef['legacy_sub_map'] as $oldSlug => $targetName) {
                        $reverseLegacyMap[$targetName] = $oldSlug;
                    }

                    $subOrder = 1;
                    foreach ($catDef['subcategories'] as $subName) {
                        $subSlug = Sanitizer::slug($subName);
                        $foundSub = null;

                        if (isset($reverseLegacyMap[$subName])) {
                            $findSubBySlug->execute([':cid' => $catId, ':s' => $reverseLegacyMap[$subName]]);
                            $foundSub = $findSubBySlug->fetch() ?: null;
                        }
                        if (!$foundSub) {
                            $findSubBySlug->execute([':cid' => $catId, ':s' => $subSlug]);
                            $foundSub = $findSubBySlug->fetch() ?: null;
                        }
                        if (!$foundSub) {
                            $findSubByName->execute([':cid' => $catId, ':n' => $subName]);
                            $foundSub = $findSubByName->fetch() ?: null;
                        }

                        if ($foundSub) {
                            if (!$dryRun) {
                                $updateSub->execute([
                                    ':n' => $subName,
                                    ':s' => $subSlug,
                                    ':o' => $subOrder,
                                    ':id' => (int) $foundSub['id'],
                                ]);
                            }
                            if ($foundSub['name'] !== $subName || $foundSub['slug'] !== $subSlug) {
                                $report['mapped_subcategories'][] = "ID {$foundSub['id']} (Cat {$catId}): {$foundSub['name']} -> {$subName}";
                            }
                        } else {
                            if (!$dryRun) {
                                $insertSub->execute([
                                    ':cid' => $catId,
                                    ':n' => $subName,
                                    ':s' => $subSlug,
                                    ':o' => $subOrder,
                                ]);
                            }
                            $report['inserted_subcategories'][] = "{$catDef['name']} -> {$subName}";
                        }
                        $subOrder++;
                    }

                    if ($hasPortfolioTable && !$dryRun) {
                        $upsertPortfolioCfg->execute([
                            ':cid' => $catId,
                            ':label' => $catDef['portfolio']['label'],
                            ':fields' => json_encode($catDef['portfolio']['fields'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                            ':media' => $catDef['portfolio']['allowed_media_types'],
                        ]);
                        $report['portfolio_configs_synced']++;
                    } elseif ($hasPortfolioTable && $dryRun) {
                        $report['portfolio_configs_synced']++;
                    }
                }
            }
        };

        if ($dryRun) {
            $run();
        } else {
            $startedTx = false;
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
                $startedTx = true;
            }
            try {
                $run();
                if ($startedTx) {
                    $pdo->commit();
                }
            } catch (\Throwable $e) {
                if ($startedTx && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }

        $report['active_categories_after'] = $dryRun ? count($catalog) : (int) $pdo->query("SELECT COUNT(*) FROM `categories` WHERE `is_active` = 1")->fetchColumn();
        $report['active_subcategories_after'] = $dryRun
            ? array_sum(array_map(static fn (array $c): int => count($c['subcategories']), $catalog))
            : (int) $pdo->query("SELECT COUNT(*) FROM `subcategories` WHERE `is_active` = 1")->fetchColumn();

        return $report;
    }
}

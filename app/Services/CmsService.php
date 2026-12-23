<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;
use PDO;
use RuntimeException;

/**
 * Superadmin Website CMS, Legal Policy Versioning & Footer Settings Service.
 * Handles draft/publish/preview, revision snapshots, safe HTML sanitization, and graceful fallbacks.
 */
final class CmsService
{
    private PDO $pdo;
    private AdminLogService $logs;
    private ?bool $hasTablesCache = null;

    /** @var array<string, string> */
    public const PAGE_LABELS = [
        'home' => 'Homepage',
        'creators' => 'Find Creators',
        'requirements' => 'Brand Briefs / Requirements',
        'pricing' => 'Membership Plans',
        'how_it_works' => 'How It Works',
        'contact' => 'Contact Us & Support Desk',
        'legal_terms' => 'Legal — Terms & Conditions',
        'legal_privacy' => 'Legal — Privacy Policy',
        'legal_cookies' => 'Legal — Cookie Policy',
        'footer' => 'Footer Settings',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->logs = new AdminLogService($pdo);
    }

    public function tablesExist(): bool
    {
        if ($this->hasTablesCache !== null) {
            return $this->hasTablesCache;
        }
        try {
            $cnt = (int) $this->pdo->query(
                "SELECT COUNT(*) FROM `information_schema`.`TABLES`
                 WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'cms_sections'"
            )->fetchColumn();
            return $this->hasTablesCache = ($cnt > 0);
        } catch (\Throwable $e) {
            return $this->hasTablesCache = false;
        }
    }

    /**
     * Complete baseline defaults so public pages always render safely even before CMS edits.
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function defaultCatalog(): array
    {
        return [
            'home' => [
                'hero' => [
                    'label' => 'Hero Banner',
                    'title' => 'Hire KYC-verified creators ranked right in your city & locality.',
                    'subtitle' => 'Publish brand campaign requirements for free, receive structured quotations from vetted talent, and collaborate with built-in privacy protection.',
                    'cta_text' => 'Post a Requirement Free',
                    'cta_url' => '/register?role=brand',
                    'extra' => [
                        'badge' => 'Where Brands Meet Creators',
                        'secondary_cta_text' => 'Join as a Creator',
                        'secondary_cta_url' => '/register?role=creator',
                    ],
                    'display_order' => 1,
                ],
                'intro' => [
                    'label' => 'Categories & Disciplines Intro',
                    'title' => 'Every creative discipline in one marketplace',
                    'subtitle' => 'Browse specialists across content creation, design, photography, video production, and full-service agencies.',
                    'cta_text' => 'Browse All Categories',
                    'cta_url' => '/creators',
                    'extra' => ['badge' => 'Creative Categories'],
                    'display_order' => 2,
                ],
                'how_it_works' => [
                    'label' => 'Workflow Summary',
                    'title' => 'Built for transparent brand-creator collaboration',
                    'subtitle' => 'Switch roles to see how COLLABZA protects privacy while accelerating qualified quotations.',
                    'extra' => ['badge' => 'Workflow'],
                    'display_order' => 3,
                ],
                'features' => [
                    'label' => 'Platform Features & Trust Highlights',
                    'title' => 'Engineered for high-trust collaboration',
                    'subtitle' => 'Every requirement, verification document, quotation, and conversation follows clear platform guardrails.',
                    'body_html' => '<p>Mandatory creator KYC, staged lead access, and creator-initiated contact unlocking protect privacy while ensuring accountable project delivery.</p>',
                    'extra' => ['badge' => 'Platform Highlights'],
                    'display_order' => 4,
                ],
                'trust' => [
                    'label' => 'Trust & CTA Band',
                    'title' => 'Ready to launch your next campaign or elevate your creator ranking?',
                    'subtitle' => 'Brands join and post requirements for free. Verified creators compete fairly on locality and city performance.',
                    'cta_text' => 'Register Brand Free',
                    'cta_url' => '/register?role=brand',
                    'extra' => ['badge' => 'Get Started', 'secondary_cta_text' => 'Join as Creator', 'secondary_cta_url' => '/register?role=creator'],
                    'display_order' => 5,
                ],
                'stats' => [
                    'label' => 'Marketplace Statistics Labels',
                    'title' => 'Live Marketplace Metrics',
                    'subtitle' => 'Counts reflect active database records.',
                    'extra' => [
                        'creators_label' => 'Registered on COLLABZA',
                        'brands_label' => 'Active brand accounts',
                        'verified_label' => 'Admin-verified professionals',
                        'requirements_label' => 'Live brand requirements',
                    ],
                    'display_order' => 6,
                ],
            ],
            'creators' => [
                'hero' => [
                    'label' => 'Directory Header',
                    'title' => 'Explore Verified Creative Professionals',
                    'subtitle' => 'Search by specialty, city, or locality. Locality-level rankings take priority over city-level rankings when searching specific neighborhoods.',
                    'cta_text' => 'Join COLLABZA',
                    'cta_url' => '/register/creator',
                    'extra' => ['badge' => 'Creator & Agency Directory'],
                    'display_order' => 1,
                ],
                'intro' => [
                    'label' => 'Supporting Notice',
                    'title' => 'Hyperlocal Discovery Without Direct Contact Leaks',
                    'subtitle' => 'Public creator profiles keep personal phone numbers and private emails protected until a qualified collaboration thread opens.',
                    'display_order' => 2,
                ],
            ],
            'requirements' => [
                'hero' => [
                    'label' => 'Requirements Header',
                    'title' => 'Active Brand Requirements',
                    'subtitle' => 'Requirements are distributed in configurable stages: Top 5 paid members receive immediate access, followed by Positions 6-10, remaining paid members, and free members after 24 hours.',
                    'cta_text' => 'Post a Requirement Free',
                    'cta_url' => '/register/brand',
                    'extra' => ['badge' => 'Staged Lead Marketplace'],
                    'display_order' => 1,
                ],
                'intro' => [
                    'label' => 'Supporting Notice',
                    'title' => 'Moderated Campaign Briefs',
                    'subtitle' => 'Every brand requirement undergoes moderation before entering creator lead distribution.',
                    'display_order' => 2,
                ],
            ],
            'pricing' => [
                'hero' => [
                    'label' => 'Membership Plans Header',
                    'title' => 'Annual Membership & Ranking Slabs',
                    'subtitle' => 'All creator memberships are annual (365 days) with manual offline payment approval. Brands always register and post requirements for free.',
                    'cta_text' => 'Apply for Membership',
                    'cta_url' => '/register?role=creator',
                    'extra' => ['badge' => 'Creator Memberships'],
                    'display_order' => 1,
                ],
                'intro' => [
                    'label' => 'Ranking & Eligibility Overview',
                    'title' => 'Fair, KYC-Gated Priority Slabs',
                    'subtitle' => 'Priority ranking positions (1-20) require both an active paid membership and approved identity KYC. Pricing is governed strictly in Package Management.',
                    'display_order' => 2,
                ],
                'faq' => [
                    'label' => 'Membership FAQ',
                    'title' => 'Frequently Asked Questions',
                    'subtitle' => 'Common questions on annual memberships, manual payment approval, and priority lead access.',
                    'body_html' => '<p><strong>Do brands pay to post requirements?</strong><br>No. Brand registration and campaign brief submission are completely free.</p><p><strong>Does payment approval verify my KYC badge automatically?</strong><br>No. Payment verification and KYC identity approval are reviewed separately to preserve marketplace trust.</p>',
                    'display_order' => 3,
                ],
            ],
            'how_it_works' => [
                'hero' => [
                    'label' => 'How It Works Header',
                    'title' => 'How COLLABZA Works',
                    'subtitle' => 'Designed around strict privacy protection, mandatory creator KYC, independent local ranking, and fair staged lead access.',
                    'cta_text' => 'Create Free Account',
                    'cta_url' => '/register',
                    'extra' => ['badge' => 'Platform Architecture & Trust'],
                    'display_order' => 1,
                ],
                'steps' => [
                    'label' => 'Core Trust Pillars Intro',
                    'title' => 'Built for Verified, Transparent Collaborations',
                    'subtitle' => 'From brief moderation to creator-initiated contact unlocking, every step protects both brands and creators.',
                    'display_order' => 2,
                ],
            ],
            'contact' => [
                'hero' => [
                    'label' => 'Contact Page Header',
                    'title' => 'Get in Touch with COLLABZA',
                    'subtitle' => 'Send a partnership or platform inquiry, or submit a support request linked to your registered account and city.',
                    'extra' => ['badge' => 'Contact & Support'],
                    'display_order' => 1,
                ],
            ],
            'legal_terms' => [
                'document' => [
                    'label' => 'Terms & Conditions Document',
                    'title' => 'Terms & Conditions',
                    'subtitle' => 'Governing terms for using the COLLABZA marketplace as a Brand, Creator, Agency, or authorized Partner.',
                    'body_html' => self::defaultTermsHtml(),
                    'extra' => [
                        'version' => 'v1.0',
                        'effective_date' => 'Pending Owner Review',
                        'review_notice' => 'Initial draft prepared for owner legal review before formal entity publication.',
                    ],
                    'display_order' => 1,
                ],
            ],
            'legal_privacy' => [
                'document' => [
                    'label' => 'Privacy Policy Document',
                    'title' => 'Privacy Policy',
                    'subtitle' => 'How COLLABZA collects, safeguards, processes, and restricts access to account, KYC, payment, and collaboration data.',
                    'body_html' => self::defaultPrivacyHtml(),
                    'extra' => [
                        'version' => 'v1.0',
                        'effective_date' => 'Pending Owner Review',
                        'review_notice' => 'Initial draft prepared for owner legal review before formal entity publication.',
                    ],
                    'display_order' => 1,
                ],
            ],
            'legal_cookies' => [
                'document' => [
                    'label' => 'Cookie Policy Document',
                    'title' => 'Cookie Policy',
                    'subtitle' => 'Details of essential cookies and browser storage used to operate COLLABZA securely.',
                    'body_html' => self::defaultCookieHtml(),
                    'extra' => [
                        'version' => 'v1.0',
                        'effective_date' => 'Pending Owner Review',
                        'review_notice' => 'Initial draft prepared for owner legal review.',
                    ],
                    'display_order' => 1,
                ],
            ],
            'footer' => [
                'brand' => [
                    'label' => 'Footer Brand Summary & Attribution',
                    'title' => 'The COLLABZA',
                    'subtitle' => 'COLLABZA connects brands with creators, influencers, models, designers and creative professionals to make meaningful collaborations easier.',
                    'extra' => [
                        'tdc_prefix' => 'Developed by',
                        'tdc_label' => 'TDC',
                        'tdc_full_name' => 'The Digital Connect',
                        'tdc_url' => 'https://www.thedigitalconnect.in/',
                    ],
                    'display_order' => 1,
                ],
                'links' => [
                    'label' => 'Footer Navigation Labels & Visibility',
                    'title' => 'Footer Navigation',
                    'subtitle' => 'Manage footer column headings and links cleanly.',
                    'extra' => [
                        'show_blog_link' => '1',
                        'show_support_link' => '1',
                        'show_inquiry_link' => '1',
                        'show_cookie_link' => '1',
                        'marketplace_heading' => 'Marketplace',
                        'legal_heading' => 'Legal',
                        'resources_heading' => 'Resources',
                        'trust_heading' => 'Platform Trust',
                    ],
                    'display_order' => 2,
                ],
            ],
        ];
    }

    /**
     * Load resolved sections for a page (with safe defaults + optional draft preview).
     *
     * @return array<string, array<string, mixed>>
     */
    public function pageData(string $pageKey, bool $previewDraft = false): array
    {
        $defaults = self::defaultCatalog()[$pageKey] ?? [];
        $result = [];
        foreach ($defaults as $sKey => $def) {
            $result[$sKey] = [
                'id' => 0,
                'page_key' => $pageKey,
                'section_key' => $sKey,
                'label' => (string) ($def['label'] ?? ucfirst($sKey)),
                'title' => (string) ($def['title'] ?? ''),
                'subtitle' => (string) ($def['subtitle'] ?? ''),
                'body_html' => (string) ($def['body_html'] ?? ''),
                'cta_text' => (string) ($def['cta_text'] ?? ''),
                'cta_url' => (string) ($def['cta_url'] ?? ''),
                'image_path' => (string) ($def['image_path'] ?? ''),
                'image_alt' => (string) ($def['image_alt'] ?? ''),
                'extra' => is_array($def['extra'] ?? null) ? $def['extra'] : [],
                'display_order' => (int) ($def['display_order'] ?? 0),
                'is_visible' => 1,
                'status' => 'published',
                'has_draft' => false,
                'updated_at' => null,
                'published_at' => null,
            ];
        }

        if (!$this->tablesExist()) {
            return $result;
        }

        $stmt = $this->pdo->prepare(
            "SELECT * FROM `cms_sections` WHERE `page_key` = :pk ORDER BY `display_order` ASC, `id` ASC"
        );
        $stmt->execute([':pk' => $pageKey]);
        $rows = $stmt->fetchAll() ?: [];

        foreach ($rows as $row) {
            $sKey = (string) $row['section_key'];
            $base = $result[$sKey] ?? [
                'id' => (int) $row['id'],
                'page_key' => $pageKey,
                'section_key' => $sKey,
                'label' => ucwords(str_replace('_', ' ', $sKey)),
                'title' => '',
                'subtitle' => '',
                'body_html' => '',
                'cta_text' => '',
                'cta_url' => '',
                'image_path' => '',
                'image_alt' => '',
                'extra' => [],
                'display_order' => 0,
                'is_visible' => 1,
                'status' => 'published',
                'has_draft' => false,
                'updated_at' => null,
                'published_at' => null,
            ];

            $payload = $row;
            $hasDraft = !empty($row['draft_payload_json']);
            if ($previewDraft && $hasDraft) {
                $draft = json_decode((string) $row['draft_payload_json'], true);
                if (is_array($draft)) {
                    $payload = array_merge($row, $draft);
                }
            }

            $extra = [];
            if (!empty($payload['extra_json'])) {
                $decoded = json_decode((string) $payload['extra_json'], true);
                if (is_array($decoded)) {
                    $extra = $decoded;
                }
            }

            $result[$sKey] = [
                'id' => (int) $row['id'],
                'page_key' => $pageKey,
                'section_key' => $sKey,
                'label' => (string) ($base['label'] ?? ucwords(str_replace('_', ' ', $sKey))),
                'title' => trim((string) ($payload['title'] ?? '')) !== '' ? (string) $payload['title'] : $base['title'],
                'subtitle' => trim((string) ($payload['subtitle'] ?? '')) !== '' ? (string) $payload['subtitle'] : $base['subtitle'],
                'body_html' => trim((string) ($payload['body_html'] ?? '')) !== '' ? HtmlSanitizerService::sanitize((string) $payload['body_html']) : $base['body_html'],
                'cta_text' => trim((string) ($payload['cta_text'] ?? '')) !== '' ? (string) $payload['cta_text'] : $base['cta_text'],
                'cta_url' => trim((string) ($payload['cta_url'] ?? '')) !== '' ? (string) $payload['cta_url'] : $base['cta_url'],
                'image_path' => (string) ($payload['image_path'] ?? $base['image_path']),
                'image_alt' => (string) ($payload['image_alt'] ?? $base['image_alt']),
                'extra' => array_merge($base['extra'], $extra),
                'display_order' => (int) ($payload['display_order'] ?? $base['display_order']),
                'is_visible' => isset($payload['is_visible']) ? (int) $payload['is_visible'] : 1,
                'status' => (string) ($row['status'] ?? 'published'),
                'has_draft' => $hasDraft,
                'updated_at' => $row['updated_at'] ?? null,
                'published_at' => $row['published_at'] ?? null,
            ];
        }

        uasort($result, static fn (array $a, array $b): int => ($a['display_order'] ?? 0) <=> ($b['display_order'] ?? 0));
        return $result;
    }

    /**
     * Convenience helper for rendering footer across public & dashboard layouts.
     *
     * @return array<string, mixed>
     */
    public function footerData(): array
    {
        $data = $this->pageData('footer', false);
        $brand = $data['brand'] ?? [];
        $links = $data['links'] ?? [];
        $bExtra = $brand['extra'] ?? [];
        $lExtra = $links['extra'] ?? [];

        $rawTdcUrl = trim((string) ($bExtra['tdc_url'] ?? ''));
        $safeTdcUrl = $rawTdcUrl !== '' ? Sanitizer::safeUrl($rawTdcUrl) : null;

        return [
            'brand_title' => (string) ($brand['title'] ?? 'The COLLABZA'),
            'brand_subtitle' => (string) ($brand['subtitle'] ?? 'Connecting brands with KYC-verified influencers, designers, photographers, videographers, and creative teams.'),
            'tdc_prefix' => (string) ($bExtra['tdc_prefix'] ?? 'Developed by'),
            'tdc_label' => (string) ($bExtra['tdc_label'] ?? 'TDC'),
            'tdc_full_name' => (string) ($bExtra['tdc_full_name'] ?? 'The Digital Connect'),
            'tdc_url' => $safeTdcUrl,
            'show_blog_link' => ((string) ($lExtra['show_blog_link'] ?? '1')) === '1',
            'show_support_link' => ((string) ($lExtra['show_support_link'] ?? '1')) === '1',
            'show_inquiry_link' => ((string) ($lExtra['show_inquiry_link'] ?? '1')) === '1',
            'show_cookie_link' => ((string) ($lExtra['show_cookie_link'] ?? '1')) === '1',
            'marketplace_heading' => (string) ($lExtra['marketplace_heading'] ?? 'Marketplace'),
            'legal_heading' => (string) ($lExtra['legal_heading'] ?? 'Legal'),
            'resources_heading' => (string) ($lExtra['resources_heading'] ?? 'Resources'),
            'trust_heading' => (string) ($lExtra['trust_heading'] ?? 'Platform Trust'),
        ];
    }

    /**
     * Current published policy versions & effective dates for registration consent logging.
     *
     * @return array{terms_version: string, privacy_version: string, cookie_version: string}
     */
    public function legalVersionMeta(): array
    {
        $terms = $this->pageData('legal_terms')['document']['extra'] ?? [];
        $privacy = $this->pageData('legal_privacy')['document']['extra'] ?? [];
        $cookies = $this->pageData('legal_cookies')['document']['extra'] ?? [];

        return [
            'terms_version' => trim((string) ($terms['version'] ?? 'v1.0')) ?: 'v1.0',
            'privacy_version' => trim((string) ($privacy['version'] ?? 'v1.0')) ?: 'v1.0',
            'cookie_version' => trim((string) ($cookies['version'] ?? 'v1.0')) ?: 'v1.0',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function sectionsForAdmin(string $pageKey): array
    {
        if (!isset(self::PAGE_LABELS[$pageKey])) {
            $pageKey = 'home';
        }
        $merged = $this->pageData($pageKey, false);

        // Attach raw draft payload info when available so editor sees exact draft vs published
        if ($this->tablesExist()) {
            $stmt = $this->pdo->prepare("SELECT * FROM `cms_sections` WHERE `page_key` = :pk");
            $stmt->execute([':pk' => $pageKey]);
            foreach ($stmt->fetchAll() ?: [] as $row) {
                $sKey = (string) $row['section_key'];
                if (isset($merged[$sKey]) && !empty($row['draft_payload_json'])) {
                    $draft = json_decode((string) $row['draft_payload_json'], true);
                    if (is_array($draft)) {
                        $merged[$sKey]['draft'] = $draft;
                    }
                }
            }
        }
        return array_values($merged);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function revisionsForSection(int $sectionId, int $limit = 15): array
    {
        if (!$this->tablesExist() || $sectionId <= 0) {
            return [];
        }
        $stmt = $this->pdo->prepare(
            "SELECT r.*, u.`full_name` AS `actor_name`
             FROM `cms_revisions` r
             LEFT JOIN `users` u ON u.`id` = r.`created_by`
             WHERE r.`section_id` = :sid
             ORDER BY r.`revision_no` DESC, r.`id` DESC
             LIMIT " . max(1, min(50, $limit))
        );
        $stmt->execute([':sid' => $sectionId]);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @param array<string, mixed> $input
     */
    public function saveSection(
        int $actorId,
        string $pageKey,
        string $sectionKey,
        array $input,
        string $mode = 'publish',
        ?string $changeNote = null,
        ?string $ip = null
    ): int {
        if (!isset(self::PAGE_LABELS[$pageKey])) {
            throw new RuntimeException('Unsupported CMS page selected.');
        }
        $cleanSec = preg_replace('/[^a-z0-9_]+/', '_', strtolower(trim($sectionKey))) ?? '';
        if ($cleanSec === '') {
            throw new RuntimeException('Invalid section identifier.');
        }

        $title = Sanitizer::cleanText((string) ($input['title'] ?? ''), 220);
        $subtitle = Sanitizer::cleanText((string) ($input['subtitle'] ?? ''), 500);
        $bodyHtml = HtmlSanitizerService::sanitize((string) ($input['body_html'] ?? ''));
        $ctaText = Sanitizer::cleanText((string) ($input['cta_text'] ?? ''), 100);
        $ctaUrl = $this->sanitizeCtaUrl((string) ($input['cta_url'] ?? ''));
        $imageAlt = Sanitizer::cleanText((string) ($input['image_alt'] ?? ''), 200);
        $imagePath = isset($input['image_path']) ? Sanitizer::cleanText((string) $input['image_path'], 255) : null;
        $displayOrder = max(0, (int) ($input['display_order'] ?? 0));
        $isVisible = ((string) ($input['is_visible'] ?? '1')) === '1' ? 1 : 0;

        $extraClean = [];
        if (isset($input['extra']) && is_array($input['extra'])) {
            foreach ($input['extra'] as $ek => $ev) {
                $k = preg_replace('/[^a-z0-9_]+/', '_', strtolower(trim((string) $ek))) ?? '';
                if ($k === '') {
                    continue;
                }
                if (str_ends_with($k, '_url') && trim((string) $ev) !== '') {
                    $safeExtraUrl = $this->sanitizeCtaUrl((string) $ev);
                    if ($safeExtraUrl === '') {
                        throw new RuntimeException("Invalid URL provided for {$k}. Use a safe relative path or https:// URL.");
                    }
                    $extraClean[$k] = $safeExtraUrl;
                } else {
                    $extraClean[$k] = Sanitizer::cleanText((string) $ev, 400);
                }
            }
        }
        $extraJson = $extraClean !== [] ? json_encode($extraClean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        // Fetch existing section or initialize from defaults
        $find = $this->pdo->prepare("SELECT * FROM `cms_sections` WHERE `page_key` = :pk AND `section_key` = :sk LIMIT 1");
        $find->execute([':pk' => $pageKey, ':sk' => $cleanSec]);
        $existing = $find->fetch();

        $resolvedImage = ($imagePath !== null && $imagePath !== '') ? $imagePath : ($existing['image_path'] ?? null);
        $snapshot = [
            'title' => $title,
            'subtitle' => $subtitle,
            'body_html' => $bodyHtml,
            'cta_text' => $ctaText,
            'cta_url' => $ctaUrl,
            'image_path' => $resolvedImage,
            'image_alt' => $imageAlt,
            'extra_json' => $extraJson,
            'display_order' => $displayOrder,
            'is_visible' => $isVisible,
        ];
        $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        if (!$existing) {
            $pubTitle = $mode === 'publish' ? $title : ($this->defaultField($pageKey, $cleanSec, 'title'));
            $pubSub = $mode === 'publish' ? $subtitle : ($this->defaultField($pageKey, $cleanSec, 'subtitle'));
            $pubBody = $mode === 'publish' ? $bodyHtml : ($this->defaultField($pageKey, $cleanSec, 'body_html'));
            $ins = $this->pdo->prepare(
                "INSERT INTO `cms_sections`
                 (`page_key`, `section_key`, `title`, `subtitle`, `body_html`, `cta_text`, `cta_url`,
                  `image_path`, `image_alt`, `extra_json`, `display_order`, `is_visible`, `status`,
                  `draft_payload_json`, `draft_updated_by`, `published_by`, `published_at`)
                 VALUES
                 (:pk, :sk, :title, :sub, :body, :ctat, :ctau,
                  :img, :ialt, :extra, :ord, :vis, :st,
                  :draft, :duid, :puid, :pat)"
            );
            $ins->execute([
                ':pk' => $pageKey,
                ':sk' => $cleanSec,
                ':title' => $pubTitle,
                ':sub' => $pubSub,
                ':body' => $pubBody,
                ':ctat' => $mode === 'publish' ? $ctaText : $this->defaultField($pageKey, $cleanSec, 'cta_text'),
                ':ctau' => $mode === 'publish' ? $ctaUrl : $this->defaultField($pageKey, $cleanSec, 'cta_url'),
                ':img' => $mode === 'publish' ? $resolvedImage : null,
                ':ialt' => $mode === 'publish' ? $imageAlt : null,
                ':extra' => $mode === 'publish' ? $extraJson : null,
                ':ord' => $displayOrder,
                ':vis' => $isVisible,
                ':st' => $mode === 'publish' ? 'published' : 'draft',
                ':draft' => $mode === 'draft' ? $snapshotJson : null,
                ':duid' => $actorId,
                ':puid' => $mode === 'publish' ? $actorId : null,
                ':pat' => $mode === 'publish' ? date('Y-m-d H:i:s') : null,
            ]);
            $sectionId = (int) $this->pdo->lastInsertId();
        } else {
            $sectionId = (int) $existing['id'];
            if ($mode === 'publish') {
                $upd = $this->pdo->prepare(
                    "UPDATE `cms_sections`
                     SET `title` = :title, `subtitle` = :sub, `body_html` = :body,
                         `cta_text` = :ctat, `cta_url` = :ctau, `image_path` = :img,
                         `image_alt` = :ialt, `extra_json` = :extra, `display_order` = :ord,
                         `is_visible` = :vis, `status` = 'published',
                         `draft_payload_json` = NULL, `draft_updated_by` = :duid,
                         `published_by` = :puid, `published_at` = NOW()
                     WHERE `id` = :id"
                );
                $upd->execute([
                    ':title' => $title,
                    ':sub' => $subtitle,
                    ':body' => $bodyHtml,
                    ':ctat' => $ctaText,
                    ':ctau' => $ctaUrl,
                    ':img' => $resolvedImage,
                    ':ialt' => $imageAlt,
                    ':extra' => $extraJson,
                    ':ord' => $displayOrder,
                    ':vis' => $isVisible,
                    ':duid' => $actorId,
                    ':puid' => $actorId,
                    ':id' => $sectionId,
                ]);
            } else {
                $upd = $this->pdo->prepare(
                    "UPDATE `cms_sections`
                     SET `draft_payload_json` = :draft, `draft_updated_by` = :duid
                     WHERE `id` = :id"
                );
                $upd->execute([
                    ':draft' => $snapshotJson,
                    ':duid' => $actorId,
                    ':id' => $sectionId,
                ]);
            }
        }

        $this->recordRevision($sectionId, $mode === 'publish' ? 'publish' : 'draft', $snapshotJson, $actorId, $changeNote);

        $action = $mode === 'publish' ? 'cms.section_published' : 'cms.section_draft_saved';
        $this->logs->record($actorId, $action, 'cms_section', $sectionId, [
            'page_key' => $pageKey,
            'section_key' => $cleanSec,
            'mode' => $mode,
        ], $ip, 'cms', $changeNote ?: ($mode === 'publish' ? 'Published CMS update' : 'Saved CMS draft'));

        return $sectionId;
    }

    public function restoreRevision(int $actorId, int $revisionId, bool $publishImmediately = false, ?string $ip = null): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*, s.`page_key`, s.`section_key`
             FROM `cms_revisions` r
             INNER JOIN `cms_sections` s ON s.`id` = r.`section_id`
             WHERE r.`id` = :rid LIMIT 1"
        );
        $stmt->execute([':rid' => $revisionId]);
        $rev = $stmt->fetch();
        if (!$rev) {
            throw new RuntimeException('CMS revision record not found.');
        }

        $snap = json_decode((string) $rev['snapshot_json'], true);
        if (!is_array($snap)) {
            throw new RuntimeException('Corrupt revision snapshot.');
        }

        $extra = [];
        if (!empty($snap['extra_json'])) {
            $decodedExtra = json_decode((string) $snap['extra_json'], true);
            if (is_array($decodedExtra)) {
                $extra = $decodedExtra;
            }
        }

        $input = [
            'title' => $snap['title'] ?? '',
            'subtitle' => $snap['subtitle'] ?? '',
            'body_html' => $snap['body_html'] ?? '',
            'cta_text' => $snap['cta_text'] ?? '',
            'cta_url' => $snap['cta_url'] ?? '',
            'image_path' => $snap['image_path'] ?? '',
            'image_alt' => $snap['image_alt'] ?? '',
            'display_order' => $snap['display_order'] ?? 0,
            'is_visible' => $snap['is_visible'] ?? 1,
            'extra' => $extra,
        ];

        return $this->saveSection(
            $actorId,
            (string) $rev['page_key'],
            (string) $rev['section_key'],
            $input,
            $publishImmediately ? 'publish' : 'draft',
            'Restored from revision #' . (int) $rev['revision_no'],
            $ip
        );
    }

    private function recordRevision(int $sectionId, string $actionType, string $snapshotJson, int $actorId, ?string $note): void
    {
        $nextRev = ((int) $this->pdo->query(
            "SELECT COALESCE(MAX(`revision_no`), 0) FROM `cms_revisions` WHERE `section_id` = " . $sectionId
        )->fetchColumn()) + 1;

        $stmt = $this->pdo->prepare(
            "INSERT INTO `cms_revisions` (`section_id`, `revision_no`, `action_type`, `snapshot_json`, `change_note`, `created_by`)
             VALUES (:sid, :rev, :act, :snap, :note, :uid)"
        );
        $stmt->execute([
            ':sid' => $sectionId,
            ':rev' => $nextRev,
            ':act' => $actionType,
            ':snap' => $snapshotJson,
            ':note' => $note !== null ? Sanitizer::cleanText($note, 255) : null,
            ':uid' => $actorId,
        ]);
    }

    private function sanitizeCtaUrl(string $raw): string
    {
        $clean = trim($raw);
        if ($clean === '') {
            return '';
        }
        if (str_starts_with($clean, '/') && !str_starts_with($clean, '//')) {
            return Sanitizer::cleanText($clean, 255);
        }
        $safe = Sanitizer::safeUrl($clean);
        return $safe ?? '';
    }

    private function defaultField(string $pageKey, string $sectionKey, string $field): string
    {
        return (string) (self::defaultCatalog()[$pageKey][$sectionKey][$field] ?? '');
    }

    private static function defaultTermsHtml(): string
    {
        return '<div class="alert alert-info"><strong>Legal Review Notice:</strong> This initial Terms &amp; Conditions draft is provided for platform setup. [OWNER LEGAL REVIEW REQUIRED: Verify entity name, registered office address, governing law, and arbitration jurisdiction before final legal sign-off.]</div>'
            . '<h2>1. Introduction and Agreement</h2><p>By creating an account or accessing COLLABZA (&ldquo;Where Brands Meet Creators.&rdquo;), you agree to comply with these Terms &amp; Conditions, our Privacy Policy, and applicable platform moderation rules.</p>'
            . '<h2>2. Definitions</h2><p><strong>&ldquo;Brand&rdquo;</strong> refers to an entity or individual publishing campaign requirements. <strong>&ldquo;Creator&rdquo;</strong> refers to influencers, designers, photographers, videographers, agencies, and creative teams offering services. <strong>&ldquo;Platform&rdquo;</strong> means COLLABZA.</p>'
            . '<h2>3. Eligibility and Account Registration</h2><p>Users must provide accurate registration details, maintain account confidentiality, and separately record acceptance of these Terms and the Privacy Policy during signup. Optional marketing consent remains voluntary.</p>'
            . '<h2>4. Brand Responsibilities</h2><p>Brands agree to publish genuine campaign briefs with honest scopes, budgets, and timelines, respect creator intellectual property, and refrain from attempting to extract off-platform contact details before creator initiation.</p>'
            . '<h2>5. Creator Responsibilities</h2><p>Creators agree to represent skills, portfolios, pricing indicators, and location accurately, respond professionally to received leads, and fulfill agreed collaboration deliverables.</p>'
            . '<h2>6. Membership and Subscription</h2><p>Brand accounts and requirement posting are free. Creator paid memberships follow annual validity terms defined in active Membership Packages and unlock eligible priority features only after payment approval and KYC verification.</p>'
            . '<h2>7. Manual Payments and Verification</h2><p>Offline manual payment proofs uploaded by creators undergo administrator verification. Approval of payment activates membership validity without prematurely granting KYC verification.</p>'
            . '<h2>8. Ranking and Lead Distribution</h2><p>Hyperlocal ranking prioritizes locality matches before city matches where applicable. Approved brand requirements distribute in scheduled stages to eligible paid+KYC creators first, followed by remaining tiers as configured by platform rules.</p>'
            . '<h2>9. Requirements and Quotations</h2><p>Only eligible recipients of a distributed requirement may submit and revise quotations. Brand acceptance of one quotation locks conflicting quotation acceptances atomically.</p>'
            . '<h2>10. Communication and Messaging</h2><p>Direct conversation threads open strictly within authorized requirement collaborations and follow the creator-first-message rule to protect contact privacy.</p>'
            . '<h2>11. Privacy and Contact Information</h2><p>Phone numbers, personal email addresses, and obfuscated contact strings are blocked in public bio and portfolio text. Direct mobile contact unlocks only within an active collaboration after the creator initiates messaging.</p>'
            . '<h2>12. KYC and Identity Verification</h2><p>Creators applying for verified badges and priority ranking slabs must submit separate front and back government-issued identity documents stored in private non-public storage.</p>'
            . '<h2>13. Content, Portfolio and Intellectual Property</h2><p>Users retain ownership of uploaded portfolio media while granting COLLABZA a limited license to display published portfolio items on public profiles and search results. Infringing uploads may be removed.</p>'
            . '<h2>14. Prohibited Activities</h2><p>Users must not fabricate reviews, bypass KYC or territory restrictions, scrape user profiles, inject malicious scripts, share unlawful content, or harass other members.</p>'
            . '<h2>15. Reviews and Ratings</h2><p>Mutual reviews may only be submitted following eligible collaborations and remain subject to moderation. Hidden or flagged reviews are excluded from public average ratings.</p>'
            . '<h2>16. Account Suspension and Termination</h2><p>COLLABZA reserves the right to suspend or deactivate accounts violating policy, with audit logging and review safeguards.</p>'
            . '<h2>17. Limitation of Liability</h2><p>COLLABZA facilitates discovery, workflow, and privacy controls as a marketplace platform and makes no warranties beyond applicable statutory obligations regarding third-party deliverables.</p>'
            . '<h2>18. Dispute Resolution</h2><p>[OWNER LEGAL REVIEW REQUIRED: Specify governing law, courts of jurisdiction, and dispute resolution venue.]</p>'
            . '<h2>19. Policy Amendments</h2><p>COLLABZA may publish updated policy versions with updated version identifiers; existing historical consent timestamps are retained accurately.</p>'
            . '<h2>20. Contact and Grievance Process</h2><p>Policy inquiries, takedown notices, and formal complaints can be submitted through the platform <a href="/contact">Inquiry Form</a> or registered account <a href="/support">Support Desk</a>. [OWNER LEGAL REVIEW REQUIRED: Insert designated Grievance Officer name/entity details when finalized.]</p>';
    }

    private static function defaultPrivacyHtml(): string
    {
        return '<div class="alert alert-info"><strong>Legal Review Notice:</strong> This Privacy Policy draft outlines actual technical controls in COLLABZA. [OWNER LEGAL REVIEW REQUIRED: Insert legal entity name, registered address, and DPO/Grievance contact before formal publication.]</div>'
            . '<h2>1. Information We Collect</h2><p>We collect information directly provided during registration, profile creation, requirement posting, manual payments, KYC verification, messaging, and support interactions.</p>'
            . '<h2>2. Account and Profile Information</h2><p>Account credentials (passwords stored using salted one-way hashing), display names, service categories, bio, portfolio links, and optional social URLs.</p>'
            . '<h2>3. KYC and Identity Documents</h2><p>Front and back identification documents and masked ID references submitted by creators are stored outside public web directories in access-controlled private storage reviewed solely by authorized admins.</p>'
            . '<h2>4. Payment and Transaction Information</h2><p>Manual payment transaction references, uploaded receipts, package snapshots, and approval records used for membership activation and accounting.</p>'
            . '<h2>5. Location Information</h2><p>Normalized Country, State, City, Locality, postal code, and optional map coordinates used for hyperlocal creator discovery, ranking, and city-based support routing.</p>'
            . '<h2>6. Cookies and Technical Data</h2><p>Essential HTTP-only session and security cookies, theme preference browser storage, and standard server security logs (IP/User-Agent).</p>'
            . '<h2>7. How We Use Information</h2><p>To authenticate accounts, moderate requirements, match creators via staged lead distribution, route city support tickets, enforce privacy rules, and prevent fraud.</p>'
            . '<h2>8. Data Sharing and Processing</h2><p>Public profile fields appear according to your privacy visibility settings (Public, Followers, or Private). Authorized franchise partner staff access only records within their assigned territory.</p>'
            . '<h2>9. Contact Information Privacy</h2><p>Direct mobile numbers and account emails are withheld from public profiles. WhatsApp links respect Contact Privacy settings, and collaboration numbers unlock only per active thread after creator message initiation.</p>'
            . '<h2>10. Data Security</h2><p>COLLABZA uses encrypted transport, strict access controls, document isolation, verified file handling, automated input filtering, and role-based permission boundaries.</p>'
            . '<h2>11. Data Retention</h2><p>Account, audit, payment, consent timestamp, and ticket escalation records are retained as needed for operational integrity, security auditing, and compliance. [OWNER LEGAL REVIEW REQUIRED: Confirm statutory retention windows.]</p>'
            . '<h2>12. User Rights and Requests</h2><p>Registered members may update profile/privacy settings from their dashboard or submit data access, correction, or deletion inquiries via the <a href="/contact">Contact Inquiry</a> page or <a href="/support">Support Desk</a>.</p>'
            . '<h2>13. Third-Party Services</h2><p>When configured, optional Google Maps/Places APIs assist location lookup. External social links open outside COLLABZA under those platforms&rsquo; respective privacy policies.</p>'
            . '<h2>14. Policy Updates</h2><p>Material changes are published with updated version labels and effective dates through platform administration.</p>';
    }

    private static function defaultCookieHtml(): string
    {
        return '<div class="alert alert-info"><strong>Legal Review Notice:</strong> This Cookie Policy explains essential session cookies and browser preferences used by COLLABZA. [OWNER LEGAL REVIEW REQUIRED: Confirm entity details and contact details prior to public launch.]</div>'
            . '<h2>1. What Cookies &amp; Storage COLLABZA Uses</h2><p>COLLABZA uses strictly necessary session cookies and lightweight browser preferences to keep your account secure and responsive.</p>'
            . '<h2>2. Essential Security Cookies</h2><ul><li><strong>Session Cookie (COLLABZA_SESSID):</strong> HTTP-only security cookie maintaining signed-in authentication and form protection across pages.</li></ul>'
            . '<h2>3. Functional Preferences</h2><ul><li><strong>Theme Preference (Browser Local Storage):</strong> Stores your Light or Dark mode appearance selection on your device.</li></ul>'
            . '<h2>4. Third-Party Location &amp; Map Integrations</h2><p>When interactive map lookup is enabled in platform settings, map services may set functional cookies strictly during address selection.</p>'
            . '<h2>5. Managing Cookies</h2><p>You can clear or block cookies in your browser settings; note that disabling essential session cookies prevents signing in to authenticated dashboards.</p>';
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;

/**
 * Validates and normalizes social links, Google Drive sharing links, personal WhatsApp URLs,
 * and supported portfolio video URLs (YouTube / Vimeo).
 */
final class LinkValidatorService
{
    /** @var array<string, array{label: string, hosts: array<int, string>}> */
    public const PLATFORMS = [
        'instagram' => ['label' => 'Instagram', 'hosts' => ['instagram.com', 'www.instagram.com', 'm.instagram.com', 'instagr.am']],
        'facebook' => ['label' => 'Facebook', 'hosts' => ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'fb.com', 'www.fb.com', 'fb.watch']],
        'linkedin' => ['label' => 'LinkedIn', 'hosts' => ['linkedin.com', 'www.linkedin.com', 'lnkd.in']],
        'youtube' => ['label' => 'YouTube', 'hosts' => ['youtube.com', 'www.youtube.com', 'youtu.be', 'm.youtube.com', 'music.youtube.com']],
        'whatsapp' => ['label' => 'WhatsApp', 'hosts' => ['wa.me', 'api.whatsapp.com', 'chat.whatsapp.com', 'whatsapp.com', 'www.whatsapp.com']],
        'x' => ['label' => 'X (Twitter)', 'hosts' => ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com', 'mobile.twitter.com']],
        'tiktok' => ['label' => 'TikTok', 'hosts' => ['tiktok.com', 'www.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com']],
        'pinterest' => ['label' => 'Pinterest', 'hosts' => ['pinterest.com', 'www.pinterest.com', 'in.pinterest.com', 'pin.it']],
        'snapchat' => ['label' => 'Snapchat', 'hosts' => ['snapchat.com', 'www.snapchat.com', 'story.snapchat.com', 't.snapchat.com']],
        'telegram' => ['label' => 'Telegram', 'hosts' => ['t.me', 'telegram.me', 'telegram.org', 'www.t.me']],
        'behance' => ['label' => 'Behance', 'hosts' => ['behance.net', 'www.behance.net']],
        'dribbble' => ['label' => 'Dribbble', 'hosts' => ['dribbble.com', 'www.dribbble.com']],
        'vimeo' => ['label' => 'Vimeo', 'hosts' => ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com']],
        'threads' => ['label' => 'Threads', 'hosts' => ['threads.net', 'www.threads.net', 'threads.com', 'www.threads.com']],
        'discord' => ['label' => 'Discord', 'hosts' => ['discord.gg', 'discord.com', 'www.discord.com', 'discordapp.com']],
        'github' => ['label' => 'GitHub', 'hosts' => ['github.com', 'www.github.com', 'gist.github.com']],
        'google_business' => ['label' => 'Google Business Profile', 'hosts' => ['business.google.com', 'g.page', 'maps.google.com', 'www.google.com', 'google.com', 'maps.app.goo.gl', 'goo.gl']],
        'google_drive' => ['label' => 'Google Drive', 'hosts' => ['drive.google.com', 'docs.google.com']],
        'website' => ['label' => 'Official Website', 'hosts' => []],
        'custom' => ['label' => 'Other / Custom URL', 'hosts' => []],
    ];

    /** @var array<string, string> */
    private const PLATFORM_ALIASES = [
        'ig' => 'instagram',
        'instagram_profile' => 'instagram',
        'fb' => 'facebook',
        'facebook_page' => 'facebook',
        'linkedin_profile' => 'linkedin',
        'yt' => 'youtube',
        'youtube_channel' => 'youtube',
        'wa' => 'whatsapp',
        'personal_whatsapp' => 'whatsapp',
        'whatsapp_business' => 'whatsapp',
        'twitter' => 'x',
        'x_twitter' => 'x',
        'x_(twitter)' => 'x',
        'gmb' => 'google_business',
        'google_my_business' => 'google_business',
        'google_business_profile' => 'google_business',
        'gdrive' => 'google_drive',
        'personal_website' => 'website',
        'official_website' => 'website',
        'web' => 'website',
        'site' => 'website',
        'other' => 'custom',
        'other_custom_url' => 'custom',
        'custom_url' => 'custom',
        'link' => 'custom',
    ];

    /** @var array<string, string> */
    public const CUSTOM_ICONS = [
        'link' => 'Generic External Link (Default)',
        'globe' => 'Globe / Website',
        'briefcase' => 'Portfolio / Agency',
        'store' => 'Store / Shop',
        'play' => 'Media / Showreel',
        'mic' => 'Podcast / Audio',
        'mail' => 'Newsletter / Press',
        'calendar' => 'Booking / Calendar',
    ];

    /**
     * Normalize legacy or differently capitalized platform names into a canonical key.
     */
    public static function normalizePlatformKey(string $raw, bool $strict = false): ?string
    {
        $clean = strtolower(trim($raw));
        if ($clean === '') {
            return $strict ? null : 'custom';
        }
        if (isset(self::PLATFORMS[$clean])) {
            return $clean;
        }
        $underscored = preg_replace('/[\s\/-]+/', '_', str_replace(['(', ')'], '', $clean)) ?: $clean;
        $underscored = trim($underscored, '_');
        if (isset(self::PLATFORMS[$underscored])) {
            return $underscored;
        }
        if (isset(self::PLATFORM_ALIASES[$clean])) {
            return self::PLATFORM_ALIASES[$clean];
        }
        if (isset(self::PLATFORM_ALIASES[$underscored])) {
            return self::PLATFORM_ALIASES[$underscored];
        }
        return $strict ? null : 'custom';
    }

    public static function normalizeCustomIcon(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $clean = strtolower(trim($raw));
        if ($clean === '' || !isset(self::CUSTOM_ICONS[$clean])) {
            return null;
        }
        return $clean;
    }

    /**
     * @return array{label: string, hosts: array<int, string>}
     */
    public static function platformMeta(string $platform): array
    {
        $key = self::normalizePlatformKey($platform) ?? 'custom';
        return self::PLATFORMS[$key] ?? self::PLATFORMS['custom'];
    }

    /**
     * Validate and normalize a social/external URL for the selected platform.
     *
     * @return array{ok: bool, platform?: string, url?: string, error?: string}
     */
    public static function validateSocialUrl(string $platform, string $rawUrl): array
    {
        $canonical = self::normalizePlatformKey($platform, true);
        if ($canonical === null || !isset(self::PLATFORMS[$canonical])) {
            return ['ok' => false, 'error' => 'Unsupported platform selected.'];
        }

        $safe = Sanitizer::safeUrl($rawUrl);
        if ($safe === null) {
            return ['ok' => false, 'error' => 'Please enter a valid HTTP or HTTPS URL.'];
        }

        $host = strtolower((string) parse_url($safe, PHP_URL_HOST));
        $allowedHosts = self::PLATFORMS[$canonical]['hosts'];

        if ($allowedHosts !== [] && !in_array($host, $allowedHosts, true)) {
            $label = self::PLATFORMS[$canonical]['label'];
            return ['ok' => false, 'error' => "URL domain does not match {$label}."];
        }

        return ['ok' => true, 'platform' => $canonical, 'url' => $safe];
    }

    /**
     * Validate a portfolio video URL against supported video providers (YouTube & Vimeo)
     * and return a safe embed URL if valid.
     *
     * @return array{ok: bool, url?: string, embed_url?: string, error?: string}
     */
    public static function validateVideoUrl(string $rawUrl): array
    {
        $safe = Sanitizer::safeUrl($rawUrl);
        if ($safe === null) {
            return ['ok' => false, 'error' => 'Please provide a valid YouTube or Vimeo video URL.'];
        }

        $host = strtolower((string) parse_url($safe, PHP_URL_HOST));
        $path = (string) parse_url($safe, PHP_URL_PATH);
        $query = (string) parse_url($safe, PHP_URL_QUERY);

        // YouTube watch / shorts / youtu.be
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com'], true)) {
            parse_str($query, $qParams);
            $vid = (string) ($qParams['v'] ?? '');
            if ($vid === '' && preg_match('#^/(?:shorts|embed)/([A-Za-z0-9_-]{6,20})#', $path, $m) === 1) {
                $vid = $m[1];
            }
            if ($vid !== '' && preg_match('/^[A-Za-z0-9_-]{6,20}$/', $vid) === 1) {
                return [
                    'ok' => true,
                    'url' => 'https://www.youtube.com/watch?v=' . $vid,
                    'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $vid,
                ];
            }
        }

        if ($host === 'youtu.be') {
            $vid = trim($path, '/');
            if (preg_match('/^[A-Za-z0-9_-]{6,20}$/', $vid) === 1) {
                return [
                    'ok' => true,
                    'url' => 'https://youtu.be/' . $vid,
                    'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $vid,
                ];
            }
        }

        if (in_array($host, ['vimeo.com', 'www.vimeo.com'], true)) {
            if (preg_match('#^/(\d{5,15})#', $path, $m) === 1) {
                return [
                    'ok' => true,
                    'url' => 'https://vimeo.com/' . $m[1],
                    'embed_url' => 'https://player.vimeo.com/video/' . $m[1],
                ];
            }
        }

        return ['ok' => false, 'error' => 'Only YouTube and Vimeo video links are supported for portfolio video previews.'];
    }

    public static function videoEmbedUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }
        $res = self::validateVideoUrl($url);
        return $res['ok'] ? ($res['embed_url'] ?? null) : null;
    }
}

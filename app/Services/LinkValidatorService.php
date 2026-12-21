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
        'instagram' => ['label' => 'Instagram', 'hosts' => ['instagram.com', 'www.instagram.com']],
        'facebook' => ['label' => 'Facebook', 'hosts' => ['facebook.com', 'www.facebook.com', 'fb.com', 'www.fb.com']],
        'youtube' => ['label' => 'YouTube', 'hosts' => ['youtube.com', 'www.youtube.com', 'youtu.be', 'm.youtube.com']],
        'behance' => ['label' => 'Behance', 'hosts' => ['behance.net', 'www.behance.net']],
        'dribbble' => ['label' => 'Dribbble', 'hosts' => ['dribbble.com', 'www.dribbble.com']],
        'linkedin' => ['label' => 'LinkedIn', 'hosts' => ['linkedin.com', 'www.linkedin.com']],
        'website' => ['label' => 'Personal Website', 'hosts' => []],
        'google_drive' => ['label' => 'Google Drive', 'hosts' => ['drive.google.com', 'docs.google.com']],
        'whatsapp' => ['label' => 'Personal WhatsApp', 'hosts' => ['wa.me', 'api.whatsapp.com', 'chat.whatsapp.com']],
        'custom' => ['label' => 'Custom URL', 'hosts' => []],
    ];

    /**
     * Validate and normalize a social/external URL for the selected platform.
     *
     * @return array{ok: bool, url?: string, error?: string}
     */
    public static function validateSocialUrl(string $platform, string $rawUrl): array
    {
        if (!isset(self::PLATFORMS[$platform])) {
            return ['ok' => false, 'error' => 'Unsupported platform selected.'];
        }

        $safe = Sanitizer::safeUrl($rawUrl);
        if ($safe === null) {
            return ['ok' => false, 'error' => 'Please enter a valid HTTP or HTTPS URL.'];
        }

        $host = strtolower((string) parse_url($safe, PHP_URL_HOST));
        $allowedHosts = self::PLATFORMS[$platform]['hosts'];

        if ($allowedHosts !== [] && !in_array($host, $allowedHosts, true)) {
            $label = self::PLATFORMS[$platform]['label'];
            return ['ok' => false, 'error' => "URL domain does not match {$label}."];
        }

        return ['ok' => true, 'url' => $safe];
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

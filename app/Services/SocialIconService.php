<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Sanitizer;

/**
 * Renders accessible inline brand SVG icons and theme-safe platform badge metadata
 * for all supported social networks, portfolio hosts, and custom external URLs.
 */
final class SocialIconService
{
    /** @var array<string, string> */
    private const BRAND_ACCENTS = [
        'instagram' => '#E4405F',
        'facebook' => '#1877F2',
        'linkedin' => '#0A66C2',
        'youtube' => '#FF0000',
        'whatsapp' => '#25D366',
        'x' => '#17151B',
        'tiktok' => '#FE2C55',
        'pinterest' => '#E60023',
        'snapchat' => '#D9A700',
        'telegram' => '#26A5E4',
        'behance' => '#1769FF',
        'dribbble' => '#EA4C89',
        'vimeo' => '#1AB7EA',
        'threads' => '#17151B',
        'discord' => '#5865F2',
        'github' => '#24292F',
        'google_business' => '#4285F4',
        'google_drive' => '#0F9D58',
        'website' => '#2867E8',
        'custom' => '#6D6875',
    ];

    /**
     * Render a styled platform badge container with a recognizable inline brand SVG.
     */
    public static function renderBadge(string $platform, ?string $customIcon = null, ?string $ariaLabel = null): string
    {
        $canonical = LinkValidatorService::normalizePlatformKey($platform);
        $meta = LinkValidatorService::PLATFORMS[$canonical] ?? LinkValidatorService::PLATFORMS['custom'];
        $label = $ariaLabel !== null && trim($ariaLabel) !== '' ? $ariaLabel : $meta['label'];
        $accent = self::BRAND_ACCENTS[$canonical] ?? '#6D6875';

        $svgKey = $canonical;
        if ($canonical === 'custom' && $customIcon !== null && $customIcon !== '') {
            $cleanCustom = LinkValidatorService::normalizeCustomIcon($customIcon);
            if ($cleanCustom !== null) {
                $svgKey = 'custom_' . $cleanCustom;
            }
        }

        $safePlatformClass = 'plat-' . preg_replace('/[^a-z0-9]+/', '-', $canonical);
        $svg = self::svgMarkup($svgKey, $label);

        return '<span class="platform-badge ' . htmlspecialchars($safePlatformClass, ENT_QUOTES, 'UTF-8') . '" style="--plat-accent:' . htmlspecialchars($accent, ENT_QUOTES, 'UTF-8') . ';" title="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '">' . $svg . '</span>';
    }

    /**
     * Return safe, centered 24x24 viewBox inline SVG markup for a platform or custom icon key.
     */
    public static function svgMarkup(string $key, string $label = ''): string
    {
        $titleAttr = $label !== '' ? ' role="img" aria-label="' . htmlspecialchars($label . ' icon', ENT_QUOTES, 'UTF-8') . '"' : ' aria-hidden="true"';
        $open = '<svg class="platform-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"' . $titleAttr . '>';

        return match ($key) {
            'instagram' => $open
                . '<rect x="3" y="3" width="18" height="18" rx="5" stroke="currentColor" stroke-width="2"/>'
                . '<circle cx="12" cy="12" r="4.2" stroke="currentColor" stroke-width="2"/>'
                . '<circle cx="17.3" cy="6.7" r="1.3" fill="currentColor"/>'
                . '</svg>',

            'facebook' => $open
                . '<path d="M14.5 8.5H17V5h-2.8C11.3 5 10 6.8 10 9.4V11H7.5v3.4H10V21h3.5v-6.6h2.7l.5-3.4h-3.2V9.7c0-.8.3-1.2 1-1.2Z" fill="currentColor"/>'
                . '</svg>',

            'linkedin' => $open
                . '<rect x="3" y="3" width="18" height="18" rx="3.5" stroke="currentColor" stroke-width="1.8"/>'
                . '<circle cx="7.7" cy="8.2" r="1.25" fill="currentColor"/>'
                . '<path d="M6.6 11.2h2.2v6.6H6.6v-6.6Zm4.2 0h2.1v.95c.45-.68 1.25-1.15 2.25-1.15 1.85 0 2.85 1.2 2.85 3.35v3.45h-2.2v-3.15c0-1-.38-1.65-1.25-1.65-.88 0-1.55.62-1.55 1.7v3.1h-2.2v-6.6Z" fill="currentColor"/>'
                . '</svg>',

            'youtube' => $open
                . '<rect x="2.2" y="5" width="19.6" height="14" rx="4.2" stroke="currentColor" stroke-width="1.9"/>'
                . '<path d="M10.2 9.1 15.8 12l-5.6 2.9V9.1Z" fill="currentColor"/>'
                . '</svg>',

            'whatsapp' => $open
                . '<path d="M12 3.2a8.7 8.7 0 0 0-7.55 13l-1.05 4.4 4.5-1.02A8.7 8.7 0 1 0 12 3.2Z" stroke="currentColor" stroke-width="1.85" stroke-linejoin="round"/>'
                . '<path d="M9.45 8.8c-.22-.48-.44-.5-.66-.51h-.55c-.2 0-.52.08-.79.38-.27.3-1.03 1-1.03 2.43s1.05 2.82 1.2 3.02c.15.2 2.04 3.26 5.04 4.44 2.5.98 3 .79 3.55.74.54-.05 1.75-.71 2-1.4.24-.69.24-1.28.17-1.4-.07-.12-.27-.2-.57-.35-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.66-1.62-.9-2.18Z" fill="currentColor"/>'
                . '</svg>',

            'x' => $open
                . '<path d="M4.5 4h3.6l4.4 5.95L17.7 4h2.15l-6.35 7.25L20 20h-3.6l-4.7-6.35L6.15 20H4l6.7-7.65L4.5 4Zm2.65 1.45 9.7 13.1h1.15L8.3 5.45H7.15Z" fill="currentColor"/>'
                . '</svg>',

            'tiktok' => $open
                . '<path d="M14.2 3.5v10.2a3.7 3.7 0 1 1-2.7-3.56v2.1a1.7 1.7 0 1 0 .8 1.46V3.5h1.9c.35 2.05 1.9 3.65 4 4v2.1a6.1 6.1 0 0 1-4-1.65Z" fill="currentColor" stroke="currentColor" stroke-width="0.6" stroke-linejoin="round"/>'
                . '</svg>',

            'pinterest' => $open
                . '<circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.85"/>'
                . '<path d="M11.1 14.3 10 19.2m1.1-4.9c.52.52 1.25.8 2.1.8 2.25 0 3.7-2 3.7-4.45 0-2.15-1.7-3.75-4.35-3.75-3.05 0-4.75 2.05-4.75 4.25 0 1 .4 1.95 1.15 2.3.15.07.28 0 .32-.16l.28-1.08c.03-.12.01-.2-.08-.31-.24-.3-.38-.7-.38-1.18 0-1.35 1-2.55 2.7-2.55 1.48 0 2.4.9 2.4 2.25 0 1.6-.78 2.85-1.9 2.85-.62 0-1.08-.5-.94-1.12l.48-1.95c.14-.55-.1-1.05-.65-1.05-.55 0-1.05.55-1.05 1.35 0 .48.16.8.16.8l-.84 3.45" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>',

            'snapchat' => $open
                . '<path d="M12 3.6c-2.6 0-4.3 1.7-4.3 4.4v1.7c-.45.2-1.15.2-1.6-.05-.35-.18-.72.08-.65.45.12.6.82.95 1.55 1.15-.35 1.45-1.5 2.6-2.95 3.15-.45.17-.42.8.05.92.85.22 1.62.45 2.05 1.05.28.4.55.92 1.35.92.65 0 1.1-.28 1.95-.28h5.1c.85 0 1.3.28 1.95.28.8 0 1.07-.52 1.35-.92.43-.6 1.2-.83 2.05-1.05.47-.12.5-.75.05-.92-1.45-.55-2.6-1.7-2.95-3.15.73-.2 1.43-.55 1.55-1.15.07-.37-.3-.63-.65-.45-.45.25-1.15.25-1.6.05V8c0-2.7-1.7-4.4-4.3-4.4Z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/>'
                . '</svg>',

            'telegram' => $open
                . '<path d="M20.6 4.6 3.5 11.4c-.9.35-.88 1.12-.15 1.4l4.35 1.42 1.75 5.3c.2.55.55.62 1 .22l2.6-2.4 4.3 3.15c.78.44 1.35.22 1.55-.72l2.7-13.9c.22-1.08-.36-1.55-1-1.27Z" stroke="currentColor" stroke-width="1.75" stroke-linejoin="round"/>'
                . '<path d="m8.1 14.1 9.5-6.7-7.1 8.1-.4 3.2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>',

            'behance' => $open
                . '<path d="M3.5 7.2h4.6c1.65 0 2.75.8 2.75 2.15 0 .95-.5 1.6-1.35 1.9 1.05.28 1.7 1.05 1.7 2.2 0 1.55-1.2 2.45-3 2.45H3.5V7.2Zm2 3.45h2.2c.7 0 1.15-.35 1.15-.95 0-.62-.45-.95-1.15-.95H5.5v1.9Zm0 3.75h2.4c.82 0 1.3-.38 1.3-1.05 0-.7-.48-1.05-1.3-1.05H5.5v2.1ZM14.6 7.8h4.2v1.3h-4.2V7.8Zm2.1 2.2c2.15 0 3.5 1.5 3.5 3.65v.55h-5.05c.15.9.8 1.45 1.78 1.45.7 0 1.25-.28 1.55-.72l1.4.85c-.62.88-1.65 1.38-3.02 1.38-2.25 0-3.7-1.48-3.7-3.6 0-2.08 1.45-3.56 3.54-3.56Zm-1.52 2.85h3.06c-.12-.85-.68-1.42-1.5-1.42-.85 0-1.42.56-1.56 1.42Z" fill="currentColor"/>'
                . '</svg>',

            'dribbble' => $open
                . '<circle cx="12" cy="12" r="8.8" stroke="currentColor" stroke-width="1.85"/>'
                . '<path d="M8.6 3.9c2.95 3.9 4.95 8.55 6.35 15.85M4.1 10.6c5.1.1 9.5-.85 13.7-3.85M6.1 18.2c2.95-3.6 7.15-5.35 14.4-4.55" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>'
                . '</svg>',

            'vimeo' => $open
                . '<path d="M20.3 7.6c-.1 2.15-1.6 5.1-4.5 8.85-3 3.9-5.55 5.85-7.65 5.85-1.3 0-2.4-1.2-3.3-3.6l-1.8-6.6c-.65-2.4-1.35-3.6-2.1-3.6-.16 0-.75.35-1.75 1.05L-1 8.1c1.1-.95 2.15-1.9 3.2-2.85 1.45-1.25 2.55-1.9 3.25-1.95 1.7-.15 2.75 1 3.15 3.45.42 2.65.72 4.3.88 4.95.5 2.25 1.05 3.38 1.65 3.38.46 0 1.16-.72 2.1-2.18.92-1.45 1.42-2.55 1.48-3.3.12-1.25-.36-1.88-1.48-1.88-.52 0-1.06.12-1.62.36 1.08-3.52 3.14-5.22 6.18-5.12 2.25.06 3.32 1.52 3.2 4.36Z" transform="translate(1.5 -0.8) scale(0.95)" fill="currentColor"/>'
                . '</svg>',

            'threads' => $open
                . '<path d="M12.2 19.8c-4.4 0-7.7-3.15-7.7-7.8 0-4.7 3.35-7.85 7.85-7.85 4.05 0 6.85 2.45 7.2 6 .22 2.3-.72 4.05-2.38 4.42-1.45.32-2.75-.45-2.95-1.88-.62.95-1.58 1.45-2.72 1.45-1.72 0-2.95-1.08-2.95-2.65 0-1.72 1.38-2.85 3.35-2.85.85 0 1.58.18 2.18.52-.06-1.15-.78-1.85-2.05-1.85-1.05 0-1.82.38-2.3 1.05l-1.42-.95C9.15 5.65 10.45 5.05 12 5.05c2.55 0 4 1.55 4 4.1v2.25c0 .9.38 1.35.98 1.25.75-.12 1.18-1.1 1.02-2.58-.28-2.65-2.38-4.5-5.65-4.5-3.65 0-6.15 2.55-6.15 6.45 0 3.85 2.55 6.3 6.05 6.3 1.85 0 3.25-.5 4.4-1.45l1.05 1.3c-1.42 1.15-3.2 1.63-5.5 1.63Zm-.38-6.48c1.1 0 1.98-.72 2.12-1.78a3.2 3.2 0 0 0-1.9-.55c-1.12 0-1.85.52-1.85 1.25 0 .65.65 1.08 1.63 1.08Z" fill="currentColor"/>'
                . '</svg>',

            'discord' => $open
                . '<path d="M18.9 6.6a14.4 14.4 0 0 0-3.55-1.1l-.48.98a13.2 13.2 0 0 0-5.74 0l-.48-.98A14.4 14.4 0 0 0 5.1 6.6C2.85 10 2.25 13.3 2.55 16.55a14.5 14.5 0 0 0 4.35 2.2l.95-1.52a9.3 9.3 0 0 1-1.48-.7l.35-.28a10.4 10.4 0 0 0 10.56 0l.35.28c-.48.28-.98.51-1.48.7l.95 1.52a14.5 14.5 0 0 0 4.35-2.2c.36-3.75-.6-7.02-2.55-9.95ZM9.3 14.4c-.85 0-1.55-.78-1.55-1.75 0-.96.68-1.75 1.55-1.75.87 0 1.56.79 1.55 1.75 0 .97-.68 1.75-1.55 1.75Zm5.4 0c-.85 0-1.55-.78-1.55-1.75 0-.96.68-1.75 1.55-1.75.87 0 1.56.79 1.55 1.75 0 .97-.68 1.75-1.55 1.75Z" fill="currentColor"/>'
                . '</svg>',

            'github' => $open
                . '<path d="M12 2.8a9.2 9.2 0 0 0-2.9 17.93c.46.08.63-.2.63-.44v-1.56c-2.57.56-3.11-1.08-3.11-1.08-.42-1.07-1.02-1.35-1.02-1.35-.84-.57.06-.56.06-.56.92.06 1.41.95 1.41.95.82 1.41 2.16 1 2.68.77.08-.6.32-1 .58-1.23-2.05-.23-4.21-1.03-4.21-4.56 0-1.01.36-1.83.95-2.48-.1-.23-.41-1.17.09-2.44 0 0 .78-.25 2.55.95a8.85 8.85 0 0 1 4.64 0c1.77-1.2 2.55-.95 2.55-.95.5 1.27.19 2.21.09 2.44.59.65.95 1.47.95 2.48 0 3.54-2.16 4.33-4.22 4.55.33.29.63.85.63 1.72v2.55c0 .24.16.53.63.44A9.2 9.2 0 0 0 12 2.8Z" fill="currentColor"/>'
                . '</svg>',

            'google_business' => $open
                . '<path d="M4.2 9.5 5.4 4.8h13.2l1.2 4.7a2.6 2.6 0 0 1-5.15.65 2.6 2.6 0 0 1-5.3 0 2.6 2.6 0 0 1-5.15-.65Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<path d="M5.5 12v7.2h13V12M10 19.2v-4.4h4v4.4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>',

            'google_drive' => $open
                . '<path d="m9.1 4.2 5.8 0 5.6 9.8-2.9 5-5.6-9.8-2.9-5ZM6.2 9.2l2.9-5 5.6 9.8-2.9 5H6.2l-2.9-5 2.9-4.8Zm3.1 9.8 2.8-5h8.4l-2.9 5H9.3Z" stroke="currentColor" stroke-width="1.65" stroke-linejoin="round"/>'
                . '</svg>',

            'website', 'custom_globe' => $open
                . '<circle cx="12" cy="12" r="8.8" stroke="currentColor" stroke-width="1.85"/>'
                . '<ellipse cx="12" cy="12" rx="3.9" ry="8.8" stroke="currentColor" stroke-width="1.65"/>'
                . '<path d="M3.6 9.2h16.8M3.6 14.8h16.8" stroke="currentColor" stroke-width="1.65" stroke-linecap="round"/>'
                . '</svg>',

            'custom_briefcase' => $open
                . '<rect x="3.5" y="7" width="17" height="12.5" rx="2.4" stroke="currentColor" stroke-width="1.85"/>'
                . '<path d="M8.8 7V5.2A1.2 1.2 0 0 1 10 4h4a1.2 1.2 0 0 1 1.2 1.2V7M3.5 11.8h17" stroke="currentColor" stroke-width="1.75"/>'
                . '</svg>',

            'custom_store' => $open
                . '<path d="M4 9.2 5.3 4.5h13.4L20 9.2a2.5 2.5 0 0 1-4.9.7 2.5 2.5 0 0 1-5.2 0 2.5 2.5 0 0 1-5.9-.7Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>'
                . '<path d="M5.5 12v7.5h13V12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>'
                . '</svg>',

            'custom_play' => $open
                . '<circle cx="12" cy="12" r="8.8" stroke="currentColor" stroke-width="1.85"/>'
                . '<path d="M10 8.8 15.8 12 10 15.2V8.8Z" fill="currentColor"/>'
                . '</svg>',

            'custom_mic' => $open
                . '<rect x="9" y="3.5" width="6" height="10" rx="3" stroke="currentColor" stroke-width="1.85"/>'
                . '<path d="M6.2 11.2a5.8 5.8 0 0 0 11.6 0M12 17v3.5M8.8 20.5h6.4" stroke="currentColor" stroke-width="1.85" stroke-linecap="round"/>'
                . '</svg>',

            'custom_mail' => $open
                . '<rect x="3.2" y="5.5" width="17.6" height="13" rx="2.2" stroke="currentColor" stroke-width="1.85"/>'
                . '<path d="m4.2 7 7.8 5.7L19.8 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>',

            'custom_calendar' => $open
                . '<rect x="3.5" y="5" width="17" height="15" rx="2.2" stroke="currentColor" stroke-width="1.85"/>'
                . '<path d="M8 3.2v3.2M16 3.2v3.2M3.5 9.8h17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>'
                . '</svg>',

            default => $open
                . '<path d="M10.2 13.8a4.2 4.2 0 0 0 5.95 0l2.85-2.85a4.2 4.2 0 0 0-5.95-5.95l-1.5 1.5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>'
                . '<path d="M13.8 10.2a4.2 4.2 0 0 0-5.95 0L5 13.05A4.2 4.2 0 0 0 10.95 19l1.45-1.45" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>'
                . '</svg>',
        };
    }

    /**
     * Resolve a safe clickable URL or null if unsafe.
     */
    public static function safeHref(?string $rawUrl): ?string
    {
        if ($rawUrl === null) {
            return null;
        }
        return Sanitizer::safeUrl($rawUrl);
    }
}

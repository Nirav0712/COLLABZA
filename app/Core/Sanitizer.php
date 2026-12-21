<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Input sanitization, XSS escaping, and URL/slug utilities.
 */
final class Sanitizer
{
    public static function escape(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function cleanString(?string $value): string
    {
        $trimmed = trim((string) $value);
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $trimmed) ?? '';
    }

    public static function cleanText(?string $value, int $maxLen = 255): string
    {
        $clean = self::cleanString($value);
        return $maxLen > 0 ? mb_substr($clean, 0, $maxLen) : $clean;
    }

    public static function slugify(string $text): string
    {
        $text = strtolower(trim($text));
        $text = preg_replace('/[^a-z0-9]+/i', '-', $text) ?? '';
        $text = trim($text, '-');
        return $text !== '' ? $text : 'item';
    }

    public static function slug(string $text): string
    {
        return self::slugify($text);
    }

    public static function email(?string $email): string
    {
        return self::normalizeEmail($email);
    }

    public static function safeUrl(?string $url): ?string
    {
        $url = self::cleanString($url);
        if ($url === '') {
            return null;
        }

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        $validated = filter_var($url, FILTER_VALIDATE_URL);
        if ($validated === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($validated, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return $validated;
    }

    public static function uuidV4(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    public static function normalizeEmail(?string $email): string
    {
        return strtolower(self::cleanString($email));
    }

    /**
     * Normalize phone numbers consistently (e.g., 98765 43210 / 09876543210 / +91-9876543210 -> +919876543210).
     * Returns null if invalid.
     */
    public static function normalizeMobile(?string $mobile): ?string
    {
        $raw = self::cleanString($mobile);
        if ($raw === '') {
            return null;
        }

        $hasPlus = str_starts_with($raw, '+');
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        // Standardize common Indian local formats to +91XXXXXXXXXX
        if (!$hasPlus) {
            if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
                $digits = substr($digits, 1);
            }
            if (strlen($digits) === 10 && preg_match('/^[6-9]\d{9}$/', $digits) === 1) {
                return '+91' . $digits;
            }
            if (strlen($digits) === 12 && str_starts_with($digits, '91') && preg_match('/^91[6-9]\d{9}$/', $digits) === 1) {
                return '+' . $digits;
            }
        }

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }

        return '+' . $digits;
    }
}

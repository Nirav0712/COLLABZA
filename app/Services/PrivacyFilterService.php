<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Prevents contact-sharing bypass inside public text fields (bio, headline, skills, portfolio descriptions).
 */
final class PrivacyFilterService
{
    /**
     * Inspect text for phone numbers, emails, obfuscated contact info, or WhatsApp sharing patterns.
     *
     * @return array{clean: bool, reason: ?string}
     */
    public static function inspect(?string $text): array
    {
        $raw = trim((string) $text);
        if ($raw === '') {
            return ['clean' => true, 'reason' => null];
        }

        // 1. Standard email addresses
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $raw) === 1) {
            return ['clean' => false, 'reason' => 'Email addresses are not allowed in public text fields.'];
        }

        // 2. Obfuscated email patterns like "name [at] gmail [dot] com" or "name(at)domain.com"
        if (preg_match('/\b[a-z0-9._%+\-]+\s*(?:\[at\]|\(at\)|\{at\}|\bat\b)\s*[a-z0-9.\-]+\s*(?:\[dot\]|\(dot\)|\{dot\}|\bdot\b|\.)\s*[a-z]{2,}\b/i', $raw) === 1) {
            return ['clean' => false, 'reason' => 'Obfuscated email patterns are not allowed in public text fields.'];
        }

        // 3. WhatsApp URLs or explicit contact prompts
        if (preg_match('/(wa\.me\/|api\.whatsapp\.com|chat\.whatsapp\.com|\bwhatsapp\s*(?:me|at|on|:|#)?\s*\+?\d)/i', $raw) === 1) {
            return ['clean' => false, 'reason' => 'WhatsApp contact links or numbers cannot be shared in public text fields. Use the private Social Links manager instead.'];
        }

        // 4. Direct or separator-obfuscated phone numbers (10-15 digits with spaces/dashes/dots/parens)
        if (preg_match('/(?:\+?\d[\s\-\.\(\)]*){10,15}/', $raw, $m) === 1) {
            $digitsOnly = preg_replace('/\D+/', '', $m[0]) ?? '';
            if (strlen($digitsOnly) >= 10 && strlen($digitsOnly) <= 15) {
                return ['clean' => false, 'reason' => 'Phone or mobile numbers are not permitted in public text fields.'];
            }
        }

        // 5. Phone numbers written in words (6+ consecutive number words)
        $numberWords = '(?:zero|one|two|three|four|five|six|seven|eight|nine|double|triple)';
        if (preg_match('/\b' . $numberWords . '(?:\s+' . $numberWords . '){5,}\b/i', $raw) === 1) {
            return ['clean' => false, 'reason' => 'Phone numbers written in words are not permitted in public text fields.'];
        }

        return ['clean' => true, 'reason' => null];
    }
}

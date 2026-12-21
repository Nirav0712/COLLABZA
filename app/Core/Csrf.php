<?php

declare(strict_types=1);

namespace App\Core;

/**
 * CSRF token generation and constant-time verification.
 */
final class Csrf
{
    private const SESSION_KEY = '_csrf_token';
    private const SESSION_TIME_KEY = '_csrf_token_time';

    public static function token(int $ttl = 7200): string
    {
        $token = Session::get(self::SESSION_KEY);
        $issuedAt = (int) Session::get(self::SESSION_TIME_KEY, 0);

        if (!is_string($token) || $token === '' || (time() - $issuedAt) > $ttl) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
            Session::set(self::SESSION_TIME_KEY, time());
        }

        return $token;
    }

    public static function verify(?string $submittedToken, int $ttl = 7200): bool
    {
        if (!is_string($submittedToken) || $submittedToken === '') {
            return false;
        }

        $stored = Session::get(self::SESSION_KEY);
        $issuedAt = (int) Session::get(self::SESSION_TIME_KEY, 0);

        if (!is_string($stored) || $stored === '' || (time() - $issuedAt) > $ttl) {
            return false;
        }

        return hash_equals($stored, $submittedToken);
    }

    public static function field(): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<input type="hidden" name="_csrf" value="' . $token . '">';
    }
}

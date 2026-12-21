<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Sanitizer;
use App\Core\Session;

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return Sanitizer::escape($value);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('old')) {
    function old(string $key, string $default = ''): string
    {
        return Sanitizer::escape(Session::old($key, $default));
    }
}

if (!function_exists('flash')) {
    function flash(string $key): ?string
    {
        return Session::getFlash($key);
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('auth_user')) {
    /**
     * @return array<string, mixed>|null
     */
    function auth_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('field_error')) {
    /**
     * @param array<string, string> $errors
     */
    function field_error(array $errors, string $field): string
    {
        if (!isset($errors[$field])) {
            return '';
        }
        return '<div class="field-error">' . Sanitizer::escape($errors[$field]) . '</div>';
    }
}
